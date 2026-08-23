<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Client extends Model
{
    protected $fillable = ['company_id', 'name', 'phone', 'email', 'birth_date', 'notes', 'marketing_opt_in', 'marketing_opt_in_at', 'marketing_opt_out_at', 'active'];
    protected function casts(): array { return ['birth_date' => 'date', 'marketing_opt_in' => 'boolean', 'marketing_opt_in_at' => 'datetime', 'marketing_opt_out_at' => 'datetime', 'active' => 'boolean']; }

    public function preference(): HasOne { return $this->hasOne(ClientPreference::class); }
    public function photos(): HasMany { return $this->hasMany(ClientPhoto::class)->latest(); }
    public function crmNotes(): HasMany { return $this->hasMany(ClientNote::class)->latest(); }
    public function contactLogs(): HasMany { return $this->hasMany(ClientContactLog::class)->latest('contacted_at'); }
    public function appointments(): HasMany { return $this->hasMany(Appointment::class)->latest('scheduled_at'); }
    public function orders(): HasMany { return $this->hasMany(Order::class)->latest('closed_at'); }
    public function packages(): HasMany { return $this->hasMany(ClientPackage::class)->latest(); }
    public function memberships(): HasMany { return $this->hasMany(ClientMembership::class)->latest(); }
    public function loyaltyAccount(): HasOne { return $this->hasOne(LoyaltyAccount::class); }
    public function waitlistEntries(): HasMany { return $this->hasMany(WaitlistEntry::class)->latest(); }
    public function messages(): HasMany { return $this->hasMany(MessageOutbox::class)->latest(); }
    public function appAccount(): HasOne { return $this->hasOne(ClientAppAccount::class); }
}
