<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CommissionPaymentItem extends Model
{
    protected $fillable = ['commission_payment_id','commission_id','amount'];
    protected function casts(): array { return ['amount'=>'decimal:2']; }
    public function payment(): BelongsTo { return $this->belongsTo(CommissionPayment::class, 'commission_payment_id'); }
    public function commission(): BelongsTo { return $this->belongsTo(Commission::class); }
}
