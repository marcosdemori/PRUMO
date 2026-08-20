<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MessageOutbox extends Model
{
    protected $table = 'message_outbox';
    protected $fillable = [
        'company_id', 'client_id', 'appointment_id', 'waitlist_entry_id', 'type', 'channel', 'delivery_mode',
        'status', 'recipient', 'message', 'scheduled_for', 'attempted_at', 'sent_at', 'attempts', 'dedupe_key',
        'context', 'provider_response', 'error_message',
    ];
    protected function casts(): array
    {
        return ['scheduled_for' => 'datetime', 'attempted_at' => 'datetime', 'sent_at' => 'datetime', 'context' => 'array'];
    }
    public function client(): BelongsTo { return $this->belongsTo(Client::class); }
    public function appointment(): BelongsTo { return $this->belongsTo(Appointment::class); }
    public function waitlistEntry(): BelongsTo { return $this->belongsTo(WaitlistEntry::class); }
}
