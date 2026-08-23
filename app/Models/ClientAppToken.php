<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClientAppToken extends Model
{
    protected $fillable = ['client_app_account_id', 'name', 'token_hash', 'last_used_at', 'expires_at'];
    protected $hidden = ['token_hash'];
    protected function casts(): array { return ['last_used_at'=>'datetime','expires_at'=>'datetime']; }
    public function account(): BelongsTo { return $this->belongsTo(ClientAppAccount::class, 'client_app_account_id'); }
}
