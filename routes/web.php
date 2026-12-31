<?php

use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\BookingController as AdminBookings;
use App\Http\Controllers\Admin\CatalogController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\ContactClickController;
use App\Http\Controllers\SiteController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::controller(SiteController::class)->group(function () {
    Route::get('/', 'home')->name('home');
    Route::get('/rooms', 'rooms');
    Route::get('/rooms/{slug}', 'room');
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

Route::controller(BookingController::class)->group(function () {
    Route::get('/book', 'rooms');
    Route::get('/book/done', 'done');
    Route::get('/book/{kind}', 'form')->whereIn('kind', ['day-out', 'wedding', 'table']);
    Route::post('/book/{kind}', 'store')->whereIn('kind', ['room', 'day-out', 'wedding', 'table'])->middleware('throttle:6,1');
});

// Guest accounts come later.
Route::get('/account/manage', fn () => Inertia::render('ComingSoon', ['title' => 'Manage your booking']));

Route::prefix('admin')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('/login', [AuthController::class, 'show'])->name('login');
        Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:6,1');
    });

    Route::middleware('auth')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/', [AdminBookings::class, 'dashboard']);
        Route::get('/bookings', [AdminBookings::class, 'index']);
        Route::get('/bookings/new', [AdminBookings::class, 'create']);
        Route::post('/bookings', [AdminBookings::class, 'store']);
        Route::get('/bookings/{booking}', [AdminBookings::class, 'show']);
        Route::post('/bookings/{booking}/status', [AdminBookings::class, 'status']);
        Route::put('/bookings/{booking}', [AdminBookings::class, 'update']);
        Route::get('/catalog', [CatalogController::class, 'index']);
        Route::put('/catalog/rooms/{room}', [CatalogController::class, 'room']);
        Route::put('/catalog/packages/{package}', [CatalogController::class, 'package']);
    });
});

// Component previews for checking the design. Never available in production.
if (app()->environment('local', 'testing')) {
    Route::inertia('/styleguide', 'Styleguide/Site');
    Route::inertia('/styleguide/booking', 'Styleguide/Booking');
    Route::inertia('/styleguide/portal', 'Styleguide/Portal');
}
