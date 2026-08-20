<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProfessionalSchedule extends Model
{
    protected $fillable = ['company_id', 'professional_id', 'weekday', 'start_time', 'end_time', 'is_working'];
    protected function casts(): array { return ['weekday' => 'integer', 'is_working' => 'boolean']; }
    public function professional(): BelongsTo { return $this->belongsTo(Professional::class); }
}
