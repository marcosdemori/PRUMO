<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderItem extends Model
{
    protected $fillable = ['company_id', 'order_id', 'item_type', 'service_id', 'product_id', 'description', 'quantity', 'unit_price', 'total_price'];

    protected function casts(): array
    {
        return ['quantity' => 'decimal:3', 'unit_price' => 'decimal:2', 'total_price' => 'decimal:2'];
    }

    public function order(): BelongsTo { return $this->belongsTo(Order::class); }
    public function service(): BelongsTo { return $this->belongsTo(Service::class); }
    public function product(): BelongsTo { return $this->belongsTo(Product::class); }
}
