<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\AppointmentStatusHistory;
use App\Services\AutomationService;
use App\Services\SaasService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PublicAppointmentActionController extends Controller
{
    public function confirm(Request $request, Appointment $appointment, AutomationService $automations, SaasService $saas): View
    {
        abort_unless($request->hasValidSignature(), 403);
        abort_unless($saas->canAccess($appointment->company_id), 404);
        $appointment->load(['service', 'professional']);

        if ($request->isMethod('get')) {
            return view('booking.action', [
                'ok' => true,
                'title' => 'Confirmar horário',
                'message' => 'Confira os dados abaixo e toque em confirmar para concluir.',
                'appointment' => $appointment,
                'actionLabel' => 'Confirmar meu horário',
                'actionClass' => 'primary',
            ]);
        }

        if ($appointment->scheduled_at->isPast() || in_array($appointment->status, ['cancelled', 'no_show', 'completed'], true)) {
            return view('booking.action', ['ok' => false, 'title' => 'Não foi possível confirmar', 'message' => 'Este horário já não está disponível para confirmação.', 'appointment' => $appointment]);
        }
        if ($appointment->status !== 'confirmed') {
            DB::transaction(function () use ($appointment) {
                $locked = Appointment::lockForUpdate()->findOrFail($appointment->id);
                $previous = $locked->status;
                if ($locked->scheduled_at->isPast() || in_array($locked->status, ['cancelled', 'no_show', 'completed'], true)) return;
                $locked->update(['status' => 'confirmed']);
                AppointmentStatusHistory::create(['company_id' => $locked->company_id, 'appointment_id' => $locked->id, 'from_status' => $previous, 'to_status' => 'confirmed', 'source' => 'client_link']);
            });
        }
        $appointment = $appointment->fresh(['service', 'professional']);
        if ($appointment->status !== 'confirmed') {
            return view('booking.action', ['ok' => false, 'title' => 'Não foi possível confirmar', 'message' => 'Este horário já não está disponível para confirmação.', 'appointment' => $appointment]);
        }
        $automations->cancelAppointmentMessages($appointment, ['confirmation']);
        return view('booking.action', ['ok' => true, 'title' => 'Horário confirmado', 'message' => 'Tudo certo. Seu horário está confirmado.', 'appointment' => $appointment]);
    }

    public function cancel(Request $request, Appointment $appointment, AutomationService $automations, SaasService $saas): View
    {
        abort_unless($request->hasValidSignature(), 403);
        abort_unless($saas->canAccess($appointment->company_id), 404);
        $settings = $automations->settings($appointment->company_id);
        $appointment->load(['service', 'professional']);

        if ($request->isMethod('get')) {
            return view('booking.action', [
                'ok' => false,
                'title' => 'Cancelar horário',
                'message' => 'O cancelamento libera este horário para outra pessoa. Confirme somente se realmente deseja cancelar.',
                'appointment' => $appointment,
                'actionLabel' => 'Confirmar cancelamento',
                'actionClass' => 'danger',
            ]);
        }

        if (in_array($appointment->status, ['cancelled', 'no_show'], true)) {
            return view('booking.action', ['ok' => true, 'title' => 'Horário cancelado', 'message' => 'Este horário já estava cancelado.', 'appointment' => $appointment]);
        }
        if (in_array($appointment->status, ['in_service', 'completed'], true)) {
            return view('booking.action', ['ok' => false, 'title' => 'Cancelamento indisponível', 'message' => 'Este atendimento já foi iniciado ou concluído.', 'appointment' => $appointment]);
        }
        if (now()->greaterThan($appointment->scheduled_at->copy()->subHours($settings->client_cancel_min_hours))) {
            return view('booking.action', ['ok' => false, 'title' => 'Fale com a barbearia', 'message' => 'O prazo de cancelamento online encerrou. Entre em contato diretamente com a barbearia.', 'appointment' => $appointment]);
        }
        DB::transaction(function () use ($appointment) {
            $locked = Appointment::lockForUpdate()->findOrFail($appointment->id);
            if (in_array($locked->status, ['cancelled', 'no_show', 'in_service', 'completed'], true)) return;
            $previous = $locked->status;
            $locked->update(['status' => 'cancelled']);
            AppointmentStatusHistory::create(['company_id' => $locked->company_id, 'appointment_id' => $locked->id, 'from_status' => $previous, 'to_status' => 'cancelled', 'source' => 'client_link']);
        });
        $appointment = $appointment->fresh(['service', 'professional']);
        if ($appointment->status !== 'cancelled') {
            return view('booking.action', ['ok' => false, 'title' => 'Cancelamento indisponível', 'message' => 'Este atendimento já mudou de situação e não pode mais ser cancelado por este link.', 'appointment' => $appointment]);
        }
        $automations->cancelAppointmentMessages($appointment);
        $automations->queueWaitlistForOpening($appointment);
        return view('booking.action', ['ok' => true, 'title' => 'Horário cancelado', 'message' => 'Cancelamento registrado. O horário foi liberado para outras pessoas.', 'appointment' => $appointment]);
    }
}
