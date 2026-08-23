<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AutomationSetting extends Model
{
    protected $fillable = [
        'company_id', 'enabled', 'confirmation_enabled', 'reminder_24h_enabled', 'reminder_2h_enabled',
        'recovery_enabled', 'birthday_enabled', 'waitlist_enabled', 'conversation_enabled', 'client_cancel_min_hours', 'delivery_mode',
        'connector_type', 'webhook_url', 'webhook_token', 'conversation_token', 'api_auth_type', 'api_auth_header', 'api_instance_id',
        'api_instance_field', 'api_send_path', 'api_status_path', 'api_phone_field', 'api_message_field',
        'api_reference_field', 'official_phone_number_id', 'official_api_version', 'official_template_language',
        'official_templates', 'confirmation_template', 'reminder_template', 'recovery_template',
        'birthday_template', 'waitlist_template',
    ];

    protected $hidden = ['webhook_token', 'conversation_token'];

    protected function casts(): array
    {
        return [
            'enabled' => 'boolean', 'confirmation_enabled' => 'boolean', 'reminder_24h_enabled' => 'boolean',
            'reminder_2h_enabled' => 'boolean', 'recovery_enabled' => 'boolean', 'birthday_enabled' => 'boolean',
            'waitlist_enabled' => 'boolean', 'conversation_enabled' => 'boolean', 'webhook_token' => 'encrypted', 'conversation_token' => 'encrypted', 'official_templates' => 'array',
        ];
    }

    public function company(): BelongsTo { return $this->belongsTo(Company::class); }
}
