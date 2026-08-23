<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ClientAppAccount extends Model
{
    protected $fillable = ['company_id', 'client_id', 'email', 'password', 'active', 'email_verified_at', 'last_login_at', 'last_login_ip', 'google_id', 'google_avatar_url', 'google_linked_at'];
    protected $hidden = ['password'];
    protected function casts(): array { return ['password'=>'hashed','active'=>'boolean','email_verified_at'=>'datetime','last_login_at'=>'datetime','google_linked_at'=>'datetime']; }
    public function company(): BelongsTo { return $this->belongsTo(Company::class); }
    public function client(): BelongsTo { return $this->belongsTo(Client::class); }
    public function tokens(): HasMany { return $this->hasMany(ClientAppToken::class); }
}
