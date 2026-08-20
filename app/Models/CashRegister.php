<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CashRegister extends Model
{
    protected $fillable = ['company_id', 'branch_id', 'opened_by_user_id', 'closed_by_user_id', 'status', 'opening_balance', 'expected_cash_balance', 'counted_cash_balance', 'difference_amount', 'opened_at', 'closed_at', 'notes'];
    protected function casts(): array { return ['opening_balance'=>'decimal:2','expected_cash_balance'=>'decimal:2','counted_cash_balance'=>'decimal:2','difference_amount'=>'decimal:2','opened_at'=>'datetime','closed_at'=>'datetime']; }
    public function branch(): BelongsTo { return $this->belongsTo(Branch::class); }
    public function openedBy(): BelongsTo { return $this->belongsTo(User::class, 'opened_by_user_id'); }
    public function closedBy(): BelongsTo { return $this->belongsTo(User::class, 'closed_by_user_id'); }
    public function movements(): HasMany { return $this->hasMany(CashMovement::class); }
    public function payments(): HasMany { return $this->hasMany(Payment::class); }
}
