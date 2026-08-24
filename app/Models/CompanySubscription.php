<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CompanySubscription extends Model
{
    protected $fillable = [
        'company_id', 'saas_plan_id', 'status', 'billing_mode', 'billing_gateway',
        'gateway_subscription_id', 'gateway_subscription_status', 'next_billing_at', 'last_billing_sync_at',
        'started_at', 'trial_ends_at', 'current_period_start', 'current_period_end', 'grace_until',
        'suspended_at', 'cancelled_at', 'manual_notes', 'updated_by_platform_admin_id',
    ];

    protected function casts(): array
    {
        return [
            'started_at'=>'datetime', 'trial_ends_at'=>'datetime', 'current_period_start'=>'datetime',
            'current_period_end'=>'datetime', 'grace_until'=>'datetime', 'suspended_at'=>'datetime',
            'cancelled_at'=>'datetime', 'next_billing_at'=>'datetime', 'last_billing_sync_at'=>'datetime',
        ];
    }

    public function scopeAllowsAccess(Builder $query): Builder
    {
        $now = now();

        return $query->where(function (Builder $query) use ($now) {
            $query->where(function (Builder $trial) use ($now) {
                $trial->where('status', 'trial')
                    ->where(fn (Builder $period) => $period->whereNull('trial_ends_at')->orWhere('trial_ends_at', '>=', $now));
            })->orWhere(function (Builder $active) use ($now) {
                $active->where('status', 'active')
                    ->where(function (Builder $period) use ($now) {
                        $period->whereNull('current_period_end')
                            ->orWhere('current_period_end', '>=', $now)
                            ->orWhere('grace_until', '>=', $now);
                    });
            })->orWhere(function (Builder $pastDue) use ($now) {
                $pastDue->where('status', 'past_due')->where('grace_until', '>=', $now);
            });
        });
    }

    public function company(): BelongsTo { return $this->belongsTo(Company::class); }
    public function plan(): BelongsTo { return $this->belongsTo(SaasPlan::class, 'saas_plan_id'); }
    public function updatedBy(): BelongsTo { return $this->belongsTo(PlatformAdmin::class, 'updated_by_platform_admin_id'); }

    public function hasRecurringBilling(): bool
    {
        return $this->billing_mode === 'recurring'
            && $this->billing_gateway === 'mercadopago'
            && filled($this->gateway_subscription_id)
            && in_array($this->gateway_subscription_status, ['authorized', 'pending'], true);
    }
}
