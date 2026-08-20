<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ScheduleBlock extends Model
{
    protected $fillable = ['company_id', 'professional_id', 'starts_at', 'ends_at', 'reason'];
    protected function casts(): array { return ['starts_at' => 'datetime', 'ends_at' => 'datetime']; }
    public function professional(): BelongsTo { return $this->belongsTo(Professional::class); }
}
