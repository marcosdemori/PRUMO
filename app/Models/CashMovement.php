<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CashMovement extends Model
{
    protected $fillable = ['company_id','branch_id','cash_register_id','direction','type','amount','description','payment_id','financial_entry_id','commission_payment_id','created_by_user_id'];
    protected function casts(): array { return ['amount'=>'decimal:2']; }
    public function cashRegister(): BelongsTo { return $this->belongsTo(CashRegister::class); }
    public function payment(): BelongsTo { return $this->belongsTo(Payment::class); }
    public function financialEntry(): BelongsTo { return $this->belongsTo(FinancialEntry::class); }
    public function commissionPayment(): BelongsTo { return $this->belongsTo(CommissionPayment::class); }
}
