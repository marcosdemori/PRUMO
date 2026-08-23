<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Appointment extends Model
{
    protected $fillable = ['company_id', 'branch_id', 'client_id', 'professional_id', 'service_id', 'scheduled_at', 'end_at', 'status', 'price', 'notes', 'is_walk_in', 'booking_source', 'checked_in_at', 'service_started_at', 'service_completed_at'];

    protected function casts(): array
    {
        return [
            'scheduled_at' => 'datetime',
            'end_at' => 'datetime',
            'price' => 'decimal:2',
            'is_walk_in' => 'boolean',
            'checked_in_at' => 'datetime',
            'service_started_at' => 'datetime',
            'service_completed_at' => 'datetime',
        ];
    }

    public function client(): BelongsTo { return $this->belongsTo(Client::class); }
    public function professional(): BelongsTo { return $this->belongsTo(Professional::class); }
    public function service(): BelongsTo { return $this->belongsTo(Service::class); }
    public function branch(): BelongsTo { return $this->belongsTo(Branch::class); }
    public function order(): HasOne { return $this->hasOne(Order::class); }
    public function review(): HasOne { return $this->hasOne(AppointmentReview::class); }
    public function statusHistory() { return $this->hasMany(AppointmentStatusHistory::class)->latest(); }
    public function messages(): HasMany { return $this->hasMany(MessageOutbox::class)->latest(); }
}
