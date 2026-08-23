<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\AppointmentStatusHistory;
use App\Models\Company;
use App\Models\Professional;
use App\Models\ScheduleBlock;
use App\Models\Service;
use App\Models\User;
use App\Services\AvailabilityService;
use App\Services\ClientAppAuthService;
use Carbon\Carbon;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AgendaTest extends TestCase
{
    use RefreshDatabase;

    public function test_schedule_block_removes_overlapping_public_slots(): void
    {
        $this->seed(DemoSeeder::class);
        $professional = Professional::where('name', 'Carlos')->firstOrFail();
        $service = Service::where('name', 'Corte')->firstOrFail();
        $date = Carbon::parse('next monday')->startOfDay();

        ScheduleBlock::create([
            'company_id' => $professional->company_id,
            'professional_id' => $professional->id,
            'starts_at' => $date->copy()->setTime(9, 0),
            'ends_at' => $date->copy()->setTime(10, 0),
            'reason' => 'Compromisso',
        ]);

        $slots = app(AvailabilityService::class)->slots($professional, $service, $date)->map->format('H:i');

        $this->assertFalse($slots->contains('09:00'));
        $this->assertFalse($slots->contains('09:30'));
        $this->assertTrue($slots->contains('10:00'));
    }


    public function test_bulk_availability_keeps_query_count_constant_for_multiple_professionals(): void
    {
        $this->seed(DemoSeeder::class);
        $company = Company::where('slug', 'barbearia-modelo')->firstOrFail();
        $professionals = Professional::where('company_id', $company->id)->where('active', true)->get();
        $service = Service::where('company_id', $company->id)->where('name', 'Corte')->firstOrFail();
        $date = Carbon::parse('next monday')->startOfDay();

        DB::flushQueryLog();
        DB::enableQueryLog();
        $slots = app(AvailabilityService::class)->slotsForProfessionals($professionals, $service, $date);
        $queryCount = count(DB::getQueryLog());
        DB::disableQueryLog();

        $this->assertCount($professionals->count(), $slots);
        $this->assertLessThanOrEqual(3, $queryCount, 'A busca em lote deve usar no máximo agenda + agendamentos + bloqueios.');
        $this->assertTrue($slots->contains(fn ($professionalSlots) => $professionalSlots->isNotEmpty()));
    }

    public function test_public_booking_creates_client_appointment_and_history(): void
    {
        $this->seed(DemoSeeder::class);
        $company = Company::where('slug', 'barbearia-modelo')->firstOrFail();
        $professional = Professional::where('company_id', $company->id)->where('name', 'Carlos')->firstOrFail();
        $service = Service::where('company_id', $company->id)->where('name', 'Corte')->firstOrFail();
        $start = Carbon::parse('next monday')->setTime(11, 0)->seconds(0);

        $response = $this->post(route('booking.store', ['company' => $company->slug]), [
            'name' => 'Cliente Mobile',
            'phone' => '(28) 99999-7654',
            'email' => 'mobile@example.com',
            'professional_id' => $professional->id,
            'service_id' => $service->id,
            'scheduled_at' => $start->format('Y-m-d H:i:s'),
        ]);

        $response->assertRedirect(route('booking.show', ['company' => $company->slug]));
        $appointment = Appointment::where('company_id', $company->id)->where('scheduled_at', $start)->firstOrFail();
        $this->assertSame('public', $appointment->booking_source);
        $this->assertDatabaseHas('appointment_status_history', [
            'appointment_id' => $appointment->id,
            'to_status' => 'scheduled',
            'source' => 'public',
        ]);
    }

    public function test_google_booking_keeps_linked_client_when_phone_is_completed(): void
    {
        $this->seed(DemoSeeder::class);
        $company = Company::where('slug', 'barbearia-modelo')->firstOrFail();
        $professional = Professional::where('company_id', $company->id)->where('name', 'Carlos')->firstOrFail();
        $service = Service::where('company_id', $company->id)->where('name', 'Corte')->firstOrFail();
        $account = app(ClientAppAuthService::class)->loginOrRegisterWithGoogle($company, [
            'id' => 'booking-google-1', 'email' => 'booking.google@example.test', 'name' => 'Cliente Google', 'avatar' => null,
        ], '127.0.0.1');
        $start = app(AvailabilityService::class)->slots($professional, $service, Carbon::parse('next monday')->startOfDay())->first();
        $this->assertNotNull($start);

        $this->withSession(['booking_google_client_'.$company->id => [
            'client_id' => $account->client_id, 'name' => 'Cliente Google', 'email' => 'booking.google@example.test',
        ]])->post(route('booking.store', ['company' => $company->slug]), [
            'name' => 'Cliente Google',
            'phone' => '(28) 99999-4040',
            'email' => 'booking.google@example.test',
            'professional_id' => $professional->id,
            'service_id' => $service->id,
            'scheduled_at' => $start->format('Y-m-d H:i:s'),
        ])->assertRedirect(route('booking.show', ['company' => $company->slug]));

        $appointment = Appointment::where('scheduled_at', $start)->firstOrFail();
        $this->assertSame($account->client_id, $appointment->client_id);
        $this->assertSame('(28) 99999-4040', $account->client->fresh()->phone);
        $this->assertDatabaseCount('client_app_accounts', 1);
    }

    public function test_manual_status_change_is_audited(): void
    {
        $this->seed(DemoSeeder::class);
        $user = User::where('email', 'admin@prumo.local')->firstOrFail();
        $appointment = Appointment::where('company_id', $user->company_id)->firstOrFail();
        $previous = $appointment->status;
        $target = $previous === 'confirmed' ? 'in_service' : 'confirmed';

        $this->actingAs($user)
            ->patch(route('appointments.status', $appointment), ['status' => $target])
            ->assertRedirect();

        $this->assertTrue(AppointmentStatusHistory::where('appointment_id', $appointment->id)
            ->where('from_status', $previous)
            ->where('to_status', $target)
            ->where('changed_by_user_id', $user->id)
            ->exists());
    }
}
