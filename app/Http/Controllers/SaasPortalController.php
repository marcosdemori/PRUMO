<?php
namespace App\Http\Controllers;

use Illuminate\View\View;

class SaasPortalController extends Controller
{
    public function index(): View
    {
        return view('account.saas-portal');
    }
}
