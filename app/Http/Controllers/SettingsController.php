<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\User;
use App\Services\SaasService;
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
        $users = User::with('branch')->where('company_id',$current->company_id)->orderBy('name')->get();
        $subscription = $saas->subscription($current->company_id); $usage = $saas->usage($current->company_id);
        return view('settings.index', compact('branches','users','subscription','usage'));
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
        ]);
        if ($data['role']==='owner' && $current->role!=='owner') abort(403);
        DB::transaction(function () use ($saas,$current,$data) {
            $saas->assertCanCreateUser($current->company_id);
            $branch = Branch::where('company_id',$current->company_id)->where('active',true)->findOrFail($data['branch_id']);
            User::create(['company_id'=>$current->company_id,'branch_id'=>$branch->id,'name'=>$data['name'],'email'=>$data['email'],'password'=>Hash::make($data['password']),'role'=>$data['role'],'active'=>true]);
        });
        return back()->with('success','Acesso criado.');
    }

    public function toggleUser(Request $request, User $user, SaasService $saas): RedirectResponse
    {
        $current = Auth::user(); $this->authorizeManager($current);
        abort_unless($user->company_id===$current->company_id,404);
        if ($user->id===$current->id) throw ValidationException::withMessages(['user'=>'Você não pode desativar seu próprio acesso.']);
        if ($user->role==='owner' && $current->role!=='owner') abort(403);
        $data = $request->validate(['active'=>['required','boolean']]); $activate=(bool)$data['active'];
        DB::transaction(function () use ($activate,$user,$saas,$current) {
            if ($activate && ! $user->active) $saas->assertCanCreateUser($current->company_id);
            $user->update(['active'=>$activate]);
        });
        return back()->with('success',$activate?'Acesso reativado.':'Acesso desativado.');
    }

    private function authorizeManager(User $user): void { abort_unless(in_array($user->role,['owner','admin'],true),403); }
}
