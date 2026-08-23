<?php

use App\Http\Controllers\Api\MobileAppointmentController;
use App\Http\Controllers\Api\MobileAccessController;
use App\Http\Controllers\Api\MobileAuthController;
use App\Http\Controllers\Api\MobileCatalogController;
use App\Http\Controllers\Api\MobileProfileController;
use App\Http\Controllers\Api\StaffMobileController;
use App\Http\Controllers\AutomationInboundController;
use Illuminate\Support\Facades\Route;


Route::post('/v1/automation/inbound/{company:slug}', AutomationInboundController::class)
    ->middleware('throttle:60,1')->name('automation.inbound');

Route::prefix('v1/mobile')->middleware('throttle:120,1')->group(function () {
    Route::get('/status', [MobileCatalogController::class,'status'])->middleware('throttle:30,1');
    Route::get('/companies', [MobileCatalogController::class,'companies'])->middleware('throttle:30,1');
    Route::post('/auth/register', [MobileAuthController::class,'register'])->middleware('throttle:mobile-auth');
    Route::post('/auth/verify', [MobileAuthController::class,'verify'])->middleware('throttle:mobile-auth');
    Route::post('/auth/resend', [MobileAuthController::class,'resend'])->middleware('throttle:mobile-auth');
    Route::post('/auth/login', [MobileAuthController::class,'login'])->middleware('throttle:mobile-auth');
    Route::post('/auth/google/exchange', [MobileAuthController::class,'googleExchange'])->middleware('throttle:mobile-auth');
    Route::post('/auth/password/request', [MobileAccessController::class,'requestClientReset'])->middleware('throttle:mobile-auth');
    Route::post('/auth/password/reset', [MobileAccessController::class,'resetClient'])->middleware('throttle:mobile-auth');

    Route::middleware('client.app')->group(function () {
        Route::post('/auth/logout', [MobileAuthController::class,'logout']);
        Route::get('/bootstrap', [MobileCatalogController::class,'bootstrap']);
        Route::get('/slots', [MobileCatalogController::class,'slots']);
        Route::get('/slots/any', [MobileCatalogController::class,'anySlots']);
        Route::get('/appointments', [MobileAppointmentController::class,'index']);
        Route::post('/appointments', [MobileAppointmentController::class,'store']);
        Route::post('/appointments/{appointment}/cancel', [MobileAppointmentController::class,'cancel']);
        Route::post('/appointments/{appointment}/review', [MobileAppointmentController::class,'review']);
        Route::get('/profile', [MobileProfileController::class,'show']);
        Route::put('/profile', [MobileProfileController::class,'update']);
        Route::get('/benefits', [MobileProfileController::class,'benefits']);
        Route::post('/devices', [MobileAccessController::class,'registerClientDevice']);
    });
});

Route::prefix('v1/mobile/staff')->middleware('throttle:120,1')->group(function () {
    Route::post('/auth/login',[StaffMobileController::class,'login'])->middleware('throttle:mobile-auth');
    Route::post('/auth/google/exchange',[StaffMobileController::class,'googleExchange'])->middleware('throttle:mobile-auth');
    Route::post('/auth/password/request',[MobileAccessController::class,'requestStaffReset'])->middleware('throttle:mobile-auth');
    Route::post('/auth/password/reset',[MobileAccessController::class,'resetStaff'])->middleware('throttle:mobile-auth');
    Route::middleware('staff.app')->group(function () {
        Route::post('/auth/logout',[StaffMobileController::class,'logout']);
        Route::get('/bootstrap',[StaffMobileController::class,'bootstrap']);
        Route::get('/agenda',[StaffMobileController::class,'agenda']);
        Route::get('/commissions',[StaffMobileController::class,'commissions']);
        Route::post('/appointments/{appointment}/action',[StaffMobileController::class,'action']);
        Route::get('/appointments/{appointment}/order',[StaffMobileController::class,'order']);
        Route::post('/appointments/{appointment}/order/items',[StaffMobileController::class,'addOrderItem']);
        Route::delete('/appointments/{appointment}/order/items/{item}',[StaffMobileController::class,'removeOrderItem']);
        Route::post('/appointments/{appointment}/order/finalize',[StaffMobileController::class,'finalizeOrder']);
        Route::post('/devices',[MobileAccessController::class,'registerStaffDevice']);
    });
});
