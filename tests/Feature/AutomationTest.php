<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\AutomationSetting;
use App\Models\Client;
use App\Models\MessageOutbox;
use App\Models\WaitlistEntry;
use App\Services\AutomationService;
use App\Services\MessageDeliveryService;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AutomationTest extends TestCase
{
    use RefreshDatabase;

    public function test_confirmation_is_deduplicated_for_same_appointment(): void
    {
        $this->seed(DemoSeeder::class);
        $appointment = Appointment::with(['client','service','professional'])->where('status','scheduled')->firstOrFail();
        $service = app(AutomationService::class);
        $service->queueAppointmentConfirmation($appointment);
        $service->queueAppointmentConfirmation($appointment);

        $this->assertSame(1, MessageOutbox::where('dedupe_key','confirmation:'.$appointment->id)->count());
    }

    public function test_waitlist_is_queued_when_matching_slot_opens(): void
    {
        $this->seed(DemoSeeder::class);
        $appointment = Appointment::with(['client','service','professional'])->where('status','scheduled')->firstOrFail();
        $client = Client::where('company_id',$appointment->company_id)->where('id','!=',$appointment->client_id)->firstOrFail();
        $entry = WaitlistEntry::create([
            'company_id'=>$appointment->company_id,'branch_id'=>$appointment->branch_id,'client_id'=>$client->id,
            'service_id'=>$appointment->service_id,'professional_id'=>$appointment->professional_id,
            'desired_from'=>$appointment->scheduled_at->toDateString(),'desired_until'=>$appointment->scheduled_at->toDateString(),
            'day_period'=>'any','status'=>'waiting',
        ]);

        $created = app(AutomationService::class)->queueWaitlistForOpening($appointment);

        $this->assertSame(1,$created);
        $this->assertDatabaseHas('message_outbox',['waitlist_entry_id'=>$entry->id,'appointment_id'=>$appointment->id,'type'=>'waitlist']);
    }

    public function test_marketing_messages_require_opt_in(): void
    {
        $this->seed(DemoSeeder::class);
        $client = Client::where('company_id',1)->where('marketing_opt_in',true)->firstOrFail();
        $client->update(['birth_date'=>today()->subYears(30)]);
        $other = Client::where('company_id',$client->company_id)->where('id','!=',$client->id)->firstOrFail();
        $other->update(['birth_date'=>today()->subYears(30),'marketing_opt_in'=>false]);

        app(AutomationService::class)->runScheduled($client->company_id);

        $this->assertTrue(MessageOutbox::where('client_id',$client->id)->where('type','birthday')->exists());
        $this->assertFalse(MessageOutbox::where('client_id',$other->id)->where('type','birthday')->exists());
    }

    public function test_configurable_http_connector_maps_the_universal_message(): void
    {
        $this->seed(DemoSeeder::class);
        $appointment = Appointment::with(['client','service','professional'])->where('status','scheduled')->firstOrFail();
        app(AutomationService::class)->queueAppointmentConfirmation($appointment);
        $message=MessageOutbox::firstOrFail();
        $message->update(['delivery_mode'=>'webhook','status'=>'pending','scheduled_for'=>now()]);
        AutomationSetting::where('company_id',$message->company_id)->firstOrFail()->update([
            'delivery_mode'=>'webhook','connector_type'=>'http_api','webhook_url'=>'https://8.8.8.8/send',
            'webhook_token'=>'secret','api_auth_type'=>'bearer','api_phone_field'=>'number',
            'api_message_field'=>'body','api_reference_field'=>'externalKey',
        ]);
        Http::fake(['https://8.8.8.8/send'=>Http::response(['success'=>true,'ticket'=>'abc'],200)]);

        $this->assertTrue(app(MessageDeliveryService::class)->deliverWebhook($message));
        Http::assertSent(fn($request)=>$request->url()==='https://8.8.8.8/send'
            && $request->hasHeader('Authorization','Bearer secret')
            && $request['number']==='55'.preg_replace('/\D+/','',$message->recipient)
            && $request['body']===$message->message
            && $request['externalKey']==='prumo-'.$message->id);
        $this->assertSame('sent',$message->fresh()->status);
    }

    public function test_official_connector_uses_an_approved_template_when_configured(): void
    {
        $this->seed(DemoSeeder::class);
        $appointment = Appointment::with(['client','service','professional'])->where('status','scheduled')->firstOrFail();
        app(AutomationService::class)->queueAppointmentConfirmation($appointment);
        $message=MessageOutbox::firstOrFail();
        $message->update(['delivery_mode'=>'webhook','status'=>'pending','scheduled_for'=>now()]);
        AutomationSetting::where('company_id',$message->company_id)->firstOrFail()->update([
            'delivery_mode'=>'webhook','connector_type'=>'official_api','webhook_url'=>'https://8.8.8.8',
            'webhook_token'=>'official-secret','official_phone_number_id'=>'123456','official_api_version'=>'v23.0',
            'official_template_language'=>'pt_BR','official_templates'=>[$message->type=>'prumo_aviso'],
        ]);
        Http::fake(['https://8.8.8.8/v23.0/123456/messages'=>Http::response(['messages'=>[['id'=>'wamid.1']]],200)]);

        $this->assertTrue(app(MessageDeliveryService::class)->deliverWebhook($message));
        Http::assertSent(fn($request)=>$request['messaging_product']==='whatsapp'
            && $request['type']==='template' && $request['template']['name']==='prumo_aviso'
            && $request['template']['components'][0]['parameters'][0]['text']===$message->message);
    }
}
