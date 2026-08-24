<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SaasCheckout extends Model
{
    protected $fillable = [
        'company_id', 'saas_plan_id', 'saas_invoice_id', 'status', 'gateway',
        'external_id', 'amount', 'paid_at', 'metadata',
    ];

    protected $casts = ['metadata'=>'array','paid_at'=>'datetime','amount'=>'decimal:2'];

    public function company(): BelongsTo { return $this->belongsTo(Company::class); }
    public function plan(): BelongsTo { return $this->belongsTo(SaasPlan::class, 'saas_plan_id'); }
    public function invoice(): BelongsTo { return $this->belongsTo(SaasInvoice::class, 'saas_invoice_id'); }
}
