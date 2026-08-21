<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SaasEnterpriseOperation extends Model
{
    protected $fillable = [
        'company_id','type','status','amount','metadata',
    ];

    protected $casts = [
        'metadata' => 'array',
        'amount' => 'decimal:2',
    ];
}
