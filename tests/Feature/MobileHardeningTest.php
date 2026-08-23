<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\ClientAppAccount;
use App\Models\ClientAppToken;
use App\Models\Company;
use App\Models\CompanySubscription;
use App\Models\MobileAccessCode;
use App\Models\MobileDevice;
use App\Models\Service;
use App\Models\User;
use App\Services\MobilePushService;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class MobileHardeningTest extends TestCase
{
    use RefreshDatabase;

    public function test_suspended_subscription_blocks_an_existing_client_session(): void
    {
        $this->seed(DemoSeeder::class);
        [$plain, $account] = $this->clientSession();
        CompanySubscription::where('company_id', $account->company_id)->update(['status' => 'suspended', 'suspended_at' => now()]);

        $this->withToken($plain)->getJson('/api/v1/mobile/bootstrap')
            ->assertForbidden()
            ->assertJsonPath('code', 'subscription_blocked');

        $this->assertDatabaseHas('client_app_tokens', ['client_app_account_id' => $account->id]);
    }

    public function test_suspended_subscription_blocks_staff_login(): void
    {
        $this->seed(DemoSeeder::class);
        $user = User::where('email', 'admin@prumo.local')->firstOrFail();
        CompanySubscription::where('company_id', $user->company_id)->update(['status' => 'suspended', 'suspended_at' => now()]);

        $this->postJson('/api/v1/mobile/staff/auth/login', ['email' => $user->email, 'password' => 'Prumo@123'])
            ->assertForbidden()
            ->assertJsonPath('code', 'subscription_blocked');
    }

    public function test_disabled_online_booking_blocks_mobile_slot_search(): void
    {
        $this->seed(DemoSeeder::class);
        [$plain, $account] = $this->clientSession();
        $account->company->profile()->update(['booking_enabled' => false]);
        $service = Service::where('company_id', $account->company_id)->where('active', true)->firstOrFail();

        $this->withToken($plain)->getJson('/api/v1/mobile/slots/any?service_id='.$service->id.'&date='.now()->addDay()->toDateString())
            ->assertForbidden();
    }

    public function test_client_logout_revokes_session_and_deactivates_its_push_token(): void
    {
        $this->seed(DemoSeeder::class);
        [$plain, $account] = $this->clientSession();
        $pushToken = 'ExponentPushToken[logout-client]';
        MobileDevice::create([
            'company_id' => $account->company_id,
            'client_app_account_id' => $account->id,
            'push_token' => $pushToken,
            'platform' => 'android',
            'active' => true,
            'last_seen_at' => now(),
        ]);

        $this->withToken($plain)->postJson('/api/v1/mobile/auth/logout', ['push_token' => $pushToken])->assertOk();

        $this->assertDatabaseMissing('client_app_tokens', ['client_app_account_id' => $account->id, 'token_hash' => hash('sha256', $plain)]);
        $this->assertDatabaseHas('mobile_devices', ['push_token' => $pushToken, 'active' => 0]);
    }

    public function test_expired_expo_push_token_is_disabled_after_gateway_rejection(): void
    {
        $this->seed(DemoSeeder::class);
        [, $account] = $this->clientSession();
        $pushToken = 'ExponentPushToken[expired-device]';
        MobileDevice::create([
            'company_id' => $account->company_id,
            'client_app_account_id' => $account->id,
            'push_token' => $pushToken,
            'platform' => 'android',
            'active' => true,
            'last_seen_at' => now(),
        ]);
        Http::fake([
            'https://exp.host/--/api/v2/push/send' => Http::response([
                'data' => [['status' => 'error', 'message' => 'Device not registered', 'details' => ['error' => 'DeviceNotRegistered']]],
            ], 200),
        ]);

        app(MobilePushService::class)->toClient($account->id, 'Teste', 'Mensagem');

        $this->assertDatabaseHas('mobile_devices', ['push_token' => $pushToken, 'active' => 0]);
    }

    public function test_platform_admin_is_not_eligible_for_staff_mobile_password_reset(): void
    {
        Mail::fake();
        $this->seed(DemoSeeder::class);
        $platform = User::where('email', 'plataforma@prumo.local')->firstOrFail();

        $this->postJson('/api/v1/mobile/staff/auth/password/request', ['email' => $platform->email])->assertOk();

        $this->assertDatabaseMissing('mobile_access_codes', ['subject_type' => 'staff', 'subject_id' => $platform->id]);
        Mail::assertNothingSent();
    }

    private function clientSession(): array
    {
        $company = Company::where('slug', 'barbearia-modelo')->firstOrFail();
        $client = Client::where('company_id', $company->id)->firstOrFail();
        $account = ClientAppAccount::create([
            'company_id' => $company->id,
            'client_id' => $client->id,
            'email' => 'hardening@example.test',
            'password' => 'SenhaMobile123',
            'active' => true,
            'email_verified_at' => now(),
        ]);
        $plain = str_repeat('h', 80);
        ClientAppToken::create([
            'client_app_account_id' => $account->id,
            'token_hash' => hash('sha256', $plain),
            'expires_at' => now()->addDay(),
        ]);

        return [$plain, $account->fresh(['company.profile', 'client'])];
    }
}
