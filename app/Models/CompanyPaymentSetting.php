<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CompanyPaymentSetting extends Model
{
    protected $fillable = ['company_id', 'mercadopago_pix_enabled', 'mercadopago_access_token'];
    protected $hidden = ['mercadopago_access_token'];
    protected function casts(): array { return ['mercadopago_pix_enabled' => 'boolean', 'mercadopago_access_token' => 'encrypted']; }
    public function company(): BelongsTo { return $this->belongsTo(Company::class); }
}
