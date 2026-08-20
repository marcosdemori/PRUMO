<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WaitlistEntry extends Model
{
    protected $fillable = [
        'company_id', 'branch_id', 'client_id', 'service_id', 'professional_id', 'desired_from', 'desired_until',
        'day_period', 'status', 'priority', 'notes', 'last_contacted_at', 'appointment_id',
    ];
    protected function casts(): array
    {
        return ['desired_from' => 'date', 'desired_until' => 'date', 'last_contacted_at' => 'datetime'];
    }
    public function client(): BelongsTo { return $this->belongsTo(Client::class); }
    public function service(): BelongsTo { return $this->belongsTo(Service::class); }
    public function professional(): BelongsTo { return $this->belongsTo(Professional::class); }
    public function appointment(): BelongsTo { return $this->belongsTo(Appointment::class); }
}
