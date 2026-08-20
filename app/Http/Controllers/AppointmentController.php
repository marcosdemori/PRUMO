<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\AppointmentStatusHistory;
use App\Models\Client;
use App\Models\Professional;
use App\Models\ProfessionalSchedule;
use App\Models\ScheduleBlock;
use App\Models\Service;
use App\Services\AvailabilityService;
use App\Services\AutomationService;
use App\Services\OrderService;
use App\Services\SaasService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AppointmentController extends Controller
{
    public function index(Request $request): View
    {
        $companyId = Auth::user()->company_id;
        $date = Carbon::parse($request->string('date')->toString() ?: now()->toDateString())->startOfDay();
        $appointments = Appointment::with(['client', 'professional', 'service', 'statusHistory.changedBy', 'order'])
            ->where('company_id', $companyId)
            ->whereBetween('scheduled_at', [$date->copy()->startOfDay(), $date->copy()->endOfDay()])
            ->orderBy('scheduled_at')->get();

        $clients = Client::where('company_id', $companyId)->where('active', true)->orderBy('name')->get();
        $professionals = Professional::where('company_id', $companyId)->where('active', true)->orderBy('name')->get();
        $services = Service::where('company_id', $companyId)->where('active', true)->orderBy('name')->get();
        $schedules = ProfessionalSchedule::where('company_id', $companyId)->get()->groupBy('professional_id');
        $blocks = ScheduleBlock::with('professional')->where('company_id', $companyId)
            ->where('starts_at', '<', $date->copy()->endOfDay())
            ->where('ends_at', '>', $date->copy()->startOfDay())
            ->orderBy('starts_at')->get();

        $timeSlots = collect();
        for ($time = $date->copy()->setTime(8, 0); $time->lte($date->copy()->setTime(20, 0)); $time->addMinutes(30)) {
            $timeSlots->push($time->copy());
        }

        return view('appointments.index', compact('appointments', 'clients', 'professionals', 'services', 'date', 'timeSlots', 'schedules', 'blocks'));
    }

    public function store(Request $request, AvailabilityService $availability, AutomationService $automations, SaasService $saas): RedirectResponse
    {
        $user = Auth::user();
        $data = $request->validate([
            'client_id' => ['required', 'integer'],
            'professional_id' => ['required', 'integer'],
            'service_id' => ['required', 'integer'],
            'scheduled_at' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'is_walk_in' => ['nullable', 'boolean'],
        ]);

        $service = Service::where('company_id', $user->company_id)->whereKey($data['service_id'])->firstOrFail();
        $client = Client::where('company_id', $user->company_id)->whereKey($data['client_id'])->firstOrFail();
        $professional = Professional::where('company_id', $user->company_id)->whereKey($data['professional_id'])->firstOrFail();
        $start = Carbon::parse($data['scheduled_at'])->seconds(0);
        $end = $start->copy()->addMinutes($service->duration_minutes);
        $isWalkIn = $request->boolean('is_walk_in');

        if (! $isWalkIn && ! $availability->isAvailable($professional, $service, $start)) {
            throw ValidationException::withMessages(['scheduled_at' => 'O horário está fora do expediente, bloqueado ou indisponível.']);
        }

        $blockConflict = ScheduleBlock::where('professional_id', $professional->id)
            ->where('starts_at', '<', $end)
            ->where('ends_at', '>', $start)
            ->exists();
        if ($blockConflict) {
            throw ValidationException::withMessages(['scheduled_at' => 'Existe um bloqueio/folga nesse intervalo.']);
        }

        $appointment = DB::transaction(function () use ($user, $client, $professional, $service, $start, $end, $data, $isWalkIn, $saas) {
            $saas->assertCanCreateAppointment($user->company_id, $start);
            $conflict = Appointment::where('company_id', $user->company_id)
                ->where('professional_id', $professional->id)
                ->whereNotIn('status', ['cancelled', 'no_show'])
                ->where('scheduled_at', '<', $end)
                ->where('end_at', '>', $start)
                ->lockForUpdate()
                ->exists();

            if ($conflict) {
                throw ValidationException::withMessages(['scheduled_at' => 'Este profissional já possui um atendimento nesse intervalo.']);
            }

            $appointment = Appointment::create([
                'company_id' => $user->company_id,
                'branch_id' => $professional->branch_id ?? $user->branch_id,
                'client_id' => $client->id,
                'professional_id' => $professional->id,
                'service_id' => $service->id,
                'scheduled_at' => $start,
                'end_at' => $end,
                'status' => 'scheduled',
                'price' => $service->price,
                'notes' => $data['notes'] ?? null,
                'is_walk_in' => $isWalkIn,
                'booking_source' => $isWalkIn ? 'walk_in' : 'admin',
            ]);

            AppointmentStatusHistory::create([
                'company_id' => $user->company_id,
                'appointment_id' => $appointment->id,
                'changed_by_user_id' => $user->id,
                'from_status' => null,
                'to_status' => 'scheduled',
                'source' => $isWalkIn ? 'walk_in' : 'admin',
            ]);
            return $appointment;
        });

        if (! $isWalkIn) $automations->queueAppointmentConfirmation($appointment->fresh(['client', 'service', 'professional']));
        return back()->with('success', $isWalkIn ? 'Encaixe criado com sucesso.' : 'Agendamento criado com sucesso.');
    }

    public function status(Request $request, Appointment $appointment, AutomationService $automations): RedirectResponse
    {
        $user = Auth::user();
        abort_unless($appointment->company_id === $user->company_id, 404);
        $data = $request->validate(['status' => ['required', 'in:scheduled,confirmed,cancelled,no_show']]);
        $previous = $appointment->status;

        if ($previous === 'completed') {
            throw ValidationException::withMessages(['status' => 'Atendimento finalizado não pode voltar para a agenda.']);
        }
        if ($previous === 'in_service') {
            throw ValidationException::withMessages(['status' => 'Atendimento em andamento deve ser concluído pela comanda.']);
        }
        if ($previous === $data['status']) {
            return back();
        }

        DB::transaction(function () use ($appointment, $data, $previous, $user) {
            $appointment->update(['status' => $data['status']]);
            AppointmentStatusHistory::create([
                'company_id' => $appointment->company_id,
                'appointment_id' => $appointment->id,
                'changed_by_user_id' => $user->id,
                'from_status' => $previous,
                'to_status' => $data['status'],
                'source' => 'manual',
            ]);
        });

        if (in_array($data['status'], ['cancelled', 'no_show'], true)) $automations->cancelAppointmentMessages($appointment->fresh());
        if ($data['status'] === 'confirmed') $automations->cancelAppointmentMessages($appointment->fresh(), ['confirmation']);
        if ($data['status'] === 'cancelled') $automations->queueWaitlistForOpening($appointment->fresh());
        return back()->with('success', 'Status atualizado.');
    }

    public function checkIn(Appointment $appointment): RedirectResponse
    {
        $user = Auth::user();
        abort_unless($appointment->company_id === $user->company_id, 404);
        if (in_array($appointment->status, ['cancelled', 'no_show', 'completed'], true)) {
            throw ValidationException::withMessages(['appointment' => 'Este agendamento não aceita check-in.']);
        }

        DB::transaction(function () use ($appointment, $user) {
            $locked = Appointment::query()->lockForUpdate()->findOrFail($appointment->id);
            $previous = $locked->status;
            $locked->forceFill([
                'status' => $locked->status === 'scheduled' ? 'confirmed' : $locked->status,
                'checked_in_at' => $locked->checked_in_at ?? now(),
            ])->save();

            AppointmentStatusHistory::create([
                'company_id' => $locked->company_id,
                'appointment_id' => $locked->id,
                'changed_by_user_id' => $user->id,
                'from_status' => $previous,
                'to_status' => $locked->status,
                'source' => 'check_in',
            ]);
        });

        return back()->with('success', 'Check-in registrado.');
    }

    public function startService(Appointment $appointment, OrderService $orders): RedirectResponse
    {
        $user = Auth::user();
        abort_unless($appointment->company_id === $user->company_id, 404);
        if (in_array($appointment->status, ['cancelled', 'no_show', 'completed'], true)) {
            throw ValidationException::withMessages(['appointment' => 'Este agendamento não pode ser iniciado.']);
        }

        DB::transaction(function () use ($appointment, $user) {
            $locked = Appointment::query()->lockForUpdate()->findOrFail($appointment->id);
            $previous = $locked->status;
            $locked->forceFill([
                'status' => 'in_service',
                'checked_in_at' => $locked->checked_in_at ?? now(),
                'service_started_at' => $locked->service_started_at ?? now(),
            ])->save();

            if ($previous !== 'in_service') {
                AppointmentStatusHistory::create([
                    'company_id' => $locked->company_id,
                    'appointment_id' => $locked->id,
                    'changed_by_user_id' => $user->id,
                    'from_status' => $previous,
                    'to_status' => 'in_service',
                    'source' => 'service_start',
                ]);
            }
        });

        $order = $orders->openFromAppointment($appointment->fresh());
        return redirect()->route('orders.show', $order)->with('success', 'Atendimento iniciado e comanda aberta.');
    }
}
