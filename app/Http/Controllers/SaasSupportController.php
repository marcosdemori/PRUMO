<?php
namespace App\Http\Controllers;

use Illuminate\View\View;

class SaasSupportController extends Controller
{
    public function index(): View
    {
        return view('platform.saas-support');
    }
}
