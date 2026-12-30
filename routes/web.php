<?php

use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\RateController as AdminRateController;
use App\Http\Controllers\Admin\ReportsController as AdminReportsController;
use App\Http\Controllers\Admin\RouteController as AdminRouteController;
use App\Http\Controllers\Admin\StaffController as AdminStaffController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\Customer\AlertController as CustomerAlertController;
use App\Http\Controllers\Customer\ConsolidationController as CustomerConsolidationController;
use App\Http\Controllers\Customer\DashboardController as CustomerDashboardController;
use App\Http\Controllers\Customer\ParcelController as CustomerParcelController;
use App\Http\Controllers\Customer\PaymentController as CustomerPaymentController;
use App\Http\Controllers\Customer\PreAlertController as CustomerPreAlertController;
use App\Http\Controllers\Customer\ProfileController as CustomerProfileController;
use App\Http\Controllers\PublicController;
use App\Http\Controllers\QuoteController;
use App\Http\Controllers\SecureFileController;
use App\Http\Controllers\Staff\ConsolidationController as StaffConsolidationController;
use App\Http\Controllers\Staff\DashboardController as StaffDashboardController;
use App\Http\Controllers\Staff\MessageController as StaffMessageController;
use App\Http\Controllers\Staff\ParcelController as StaffParcelController;
use App\Http\Controllers\Staff\ReceiveController as StaffReceiveController;
use Illuminate\Support\Facades\Route;

// Public pages
Route::get('/', [PublicController::class, 'home'])->name('home');
Route::get('/services', [PublicController::class, 'services'])->name('services');

Route::get('/quote', [QuoteController::class, 'show'])->name('quote.show');
Route::post('/quote', [QuoteController::class, 'calculate'])->middleware('throttle:quote')->name('quote.calculate');

Route::get('/track', [PublicController::class, 'trackForm'])->middleware('throttle:tracking')->name('track.form');
Route::get('/track/{trackingNumber}', [PublicController::class, 'trackShow'])->middleware('throttle:tracking')->name('track.show');

// Support chat (visitors and signed-in customers)
Route::get('/support', [ChatController::class, 'index'])->name('support.show');
Route::post('/support/message', [ChatController::class, 'send'])->middleware('throttle:chat')->name('support.message');
Route::get('/support/messages', [ChatController::class, 'messages'])->middleware('throttle:chat')->name('support.messages');

// Sign in and registration
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login')->name('login.store');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:register')->name('register.store');
    Route::get('/forgot-password', [AuthController::class, 'showForgot'])->name('password.request');
    Route::post('/forgot-password', [AuthController::class, 'sendResetLink'])->middleware('throttle:forgot-password')->name('password.email');
    Route::get('/reset-password/{token}', [AuthController::class, 'showReset'])->name('password.reset');
    Route::post('/reset-password', [AuthController::class, 'resetPassword'])->middleware('throttle:forgot-password')->name('password.update');
});

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// Private files: arrival photos and signatures
Route::middleware('auth')->group(function () {
    Route::get('/files/parcel-photos/{photo}', [SecureFileController::class, 'photo'])->name('files.photo');
    Route::get('/files/signatures/{proof}', [SecureFileController::class, 'signature'])->name('files.signature');
});

