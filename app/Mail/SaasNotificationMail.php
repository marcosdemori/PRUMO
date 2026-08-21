<?php
namespace App\Mail;

use App\Models\SaasNotification;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class SaasNotificationMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public SaasNotification $notification) {}

    public function build()
    {
        return $this->subject($this->notification->subject)
            ->view('emails.saas-notification');
    }
}
