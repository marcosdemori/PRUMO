<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\AppointmentStatusHistory;
use App\Models\Client;
use App\Models\Company;
use App\Models\Professional;
use App\Models\ScheduleBlock;
use App\Models\Service;
use App\Models\WaitlistEntry;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AppointmentBookingService
{
    public function __construct(
        private readonly AvailabilityService $availability,
        private readonly SaasService $saas,
        private readonly AutomationService $automations,
    ) {}

    public function book(
        Company $company,
        Client $client,
        Professional $professional,
        Service $service,
        Carbon $start,
        string $source,
        ?int $changedByUserId = null,
        ?string $notes = null,
        bool $walkIn = false,
        bool $matchWaitlist = true,
        bool $queueConfirmation = true,
    ): Appointment {
        $this->assertTenantModels($company, $client, $professional, $service);
        $start = $start->copy()->seconds(0);
        $end = $start->copy()->addMinutes((int) $service->duration_minutes);

        if (! $walkIn && $start->lte(now())) {
            throw ValidationException::withMessages(['scheduled_at' => 'Escolha um horário futuro.']);
        }

        $appointment = DB::transaction(function () use ($company, $client, $professional, $service, $start, $end, $source, $changedByUserId, $notes, $walkIn, $matchWaitlist) {
            $this->saas->assertCanCreateAppointment($company->id, $start);

            // Serializa reservas do mesmo profissional para impedir corrida quando dois
            // clientes tentam ocupar o mesmo intervalo ao mesmo tempo.
            $lockedProfessional = Professional::where('company_id', $company->id)
                ->whereKey($professional->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $lockedProfessional->active) {
                throw ValidationException::withMessages(['professional_id' => 'Este profissional não está disponível para novos agendamentos.']);
            }

            if (! $walkIn && ! $this->availability->isWithinWorkingHours($lockedProfessional, $service, $start)) {
                throw ValidationException::withMessages(['scheduled_at' => 'Esse horário não está mais disponível. Escolha outro.']);
            }

            $blocked = ScheduleBlock::where('company_id', $company->id)
                ->where('professional_id', $professional->id)
                ->where('starts_at', '<', $end)
                ->where('ends_at', '>', $start)
                ->lockForUpdate()
                ->exists();

            if ($blocked) {
                throw ValidationException::withMessages(['scheduled_at' => 'Existe um bloqueio/folga nesse intervalo.']);
            }

            $conflict = Appointment::where('company_id', $company->id)
                ->where('professional_id', $professional->id)
                ->whereNotIn('status', ['cancelled', 'no_show'])
                ->where('scheduled_at', '<', $end)
                ->where('end_at', '>', $start)
                ->lockForUpdate()
                ->exists();

            if ($conflict) {
                throw ValidationException::withMessages(['scheduled_at' => 'Esse horário acabou de ser reservado. Escolha outro.']);
            }

            $appointment = Appointment::create([
                'company_id' => $company->id,
                'branch_id' => $professional->branch_id,
                'client_id' => $client->id,
                'professional_id' => $professional->id,
                'service_id' => $service->id,
                'scheduled_at' => $start,
                'end_at' => $end,
                'status' => 'scheduled',
                'price' => $service->price,
                'notes' => $notes,
                'is_walk_in' => $walkIn,
                'booking_source' => $walkIn ? 'walk_in' : $source,
            ]);

            AppointmentStatusHistory::create([
                'company_id' => $company->id,
                'appointment_id' => $appointment->id,
                'changed_by_user_id' => $changedByUserId,
                'from_status' => null,
                'to_status' => 'scheduled',
                'source' => $walkIn ? 'walk_in' : $source,
            ]);

            if ($matchWaitlist) {
                $waitlist = WaitlistEntry::where('company_id', $company->id)
                    ->where('client_id', $client->id)
                    ->where('service_id', $service->id)
                    ->whereIn('status', ['waiting', 'contacted'])
                    ->whereDate('desired_from', '<=', $start->toDateString())
                    ->whereDate('desired_until', '>=', $start->toDateString())
                    ->where(function ($query) use ($professional) {
                        $query->whereNull('professional_id')->orWhere('professional_id', $professional->id);
                    })
                    ->orderByDesc('priority')
                    ->orderBy('created_at')
                    ->lockForUpdate()
                    ->first();
                $waitlist?->update(['status' => 'booked', 'appointment_id' => $appointment->id]);
            }

            return $appointment;
        });

        if ($queueConfirmation && ! $walkIn) {
            $this->automations->queueAppointmentConfirmation($appointment->fresh(['client', 'service', 'professional']));
        }

        return $appointment;
    }

    private function assertTenantModels(Company $company, Client $client, Professional $professional, Service $service): void
    {
        foreach ([$client, $professional, $service] as $model) {
            if ((int) $model->company_id !== (int) $company->id) {
                throw ValidationException::withMessages(['company' => 'Os dados informados não pertencem à mesma empresa.']);
            }
        }
        if (! $client->active || ! $professional->active || ! $service->active) {
            throw ValidationException::withMessages(['booking' => 'Cliente, profissional ou serviço está inativo.']);
        }
    }
}
