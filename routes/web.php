<?php

use App\Http\Controllers\Admin\AdminCampaignController;
use App\Http\Controllers\Admin\AdminCollectionReportController;
use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\AdminDonationController;
use App\Http\Controllers\Admin\AdminUserController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\BkashPaymentController;
use App\Http\Controllers\CampaignBookmarkController;
use App\Http\Controllers\CampaignController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DonationReceiptController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\SupportController;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/campaigns', [CampaignController::class, 'index'])->name('campaigns.index');
Route::get('/campaigns/{campaign}', [CampaignController::class, 'show'])->name('campaigns.show');
Route::get('/campaigns.json', [CampaignController::class, 'json'])->name('campaigns.json');

Route::middleware('guest')->group(function () {
    Route::get('/signin', [AuthController::class, 'showSignin'])->name('signin');
    Route::post('/signin', [AuthController::class, 'signin'])->middleware(['throttle:signin', 'auth.session'])->name('signin.attempt');
    Route::get('/signup', [AuthController::class, 'showSignup'])->name('signup');
    Route::post('/signup', [AuthController::class, 'signup'])->middleware('throttle:registration')->name('signup.store');
    Route::get('/forgot-password', [PasswordResetController::class, 'requestLink'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'sendLink'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'reset'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'update'])->middleware('throttle:5,1')->name('password.reset.store');
});

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware(['auth', 'active', 'auth.session'])->group(function () {
    Route::get('/home', [HomeController::class, 'home'])->name('user.home');

    Route::get('/dashboard', [DashboardController::class, 'show'])->name('dashboard');
    Route::post('/dashboard', [DashboardController::class, 'update'])->name('dashboard.update');
    Route::get('/dashboard/donations/{donation:tran_id}/receipt', [DonationReceiptController::class, 'owned'])->name('dashboard.donations.receipt');
    Route::get('/saved-campaigns', [CampaignBookmarkController::class, 'index'])->name('saved-campaigns.index');
    Route::post('/saved-campaigns/{campaign}', [CampaignBookmarkController::class, 'store'])->name('saved-campaigns.store');
    Route::delete('/saved-campaigns/{campaign}', [CampaignBookmarkController::class, 'destroy'])->name('saved-campaigns.destroy');
    Route::get('/change-password', [PasswordController::class, 'show'])->name('password.change');
    Route::post('/change-password', [PasswordController::class, 'update'])->middleware('throttle:password-change')->name('password.update');

    Route::get('/support', [SupportController::class, 'create'])->name('support.create');
    Route::post('/support', [SupportController::class, 'store'])->middleware('throttle:donation')->name('support.store');

    Route::middleware('admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/', [AdminDashboardController::class, 'index'])->name('home');
        Route::get('/donations', [AdminDonationController::class, 'index'])->name('donations.index');
        Route::get('/donations/export', [AdminDonationController::class, 'export'])->name('donations.export');
        Route::get('/reports', [AdminCollectionReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/excel', [AdminCollectionReportController::class, 'excel'])->name('reports.excel');
        Route::get('/reports/pdf', [AdminCollectionReportController::class, 'pdf'])->name('reports.pdf');
        Route::resource('campaigns', AdminCampaignController::class)->except('show');
        Route::patch('/campaigns/{campaign}/restore', [AdminCampaignController::class, 'restore'])->name('campaigns.restore');
        Route::get('/users', [AdminUserController::class, 'index'])->name('users.index');
        Route::patch('/users/{user}/status', [AdminUserController::class, 'toggleStatus'])->name('users.status');
    });
});

// The bKash return does not depend on the donor's session cookie.
Route::get('/payment/bkash/callback', [BkashPaymentController::class, 'callback'])
    ->withoutMiddleware([StartSession::class, ShareErrorsFromSession::class, ValidateCsrfToken::class])
    ->name('payment.bkash.callback');

Route::get('/thank-you', DonationReceiptController::class)->name('payment.thankyou');
