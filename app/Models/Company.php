<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Company extends Model
{
    protected $fillable = ['name', 'slug', 'active'];
    protected function casts(): array { return ['active' => 'boolean']; }
    public function branches(): HasMany { return $this->hasMany(Branch::class); }
    public function automationSetting(): HasOne { return $this->hasOne(AutomationSetting::class); }
    public function subscription(): HasOne { return $this->hasOne(CompanySubscription::class); }
    public function profile(): HasOne { return $this->hasOne(CompanyProfile::class); }
}
