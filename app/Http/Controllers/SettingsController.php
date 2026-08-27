<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\CompanyPaymentSetting;
use App\Models\User;
use App\Models\Professional;
use App\Services\SaasService;
use App\Services\SessionSecurityService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function index(SaasService $saas): View
    {
        $current = Auth::user(); $this->authorizeManager($current);
        $branches = Branch::where('company_id',$current->company_id)->orderBy('name')->get();
        $users = User::with(['branch','professional'])->where('company_id',$current->company_id)->orderBy('name')->get();
        $professionals = Professional::where('company_id',$current->company_id)->where('active',true)->orderBy('name')->get();
        $subscription = $saas->subscription($current->company_id); $usage = $saas->usage($current->company_id);
        $paymentSetting = CompanyPaymentSetting::where('company_id', $current->company_id)->first();
        return view('settings.index', compact('branches','users','professionals','subscription','usage','paymentSetting'));
    }

    public function storeBranch(Request $request, SaasService $saas): RedirectResponse
    {
        $current = Auth::user(); $this->authorizeManager($current);
        $data = $request->validate(['name'=>['required','string','max:120'],'phone'=>['nullable','string','max:30'],'address'=>['nullable','string','max:255']]);
        DB::transaction(function () use ($saas,$current,$data) { $saas->assertCanCreateBranch($current->company_id); Branch::create(['company_id'=>$current->company_id,...$data,'active'=>true]); });
        return back()->with('success','Unidade cadastrada.');
    }

    public function storeUser(Request $request, SaasService $saas): RedirectResponse
    {
        $current = Auth::user(); $this->authorizeManager($current);
        $data = $request->validate([
            'name'=>['required','string','max:120'],'email'=>['required','email','max:150','unique:users,email'],
            'password'=>['required', Password::min(12)->mixedCase()->numbers()->symbols(), 'max:100'],'branch_id'=>['required','integer'],
            'role'=>['required',Rule::in(['owner','admin','reception','barber'])],
            'professional_id'=>['nullable','integer'],
        ]);
        if ($data['role']==='owner' && $current->role!=='owner') abort(403);
        DB::transaction(function () use ($saas,$current,$data) {
            $saas->assertCanCreateUser($current->company_id);
            $branch = Branch::where('company_id',$current->company_id)->where('active',true)->findOrFail($data['branch_id']);
            $user=User::create(['company_id'=>$current->company_id,'branch_id'=>$branch->id,'name'=>$data['name'],'email'=>$data['email'],'password'=>Hash::make($data['password']),'role'=>$data['role'],'active'=>true]);
            if (! empty($data['professional_id'])) {
                if ($data['role']!=='barber') throw ValidationException::withMessages(['professional_id'=>'O vínculo de agenda é exclusivo para o perfil Barbeiro.']);
                $professional=Professional::where('company_id',$current->company_id)->where('active',true)->findOrFail($data['professional_id']);
                if ($professional->user_id) throw ValidationException::withMessages(['professional_id'=>'Este profissional já possui um acesso vinculado.']);
                $professional->update(['user_id'=>$user->id]);
            }
        });
        return back()->with('success','Acesso criado.');
    }

    public function toggleUser(Request $request, User $user, SaasService $saas, SessionSecurityService $sessions): RedirectResponse
    {
        $current = Auth::user(); $this->authorizeManager($current);
        abort_unless($user->company_id===$current->company_id,404);
        if ($user->id===$current->id) throw ValidationException::withMessages(['user'=>'Você não pode desativar seu próprio acesso.']);
        if ($user->role==='owner' && $current->role!=='owner') abort(403);
        $data = $request->validate(['active'=>['required','boolean']]); $activate=(bool)$data['active'];
        if (! $activate && $user->role==='owner') {
            $otherActiveOwners = User::where('company_id',$current->company_id)->where('role','owner')->where('active',true)->whereKeyNot($user->id)->count();
            if ($otherActiveOwners === 0) throw ValidationException::withMessages(['user'=>'Mantenha pelo menos um proprietário ativo na empresa.']);
        }
        DB::transaction(function () use ($activate,$user,$saas,$current,$sessions) {
            if ($activate && ! $user->active) $saas->assertCanCreateUser($current->company_id);
            $user->update(['active'=>$activate]);
            if (! $activate) $sessions->revokeUser($user);
        });
        return back()->with('success',$activate?'Acesso reativado.':'Acesso desativado.');
    }

    public function updatePayments(Request $request): RedirectResponse
    {
        $current = Auth::user(); $this->authorizeManager($current);
        $data = $request->validate([
            'current_password' => ['required','current_password'],
            'mercadopago_pix_enabled' => ['nullable','boolean'],
            'mercadopago_access_token' => ['nullable','string','max:5000'],
        ]);
        $setting = CompanyPaymentSetting::firstOrNew(['company_id' => $current->company_id]);
        $enabled = $request->boolean('mercadopago_pix_enabled');
        $token = trim((string) ($data['mercadopago_access_token'] ?? ''));
        if ($enabled && $token === '' && blank($setting->mercadopago_access_token)) {
            throw ValidationException::withMessages(['mercadopago_access_token' => 'Informe a chave de acesso do Mercado Pago da própria barbearia antes de ativar o PIX integrado.']);
        }
        $setting->mercadopago_pix_enabled = $enabled;
        if ($token !== '') $setting->mercadopago_access_token = $token;
        $setting->save();
        return back()->with('success', 'Configuração de pagamento atualizada.');
    }

    public function linkProfessional(Request $request, User $user): RedirectResponse
    {
        $current=Auth::user(); $this->authorizeManager($current);
        abort_unless($user->company_id===$current->company_id,404);
        abort_unless($user->role==='barber',422);
        $data=$request->validate(['professional_id'=>['nullable','integer']]);
        DB::transaction(function () use ($data,$user,$current) {
            Professional::where('company_id',$current->company_id)->where('user_id',$user->id)->update(['user_id'=>null]);
            if (! empty($data['professional_id'])) {
                $professional=Professional::where('company_id',$current->company_id)->where('active',true)->findOrFail($data['professional_id']);
                if ($professional->user_id && $professional->user_id!==$user->id) throw ValidationException::withMessages(['professional_id'=>'Este profissional já está vinculado a outro acesso.']);
                $professional->update(['user_id'=>$user->id]);
            }
        });
        return back()->with('success','Agenda do aplicativo atualizada.');
    }

    private function authorizeManager(User $user): void { abort_unless(in_array($user->role,['owner','admin'],true),403); }
}
