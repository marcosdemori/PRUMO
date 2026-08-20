<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    protected $fillable = ['company_id', 'branch_id', 'name', 'sku', 'sale_price', 'cost_price', 'stock_quantity', 'minimum_stock', 'active'];

    protected function casts(): array
    {
        return [
            'sale_price' => 'decimal:2',
            'cost_price' => 'decimal:2',
            'stock_quantity' => 'decimal:3',
            'minimum_stock' => 'decimal:3',
            'active' => 'boolean',
        ];
    }

    public function branch(): BelongsTo { return $this->belongsTo(Branch::class); }
    public function movements(): HasMany { return $this->hasMany(StockMovement::class); }
}
