<?php
namespace App\Jobs;

use App\Mail\SaasNotificationMail;
use App\Models\SaasNotification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Mail\Mailer;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Mail;

class SendSaasNotification implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public int $notificationId) {}

    public function handle(): void
    {
        $notification = SaasNotification::findOrFail($this->notificationId);
        try {
            if ($notification->user?->email) {
                Mail::to($notification->user->email)->send(new SaasNotificationMail($notification));
                $notification->update(['status'=>'sent','sent_at'=>now()]);
            }
        } catch (\Throwable $e) {
            $notification->update(['status'=>'failed','error'=>$e->getMessage()]);
            throw $e;
        }
    }
}
