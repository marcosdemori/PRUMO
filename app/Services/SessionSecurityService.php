<?php

namespace App\Services;

use App\Models\ClientAppAccount;
use App\Models\Company;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SessionSecurityService
{
    public function revokeUser(User $user, bool $rotateRememberToken = true): void
    {
        $user->appTokens()->delete();
        if ($rotateRememberToken) {
            $user->forceFill(['remember_token'=>Str::random(60)])->save();
        }
        try { DB::table('sessions')->where('user_id',$user->id)->delete(); } catch (\Throwable) {}
    }

    public function revokeCompany(Company $company): void
    {
        User::where('company_id',$company->id)->get()->each(fn(User $user) => $this->revokeUser($user));
        ClientAppAccount::where('company_id',$company->id)->get()->each(function (ClientAppAccount $account) {
            $account->tokens()->delete();
        });
    }
}
