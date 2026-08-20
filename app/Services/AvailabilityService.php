<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\Professional;
use App\Models\ProfessionalSchedule;
use App\Models\ScheduleBlock;
use App\Models\Service;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class AvailabilityService
{
    public function slots(Professional $professional, Service $service, Carbon $date, int $stepMinutes = 30): Collection
    {
        $schedule = ProfessionalSchedule::query()
            ->where('company_id', $professional->company_id)
            ->where('professional_id', $professional->id)
            ->where('weekday', $date->dayOfWeek)
            ->first();

        if (! $schedule || ! $schedule->is_working || ! $schedule->start_time || ! $schedule->end_time) {
            return collect();
        }

        $dayStart = $date->copy()->setTimeFromTimeString($schedule->start_time);
        $dayEnd = $date->copy()->setTimeFromTimeString($schedule->end_time);
        $latestStart = $dayEnd->copy()->subMinutes($service->duration_minutes);

        $appointments = Appointment::query()
            ->where('company_id', $professional->company_id)
            ->where('professional_id', $professional->id)
            ->whereNotIn('status', ['cancelled', 'no_show'])
            ->whereBetween('scheduled_at', [$date->copy()->startOfDay(), $date->copy()->endOfDay()])
            ->get(['scheduled_at', 'end_at']);

        $blocks = ScheduleBlock::query()
            ->where('company_id', $professional->company_id)
            ->where('professional_id', $professional->id)
            ->where('starts_at', '<', $date->copy()->endOfDay())
            ->where('ends_at', '>', $date->copy()->startOfDay())
            ->get(['starts_at', 'ends_at']);

        $slots = collect();
        for ($cursor = $dayStart->copy(); $cursor->lte($latestStart); $cursor->addMinutes($stepMinutes)) {
            if ($date->isToday() && $cursor->lte(now())) {
                continue;
            }

            $end = $cursor->copy()->addMinutes($service->duration_minutes);
            $hasAppointment = $appointments->contains(fn ($item) => $item->scheduled_at->lt($end) && $item->end_at->gt($cursor));
            $hasBlock = $blocks->contains(fn ($item) => $item->starts_at->lt($end) && $item->ends_at->gt($cursor));

            if (! $hasAppointment && ! $hasBlock) {
                $slots->push($cursor->copy());
            }
        }

        return $slots;
    }

    public function isAvailable(Professional $professional, Service $service, Carbon $start): bool
    {
        return $this->slots($professional, $service, $start->copy()->startOfDay())
            ->contains(fn (Carbon $slot) => $slot->equalTo($start));
    }
}
