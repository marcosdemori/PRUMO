<?php

namespace App\Models;

use App\Notifications\ResetPasswordNotification;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasMany;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = ['company_id', 'branch_id', 'name', 'email', 'password', 'role', 'active', 'last_login_at', 'last_login_ip', 'google_id', 'google_avatar_url', 'google_linked_at', 'email_verified_at'];
    protected $hidden = ['password', 'remember_token'];
    protected function casts(): array { return ['email_verified_at' => 'datetime', 'password' => 'hashed', 'active' => 'boolean', 'last_login_at' => 'datetime', 'google_linked_at' => 'datetime']; }
    public function company(): BelongsTo { return $this->belongsTo(Company::class); }
    public function branch(): BelongsTo { return $this->belongsTo(Branch::class); }
    public function platformAdmin(): HasOne { return $this->hasOne(PlatformAdmin::class); }
    public function professional(): HasOne { return $this->hasOne(Professional::class); }
    public function appTokens(): HasMany { return $this->hasMany(UserAppToken::class); }
    public function isPlatformAdmin(): bool { return (bool) ($this->platformAdmin?->active); }
    public function sendPasswordResetNotification($token): void { $this->notify(new ResetPasswordNotification((string) $token)); }
}
