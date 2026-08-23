<?php

return [
    'google_login_enabled' => (bool) env('GOOGLE_LOGIN_ENABLED', false),
    'google_self_registration' => (bool) env('GOOGLE_SELF_REGISTRATION', false),
    'mobile_google_deep_link' => env('MOBILE_GOOGLE_DEEP_LINK', 'prumo://google'),
    'version' => env('PRUMO_VERSION', trim((string) @file_get_contents(base_path('VERSION'))) ?: '2.7.14'),
    'product' => 'PRUMO',
    'tagline' => 'Sua barbearia sob controle.',
    'production_url' => 'https://noprumo.megaonline.app.br',
    'mobile_token_days' => (int) env('MOBILE_TOKEN_DAYS', 90),
];
