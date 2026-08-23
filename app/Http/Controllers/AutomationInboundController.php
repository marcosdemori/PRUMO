<?php

namespace App\Http\Controllers;

use App\Models\AutomationSetting;
use App\Models\ClientContactLog;
use App\Models\Company;
use App\Services\AutomationService;
use App\Services\MessageDeliveryService;
use App\Services\SaasService;
use App\Services\WhatsAppConversationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AutomationInboundController extends Controller
{
    public function __invoke(
        Request $request,
        Company $company,
        WhatsAppConversationService $conversation,
        AutomationService $automations,
        MessageDeliveryService $delivery,
        SaasService $saas,
    ): JsonResponse {
        abort_unless($company->active && $saas->canAccess($company), 404);
        $settings = AutomationSetting::where('company_id', $company->id)->firstOrFail();
        abort_unless($settings->enabled && $settings->conversation_enabled, 404);

        $provided = trim((string) ($request->header('X-Prumo-Token') ?: $request->bearerToken()));
        $expected = (string) $settings->conversation_token;
        if ($provided === '' || $expected === '' || ! hash_equals($expected, $provided)) {
            return response()->json(['message' => 'Chave de entrada inválida.'], 401);
        }

        $data = $request->validate([
            'message_id' => ['required', 'string', 'max:190'],
            'phone' => ['required', 'string', 'max:40'],
            'text' => ['required', 'string', 'max:3000'],
        ]);

        $result = $conversation->receive($company, $data['message_id'], $data['phone'], $data['text']);
        $sent = null;
        if (! $result['duplicate']) {
            $client = $result['client'];
            if ($client) {
                ClientContactLog::create([
                    'company_id' => $company->id,
                    'client_id' => $client->id,
                    'channel' => 'whatsapp',
                    'direction' => 'inbound',
                    'subject' => 'Atendimento automático',
                    'notes' => $data['text'],
                    'contacted_at' => now(),
                    'created_by_user_id' => null,
                ]);
            }

            $message = $automations->queueConversationReply(
                $company->id,
                $client,
                $data['phone'],
                $result['reply'],
                'conversation:'.$company->id.':'.hash('sha256', $data['message_id']),
            );
            if ($message && $settings->delivery_mode === 'webhook') {
                $sent = $delivery->deliverWebhook($message);
            }
        }

        return response()->json([
            'ok' => true,
            'duplicate' => $result['duplicate'],
            'reply' => $result['reply'],
            'delivery' => $sent === null ? 'not_attempted' : ($sent ? 'sent' : 'failed'),
        ]);
    }
}
