<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Professional extends Model
{
    protected $fillable = ['company_id', 'branch_id', 'user_id', 'name', 'phone', 'commission_type', 'commission_value', 'color', 'active'];
    protected function casts(): array { return ['commission_value' => 'decimal:2', 'active' => 'boolean']; }
    public function company(): BelongsTo { return $this->belongsTo(Company::class); }
    public function branch(): BelongsTo { return $this->belongsTo(Branch::class); }
    public function schedules(): HasMany { return $this->hasMany(ProfessionalSchedule::class); }
    public function blocks(): HasMany { return $this->hasMany(ScheduleBlock::class); }
    public function commissions(): HasMany { return $this->hasMany(Commission::class); }
    public function reviews(): HasMany { return $this->hasMany(AppointmentReview::class); }
}
