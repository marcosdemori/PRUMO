<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    protected $fillable = ['company_id', 'order_id', 'cash_register_id', 'method', 'amount', 'reference', 'paid_at', 'received_by_user_id'];
    protected function casts(): array { return ['amount' => 'decimal:2', 'paid_at' => 'datetime']; }
    public function order(): BelongsTo { return $this->belongsTo(Order::class); }
    public function cashRegister(): BelongsTo { return $this->belongsTo(CashRegister::class); }
}
