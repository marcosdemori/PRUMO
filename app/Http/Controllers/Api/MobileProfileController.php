<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ClientMembership;
use App\Models\ClientPackage;
use App\Models\LoyaltyAccount;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MobileProfileController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $client=$request->attributes->get('mobileClient'); $account=$request->attributes->get('mobileAccount');
        return response()->json(['client'=>$client,'account'=>['email'=>$account->email,'last_login_at'=>$account->last_login_at]]);
    }

    public function update(Request $request): JsonResponse
    {
        $client=$request->attributes->get('mobileClient');
        $data=$request->validate(['name'=>['required','string','max:120'],'phone'=>['required','string','max:30'],'birth_date'=>['nullable','date','before:today'],'marketing_opt_in'=>['nullable','boolean']]);
        $data['marketing_opt_in']=$request->boolean('marketing_opt_in');
        $data['marketing_opt_in_at']=$data['marketing_opt_in']?($client->marketing_opt_in_at??now()):null;
        $data['marketing_opt_out_at']=$data['marketing_opt_in']?null:now();
        $client->update($data);
        return response()->json(['message'=>'Perfil atualizado.','client'=>$client->fresh()]);
    }

    public function benefits(Request $request): JsonResponse
    {
        $client=$request->attributes->get('mobileClient');
        $loyalty=LoyaltyAccount::where('company_id',$client->company_id)->where('client_id',$client->id)->first();
        $packages=ClientPackage::with('package.items.service')->where('company_id',$client->company_id)->where('client_id',$client->id)->whereIn('status',['active','exhausted'])->latest()->limit(20)->get();
        $memberships=ClientMembership::with('plan.items.service')->where('company_id',$client->company_id)->where('client_id',$client->id)->whereIn('status',['active','past_due'])->latest()->limit(20)->get();
        return response()->json(['points'=>(int)($loyalty?->points_balance??0),'packages'=>$packages,'memberships'=>$memberships]);
    }
}
