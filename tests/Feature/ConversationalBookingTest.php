<?php

namespace Tests\Feature;

use App\Models\AutomationSetting;
use App\Models\Company;
use App\Models\MessageOutbox;
use App\Models\WhatsAppConversation;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ConversationalBookingTest extends TestCase
{
    use RefreshDatabase;

    public function test_inbound_whatsapp_uses_existing_outbox_and_is_idempotent(): void
    {
        $this->seed(DemoSeeder::class);
        $company = Company::where('slug', 'barbearia-modelo')->firstOrFail();
        $token = 'conversation-secret-123456789';
        AutomationSetting::where('company_id', $company->id)->firstOrFail()->update([
            'enabled' => true,
            'conversation_enabled' => true,
            'conversation_token' => $token,
            'delivery_mode' => 'manual',
        ]);

        $payload = ['message_id' => 'wamid.test-1', 'phone' => '(28) 99999-1001', 'text' => 'oi'];
        $this->withHeader('X-Prumo-Token', $token)
            ->postJson('/api/v1/automation/inbound/'.$company->slug, $payload)
            ->assertOk()->assertJsonPath('duplicate', false);

        $this->assertDatabaseHas('message_outbox', ['company_id' => $company->id, 'type' => 'conversation']);
        $this->assertDatabaseHas('whatsapp_conversations', ['company_id' => $company->id, 'state' => 'idle']);
        $outboxCount = MessageOutbox::where('company_id', $company->id)->where('type', 'conversation')->count();

        $this->withHeader('X-Prumo-Token', $token)
            ->postJson('/api/v1/automation/inbound/'.$company->slug, $payload)
            ->assertOk()->assertJsonPath('duplicate', true);

        $this->assertSame($outboxCount, MessageOutbox::where('company_id', $company->id)->where('type', 'conversation')->count());
    }

    public function test_booking_intent_advances_the_same_conversation_state(): void
    {
        $this->seed(DemoSeeder::class);
        $company = Company::where('slug', 'barbearia-modelo')->firstOrFail();
        $token = 'conversation-secret-987654321';
        AutomationSetting::where('company_id', $company->id)->firstOrFail()->update([
            'enabled' => true, 'conversation_enabled' => true, 'conversation_token' => $token, 'delivery_mode' => 'manual',
        ]);

        $this->withHeader('X-Prumo-Token', $token)->postJson('/api/v1/automation/inbound/'.$company->slug, [
            'message_id' => 'wamid.test-2', 'phone' => '(28) 99999-1002', 'text' => 'quero agendar',
        ])->assertOk();

        $conversation = WhatsAppConversation::where('company_id', $company->id)->firstOrFail();
        $this->assertSame('await_service', $conversation->state);
        $this->assertNotEmpty($conversation->context['service_ids'] ?? []);
    }
}
