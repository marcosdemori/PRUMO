<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\OnboardingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class OnboardingController extends Controller
{
    public function index(OnboardingService $onboarding): View
    {
        $user = Auth::user(); $this->authorizeManager($user);
        $state = $onboarding->status($user->company_id);
        return view('onboarding.index', compact('state'));
    }

    public function updateProfile(Request $request, OnboardingService $onboarding): RedirectResponse
    {
        $user = Auth::user(); $this->authorizeManager($user);
        $data = $request->validate([
            'public_phone'=>['required','string','max:30'], 'public_whatsapp'=>['nullable','string','max:30'],
            'public_email'=>['nullable','email','max:150'], 'city'=>['required','string','max:100'],
            'state'=>['required','string','size:2','regex:/^[A-Za-z]{2}$/'], 'tagline'=>['nullable','string','max:160'],
            'booking_intro'=>['nullable','string','max:600'], 'booking_enabled'=>['nullable','boolean'],
        ]);
        $data['state'] = strtoupper($data['state']);
        $data['booking_enabled'] = $request->boolean('booking_enabled');
        $profile = $onboarding->profile($user->company_id);
        $profile->update($data);
        return back()->with('success','Perfil público atualizado.');
    }

    public function complete(OnboardingService $onboarding): RedirectResponse
    {
        $user = Auth::user(); $this->authorizeManager($user);
        $state = $onboarding->status($user->company_id);
        if (! $state['ready']) {
            $missing = collect($state['items'])->filter(fn($item)=>!$item['done'])->pluck('label')->implode(', ');
            throw ValidationException::withMessages(['onboarding'=>'Conclua antes: '.$missing.'.']);
        }
        $state['profile']->update(['onboarding_completed_at'=>now(),'onboarding_completed_by_user_id'=>$user->id]);
        return redirect()->route('dashboard')->with('success','Implantação concluída. Sua barbearia está pronta para operar no PRUMO.');
    }

    private function authorizeManager(User $user): void { abort_unless(in_array($user->role,['owner','admin'],true),403); }
}
