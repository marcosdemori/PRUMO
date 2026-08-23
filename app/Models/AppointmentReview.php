<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AppointmentReview extends Model
{
    protected $fillable = ['company_id', 'appointment_id', 'client_id', 'professional_id', 'service_id', 'rating', 'comment'];
    protected function casts(): array { return ['rating' => 'integer']; }
    public function appointment(): BelongsTo { return $this->belongsTo(Appointment::class); }
    public function client(): BelongsTo { return $this->belongsTo(Client::class); }
    public function professional(): BelongsTo { return $this->belongsTo(Professional::class); }
    public function service(): BelongsTo { return $this->belongsTo(Service::class); }
}
