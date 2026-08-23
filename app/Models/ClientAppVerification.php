<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClientAppVerification extends Model
{
    protected $fillable = ['client_app_account_id', 'code_hash', 'attempts', 'expires_at'];
    protected $hidden = ['code_hash'];
    protected function casts(): array { return ['expires_at'=>'datetime']; }
    public function account(): BelongsTo { return $this->belongsTo(ClientAppAccount::class, 'client_app_account_id'); }
}
