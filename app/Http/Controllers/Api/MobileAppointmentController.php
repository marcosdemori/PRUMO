<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\AppointmentStatusHistory;
use App\Models\AppointmentReview;
use App\Models\Professional;
use App\Models\Service;
use App\Services\AppointmentBookingService;
use App\Services\AutomationService;
use App\Services\MobilePushService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MobileAppointmentController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $client=$request->attributes->get('mobileClient');
        $appointments=Appointment::with(['service:id,name,duration_minutes','professional:id,name,color','review:id,appointment_id,rating,comment'])
            ->where('company_id',$client->company_id)->where('client_id',$client->id)
            ->where('scheduled_at','>=',now()->subMonths(12))->latest('scheduled_at')->limit(100)->get();
        return response()->json(['appointments'=>$appointments]);
    }

    public function store(Request $request, AppointmentBookingService $booking, MobilePushService $push): JsonResponse
    {
        $company=$request->attributes->get('mobileCompany'); $client=$request->attributes->get('mobileClient');
        abort_unless($company->profile?->booking_enabled ?? true,403,'Agendamento online temporariamente indisponível.');
        $data=$request->validate(['professional_id'=>['required','integer'],'service_id'=>['required','integer'],'scheduled_at'=>['required','date','after:now'],'notes'=>['nullable','string','max:500']]);
        $professional=Professional::where('company_id',$company->id)->where('active',true)->findOrFail($data['professional_id']);
        $service=Service::where('company_id',$company->id)->where('active',true)->findOrFail($data['service_id']);

        $appointment=$booking->book(
            $company,
            $client,
            $professional,
            $service,
            Carbon::parse($data['scheduled_at']),
            'mobile',
            null,
            $data['notes']??null,
        );
        $push->toStaff($company->id,$professional->user_id,'Novo agendamento',$client->name.' agendou '.$service->name.'.',['screen'=>'agenda','appointment_id'=>$appointment->id]);
        return response()->json(['message'=>'Horário agendado com sucesso.','appointment'=>$appointment->fresh(['service','professional'])],201);
    }

    public function review(Request $request, Appointment $appointment): JsonResponse
    {
        $client=$request->attributes->get('mobileClient');
        abort_unless($appointment->company_id===$client->company_id && $appointment->client_id===$client->id,404);
        if ($appointment->status!=='completed') return response()->json(['message'=>'A avaliação fica disponível após a conclusão do atendimento.'],422);
        $data=$request->validate(['rating'=>['required','integer','min:1','max:5'],'comment'=>['nullable','string','max:500']]);
        $review=AppointmentReview::updateOrCreate(
            ['appointment_id'=>$appointment->id],
            ['company_id'=>$appointment->company_id,'client_id'=>$client->id,'professional_id'=>$appointment->professional_id,'service_id'=>$appointment->service_id,'rating'=>$data['rating'],'comment'=>$data['comment']??null]
        );
        return response()->json(['message'=>'Obrigado pela avaliação!','review'=>$review]);
    }

    public function cancel(Request $request, Appointment $appointment, AutomationService $automations, MobilePushService $push): JsonResponse
    {
        $client=$request->attributes->get('mobileClient');
        abort_unless($appointment->company_id===$client->company_id && $appointment->client_id===$client->id,404);
        $settings=$automations->settings($client->company_id);
        if (in_array($appointment->status,['cancelled','no_show'],true)) return response()->json(['message'=>'Este horário já está cancelado.']);
        if (in_array($appointment->status,['in_service','completed'],true)) return response()->json(['message'=>'Este atendimento não pode mais ser cancelado pelo aplicativo.'],422);
        if (now()->greaterThan($appointment->scheduled_at->copy()->subHours($settings->client_cancel_min_hours))) return response()->json(['message'=>'O prazo de cancelamento online encerrou. Entre em contato com a barbearia.'],422);
        DB::transaction(function () use ($appointment) {
            $locked=Appointment::lockForUpdate()->findOrFail($appointment->id);
            if (in_array($locked->status,['cancelled','no_show','in_service','completed'],true)) return;
            $previous=$locked->status; $locked->update(['status'=>'cancelled']);
            AppointmentStatusHistory::create(['company_id'=>$locked->company_id,'appointment_id'=>$locked->id,'from_status'=>$previous,'to_status'=>'cancelled','source'=>'mobile']);
        });
        $fresh=$appointment->fresh(); $automations->cancelAppointmentMessages($fresh); $automations->queueWaitlistForOpening($fresh);
        $professional=$fresh->professional; $push->toStaff($fresh->company_id,$professional?->user_id,'Agendamento cancelado',$client->name.' cancelou um horário.',['screen'=>'agenda','appointment_id'=>$fresh->id]);
        return response()->json(['message'=>'Horário cancelado.']);
    }
}
