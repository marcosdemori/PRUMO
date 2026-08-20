<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CommissionPayment extends Model
{
    protected $fillable = ['company_id','branch_id','professional_id','amount','payment_method','reference','paid_at','notes','paid_by_user_id'];
    protected function casts(): array { return ['amount'=>'decimal:2','paid_at'=>'datetime']; }
    public function professional(): BelongsTo { return $this->belongsTo(Professional::class); }
    public function items(): HasMany { return $this->hasMany(CommissionPaymentItem::class); }
}
