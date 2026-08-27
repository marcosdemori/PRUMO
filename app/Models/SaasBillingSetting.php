<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SaasBillingSetting extends Model
{
    protected $hidden = ['mercadopago_access_token', 'mercadopago_webhook_secret'];

    protected $fillable = [
        'mercadopago_enabled', 'recurring_enabled', 'mercadopago_access_token',
        'mercadopago_webhook_secret', 'webhook_tolerance_seconds', 'invoice_lead_days',
        'grace_days', 'last_connection_test_at', 'last_connection_test_status',
        'last_connection_test_message', 'last_monitor_run_at', 'last_monitor_status',
        'last_monitor_summary',
    ];

    protected function casts(): array
    {
        return [
            'mercadopago_enabled' => 'boolean',
            'recurring_enabled' => 'boolean',
            'mercadopago_access_token' => 'encrypted',
            'mercadopago_webhook_secret' => 'encrypted',
            'webhook_tolerance_seconds' => 'integer',
            'invoice_lead_days' => 'integer',
            'grace_days' => 'integer',
            'last_connection_test_at' => 'datetime',
            'last_monitor_run_at' => 'datetime',
            'last_monitor_summary' => 'array',
        ];
    }
}
