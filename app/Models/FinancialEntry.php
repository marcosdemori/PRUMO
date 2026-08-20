<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FinancialEntry extends Model
{
    protected $fillable = ['company_id','branch_id','type','category','description','amount','due_date','status','paid_at','payment_method','order_id','notes','created_by_user_id','paid_by_user_id'];
    protected function casts(): array { return ['amount'=>'decimal:2','due_date'=>'date','paid_at'=>'datetime']; }
    public function order(): BelongsTo { return $this->belongsTo(Order::class); }
}
