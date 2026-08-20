<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Client;
use App\Models\MessageOutbox;
use App\Models\WaitlistEntry;
use App\Services\AutomationService;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AutomationV070Test extends TestCase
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
}