// Customer area
Route::prefix('app')->name('customer.')->middleware(['auth', 'role:customer'])->group(function () {
    Route::get('/', [CustomerDashboardController::class, 'index'])->name('dashboard');

    Route::get('/parcels', [CustomerParcelController::class, 'index'])->name('parcels.index');
    Route::get('/parcels/{parcel}', [CustomerParcelController::class, 'show'])->name('parcels.show');
    Route::post('/parcels/{parcel}/delivery-code', [CustomerParcelController::class, 'requestDeliveryCode'])
        ->middleware('throttle:delivery-code')->name('parcels.delivery-code');

    Route::get('/parcels/{parcel}/pay', [CustomerPaymentController::class, 'create'])->name('payments.create');
    Route::post('/parcels/{parcel}/pay', [CustomerPaymentController::class, 'store'])
        ->middleware('throttle:payment')->name('payments.store');
    Route::get('/payments', [CustomerPaymentController::class, 'index'])->name('payments.index');
    Route::get('/receipts/{receipt}', [CustomerPaymentController::class, 'showReceipt'])->name('receipts.show');

    Route::get('/pre-alerts', [CustomerPreAlertController::class, 'index'])->name('prealerts.index');
    Route::post('/pre-alerts', [CustomerPreAlertController::class, 'store'])->name('prealerts.store');
    Route::post('/pre-alerts/{preAlert}/cancel', [CustomerPreAlertController::class, 'cancel'])->name('prealerts.cancel');

    Route::get('/consolidations', [CustomerConsolidationController::class, 'index'])->name('consolidations.index');
    Route::post('/consolidations/preview', [CustomerConsolidationController::class, 'preview'])->name('consolidations.preview');
    Route::post('/consolidations', [CustomerConsolidationController::class, 'store'])->name('consolidations.store');

    Route::get('/alerts', [CustomerAlertController::class, 'index'])->name('alerts.index');
    Route::post('/alerts/read-all', [CustomerAlertController::class, 'readAll'])->name('alerts.read-all');
    Route::post('/alerts/preferences', [CustomerAlertController::class, 'preferences'])->name('alerts.preferences');
    Route::post('/alerts/{notification}/read', [CustomerAlertController::class, 'read'])->name('alerts.read');

    Route::get('/profile', [CustomerProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [CustomerProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [CustomerProfileController::class, 'password'])->name('profile.password');
});

// Staff area
Route::prefix('staff')->name('staff.')->middleware(['auth', 'role:staff'])->group(function () {
    Route::get('/', [StaffDashboardController::class, 'index'])->name('dashboard');

    Route::get('/receive', [StaffReceiveController::class, 'create'])->name('receive.create');
    Route::post('/receive', [StaffReceiveController::class, 'store'])->name('receive.store');

    Route::get('/parcels/{parcel}', [StaffParcelController::class, 'show'])->name('parcels.show');
    Route::post('/parcels/{parcel}/status', [StaffParcelController::class, 'updateStatus'])->name('parcels.status');
    Route::post('/parcels/{parcel}/delay', [StaffParcelController::class, 'setDelay'])->name('parcels.delay');
    Route::post('/parcels/{parcel}/reminder', [StaffParcelController::class, 'reminder'])->name('parcels.reminder');
    Route::post('/parcels/{parcel}/delivery-code', [StaffParcelController::class, 'requestCode'])
        ->middleware('throttle:delivery-code')->name('parcels.delivery-code');
    Route::post('/parcels/{parcel}/verify-code', [StaffParcelController::class, 'verifyCode'])
        ->middleware('throttle:verify-code')->name('parcels.verify-code');
    Route::post('/parcels/{parcel}/signature', [StaffParcelController::class, 'signature'])->name('parcels.signature');

    Route::get('/consolidations', [StaffConsolidationController::class, 'index'])->name('consolidations.index');
    Route::post('/consolidations/{consolidation}/approve', [StaffConsolidationController::class, 'approve'])->name('consolidations.approve');
    Route::post('/consolidations/{consolidation}/cancel', [StaffConsolidationController::class, 'cancel'])->name('consolidations.cancel');

    Route::get('/messages', [StaffMessageController::class, 'index'])->name('messages.index');
    Route::get('/messages/{conversation}', [StaffMessageController::class, 'show'])->name('messages.show');
    Route::post('/messages/{conversation}/reply', [StaffMessageController::class, 'reply'])->name('messages.reply');
    Route::post('/messages/{conversation}/close', [StaffMessageController::class, 'close'])->name('messages.close');
});

// Admin area
Route::prefix('admin')->name('admin.')->middleware(['auth', 'role:admin'])->group(function () {
    Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');

    Route::get('/staff', [AdminStaffController::class, 'index'])->name('staff.index');
    Route::post('/staff', [AdminStaffController::class, 'store'])->name('staff.store');
    Route::post('/staff/{user}/update', [AdminStaffController::class, 'update'])->name('staff.update');

    Route::get('/routes', [AdminRouteController::class, 'index'])->name('routes.index');
    Route::post('/routes', [AdminRouteController::class, 'store'])->name('routes.store');
    Route::post('/routes/{route}/update', [AdminRouteController::class, 'update'])->name('routes.update');
    Route::post('/routes/{route}/schedules', [AdminRouteController::class, 'storeSchedule'])->name('schedules.store');
    Route::post('/schedules/{schedule}/update', [AdminRouteController::class, 'updateSchedule'])->name('schedules.update');

    Route::get('/rates', [AdminRateController::class, 'index'])->name('rates.index');
    Route::post('/rates', [AdminRateController::class, 'store'])->name('rates.store');
    Route::post('/rates/{rate}/update', [AdminRateController::class, 'update'])->name('rates.update');
    Route::post('/rates/{rate}/toggle', [AdminRateController::class, 'toggle'])->name('rates.toggle');

    Route::get('/reports', [AdminReportsController::class, 'index'])->name('reports.index');
    Route::get('/reports/parcels.csv', [AdminReportsController::class, 'exportParcels'])->name('reports.parcels');
});
