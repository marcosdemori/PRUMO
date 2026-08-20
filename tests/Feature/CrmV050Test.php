<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\ClientContactLog;
use App\Models\Company;
use App\Models\ClientPreference;
use App\Models\User;
use App\Services\ClientInsightService;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CrmV050Test extends TestCase
{
    use RefreshDatabase;

    public function test_client_insight_uses_real_closed_order_history(): void
    {
        $this->seed(DemoSeeder::class);
        $client = Client::where('phone', '(28) 99999-1001')->firstOrFail();
        $insight = app(ClientInsightService::class)->forClient($client);

        $this->assertGreaterThanOrEqual(4, $insight['visit_count']);
        $this->assertSame(21, $insight['calculated_return_cycle_days']);
        $this->assertSame('Carlos', $insight['preferred_professional']?->name);
        $this->assertGreaterThan(0, $insight['average_ticket']);
    }

    public function test_preferences_and_contact_are_saved_in_client_profile(): void
    {
        $this->seed(DemoSeeder::class);
        $user = User::where('email', 'admin@prumo.local')->firstOrFail();
        $client = Client::where('phone', '(28) 99999-1002')->firstOrFail();

        $this->actingAs($user)->put(route('clients.preferences.update', $client), [
            'return_cycle_days_override' => 30,
            'haircut_style' => 'Social clássico',
            'beard_style' => 'Curta',
        ])->assertRedirect();

        $this->assertDatabaseHas('client_preferences', [
            'client_id' => $client->id,
            'return_cycle_days_override' => 30,
            'haircut_style' => 'Social clássico',
        ]);

        $this->actingAs($user)->post(route('clients.contacts.store', $client), [
            'channel' => 'whatsapp',
            'direction' => 'outbound',
            'subject' => 'Lembrete de retorno',
            'notes' => 'Cliente respondeu que agenda na próxima semana.',
            'contacted_at' => now()->format('Y-m-d H:i:s'),
        ])->assertRedirect();

        $this->assertTrue(ClientContactLog::where('client_id', $client->id)->where('channel', 'whatsapp')->exists());
        $this->assertSame(30, ClientPreference::where('client_id', $client->id)->value('return_cycle_days_override'));
    }

    public function test_client_profile_cannot_be_opened_from_another_company(): void
    {
        $this->seed(DemoSeeder::class);
        $user = User::where('email', 'admin@prumo.local')->firstOrFail();
        $company = Company::create(['name' => 'Outra Empresa', 'slug' => 'outra-empresa', 'active' => true]);
        $foreign = Client::create(['company_id' => $company->id, 'name' => 'Inacessível', 'phone' => '000', 'active' => true]);

        $this->actingAs($user)->get(route('clients.show', $foreign))->assertNotFound();
    }
}
