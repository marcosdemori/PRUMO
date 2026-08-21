<?php
namespace App\Http\Controllers;
use App\Models\SaasNotification;
use Illuminate\View\View;
class SaasNotificationsController extends Controller { public function index(): View { $notifications=SaasNotification::latest()->limit(200)->get(); return view('platform.notifications',compact('notifications')); } }
