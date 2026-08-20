<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CompanySubscription extends Model
{
    protected $fillable = ['company_id', 'saas_plan_id', 'status', 'started_at', 'trial_ends_at', 'current_period_start', 'current_period_end', 'grace_until', 'suspended_at', 'cancelled_at', 'manual_notes', 'updated_by_platform_admin_id'];
    protected function casts(): array { return ['started_at'=>'datetime','trial_ends_at'=>'datetime','current_period_start'=>'datetime','current_period_end'=>'datetime','grace_until'=>'datetime','suspended_at'=>'datetime','cancelled_at'=>'datetime']; }
    public function company(): BelongsTo { return $this->belongsTo(Company::class); }
    public function plan(): BelongsTo { return $this->belongsTo(SaasPlan::class, 'saas_plan_id'); }
    public function updatedBy(): BelongsTo { return $this->belongsTo(PlatformAdmin::class, 'updated_by_platform_admin_id'); }
}
