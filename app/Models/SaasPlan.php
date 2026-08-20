<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SaasPlan extends Model
{
    protected $fillable = ['name', 'slug', 'description', 'monthly_price', 'trial_days', 'max_branches', 'max_users', 'max_professionals', 'max_monthly_appointments', 'features', 'active', 'sort_order'];
    protected function casts(): array { return ['monthly_price' => 'decimal:2', 'features' => 'array', 'active' => 'boolean']; }
    public function subscriptions(): HasMany { return $this->hasMany(CompanySubscription::class); }
}
