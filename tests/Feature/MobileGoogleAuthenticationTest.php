<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\User;
use App\Services\ClientAppAuthService;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MobileGoogleAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config()->set('prumo.google_login_enabled', true);
        config()->set('prumo.mobile_google_deep_link', 'prumo://google');
        config()->set('services.google.client_id', 'test-client');
        config()->set('services.google.client_secret', 'test-secret');
        config()->set('services.google.mobile_redirect', '/mobile/google/callback');
        config()->set('services.google.authorize_url', 'https://accounts.google.com/o/oauth2/v2/auth');
        config()->set('services.google.token_url', 'https://oauth2.googleapis.com/token');
        config()->set('services.google.userinfo_url', 'https://openidconnect.googleapis.com/v1/userinfo');
    }

    public function test_client_google_callback_uses_single_use_code(): void
    {
        $this->seed(DemoSeeder::class);
        $company = Company::where('slug', 'barbearia-modelo')->firstOrFail();
        $this->fakeGoogleProfile('google-client-1', 'cliente.google@example.test', 'Cliente Google');

        $response = $this->withSession(['google_oauth' => [
            'state' => 'mobile-client-state',
            'started_at' => now()->timestamp,
            'context' => ['mode' => 'client', 'company_slug' => $company->slug],
        ]])->get(route('mobile.google.callback', ['code' => 'mobile-code', 'state' => 'mobile-client-state']));

        $params = $this->deepLinkParams((string) $response->headers->get('Location'));
        $this->assertSame('client', $params['mode'] ?? null);
        $this->assertNotEmpty($params['code'] ?? null);

        $this->postJson('/api/v1/mobile/auth/google/exchange', [
            'code' => $params['code'],
            'device_name' => 'android',
        ])->assertOk()->assertJsonPath('kind', 'client')->assertJsonPath('profile_required', true);

        $this->postJson('/api/v1/mobile/auth/google/exchange', [
            'code' => $params['code'],
            'device_name' => 'android',
        ])->assertStatus(422);

        $this->assertDatabaseHas('client_app_accounts', [
            'company_id' => $company->id,
            'email' => 'cliente.google@example.test',
            'google_id' => 'google-client-1',
        ]);
    }

    public function test_staff_google_callback_links_existing_authorized_user(): void
    {
        $this->seed(DemoSeeder::class);
        $user = User::where('email', 'admin@prumo.local')->firstOrFail();
        $this->fakeGoogleProfile('google-staff-1', $user->email, 'Administrador PRUMO');

        $response = $this->withSession(['google_oauth' => [
            'state' => 'mobile-staff-state',
            'started_at' => now()->timestamp,
            'context' => ['mode' => 'staff'],
        ]])->get(route('mobile.google.callback', ['code' => 'mobile-code', 'state' => 'mobile-staff-state']));

        $params = $this->deepLinkParams((string) $response->headers->get('Location'));
        $this->assertSame('staff', $params['mode'] ?? null);

        $this->postJson('/api/v1/mobile/staff/auth/google/exchange', [
            'code' => $params['code'],
            'device_name' => 'android',
        ])->assertOk()->assertJsonPath('kind', 'staff')->assertJsonPath('user.email', $user->email);

        $this->assertSame('google-staff-1', $user->fresh()->google_id);
    }

    public function test_public_booking_google_error_returns_to_company(): void
    {
        $this->seed(DemoSeeder::class);
        $company = Company::where('slug', 'barbearia-modelo')->firstOrFail();
        config()->set('services.google.booking_redirect', '/agendar/google/callback');

        $this->withSession(['google_oauth' => [
            'state' => 'expected-state',
            'started_at' => now()->timestamp,
            'context' => ['company_slug' => $company->slug],
        ]])->get(route('booking.google.callback', ['code' => 'ignored', 'state' => 'wrong-state']))
            ->assertRedirect(route('booking.show', ['company' => $company->slug]))
            ->assertSessionHasErrors('google');
    }

    public function test_mobile_status_reports_google_availability_from_server(): void
    {
        $this->getJson('/api/v1/mobile/status')
            ->assertOk()
            ->assertJsonPath('api_revision', 2)
            ->assertJsonPath('features.google_login.enabled', true);

        config()->set('services.google.client_secret', null);

        $this->getJson('/api/v1/mobile/status')
            ->assertOk()
            ->assertJsonPath('features.google_login.enabled', false);
    }

    public function test_mobile_google_disabled_returns_to_app_instead_of_404_page(): void
    {
        config()->set('prumo.google_login_enabled', false);

        $response = $this->get(route('mobile.google.redirect', ['mode' => 'staff']));
        $params = $this->deepLinkParams((string) $response->headers->get('Location'));

        $this->assertNotEmpty($params['error'] ?? null);
        $this->assertStringContainsString('temporariamente indisponível', (string) ($params['error'] ?? ''));
    }

    public function test_same_google_client_can_belong_to_different_companies(): void
    {
        $this->seed(DemoSeeder::class);
        $first = Company::where('slug', 'barbearia-modelo')->firstOrFail();
        $second = Company::create(['name' => 'Segunda Barbearia', 'slug' => 'segunda-barbearia', 'active' => true]);
        $profile = ['id' => 'google-shared-1', 'email' => 'compartilhado@example.test', 'name' => 'Cliente Compartilhado', 'avatar' => null];
        $auth = app(ClientAppAuthService::class);

        $firstAccount = $auth->loginOrRegisterWithGoogle($first, $profile, '127.0.0.1');
        $secondAccount = $auth->loginOrRegisterWithGoogle($second, $profile, '127.0.0.1');

        $this->assertNotSame($firstAccount->id, $secondAccount->id);
        $this->assertSame($firstAccount->google_id, $secondAccount->google_id);
        $this->assertDatabaseCount('client_app_accounts', 2);
    }

    public function test_existing_google_client_can_login_when_new_online_bookings_are_disabled(): void
    {
        $this->seed(DemoSeeder::class);
        $company = Company::where('slug', 'barbearia-modelo')->firstOrFail();
        $profile = ['id' => 'google-existing-disabled-booking', 'email' => 'existing.google@example.test', 'name' => 'Cliente Existente', 'avatar' => null];
        app(ClientAppAuthService::class)->loginOrRegisterWithGoogle($company, $profile, '127.0.0.1');
        $company->profile()->update(['booking_enabled' => false]);
        $this->fakeGoogleProfile($profile['id'], $profile['email'], $profile['name']);

        $this->get(route('mobile.google.redirect', ['mode' => 'client', 'company_slug' => $company->slug]))
            ->assertRedirectContains('accounts.google.com');

        $response = $this->withSession(['google_oauth' => [
            'state' => 'existing-disabled-state',
            'started_at' => now()->timestamp,
            'context' => ['mode' => 'client', 'company_slug' => $company->slug],
        ]])->get(route('mobile.google.callback', ['code' => 'mobile-code', 'state' => 'existing-disabled-state']));

        $params = $this->deepLinkParams((string) $response->headers->get('Location'));
        $this->assertSame('client', $params['mode'] ?? null);
        $this->assertNotEmpty($params['code'] ?? null);
        $this->assertArrayNotHasKey('error', $params);
    }

    public function test_new_google_client_is_not_registered_when_online_bookings_are_disabled(): void
    {
        $this->seed(DemoSeeder::class);
        $company = Company::where('slug', 'barbearia-modelo')->firstOrFail();
        $company->profile()->update(['booking_enabled' => false]);
        $this->fakeGoogleProfile('google-new-disabled-booking', 'new.disabled@example.test', 'Novo Cliente');

        $response = $this->withSession(['google_oauth' => [
            'state' => 'new-disabled-state',
            'started_at' => now()->timestamp,
            'context' => ['mode' => 'client', 'company_slug' => $company->slug],
        ]])->get(route('mobile.google.callback', ['code' => 'mobile-code', 'state' => 'new-disabled-state']));

        $params = $this->deepLinkParams((string) $response->headers->get('Location'));
        $this->assertNotEmpty($params['error'] ?? null);
        $this->assertDatabaseMissing('client_app_accounts', ['company_id' => $company->id, 'email' => 'new.disabled@example.test']);
    }

    private function deepLinkParams(string $location): array
    {
        $this->assertStringStartsWith('prumo://google?', $location);
        parse_str((string) parse_url($location, PHP_URL_QUERY), $params);
        return $params;
    }

    private function fakeGoogleProfile(string $id, string $email, string $name): void
    {
        Http::fake([
            'https://oauth2.googleapis.com/token' => Http::response(['access_token' => 'access-token', 'token_type' => 'Bearer'], 200),
            'https://openidconnect.googleapis.com/v1/userinfo' => Http::response([
                'sub' => $id,
                'email' => $email,
                'email_verified' => true,
                'name' => $name,
                'picture' => 'https://example.test/avatar.png',
            ], 200),
        ]);
    }
}
