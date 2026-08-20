<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AutomationSetting extends Model
{
    protected $fillable = [
        'company_id', 'enabled', 'confirmation_enabled', 'reminder_24h_enabled', 'reminder_2h_enabled',
        'recovery_enabled', 'birthday_enabled', 'waitlist_enabled', 'client_cancel_min_hours', 'delivery_mode',
        'webhook_url', 'webhook_token', 'confirmation_template', 'reminder_template', 'recovery_template',
        'birthday_template', 'waitlist_template',
    ];

    protected $hidden = ['webhook_token'];

    protected function casts(): array
    {
        return [
            'enabled' => 'boolean', 'confirmation_enabled' => 'boolean', 'reminder_24h_enabled' => 'boolean',
            'reminder_2h_enabled' => 'boolean', 'recovery_enabled' => 'boolean', 'birthday_enabled' => 'boolean',
            'waitlist_enabled' => 'boolean', 'webhook_token' => 'encrypted',
        ];
    }

    public function company(): BelongsTo { return $this->belongsTo(Company::class); }
}
