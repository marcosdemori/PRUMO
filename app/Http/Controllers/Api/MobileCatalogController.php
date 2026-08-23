<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\Professional;
use App\Models\Service;
use App\Services\AvailabilityService;
use App\Services\SaasService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MobileCatalogController extends Controller
{
    public function status(): JsonResponse
    {
        return response()->json([
            'ok'=>true,
            'version'=>config('prumo.version'),
            'api'=>'v1/mobile',
            'api_revision'=>1,
        ], 200, ['Cache-Control'=>'no-store']);
    }

    public function companies(Request $request, SaasService $saas): JsonResponse
    {
        $query=Company::with('profile')->where('active',true)->whereHas('profile',fn($q)=>$q->where('booking_enabled',true));
        if ($search=trim((string)$request->query('q'))) {
            $like='%'.str_replace(['%','_'],['\\%','\\_'],$search).'%';
            $query->where(fn($q)=>$q->where('name','like',$like)->orWhere('slug','like',$like));
        }
        $items=$query->orderBy('name')->limit(30)->get()->filter(fn($company)=>$saas->canAccess($company))->values()->map(fn($company)=>[
            'name'=>$company->name,'slug'=>$company->slug,'city'=>$company->profile?->city,'state'=>$company->profile?->state,'tagline'=>$company->profile?->tagline,
        ]);
        return response()->json(['companies'=>$items]);
    }

    public function bootstrap(Request $request): JsonResponse
    {
        $company=$request->attributes->get('mobileCompany'); $client=$request->attributes->get('mobileClient');
        $services=Service::where('company_id',$company->id)->where('active',true)->orderBy('name')->get(['id','name','duration_minutes','price']);
        $professionals=Professional::where('company_id',$company->id)->where('active',true)->withAvg('reviews','rating')->withCount('reviews')->orderBy('name')->get(['id','name','color']);
        return response()->json(['version'=>config('prumo.version'),'company'=>['id'=>$company->id,'name'=>$company->name,'slug'=>$company->slug,'profile'=>$company->profile],'client'=>$client,'services'=>$services,'professionals'=>$professionals]);
    }

    public function slots(Request $request, AvailabilityService $availability): JsonResponse
    {
        $company=$request->attributes->get('mobileCompany');
        abort_unless($company->profile?->booking_enabled ?? true,403,'Agendamento online temporariamente indisponível.');
        $data=$request->validate(['professional_id'=>['required','integer'],'service_id'=>['required','integer'],'date'=>['required','date','after_or_equal:today']]);
        $professional=Professional::where('company_id',$company->id)->where('active',true)->findOrFail($data['professional_id']);
        $service=Service::where('company_id',$company->id)->where('active',true)->findOrFail($data['service_id']);
        $date=Carbon::parse($data['date'])->startOfDay();
        abort_if($date->gt(now()->addDays(60)->startOfDay()),422,'Escolha uma data nos próximos 60 dias.');
        return response()->json(['slots'=>$availability->slots($professional,$service,$date)->map(fn($slot)=>$slot->toIso8601String())->values()]);
    }

    public function anySlots(Request $request, AvailabilityService $availability): JsonResponse
    {
        $company=$request->attributes->get('mobileCompany');
        abort_unless($company->profile?->booking_enabled ?? true,403,'Agendamento online temporariamente indisponível.');
        $data=$request->validate(['service_id'=>['required','integer'],'date'=>['required','date','after_or_equal:today']]);
        $service=Service::where('company_id',$company->id)->where('active',true)->findOrFail($data['service_id']);
        $date=Carbon::parse($data['date'])->startOfDay();
        abort_if($date->gt(now()->addDays(60)->startOfDay()),422,'Escolha uma data nos próximos 60 dias.');
        $professionals=Professional::where('company_id',$company->id)->where('active',true)->orderBy('name')->get();
        $slots=$professionals->flatMap(fn($professional)=>$availability->slots($professional,$service,$date)->map(fn($slot)=>[
            'starts_at'=>$slot->toIso8601String(),'professional'=>['id'=>$professional->id,'name'=>$professional->name,'color'=>$professional->color],
        ]))->sortBy('starts_at')->unique('starts_at')->values();
        return response()->json(['slots'=>$slots]);
    }
}
