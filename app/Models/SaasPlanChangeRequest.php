<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SaasPlanChangeRequest extends Model
{
    protected $fillable = [
        'company_id', 'current_plan_id', 'requested_plan_id', 'requested_by_user_id',
        'status', 'message', 'reviewed_by_platform_admin_id', 'reviewed_at',
    ];

    protected function casts(): array
    {
        return ['reviewed_at' => 'datetime'];
    }

    public function company(): BelongsTo { return $this->belongsTo(Company::class); }
    public function currentPlan(): BelongsTo { return $this->belongsTo(SaasPlan::class, 'current_plan_id'); }
    public function requestedPlan(): BelongsTo { return $this->belongsTo(SaasPlan::class, 'requested_plan_id'); }
    public function requestedBy(): BelongsTo { return $this->belongsTo(User::class, 'requested_by_user_id'); }
    public function reviewedBy(): BelongsTo { return $this->belongsTo(PlatformAdmin::class, 'reviewed_by_platform_admin_id'); }
}
