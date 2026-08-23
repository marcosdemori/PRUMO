<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\AppointmentReview;
use App\Models\Client;
use App\Models\ClientAppAccount;
use App\Models\ClientAppToken;
use App\Models\Company;
use App\Services\BusinessInsightService;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BusinessIntelligenceAndReviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_business_intelligence_reuses_operational_data(): void
    {
        $this->seed(DemoSeeder::class);
        $company = Company::where('slug', 'barbearia-modelo')->firstOrFail();

        $insights = app(BusinessInsightService::class)->dashboard($company->id);

        $this->assertArrayHasKey('occupancy', $insights);
        $this->assertArrayHasKey('projection', $insights);
        $this->assertArrayHasKey('ticket_average', $insights);
        $this->assertArrayHasKey('retention_90d', $insights);
        $this->assertArrayHasKey('revenue_series', $insights);
        $this->assertCount(14, $insights['revenue_series']);
        $this->assertGreaterThanOrEqual(0, $insights['occupancy']);
    }

    public function test_client_can_review_only_own_completed_appointment(): void
    {
        $this->seed(DemoSeeder::class);
        $company = Company::where('slug', 'barbearia-modelo')->firstOrFail();
        $appointment = Appointment::where('company_id', $company->id)->where('status', 'completed')->firstOrFail();
        $plain = str_repeat('r', 80);
        $account = ClientAppAccount::create([
            'company_id' => $company->id,
            'client_id' => $appointment->client_id,
            'email' => 'review@example.test',
            'password' => 'SenhaMobile123',
            'active' => true,
            'email_verified_at' => now(),
        ]);
        ClientAppToken::create(['client_app_account_id' => $account->id, 'token_hash' => hash('sha256', $plain), 'expires_at' => now()->addDay()]);

        $this->withToken($plain)->postJson('/api/v1/mobile/appointments/'.$appointment->id.'/review', [
            'rating' => 5,
            'comment' => 'Atendimento excelente.',
        ])->assertOk()->assertJsonPath('review.rating', 5);

        $this->assertDatabaseHas('appointment_reviews', [
            'appointment_id' => $appointment->id,
            'client_id' => $appointment->client_id,
            'professional_id' => $appointment->professional_id,
            'rating' => 5,
        ]);

        $foreign = Appointment::where('company_id', $company->id)
            ->where('status', 'completed')->where('client_id', '!=', $appointment->client_id)->firstOrFail();
        $this->withToken($plain)->postJson('/api/v1/mobile/appointments/'.$foreign->id.'/review', ['rating' => 1])->assertNotFound();
        $this->assertSame(1, AppointmentReview::where('appointment_id', $appointment->id)->count());
    }
}
