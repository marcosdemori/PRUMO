<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Client;
use App\Models\Coupon;
use App\Models\LoyaltyAccount;
use App\Models\ServicePackage;
use App\Models\User;
use App\Services\OrderService;
use App\Services\RecurrenceService;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RecurrenceV060Test extends TestCase
{
    use RefreshDatabase;

    public function test_package_is_sold_and_consumed_only_when_order_closes(): void
    {
        $this->seed(DemoSeeder::class);
        $user = User::where('email','admin@prumo.local')->firstOrFail();
        $client = Client::where('phone','(28) 99999-1002')->firstOrFail();
        $package = ServicePackage::where('name','Pacote 4 Cortes')->firstOrFail();
        $clientPackage = app(RecurrenceService::class)->sellPackage($package,$client,$user,'pix');
        $appointment = Appointment::where('client_id',$client->id)->whereDate('scheduled_at',today())->firstOrFail();
        $order = app(OrderService::class)->openFromAppointment($appointment);

        app(OrderService::class)->finalize($order, [], $user, ['client_package_id'=>$clientPackage->id]);

        $this->assertSame(0.0,(float)$order->fresh()->total);
        $this->assertDatabaseHas('order_adjustments',['order_id'=>$order->id,'type'=>'package']);
        $this->assertDatabaseHas('benefit_usages',['order_id'=>$order->id,'client_package_id'=>$clientPackage->id,'quantity'=>1]);
    }

    public function test_coupon_and_loyalty_are_revalidated_inside_checkout(): void
    {
        $this->seed(DemoSeeder::class);
        $user = User::where('email','admin@prumo.local')->firstOrFail();
        $client = Client::where('phone','(28) 99999-1001')->firstOrFail();
        $appointment = Appointment::where('client_id',$client->id)->whereDate('scheduled_at',today())->firstOrFail();
        $order = app(OrderService::class)->openFromAppointment($appointment);
        $coupon = Coupon::where('code','VOLTE10')->firstOrFail();
        $expected = round((float)$order->total * .90, 2);

        app(OrderService::class)->finalize($order, [['method'=>'pix','amount'=>$expected]], $user, ['coupon_code'=>$coupon->code]);

        $this->assertSame($expected,(float)$order->fresh()->total);
        $this->assertDatabaseHas('coupon_redemptions',['order_id'=>$order->id,'coupon_id'=>$coupon->id]);
        $this->assertGreaterThan(0, LoyaltyAccount::where('client_id',$client->id)->value('points_balance'));
    }

    public function test_referral_rewards_both_clients_after_first_completed_order(): void
    {
        $this->seed(DemoSeeder::class);
        $user = User::where('email','admin@prumo.local')->firstOrFail();
        $referrer = Client::where('phone','(28) 99999-1001')->firstOrFail();
        $referred = Client::create(['company_id'=>$user->company_id,'name'=>'Cliente Indicado','phone'=>'(28) 99999-9998','active'=>true]);
        app(RecurrenceService::class)->createReferral($referrer,$referred,$user);

        $source = Appointment::where('company_id',$user->company_id)->whereDate('scheduled_at',today())->firstOrFail();
        $appointment = Appointment::create([
            'company_id'=>$user->company_id,'branch_id'=>$user->branch_id,'client_id'=>$referred->id,'professional_id'=>$source->professional_id,'service_id'=>$source->service_id,
            'scheduled_at'=>now()->addDay()->setTime(16,0),'end_at'=>now()->addDay()->setTime(17,0),'status'=>'confirmed','price'=>$source->price,'booking_source'=>'admin',
        ]);
        $order = app(OrderService::class)->openFromAppointment($appointment);
        app(OrderService::class)->finalize($order,[['method'=>'pix','amount'=>(float)$order->total]],$user);

        $this->assertDatabaseHas('referrals',['referred_client_id'=>$referred->id,'status'=>'rewarded','rewarded_order_id'=>$order->id]);
        $this->assertGreaterThan(0,(int)LoyaltyAccount::where('client_id',$referrer->id)->value('points_balance'));
        $this->assertGreaterThan(0,(int)LoyaltyAccount::where('client_id',$referred->id)->value('points_balance'));
    }
}
