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

    public function test_anonymous_public_booking_does_not_overwrite_existing_client_identity(): void
    {
        $this->seed(DemoSeeder::class);
        $company = Company::where('slug', 'barbearia-modelo')->firstOrFail();
        $professional = Professional::where('company_id', $company->id)->where('name', 'Carlos')->firstOrFail();
        $service = Service::where('company_id', $company->id)->where('name', 'Corte')->firstOrFail();
        $client = \App\Models\Client::where('company_id', $company->id)->firstOrFail();
        $client->update([
            'phone' => '(28) 99999-8888',
            'name' => 'Cliente Protegido',
            'email' => 'protegido@example.test',
            'marketing_opt_in' => false,
            'marketing_opt_in_at' => null,
        ]);
        $start = app(AvailabilityService::class)->slots($professional, $service, Carbon::parse('next monday')->startOfDay())->first();
        $this->assertNotNull($start);

        $this->post(route('booking.store', ['company' => $company->slug]), [
            'name' => 'Pessoa Tentando Sobrescrever',
            'phone' => $client->phone,
            'email' => 'attacker@example.test',
            'professional_id' => $professional->id,
            'service_id' => $service->id,
            'scheduled_at' => $start->format('Y-m-d H:i:s'),
            'marketing_opt_in' => '1',
        ])->assertRedirect(route('booking.show', ['company' => $company->slug]));

        $client->refresh();
        $this->assertSame('Cliente Protegido', $client->name);
        $this->assertSame('protegido@example.test', $client->email);
        $this->assertFalse((bool) $client->marketing_opt_in);
        $this->assertDatabaseHas('appointments', [
            'company_id' => $company->id,
            'client_id' => $client->id,
            'professional_id' => $professional->id,
            'service_id' => $service->id,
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


    public function test_public_booking_rejects_time_outside_the_schedule_grid(): void
    {
        $this->seed(DemoSeeder::class);
        $company = Company::where('slug', 'barbearia-modelo')->firstOrFail();
        $professional = Professional::where('company_id', $company->id)->where('name', 'Carlos')->firstOrFail();
        $service = Service::where('company_id', $company->id)->where('name', 'Corte')->firstOrFail();
        $start = Carbon::parse('next monday')->setTime(11, 7)->seconds(0);

        $this->from(route('booking.show', ['company' => $company->slug]))
            ->post(route('booking.store', ['company' => $company->slug]), [
                'name' => 'Cliente Fora da Grade',
                'phone' => '(28) 99999-1111',
                'email' => 'grade@example.com',
                'professional_id' => $professional->id,
                'service_id' => $service->id,
                'scheduled_at' => $start->format('Y-m-d H:i:s'),
            ])
            ->assertRedirect(route('booking.show', ['company' => $company->slug]))
            ->assertSessionHasErrors('scheduled_at');

        $this->assertFalse(Appointment::where('company_id', $company->id)->where('scheduled_at', $start)->exists());
    }

    public function test_schedule_block_cannot_overlap_an_active_appointment(): void
    {
        $this->seed(DemoSeeder::class);
        $user = User::where('email', 'admin@prumo.local')->firstOrFail();
        $professional = Professional::where('company_id', $user->company_id)->where('name', 'Carlos')->firstOrFail();
        $service = Service::where('company_id', $user->company_id)->where('name', 'Corte')->firstOrFail();
        $client = \App\Models\Client::where('company_id', $user->company_id)->firstOrFail();
        $start = Carbon::parse('next monday')->addWeeks(6)->setTime(14, 0)->seconds(0);
        $end = $start->copy()->addMinutes($service->duration_minutes);

        Appointment::create([
            'company_id' => $user->company_id,
            'branch_id' => $professional->branch_id,
            'client_id' => $client->id,
            'professional_id' => $professional->id,
            'service_id' => $service->id,
            'scheduled_at' => $start,
            'end_at' => $end,
            'status' => 'scheduled',
            'price' => $service->price,
            'booking_source' => 'admin',
        ]);

        $this->actingAs($user)
            ->from(route('appointments.index'))
            ->post(route('schedule.blocks.store'), [
                'professional_id' => $professional->id,
                'starts_at' => $start->copy()->subMinutes(15)->format('Y-m-d H:i:s'),
                'ends_at' => $end->copy()->addMinutes(15)->format('Y-m-d H:i:s'),
                'reason' => 'Folga',
            ])
            ->assertRedirect(route('appointments.index'))
            ->assertSessionHasErrors('starts_at');

        $this->assertFalse(ScheduleBlock::where('professional_id', $professional->id)
            ->where('starts_at', '<', $end)
            ->where('ends_at', '>', $start)
            ->exists());
    }

    public function test_manual_status_change_is_audited(): void
    {
        $this->seed(DemoSeeder::class);
        $user = User::where('email', 'admin@prumo.local')->firstOrFail();
        $appointment = Appointment::where('company_id', $user->company_id)->whereIn('status', ['scheduled', 'confirmed'])->firstOrFail();
        $previous = $appointment->status;
        $target = $previous === 'confirmed' ? 'scheduled' : 'confirmed';

        $this->actingAs($user)
            ->patch(route('appointments.status', $appointment), ['status' => $target])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $this->assertTrue(AppointmentStatusHistory::where('appointment_id', $appointment->id)
            ->where('from_status', $previous)
            ->where('to_status', $target)
            ->where('changed_by_user_id', $user->id)
            ->exists());
    }
}
