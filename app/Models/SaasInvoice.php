<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SaasInvoice extends Model
{
    protected $fillable = [
        'company_id', 'saas_plan_id', 'status', 'amount', 'period_start', 'period_end',
        'due_date', 'paid_at', 'gateway', 'external_id', 'metadata',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'period_start' => 'date',
        'period_end' => 'date',
        'due_date' => 'date',
        'paid_at' => 'datetime',
        'metadata' => 'array',
    ];

    public function company(): BelongsTo { return $this->belongsTo(Company::class); }
    public function plan(): BelongsTo { return $this->belongsTo(SaasPlan::class, 'saas_plan_id'); }
    public function checkouts(): HasMany { return $this->hasMany(SaasCheckout::class); }
}
