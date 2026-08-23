<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    protected $fillable = ['company_id', 'branch_id', 'appointment_id', 'client_id', 'professional_id', 'status', 'subtotal', 'discount_amount', 'total', 'opened_at', 'closed_at', 'closed_by_user_id', 'notes'];

    protected function casts(): array
    {
        return ['subtotal' => 'decimal:2', 'discount_amount' => 'decimal:2', 'total' => 'decimal:2', 'opened_at' => 'datetime', 'closed_at' => 'datetime'];
    }

    public function appointment(): BelongsTo { return $this->belongsTo(Appointment::class); }
    public function client(): BelongsTo { return $this->belongsTo(Client::class); }
    public function professional(): BelongsTo { return $this->belongsTo(Professional::class); }
    public function branch(): BelongsTo { return $this->belongsTo(Branch::class); }
    public function items(): HasMany { return $this->hasMany(OrderItem::class); }
    public function payments(): HasMany { return $this->hasMany(Payment::class); }
    public function commissions(): HasMany { return $this->hasMany(Commission::class); }
    public function adjustments(): HasMany { return $this->hasMany(OrderAdjustment::class); }
    public function benefitUsages(): HasMany { return $this->hasMany(BenefitUsage::class); }
    public function merchantPaymentRequests(): HasMany { return $this->hasMany(MerchantPaymentRequest::class); }
}
