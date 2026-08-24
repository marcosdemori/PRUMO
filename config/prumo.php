<?php

return [
    'google_login_enabled' => (bool) env('GOOGLE_LOGIN_ENABLED', false),
    'google_self_registration' => (bool) env('GOOGLE_SELF_REGISTRATION', false),
    'mobile_google_deep_link' => env('MOBILE_GOOGLE_DEEP_LINK', 'prumo://google'),
    'version' => env('PRUMO_VERSION', trim((string) @file_get_contents(base_path('VERSION'))) ?: '2.7.29'),
    'product' => 'PRUMO',
    'tagline' => 'Sua barbearia sob controle.',
    'production_url' => 'https://noprumo.megaonline.app.br',
    'mobile_token_days' => (int) env('MOBILE_TOKEN_DAYS', 90),
    'slow_request_ms' => (int) env('PRUMO_SLOW_REQUEST_MS', 1200),
    'saas_grace_days' => (int) env('PRUMO_SAAS_GRACE_DAYS', 10),
    'saas_invoice_lead_days' => (int) env('PRUMO_SAAS_INVOICE_LEAD_DAYS', 7),
    'saas_recurring_enabled' => filter_var(env('PRUMO_SAAS_RECURRING_ENABLED', true), FILTER_VALIDATE_BOOL),
];
