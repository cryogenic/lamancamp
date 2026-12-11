<?php

use App\Http\Controllers\Admin\AuditController;
use App\Http\Controllers\Admin\BookingController as AdminBookingController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\FacilityController as AdminFacilityController;
use App\Http\Controllers\Admin\MembershipController;
use App\Http\Controllers\Admin\OwnerController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\CampsiteController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\Owner\BookingController as OwnerBookingController;
use App\Http\Controllers\Owner\CampsiteController as OwnerCampsiteController;
use App\Http\Controllers\Owner\CategoryController;
use App\Http\Controllers\Owner\DashboardController as OwnerDashboardController;
use App\Http\Controllers\Owner\FacilityController as OwnerFacilityController;
use App\Http\Controllers\Owner\LotController;
use App\Http\Controllers\Owner\MapController;
use App\Http\Controllers\PaymentController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/campsites/{campsite}', [CampsiteController::class, 'show'])->name('campsites.show');

Route::middleware('auth')->group(function () {
    Route::get('/campsites/{campsite}/book/{lot}', [BookingController::class, 'create'])->name('bookings.create');
    Route::post('/bookings', [BookingController::class, 'store'])->name('bookings.store');
    Route::get('/bookings/{booking}', [BookingController::class, 'show'])->name('bookings.show');
    Route::get('/bookings/{booking}/receipt', [BookingController::class, 'receipt'])->name('bookings.receipt');
    Route::post('/bookings/{booking}/pay', [BookingController::class, 'pay'])->name('bookings.pay');
    Route::post('/bookings/{booking}/check-status', [PaymentController::class, 'checkStatus'])->name('payments.check-status');
});

Route::get('/payments/return', [PaymentController::class, 'return'])->name('payments.return');
Route::post('/payments/callback', [PaymentController::class, 'callback'])->name('payments.callback');

Route::post('/locale', [LocaleController::class, 'update'])->name('locale.update');

Route::middleware('auth')->group(function () {
    Route::get('/cart', [\App\Http\Controllers\CartController::class, 'index'])->name('cart.index');
    Route::post('/cart/add', [\App\Http\Controllers\CartController::class, 'add'])->name('cart.add');
    Route::post('/cart/{index}/update', [\App\Http\Controllers\CartController::class, 'update'])->name('cart.update');
    Route::post('/cart/{index}/remove', [\App\Http\Controllers\CartController::class, 'remove'])->name('cart.remove');
    Route::post('/cart/clear', [\App\Http\Controllers\CartController::class, 'clear'])->name('cart.clear');
    Route::post('/cart/checkout', [\App\Http\Controllers\CartController::class, 'checkout'])->name('cart.checkout');
    Route::post('/cart/pay', [\App\Http\Controllers\CartController::class, 'pay'])->name('cart.pay');
    Route::get('/cart/success', [\App\Http\Controllers\CartController::class, 'success'])->name('cart.success');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
    Route::get('/register/owner', [AuthController::class, 'showOwnerRegister'])->name('register.owner');
    Route::post('/register/owner', [AuthController::class, 'registerOwner']);
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/dashboard', function () {
        $user = auth()->user();

        if ($user->isSuperAdmin()) {
            return redirect()->route('admin.dashboard');
        }

        if ($user->isOwner()) {
            return redirect()->route('owner.select');
        }

        return redirect()->route('home');
    })->name('dashboard');
});

Route::prefix('admin')->name('admin.')->middleware(['auth', 'role:super_admin'])->group(function () {
    Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');
    Route::get('/owners', [OwnerController::class, 'index'])->name('owners.index');
    Route::post('/owners/{user}/toggle', [OwnerController::class, 'toggle'])->name('owners.toggle');
    Route::post('/impersonate/{campsite}', [OwnerController::class, 'impersonate'])->name('impersonate');
    Route::post('/campsites/{campsite}/slug', [OwnerController::class, 'updateSlug'])->name('campsites.slug');
    Route::post('/impersonation/stop', [OwnerController::class, 'stopImpersonation'])->name('impersonation.stop');
    Route::get('/memberships', [MembershipController::class, 'index'])->name('memberships.index');
    Route::post('/memberships/{membership}/revoke', [MembershipController::class, 'revoke'])->name('memberships.revoke');
    Route::post('/memberships/{membership}/reactivate', [MembershipController::class, 'reactivate'])->name('memberships.reactivate');
    Route::get('/facilities', [AdminFacilityController::class, 'index'])->name('facilities.index');
    Route::post('/facilities', [AdminFacilityController::class, 'store'])->name('facilities.store');
    Route::get('/bookings', [AdminBookingController::class, 'index'])->name('bookings.index');
    Route::get('/audits', [AuditController::class, 'index'])->name('audits.index');
    Route::get('/settings', [SettingController::class, 'index'])->name('settings.index');
    Route::post('/settings', [SettingController::class, 'update'])->name('settings.update');
});

Route::prefix('owner')->name('owner.')->middleware('auth')->group(function () {
    Route::get('/select', [OwnerDashboardController::class, 'select'])->name('select');

    Route::middleware('campsite.access')->group(function () {
        Route::get('/', [OwnerDashboardController::class, 'index'])->name('dashboard');
        Route::get('/campsite', [OwnerCampsiteController::class, 'edit'])->name('campsite.edit');
        Route::post('/campsite', [OwnerCampsiteController::class, 'update'])->name('campsite.update');
        Route::get('/gallery', [OwnerCampsiteController::class, 'gallery'])->name('gallery');
        Route::post('/campsite/images', [OwnerCampsiteController::class, 'storeImages'])->name('campsite.images.store');
        Route::post('/campsite/images/{image}/main', [OwnerCampsiteController::class, 'setMainImage'])->name('campsite.images.main');
        Route::delete('/campsite/images/{image}', [OwnerCampsiteController::class, 'destroyImage'])->name('campsite.images.destroy');
        Route::post('/categories/reorder', [CategoryController::class, 'reorder'])->name('categories.reorder');
        Route::resource('categories', CategoryController::class)->except(['show']);
        Route::post('/facilities/reorder', [OwnerFacilityController::class, 'reorder'])->name('facilities.reorder');
        Route::resource('facilities', OwnerFacilityController::class)->except(['show', 'create']);
        Route::post('/lots/reorder', [LotController::class, 'reorder'])->name('lots.reorder');
        Route::resource('lots', LotController::class)->except(['show']);
        Route::post('/lots/{lot}/toggle', [LotController::class, 'toggle'])->name('lots.toggle');
        Route::post('/lots/{lot}/blocks', [LotController::class, 'storeBlock'])->name('lots.blocks.store');
        Route::delete('/lots/{lot}/blocks/{block}', [LotController::class, 'destroyBlock'])->name('lots.blocks.destroy');
        Route::get('/map', [MapController::class, 'edit'])->name('map.edit');
        Route::post('/map/plan', [MapController::class, 'uploadPlan'])->name('map.plan');
        Route::post('/map/lots', [MapController::class, 'saveLots'])->name('map.lots');
        Route::get('/bookings', [OwnerBookingController::class, 'index'])->name('bookings.index');
        Route::post('/bookings', [OwnerBookingController::class, 'store'])->name('bookings.store');
        Route::post('/bookings/{booking}/status', [OwnerBookingController::class, 'updateStatus'])->name('bookings.status');
        Route::post('/bookings/{booking}/mark-paid', [OwnerBookingController::class, 'markPaid'])->name('bookings.mark-paid');
    });
});
