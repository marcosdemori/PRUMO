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

        if (! $this->hasWorkingSchedule($schedule)) {
            return collect();
        }

        [$dayStart, $dayEnd] = $this->dayBounds($date);

        $appointments = Appointment::query()
            ->where('company_id', $professional->company_id)
            ->where('professional_id', $professional->id)
            ->whereNotIn('status', ['cancelled', 'no_show'])
            ->where('scheduled_at', '<', $dayEnd)
            ->where('end_at', '>', $dayStart)
            ->get(['professional_id', 'scheduled_at', 'end_at']);

        $blocks = ScheduleBlock::query()
            ->where('company_id', $professional->company_id)
            ->where('professional_id', $professional->id)
            ->where('starts_at', '<', $dayEnd)
            ->where('ends_at', '>', $dayStart)
            ->get(['professional_id', 'starts_at', 'ends_at']);

        return $this->buildSlots($schedule, $appointments, $blocks, $service, $date, $stepMinutes);
    }

    /**
     * Calcula horários de vários profissionais com apenas três consultas de agenda,
     * evitando o padrão N x 3 usado anteriormente no modo "qualquer profissional".
     *
     * @param  Collection<int, Professional>  $professionals
     * @return Collection<int, Collection<int, Carbon>> horários indexados por professional_id
     */
    public function slotsForProfessionals(Collection $professionals, Service $service, Carbon $date, int $stepMinutes = 30): Collection
    {
        $professionals = $professionals->filter(fn ($professional) => $professional instanceof Professional)->values();
        if ($professionals->isEmpty()) {
            return collect();
        }

        $companyId = (int) $service->company_id;
        $professionalIds = $professionals
            ->filter(fn (Professional $professional) => (int) $professional->company_id === $companyId)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->values();

        if ($professionalIds->isEmpty()) {
            return collect();
        }

        [$dayStart, $dayEnd] = $this->dayBounds($date);

        $schedules = ProfessionalSchedule::query()
            ->where('company_id', $companyId)
            ->whereIn('professional_id', $professionalIds)
            ->where('weekday', $date->dayOfWeek)
            ->get()
            ->keyBy('professional_id');

        $appointments = Appointment::query()
            ->where('company_id', $companyId)
            ->whereIn('professional_id', $professionalIds)
            ->whereNotIn('status', ['cancelled', 'no_show'])
            ->where('scheduled_at', '<', $dayEnd)
            ->where('end_at', '>', $dayStart)
            ->get(['professional_id', 'scheduled_at', 'end_at'])
            ->groupBy('professional_id');

        $blocks = ScheduleBlock::query()
            ->where('company_id', $companyId)
            ->whereIn('professional_id', $professionalIds)
            ->where('starts_at', '<', $dayEnd)
            ->where('ends_at', '>', $dayStart)
            ->get(['professional_id', 'starts_at', 'ends_at'])
            ->groupBy('professional_id');

        return $professionalIds->mapWithKeys(function (int $professionalId) use ($schedules, $appointments, $blocks, $service, $date, $stepMinutes) {
            $schedule = $schedules->get($professionalId);
            if (! $this->hasWorkingSchedule($schedule)) {
                return [$professionalId => collect()];
            }

            return [$professionalId => $this->buildSlots(
                $schedule,
                $appointments->get($professionalId, collect()),
                $blocks->get($professionalId, collect()),
                $service,
                $date,
                $stepMinutes,
            )];
        });
    }

    public function isAvailable(Professional $professional, Service $service, Carbon $start): bool
    {
        return $this->slots($professional, $service, $start->copy()->startOfDay())
            ->contains(fn (Carbon $slot) => $slot->equalTo($start));
    }

    public function isWithinWorkingHours(Professional $professional, Service $service, Carbon $start): bool
    {
        $schedule = ProfessionalSchedule::query()
            ->where('company_id', $professional->company_id)
            ->where('professional_id', $professional->id)
            ->where('weekday', $start->dayOfWeek)
            ->first();

        if (! $this->hasWorkingSchedule($schedule)) {
            return false;
        }

        $workingStart = $start->copy()->setTimeFromTimeString($schedule->start_time);
        $workingEnd = $start->copy()->setTimeFromTimeString($schedule->end_time);
        $end = $start->copy()->addMinutes((int) $service->duration_minutes);
        $offsetMinutes = $workingStart->diffInMinutes($start, false);
        $alignedToGrid = $offsetMinutes >= 0 && $offsetMinutes % 30 === 0 && $start->second === 0;

        return $alignedToGrid && $start->gte($workingStart) && $end->lte($workingEnd);
    }

    private function buildSlots(?ProfessionalSchedule $schedule, Collection $appointments, Collection $blocks, Service $service, Carbon $date, int $stepMinutes): Collection
    {
        if (! $this->hasWorkingSchedule($schedule)) {
            return collect();
        }

        $dayStart = $date->copy()->setTimeFromTimeString($schedule->start_time);
        $dayEnd = $date->copy()->setTimeFromTimeString($schedule->end_time);
        $latestStart = $dayEnd->copy()->subMinutes((int) $service->duration_minutes);

        if ($latestStart->lt($dayStart)) {
            return collect();
        }

        $slots = collect();
        for ($cursor = $dayStart->copy(); $cursor->lte($latestStart); $cursor->addMinutes($stepMinutes)) {
            if ($date->isToday() && $cursor->lte(now())) {
                continue;
            }

            $end = $cursor->copy()->addMinutes((int) $service->duration_minutes);
            $hasAppointment = $appointments->contains(fn ($item) => $item->scheduled_at->lt($end) && $item->end_at->gt($cursor));
            $hasBlock = $blocks->contains(fn ($item) => $item->starts_at->lt($end) && $item->ends_at->gt($cursor));

            if (! $hasAppointment && ! $hasBlock) {
                $slots->push($cursor->copy());
            }
        }

        return $slots;
    }

    private function hasWorkingSchedule(?ProfessionalSchedule $schedule): bool
    {
        return (bool) ($schedule && $schedule->is_working && $schedule->start_time && $schedule->end_time);
    }

    private function dayBounds(Carbon $date): array
    {
        return [$date->copy()->startOfDay(), $date->copy()->endOfDay()];
    }
}
