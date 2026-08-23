<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\CompanySubscription;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class GoogleAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config()->set('prumo.google_login_enabled', true);
        config()->set('prumo.google_self_registration', true);
        config()->set('services.google.client_id', 'test-client');
        config()->set('services.google.client_secret', 'test-secret');
        config()->set('services.google.redirect', '/auth/google/callback');
        config()->set('services.google.authorize_url', 'https://accounts.google.com/o/oauth2/v2/auth');
        config()->set('services.google.token_url', 'https://oauth2.googleapis.com/token');
        config()->set('services.google.userinfo_url', 'https://openidconnect.googleapis.com/v1/userinfo');
    }

    public function test_existing_user_can_link_and_login_with_google(): void
    {
        $this->seed(DemoSeeder::class);
        $user = User::where('email', 'admin@prumo.local')->firstOrFail();
        $this->fakeGoogleProfile('google-existing-1', 'admin@prumo.local', 'Administrador');

        $this->withSession(['google_oauth' => ['state' => 'state-1', 'started_at' => now()->timestamp]])
            ->get(route('google.callback', ['code' => 'code-1', 'state' => 'state-1']))
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user->fresh());
        $this->assertSame('google-existing-1', $user->fresh()->google_id);
        $this->assertNotNull($user->fresh()->email_verified_at);
    }

    public function test_new_google_user_completes_barbershop_registration(): void
    {
        $this->seed(DemoSeeder::class);
        $this->fakeGoogleProfile('google-new-1', 'joao@example.test', 'João Silva');

        $this->withSession(['google_oauth' => ['state' => 'state-2', 'started_at' => now()->timestamp]])
            ->get(route('google.callback', ['code' => 'code-2', 'state' => 'state-2']))
            ->assertRedirect(route('google.register'));

        $this->get(route('google.register'))->assertOk()->assertSee('Crie sua conta PRUMO');
        $this->post(route('google.register.store'), [
            'name' => 'João Silva', 'company_name' => 'Barbearia do João', 'terms' => '1',
        ])->assertRedirect(route('onboarding.index'));

        $user = User::where('email', 'joao@example.test')->firstOrFail();
        $company = Company::findOrFail($user->company_id);
        $subscription = CompanySubscription::where('company_id', $company->id)->firstOrFail();
        $this->assertSame('owner', $user->role);
        $this->assertSame('google-new-1', $user->google_id);
        $this->assertSame('Barbearia do João', $company->name);
        $this->assertSame('trial', $subscription->status);
        $this->assertNotEmpty($user->password);
        $this->assertAuthenticatedAs($user);
    }

    public function test_google_callback_rejects_invalid_state(): void
    {
        $this->seed(DemoSeeder::class);
        $this->fakeGoogleProfile('google-state', 'state@example.test', 'Estado');

        $this->withSession(['google_oauth' => ['state' => 'expected', 'started_at' => now()->timestamp]])
            ->get(route('google.callback', ['code' => 'code', 'state' => 'different']))
            ->assertRedirect(route('login'));

        $this->assertGuest();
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
