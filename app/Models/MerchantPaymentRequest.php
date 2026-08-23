<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MerchantPaymentRequest extends Model
{
    protected $fillable = [
        'company_id','order_id','provider','provider_payment_id','idempotency_key','external_reference','amount','status','provider_status',
        'qr_code','qr_code_base64','ticket_url','expires_at','last_checked_at',
    ];
    protected function casts(): array { return ['amount'=>'decimal:2','expires_at'=>'datetime','last_checked_at'=>'datetime']; }
    public function company(): BelongsTo { return $this->belongsTo(Company::class); }
    public function order(): BelongsTo { return $this->belongsTo(Order::class); }
}
