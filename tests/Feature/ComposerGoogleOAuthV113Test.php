<?php

namespace Tests\Feature;

use Tests\TestCase;

class ComposerGoogleOAuthV113Test extends TestCase
{
    public function test_google_oauth_does_not_require_socialite_package(): void
    {
        $composer = json_decode((string) file_get_contents(base_path('composer.json')), true, 512, JSON_THROW_ON_ERROR);
        $controller = (string) file_get_contents(app_path('Http/Controllers/GoogleAuthController.php'));
        $service = (string) file_get_contents(app_path('Services/GoogleOAuthService.php'));
        $bat = (string) file_get_contents(base_path('PRUMO.bat'));

        $this->assertArrayNotHasKey('laravel/socialite', $composer['require'] ?? []);
        $this->assertStringNotContainsString('Laravel\\Socialite', $controller);
        $this->assertStringContainsString('oauth2.googleapis.com/token', (string) file_get_contents(config_path('services.php')));
        $this->assertStringContainsString('openidconnect.googleapis.com/v1/userinfo', (string) file_get_contents(config_path('services.php')));
        $this->assertStringContainsString('hash_equals', $service);
        $this->assertStringContainsString('composer validate --no-check-publish', $bat);
        $this->assertStringNotContainsString('vendor\\laravel\\socialite', $bat);
    }
}
