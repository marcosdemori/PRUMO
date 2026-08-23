<?php

namespace App\Services;

use App\Models\MobileDevice;
use App\Models\Appointment;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class MobilePushService
{
    public function sendAppointmentReminders(): int
    {
        $count=0;
        $appointments=Appointment::with(['client.appAccount','service'])->whereIn('status',['scheduled','confirmed'])->whereBetween('scheduled_at',[now()->addHours(23),now()->addHours(25)])->get();
        foreach ($appointments as $appointment) {
            $account=$appointment->client?->appAccount;
            if (! $account) continue;
            $created=DB::table('mobile_push_logs')->insertOrIgnore(['appointment_id'=>$appointment->id,'event'=>'reminder_24h','created_at'=>now()]);
            if ($created) { $this->toClient($account->id,'Seu horário é amanhã',$appointment->service?->name.' às '.$appointment->scheduled_at->format('H:i').'.',['screen'=>'appointments','appointment_id'=>$appointment->id]); $count++; }
        }
        return $count;
    }

    public function toClient(int $accountId, string $title, string $body, array $data=[]): void
    {
        $this->send(MobileDevice::where('client_app_account_id',$accountId)->where('active',true)->pluck('push_token')->all(),$title,$body,$data);
    }

    public function toStaff(int $companyId, ?int $professionalUserId, string $title, string $body, array $data=[]): void
    {
        $query=MobileDevice::where('company_id',$companyId)->whereNotNull('user_id')->where('active',true);
        if ($professionalUserId) $query->where(fn($q)=>$q->where('user_id',$professionalUserId)->orWhereHas('user',fn($u)=>$u->whereIn('role',['owner','admin','reception'])));
        $this->send($query->pluck('push_token')->all(),$title,$body,$data);
    }

    private function send(array $tokens, string $title, string $body, array $data): void
    {
        foreach (array_chunk(array_values(array_unique($tokens)),100) as $chunk) {
            $messages=array_map(fn($token)=>['to'=>$token,'sound'=>'default','title'=>$title,'body'=>$body,'data'=>$data],$chunk);
            if ($messages) {
                try {
                    $response=Http::timeout(8)->retry(2,250)->post('https://exp.host/--/api/v2/push/send',$messages)->throw();
                    $tickets=$response->json('data');
                    if (! is_array($tickets)) continue;
                    foreach ($tickets as $index=>$ticket) {
                        if (($ticket['status']??null)!=='error' || data_get($ticket,'details.error')!=='DeviceNotRegistered') continue;
                        $token=$chunk[$index]??null;
                        if ($token) MobileDevice::where('push_token',$token)->update(['active'=>false,'last_seen_at'=>now()]);
                    }
                }
                catch (\Throwable $exception) { report($exception); }
            }
        }
    }
}
