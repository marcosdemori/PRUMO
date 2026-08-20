<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockMovement extends Model
{
    protected $fillable = ['company_id', 'branch_id', 'product_id', 'order_id', 'type', 'quantity', 'balance_after', 'reason', 'created_by_user_id'];
    protected function casts(): array { return ['quantity' => 'decimal:3', 'balance_after' => 'decimal:3']; }
    public function product(): BelongsTo { return $this->belongsTo(Product::class); }
    public function order(): BelongsTo { return $this->belongsTo(Order::class); }
}
