<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Commission extends Model
{
    protected $fillable = ['company_id', 'order_id', 'order_item_id', 'professional_id', 'calculation_type', 'calculation_value', 'base_amount', 'amount', 'status', 'commission_payment_id', 'generated_at', 'paid_at'];
    protected function casts(): array { return ['calculation_value' => 'decimal:2', 'base_amount' => 'decimal:2', 'amount' => 'decimal:2', 'generated_at' => 'datetime', 'paid_at' => 'datetime']; }
    public function professional(): BelongsTo { return $this->belongsTo(Professional::class); }
    public function order(): BelongsTo { return $this->belongsTo(Order::class); }
    public function item(): BelongsTo { return $this->belongsTo(OrderItem::class, 'order_item_id'); }
    public function commissionPayment(): BelongsTo { return $this->belongsTo(CommissionPayment::class); }
}
