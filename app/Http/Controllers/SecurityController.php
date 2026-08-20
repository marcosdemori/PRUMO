<?php

namespace App\Http\Controllers;

use App\Models\SecurityEvent;
use App\Models\TenantAuditLog;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class SecurityController extends Controller
{
    public function index(): View
    {
        $companyId=Auth::user()->company_id;
        $securityEvents=SecurityEvent::where('company_id',$companyId)->orWhere(function($q) use($companyId){$q->whereNull('company_id')->whereIn('email',\App\Models\User::where('company_id',$companyId)->pluck('email'));})->latest('created_at')->limit(60)->get();
        $auditLogs=TenantAuditLog::with('user')->where('company_id',$companyId)->latest('created_at')->limit(80)->get();
        $users=\App\Models\User::where('company_id',$companyId)->orderBy('name')->get();
        return view('security.index',compact('securityEvents','auditLogs','users'));
    }
}
