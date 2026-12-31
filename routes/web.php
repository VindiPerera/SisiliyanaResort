<?php

use App\Http\Controllers\Admin\AccountsController;
use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\BillingController;
use App\Http\Controllers\Admin\BookingController as AdminBookings;
use App\Http\Controllers\Admin\CustomerController;
use App\Http\Controllers\Admin\DocumentController;
use App\Http\Controllers\Admin\GalleryController;
use App\Http\Controllers\Admin\PackageController;
use App\Http\Controllers\Admin\RoomBoardController;
use App\Http\Controllers\Admin\RoomController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\ContactClickController;
use App\Http\Controllers\SiteController;
use App\Http\Middleware\EnsureActive;
use Illuminate\Support\Facades\Route;

Route::controller(SiteController::class)->group(function () {
    Route::get('/', 'home')->name('home');
    Route::get('/rooms', 'rooms');
    Route::get('/rooms/{slug}', 'room');
    Route::get('/packages/{id}', 'package')->where('id', '[0-9]{1,9}');
    Route::get('/restaurant', 'restaurant');
    Route::get('/day-out', 'dayOut');
    Route::get('/wedding-hall', 'wedding');
    Route::get('/offers', 'offers');
    Route::get('/gallery', 'gallery');
    Route::get('/about', 'about');
    Route::get('/contact', 'contact');
    Route::get('/faq', 'faq');
});

Route::post('/contact-click', ContactClickController::class)->middleware('throttle:30,1');

Route::prefix('admin')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('/login', [AuthController::class, 'show'])->name('login');
        Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:6,1');
    });

    Route::middleware(['auth', 'auth.session', EnsureActive::class])->group(function () {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/', [AdminBookings::class, 'dashboard']);
        Route::get('/bookings', [AdminBookings::class, 'index']);
        Route::get('/bookings/new', [AdminBookings::class, 'create']);
        Route::post('/bookings', [AdminBookings::class, 'store']);
        Route::get('/bookings/{booking}', [AdminBookings::class, 'show']);
        Route::post('/bookings/{booking}/status', [AdminBookings::class, 'status']);
        Route::put('/bookings/{booking}', [AdminBookings::class, 'update']);
        Route::get('/bookings/{booking}/edit', [AdminBookings::class, 'edit']);
        Route::put('/bookings/{booking}/details', [AdminBookings::class, 'reschedule']);

        Route::controller(CustomerController::class)->group(function () {
            Route::get('/customers', 'index');
            Route::get('/customers/lookup', 'lookup');
            Route::get('/customers/{customer}', 'show');
            Route::put('/customers/{customer}', 'update');
        });

        Route::controller(RoomBoardController::class)->group(function () {
            Route::get('/calendar', 'calendar');
            Route::post('/room-blocks', 'block');
            Route::delete('/room-blocks/{block}', 'unblock');
            Route::get('/housekeeping', 'housekeeping');
            Route::post('/housekeeping', 'mark');
        });

        Route::put('/password', [UserController::class, 'password']);
        Route::inertia('/password', 'Admin/Password');
        Route::middleware('can:manage-content')->controller(UserController::class)->group(function () {
            Route::get('/users', 'index');
            Route::post('/users', 'store');
            Route::put('/users/{user}', 'update');
        });

        // Money on one booking. Who may do what is checked in the controller.
        Route::controller(BillingController::class)->group(function () {
            Route::post('/bookings/{booking}/charges', 'charge');
            Route::post('/charges/{charge}/void', 'voidCharge');
            Route::post('/bookings/{booking}/payments', 'pay');
            Route::post('/payments/{payment}/void', 'voidPayment');
        });

        Route::controller(DocumentController::class)->group(function () {
            Route::get('/payments/{payment}/receipt.pdf', 'receiptPdf');
            Route::get('/payments/{payment}/receipt', 'receiptPrint');
            Route::get('/bookings/{booking}/invoice.pdf', 'invoicePdf');
            Route::get('/bookings/{booking}/invoice', 'invoicePrint');
        });

        Route::middleware('can:manage-accounts')->controller(AccountsController::class)->group(function () {
            Route::get('/billing', 'billing');
            Route::get('/expenses', 'expenses');
            Route::post('/expenses', 'storeExpense');
            Route::post('/expenses/{expense}/void', 'voidExpense');
            Route::get('/reports', 'reports');
            Route::get('/reports/{export}.csv', 'export')->whereIn('export', ['payments', 'expenses']);
        });

        // Website content: owner only.
        Route::middleware('can:manage-content')->group(function () {
            Route::resource('rooms', RoomController::class)->except('show');
            Route::resource('packages', PackageController::class)->except('show');
            Route::resource('gallery', GalleryController::class)->only('index', 'store', 'destroy')->parameters(['gallery' => 'photo']);
        });
    });
});

// Component previews for checking the design. Never available in production.
if (app()->environment('local', 'testing')) {
    Route::inertia('/styleguide', 'Styleguide/Site');
    Route::inertia('/styleguide/portal', 'Styleguide/Portal');
}
