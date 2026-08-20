<?php

namespace App\Services;

use App\Models\BenefitUsage;
use App\Models\CashMovement;
use App\Models\Client;
use App\Models\ClientMembership;
use App\Models\ClientPackage;
use App\Models\Coupon;
use App\Models\CouponRedemption;
use App\Models\LoyaltyAccount;
use App\Models\LoyaltyMovement;
use App\Models\LoyaltySetting;
use App\Models\MembershipPlan;
use App\Models\Order;
use App\Models\OrderAdjustment;
use App\Models\RecurrenceSale;
use App\Models\Referral;
use App\Models\ServicePackage;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class RecurrenceService
{
    public function __construct(private readonly CashRegisterService $cashRegisters) {}

    public function settings(int $companyId): LoyaltySetting
    {
        return LoyaltySetting::firstOrCreate(['company_id' => $companyId], [
            'enabled' => true,
            'points_per_currency' => 1,
            'currency_per_point' => 0.10,
            'minimum_redeem_points' => 50,
            'referrer_reward_points' => 50,
            'referred_reward_points' => 25,
        ]);
    }

    public function account(Client $client): LoyaltyAccount
    {
        return LoyaltyAccount::firstOrCreate(['client_id' => $client->id], ['company_id' => $client->company_id]);
    }

    public function availableFor(Client $client): array
    {
        $today = today();
        $packages = ClientPackage::with('package.items.service')
            ->where('company_id', $client->company_id)->where('client_id', $client->id)->where('status', 'active')
            ->where(fn ($q) => $q->whereNull('expires_at')->orWhereDate('expires_at', '>=', $today))->get();
        $memberships = ClientMembership::with('plan.items.service')
            ->where('company_id', $client->company_id)->where('client_id', $client->id)->where('status', 'active')
            ->whereDate('current_period_end', '>=', $today)->get();

        foreach ($packages as $package) {
            $used = BenefitUsage::where('client_package_id', $package->id)->selectRaw('service_id, SUM(quantity) qty')->groupBy('service_id')->pluck('qty', 'service_id');
            foreach ($package->package->items as $item) $item->setAttribute('remaining', max(0, $item->quantity - (int)($used[$item->service_id] ?? 0)));
        }
        foreach ($memberships as $membership) {
            $used = BenefitUsage::where('client_membership_id', $membership->id)
                ->whereBetween('created_at', [$membership->current_period_start->startOfDay(), $membership->current_period_end->endOfDay()])
                ->selectRaw('service_id, SUM(quantity) qty')->groupBy('service_id')->pluck('qty', 'service_id');
            foreach ($membership->plan->items as $item) $item->setAttribute('remaining', max(0, $item->quantity_per_cycle - (int)($used[$item->service_id] ?? 0)));
        }

        $coupons = Coupon::where('company_id', $client->company_id)->where('active', true)
            ->where(fn ($q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
            ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>=', now()))
            ->orderBy('code')->get();
        return ['packages' => $packages, 'memberships' => $memberships, 'account' => $this->account($client), 'settings' => $this->settings($client->company_id), 'coupons' => $coupons];
    }

    public function sellPackage(ServicePackage $package, Client $client, User $user, string $method): ClientPackage
    {
        return DB::transaction(function () use ($package, $client, $user, $method) {
            $this->assertSameCompany($user, $client->company_id, $package->company_id);
            $sale = $this->recordSale($client, $user, 'package', (float)$package->price, $method);
            return ClientPackage::create([
                'company_id'=>$user->company_id,'client_id'=>$client->id,'package_id'=>$package->id,'recurrence_sale_id'=>$sale->id,
                'status'=>'active','purchased_at'=>now(),'expires_at'=>today()->addDays($package->validity_days),
            ]);
        });
    }

    public function sellMembership(MembershipPlan $plan, Client $client, User $user, string $method): ClientMembership
    {
        return DB::transaction(function () use ($plan, $client, $user, $method) {
            $this->assertSameCompany($user, $client->company_id, $plan->company_id);
            ClientMembership::where('company_id',$user->company_id)->where('client_id',$client->id)->where('status','active')->update(['status'=>'expired']);
            $sale = $this->recordSale($client, $user, 'membership', (float)$plan->price, $method);
            return ClientMembership::create([
                'company_id'=>$user->company_id,'client_id'=>$client->id,'membership_plan_id'=>$plan->id,'recurrence_sale_id'=>$sale->id,
                'status'=>'active','started_at'=>today(),'current_period_start'=>today(),'current_period_end'=>today()->addDays($plan->cycle_days - 1),'auto_renew'=>false,
            ]);
        });
    }

    private function recordSale(Client $client, User $user, string $type, float $amount, string $method): RecurrenceSale
    {
        $register = null;
        if ($method === 'cash') {
            $register = $this->cashRegisters->current($user);
            if (! $register) throw ValidationException::withMessages(['cash_register'=>'Abra o caixa antes de receber em dinheiro.']);
        }
        $sale = RecurrenceSale::create([
            'company_id'=>$user->company_id,'branch_id'=>$user->branch_id,'client_id'=>$client->id,'sale_type'=>$type,
            'amount'=>round($amount,2),'payment_method'=>$method,'cash_register_id'=>$register?->id,'paid_at'=>now(),'sold_by_user_id'=>$user->id,
        ]);
        if ($register) CashMovement::create([
            'company_id'=>$user->company_id,'branch_id'=>$user->branch_id,'cash_register_id'=>$register->id,'direction'=>'in','type'=>'sale',
            'amount'=>round($amount,2),'description'=>($type==='package'?'Venda de pacote':'Venda de clube').' - '.$client->name,'created_by_user_id'=>$user->id,
        ]);
        return $sale;
    }

    public function applyCheckoutBenefits(Order $order, Collection $items, array $benefits, User $user): array
    {
        $order->adjustments()->delete();
        BenefitUsage::where('order_id',$order->id)->delete();
        CouponRedemption::where('order_id',$order->id)->delete();
        $subtotal = round((float)$items->sum('total_price'),2);
        $discount = 0.0;

        $packageId = isset($benefits['client_package_id']) ? (int)$benefits['client_package_id'] : 0;
        $membershipId = isset($benefits['client_membership_id']) ? (int)$benefits['client_membership_id'] : 0;
        if ($packageId && $membershipId) throw ValidationException::withMessages(['benefit'=>'Use pacote ou clube por vez, não ambos.']);
        if ($packageId) $discount += $this->applyPackage($order,$items,$packageId,$user);
        if ($membershipId) $discount += $this->applyMembership($order,$items,$membershipId,$user);

        $remaining = max(0, $subtotal - $discount);
        $couponCode = trim((string)($benefits['coupon_code'] ?? ''));
        if ($couponCode !== '') {
            $coupon = Coupon::where('company_id',$user->company_id)->whereRaw('UPPER(code)=?', [Str::upper($couponCode)])->lockForUpdate()->first();
            if (! $coupon || ! $coupon->active) throw ValidationException::withMessages(['coupon_code'=>'Cupom inválido ou inativo.']);
            if ($coupon->starts_at && $coupon->starts_at->isFuture()) throw ValidationException::withMessages(['coupon_code'=>'Este cupom ainda não começou.']);
            if ($coupon->ends_at && $coupon->ends_at->isPast()) throw ValidationException::withMessages(['coupon_code'=>'Este cupom expirou.']);
            if ($remaining + 0.0001 < (float)$coupon->minimum_order_value) throw ValidationException::withMessages(['coupon_code'=>'Valor mínimo do cupom não atingido.']);
            $usedTotal = CouponRedemption::where('coupon_id',$coupon->id)->count();
            $usedClient = CouponRedemption::where('coupon_id',$coupon->id)->where('client_id',$order->client_id)->count();
            if ($coupon->max_redemptions && $usedTotal >= $coupon->max_redemptions) throw ValidationException::withMessages(['coupon_code'=>'Limite total deste cupom atingido.']);
            if ($usedClient >= $coupon->max_per_client) throw ValidationException::withMessages(['coupon_code'=>'Este cliente já atingiu o limite do cupom.']);
            $value = $coupon->discount_type==='percentage' ? round($remaining*((float)$coupon->discount_value/100),2) : (float)$coupon->discount_value;
            if ($coupon->maximum_discount) $value = min($value,(float)$coupon->maximum_discount);
            $value = min($remaining,max(0,$value));
            if ($value > 0) {
                OrderAdjustment::create(['company_id'=>$user->company_id,'order_id'=>$order->id,'type'=>'coupon','amount'=>$value,'description'=>'Cupom '.$coupon->code,'coupon_id'=>$coupon->id]);
                CouponRedemption::create(['company_id'=>$user->company_id,'coupon_id'=>$coupon->id,'client_id'=>$order->client_id,'order_id'=>$order->id,'discount_amount'=>$value,'redeemed_at'=>now()]);
                $discount += $value; $remaining -= $value;
            }
        }

        $points = max(0,(int)($benefits['loyalty_points'] ?? 0));
        if ($points > 0) {
            $setting = $this->settings($user->company_id);
            $account = LoyaltyAccount::where('client_id',$order->client_id)->lockForUpdate()->first() ?: $this->account($order->client);
            if (! $setting->enabled) throw ValidationException::withMessages(['loyalty_points'=>'Fidelidade está desativada.']);
            if ($points < $setting->minimum_redeem_points) throw ValidationException::withMessages(['loyalty_points'=>'Quantidade abaixo do mínimo de resgate.']);
            if ($points > $account->points_balance) throw ValidationException::withMessages(['loyalty_points'=>'Saldo de pontos insuficiente.']);
            $value = min($remaining, round($points*(float)$setting->currency_per_point,2));
            $pointsUsed = min($points, (int)ceil($value / max(0.0001,(float)$setting->currency_per_point)));
            if ($value > 0 && $pointsUsed > 0) {
                $account->decrement('points_balance',$pointsUsed); $account->refresh();
                LoyaltyMovement::create(['company_id'=>$user->company_id,'client_id'=>$order->client_id,'order_id'=>$order->id,'points'=>-$pointsUsed,'balance_after'=>$account->points_balance,'type'=>'redeem','reason'=>'Resgate na comanda #'.$order->id,'created_by_user_id'=>$user->id]);
                OrderAdjustment::create(['company_id'=>$user->company_id,'order_id'=>$order->id,'type'=>'loyalty','amount'=>$value,'description'=>'Resgate de '.$pointsUsed.' pontos','loyalty_points'=>$pointsUsed]);
                $discount += $value;
            }
        }
        return ['subtotal'=>$subtotal,'discount'=>round($discount,2),'total'=>round(max(0,$subtotal-$discount),2)];
    }

    private function applyPackage(Order $order, Collection $items, int $id, User $user): float
    {
        $clientPackage = ClientPackage::with('package.items')->where('company_id',$user->company_id)->where('client_id',$order->client_id)->where('id',$id)->lockForUpdate()->firstOrFail();
        if ($clientPackage->status!=='active' || ($clientPackage->expires_at && $clientPackage->expires_at->lt(today()))) throw ValidationException::withMessages(['client_package_id'=>'Pacote indisponível ou expirado.']);
        $discount=0.0;
        foreach ($clientPackage->package->items as $benefit) {
            $used=(int)BenefitUsage::where('client_package_id',$clientPackage->id)->where('service_id',$benefit->service_id)->sum('quantity');
            $remaining=max(0,$benefit->quantity-$used); if(!$remaining) continue;
            foreach ($items->where('item_type','service')->where('service_id',$benefit->service_id) as $item) {
                $qty=min($remaining,(int)floor((float)$item->quantity)); if(!$qty) continue;
                $value=round((float)$item->unit_price*$qty,2); $discount+=$value; $remaining-=$qty;
                BenefitUsage::create(['company_id'=>$user->company_id,'order_id'=>$order->id,'service_id'=>$benefit->service_id,'client_package_id'=>$clientPackage->id,'quantity'=>$qty]);
            }
        }
        if($discount<=0) throw ValidationException::withMessages(['client_package_id'=>'Este pacote não cobre nenhum serviço desta comanda.']);
        OrderAdjustment::create(['company_id'=>$user->company_id,'order_id'=>$order->id,'type'=>'package','amount'=>$discount,'description'=>'Pacote '.$clientPackage->package->name,'client_package_id'=>$clientPackage->id]);
        $remainingEntitlements=$clientPackage->package->items->sum(function($benefit) use($clientPackage){$used=(int)BenefitUsage::where('client_package_id',$clientPackage->id)->where('service_id',$benefit->service_id)->sum('quantity');return max(0,$benefit->quantity-$used);});
        if($remainingEntitlements<=0) $clientPackage->update(['status'=>'exhausted']);
        return round($discount,2);
    }

    private function applyMembership(Order $order, Collection $items, int $id, User $user): float
    {
        $membership=ClientMembership::with('plan.items')->where('company_id',$user->company_id)->where('client_id',$order->client_id)->where('id',$id)->lockForUpdate()->firstOrFail();
        if($membership->status!=='active'||$membership->current_period_end->lt(today())) throw ValidationException::withMessages(['client_membership_id'=>'Clube indisponível ou fora do ciclo atual.']);
        $discount=0.0;
        foreach($membership->plan->items as $benefit){
            $used=(int)BenefitUsage::where('client_membership_id',$membership->id)->where('service_id',$benefit->service_id)->whereBetween('created_at',[$membership->current_period_start->startOfDay(),$membership->current_period_end->endOfDay()])->sum('quantity');
            $remaining=max(0,$benefit->quantity_per_cycle-$used); if(!$remaining) continue;
            foreach($items->where('item_type','service')->where('service_id',$benefit->service_id) as $item){$qty=min($remaining,(int)floor((float)$item->quantity));if(!$qty)continue;$value=round((float)$item->unit_price*$qty,2);$discount+=$value;$remaining-=$qty;BenefitUsage::create(['company_id'=>$user->company_id,'order_id'=>$order->id,'service_id'=>$benefit->service_id,'client_membership_id'=>$membership->id,'quantity'=>$qty]);}
        }
        if($discount<=0) throw ValidationException::withMessages(['client_membership_id'=>'O clube não possui uso disponível para os serviços desta comanda.']);
        OrderAdjustment::create(['company_id'=>$user->company_id,'order_id'=>$order->id,'type'=>'membership','amount'=>$discount,'description'=>'Clube '.$membership->plan->name,'client_membership_id'=>$membership->id]);
        return round($discount,2);
    }

    public function rewardAfterCheckout(Order $order, User $user): void
    {
        $setting=$this->settings($order->company_id); if(!$setting->enabled) return;
        $account=LoyaltyAccount::where('client_id',$order->client_id)->lockForUpdate()->first() ?: $this->account($order->client);
        $points=(int)floor((float)$order->total*(float)$setting->points_per_currency);
        if($points>0){$account->increment('points_balance',$points);$account->increment('lifetime_earned',$points);$account->refresh();LoyaltyMovement::create(['company_id'=>$order->company_id,'client_id'=>$order->client_id,'order_id'=>$order->id,'points'=>$points,'balance_after'=>$account->points_balance,'type'=>'earn','reason'=>'Pontos da comanda #'.$order->id,'created_by_user_id'=>$user->id]);}
        $referral=Referral::where('company_id',$order->company_id)->where('referred_client_id',$order->client_id)->where('status','pending')->lockForUpdate()->first();
        if($referral && Order::where('company_id',$order->company_id)->where('client_id',$order->client_id)->where('status','closed')->where('id','!=',$order->id)->doesntExist()){
            $this->grantPoints($referral->referrer_client_id,$setting->referrer_reward_points,$order,'Indicação convertida',$user);
            $this->grantPoints($referral->referred_client_id,$setting->referred_reward_points,$order,'Bônus de primeira visita indicada',$user);
            $referral->update(['status'=>'rewarded','rewarded_order_id'=>$order->id,'rewarded_at'=>now()]);
        }
    }

    private function grantPoints(int $clientId,int $points,Order $order,string $reason,User $user):void
    {
        if($points<=0)return; $client=Client::findOrFail($clientId);$account=$this->account($client);$account->increment('points_balance',$points);$account->increment('lifetime_earned',$points);$account->refresh();LoyaltyMovement::create(['company_id'=>$order->company_id,'client_id'=>$clientId,'order_id'=>$order->id,'points'=>$points,'balance_after'=>$account->points_balance,'type'=>'referral','reason'=>$reason,'created_by_user_id'=>$user->id]);
    }

    public function createReferral(Client $referrer, Client $referred, User $user): Referral
    {
        $this->assertSameCompany($user,$referrer->company_id,$referred->company_id);
        if($referrer->id===$referred->id) throw ValidationException::withMessages(['referred_client_id'=>'Cliente não pode indicar a si mesmo.']);
        return Referral::firstOrCreate(['referred_client_id'=>$referred->id],[
            'company_id'=>$user->company_id,'referrer_client_id'=>$referrer->id,'code'=>'PR'.str_pad((string)$referrer->id,5,'0',STR_PAD_LEFT).Str::upper(Str::random(5)),'status'=>'pending',
        ]);
    }

    private function assertSameCompany(User $user, int ...$companyIds): void
    {
        foreach($companyIds as $id) abort_unless($id===$user->company_id,404);
    }
}
