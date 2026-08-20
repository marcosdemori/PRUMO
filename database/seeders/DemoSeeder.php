<?php

namespace Database\Seeders;

use App\Models\Appointment;
use App\Models\AppointmentStatusHistory;
use App\Models\ClientPreference;
use App\Models\ClientNote;
use App\Models\Branch;
use App\Models\Client;
use App\Models\Company;
use App\Models\CompanyProfile;
use App\Models\Product;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Professional;
use App\Models\ProfessionalSchedule;
use App\Models\Service;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\OrderService;
use App\Services\CashRegisterService;
use App\Models\FinancialEntry;
use App\Models\LoyaltySetting;
use App\Models\ServicePackage;
use App\Models\MembershipPlan;
use App\Models\Coupon;
use App\Models\AutomationSetting;
use App\Models\SaasPlan;
use App\Models\CompanySubscription;
use App\Models\PlatformAdmin;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Carbon\Carbon;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $company = Company::firstOrCreate(['slug' => 'barbearia-modelo'], ['name' => 'Barbearia Modelo', 'active' => true]);
        $branch = Branch::firstOrCreate(['company_id' => $company->id, 'name' => 'Unidade Principal'], ['phone' => '(28) 99999-0000', 'address' => 'Centro', 'active' => true]);
        $admin = User::updateOrCreate(['email' => 'admin@prumo.local'], ['company_id' => $company->id, 'branch_id' => $branch->id, 'name' => 'Administrador PRUMO', 'password' => Hash::make('Prumo@123'), 'role' => 'owner', 'active' => true]);
        CompanyProfile::updateOrCreate(['company_id'=>$company->id], ['public_phone'=>'(28) 99999-0000','public_whatsapp'=>'(28) 99999-0000','public_email'=>'contato@barbearia-modelo.local','city'=>'Cachoeiro de Itapemirim','state'=>'ES','tagline'=>'Corte, barba e atendimento no seu ritmo.','booking_intro'=>'Escolha o serviço, o profissional e um horário livre para reservar seu atendimento.','booking_enabled'=>true,'onboarding_completed_at'=>now(),'onboarding_completed_by_user_id'=>$admin->id]);

        $starterPlan = SaasPlan::updateOrCreate(['slug'=>'starter'], ['name'=>'Starter','description'=>'Para barbearias pequenas que estão começando.','monthly_price'=>49,'trial_days'=>14,'max_branches'=>1,'max_users'=>3,'max_professionals'=>3,'max_monthly_appointments'=>300,'active'=>true,'sort_order'=>10]);
        $professionalPlan = SaasPlan::updateOrCreate(['slug'=>'profissional'], ['name'=>'Profissional','description'=>'Operação completa para barbearias em crescimento.','monthly_price'=>89,'trial_days'=>14,'max_branches'=>2,'max_users'=>8,'max_professionals'=>8,'max_monthly_appointments'=>1000,'active'=>true,'sort_order'=>20]);
        SaasPlan::updateOrCreate(['slug'=>'rede'], ['name'=>'Rede','description'=>'Multiunidade e maior capacidade operacional.','monthly_price'=>149,'trial_days'=>14,'max_branches'=>5,'max_users'=>25,'max_professionals'=>25,'max_monthly_appointments'=>5000,'active'=>true,'sort_order'=>30]);
        CompanySubscription::updateOrCreate(['company_id'=>$company->id], ['saas_plan_id'=>$professionalPlan->id,'status'=>'active','started_at'=>now(),'current_period_start'=>now(),'current_period_end'=>now()->addMonth()]);

        $platformUser = User::updateOrCreate(['email'=>'plataforma@prumo.local'], ['company_id'=>null,'branch_id'=>null,'name'=>'Admin Plataforma PRUMO','password'=>Hash::make('Prumo@123'),'role'=>'admin','active'=>true]);
        PlatformAdmin::updateOrCreate(['user_id'=>$platformUser->id], ['super_admin'=>true,'active'=>true]);

        $carlos = Professional::firstOrCreate(['company_id' => $company->id, 'name' => 'Carlos'], ['branch_id' => $branch->id, 'phone' => '(28) 99999-1111', 'commission_type' => 'percentage', 'commission_value' => 50, 'color' => '#22C55E', 'active' => true]);
        $rafael = Professional::firstOrCreate(['company_id' => $company->id, 'name' => 'Rafael'], ['branch_id' => $branch->id, 'phone' => '(28) 99999-2222', 'commission_type' => 'percentage', 'commission_value' => 45, 'color' => '#60A5FA', 'active' => true]);
        $corte = Service::firstOrCreate(['company_id' => $company->id, 'name' => 'Corte'], ['duration_minutes' => 40, 'price' => 45, 'active' => true]);
        $combo = Service::firstOrCreate(['company_id' => $company->id, 'name' => 'Corte + Barba'], ['duration_minutes' => 60, 'price' => 75, 'active' => true]);
        $barba = Service::firstOrCreate(['company_id' => $company->id, 'name' => 'Barba'], ['duration_minutes' => 30, 'price' => 35, 'active' => true]);
        $marcos = Client::firstOrCreate(['company_id' => $company->id, 'phone' => '(28) 99999-1001'], ['name' => 'Marcos De Mori', 'email' => 'marcos@example.com', 'birth_date' => now()->copy()->subYears(34)->startOfMonth()->addDays(6)->toDateString(), 'active' => true]);
        $lucas = Client::firstOrCreate(['company_id' => $company->id, 'phone' => '(28) 99999-1002'], ['name' => 'Lucas Martins', 'birth_date' => now()->copy()->subYears(27)->startOfMonth()->addDays(17)->toDateString(), 'active' => true]);
        $pedro = Client::firstOrCreate(['company_id' => $company->id, 'phone' => '(28) 99999-1003'], ['name' => 'Pedro Souza', 'active' => true]);
        foreach ([$marcos, $lucas] as $marketingClient) {
            $marketingClient->update(['marketing_opt_in' => true, 'marketing_opt_in_at' => $marketingClient->marketing_opt_in_at ?? now(), 'marketing_opt_out_at' => null]);
        }
        AutomationSetting::firstOrCreate(['company_id' => $company->id], ['enabled' => true, 'delivery_mode' => 'manual']);

        ClientPreference::updateOrCreate(['client_id' => $marcos->id], [
            'company_id' => $company->id,
            'preferred_professional_id' => $carlos->id,
            'haircut_style' => 'Degradê baixo',
            'sides_style' => '0.5 → 1 → 2',
            'top_style' => 'Tesoura, manter volume frontal',
            'beard_style' => 'Desenhada e baixa',
            'finish_style' => 'Acabamento natural',
            'product_preferences' => 'Pomada matte, pouco brilho.',
            'service_notes' => 'Confirmar antes de subir o degradê acima da têmpora.',
        ]);
        ClientNote::firstOrCreate(['company_id' => $company->id, 'client_id' => $marcos->id, 'content' => 'Prefere o topo mais comprido no inverno.'], ['note_type' => 'service', 'created_by_user_id' => $admin->id]);

        LoyaltySetting::firstOrCreate(['company_id'=>$company->id], ['enabled'=>true,'points_per_currency'=>1,'currency_per_point'=>0.10,'minimum_redeem_points'=>50,'referrer_reward_points'=>50,'referred_reward_points'=>25]);
        $demoPackage = ServicePackage::firstOrCreate(['company_id'=>$company->id,'name'=>'Pacote 4 Cortes'], ['description'=>'Quatro cortes para usar em até 90 dias.','price'=>159,'validity_days'=>90,'active'=>true]);
        $demoPackage->items()->updateOrCreate(['service_id'=>$corte->id], ['quantity'=>4]);
        $demoPlan = MembershipPlan::firstOrCreate(['company_id'=>$company->id,'name'=>'Clube Essencial'], ['description'=>'Clube de recorrência com dois cortes por ciclo.','price'=>79,'cycle_days'=>30,'active'=>true]);
        $demoPlan->items()->updateOrCreate(['service_id'=>$corte->id], ['quantity_per_cycle'=>2]);
        Coupon::firstOrCreate(['company_id'=>$company->id,'code'=>'VOLTE10'], ['name'=>'Volte ao PRUMO','discount_type'=>'percentage','discount_value'=>10,'minimum_order_value'=>30,'maximum_discount'=>20,'max_redemptions'=>100,'max_per_client'=>1,'active'=>true]);

        foreach ([$carlos, $rafael] as $professional) {
            foreach (range(0, 6) as $weekday) {
                $isWorking = $weekday !== 0;
                ProfessionalSchedule::updateOrCreate(['professional_id' => $professional->id, 'weekday' => $weekday], ['company_id' => $company->id, 'start_time' => $isWorking ? '09:00:00' : null, 'end_time' => $isWorking ? ($weekday === 6 ? '17:00:00' : '19:00:00') : null, 'is_working' => $isWorking]);
            }
        }

        $cashService = app(CashRegisterService::class);
        if (! $cashService->current($admin)) {
            $cashService->open($admin, 100, 'Caixa demo aberto automaticamente.');
        }

        FinancialEntry::firstOrCreate(
            ['company_id'=>$company->id,'description'=>'Aluguel da barbearia','due_date'=>now()->addDays(5)->toDateString()],
            ['branch_id'=>$branch->id,'type'=>'payable','category'=>'Estrutura','amount'=>1800,'status'=>'pending','created_by_user_id'=>$admin->id]
        );
        FinancialEntry::firstOrCreate(
            ['company_id'=>$company->id,'description'=>'Pacote corporativo - cliente demo','due_date'=>now()->addDays(10)->toDateString()],
            ['branch_id'=>$branch->id,'type'=>'receivable','category'=>'Serviços','amount'=>350,'status'=>'pending','created_by_user_id'=>$admin->id]
        );

        foreach ([
            ['Pomada Matte', 'POM-MAT', 35, 18, 5],
            ['Óleo para Barba', 'OLE-BAR', 42, 12, 4],
            ['Shampoo Masculino', 'SHA-MAS', 29.90, 8, 3],
        ] as [$name, $sku, $price, $stock, $minimum]) {
            $product = Product::firstOrCreate(['company_id' => $company->id, 'sku' => $sku], ['branch_id' => $branch->id, 'name' => $name, 'sale_price' => $price, 'cost_price' => round($price * .5, 2), 'stock_quantity' => $stock, 'minimum_stock' => $minimum, 'active' => true]);
            if (! StockMovement::where('product_id', $product->id)->exists() && (float)$product->stock_quantity > 0) {
                StockMovement::create(['company_id' => $company->id, 'branch_id' => $branch->id, 'product_id' => $product->id, 'type' => 'initial', 'quantity' => $product->stock_quantity, 'balance_after' => $product->stock_quantity, 'reason' => 'Estoque inicial demo', 'created_by_user_id' => $admin->id]);
            }
        }



        // Histórico demo para que a ficha/CRM v0.5 abra com frequência, ticket e retorno calculáveis.
        foreach ([
            [$marcos, $carlos, $combo, 84],
            [$marcos, $carlos, $combo, 63],
            [$marcos, $carlos, $combo, 42],
            [$marcos, $carlos, $combo, 21],
            [$lucas, $rafael, $corte, 75],
            [$lucas, $rafael, $corte, 48],
        ] as [$client, $professional, $service, $daysAgo]) {
            $start = now()->copy()->subDays($daysAgo)->setTime(10, 0)->seconds(0);
            $appointment = Appointment::firstOrCreate(
                ['company_id' => $company->id, 'client_id' => $client->id, 'professional_id' => $professional->id, 'scheduled_at' => $start],
                ['branch_id' => $branch->id, 'service_id' => $service->id, 'end_at' => $start->copy()->addMinutes($service->duration_minutes), 'status' => 'completed', 'price' => $service->price, 'booking_source' => 'seed', 'checked_in_at' => $start, 'service_started_at' => $start, 'service_completed_at' => $start->copy()->addMinutes($service->duration_minutes)]
            );
            $order = Order::firstOrCreate(
                ['appointment_id' => $appointment->id],
                ['company_id' => $company->id, 'branch_id' => $branch->id, 'client_id' => $client->id, 'professional_id' => $professional->id, 'status' => 'closed', 'subtotal' => $service->price, 'total' => $service->price, 'opened_at' => $start, 'closed_at' => $start->copy()->addMinutes($service->duration_minutes), 'closed_by_user_id' => $admin->id, 'notes' => 'Histórico CRM demo']
            );
            OrderItem::firstOrCreate(
                ['order_id' => $order->id, 'item_type' => 'service', 'service_id' => $service->id],
                ['company_id' => $company->id, 'description' => $service->name, 'quantity' => 1, 'unit_price' => $service->price, 'total_price' => $service->price]
            );
            Payment::firstOrCreate(
                ['order_id' => $order->id, 'reference' => 'Histórico CRM demo'],
                ['company_id' => $company->id, 'cash_register_id' => null, 'method' => 'other', 'amount' => $service->price, 'paid_at' => $start->copy()->addMinutes($service->duration_minutes), 'received_by_user_id' => $admin->id]
            );
        }

                if (! Appointment::where('company_id', $company->id)->whereDate('scheduled_at', now()->toDateString())->exists()) {
            foreach ([
                [$marcos, $carlos, $combo, '09:00', 'confirmed'],
                [$lucas, $rafael, $corte, '10:30', 'scheduled'],
                [$pedro, $carlos, $barba, '14:00', 'in_service'],
            ] as [$client, $professional, $service, $time, $status]) {
                $start = now()->setTimeFromTimeString($time)->seconds(0);
                $appointment = Appointment::create(['company_id' => $company->id, 'branch_id' => $branch->id, 'client_id' => $client->id, 'professional_id' => $professional->id, 'service_id' => $service->id, 'scheduled_at' => $start, 'end_at' => $start->copy()->addMinutes($service->duration_minutes), 'status' => $status, 'price' => $service->price, 'booking_source' => 'seed']);
                AppointmentStatusHistory::create(['company_id' => $company->id, 'appointment_id' => $appointment->id, 'from_status' => null, 'to_status' => $status, 'source' => 'seed']);

                if ($client->id === $pedro->id) {
                    $order = app(OrderService::class)->openFromAppointment($appointment);
                    app(OrderService::class)->finalize($order, [['method' => 'pix', 'amount' => (float)$service->price, 'reference' => 'Demo']], $admin);
                }
            }
        }
    }
}
