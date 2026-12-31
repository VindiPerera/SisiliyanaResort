<?php

use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\BookingController as AdminBookings;
use App\Http\Controllers\Admin\GalleryController;
use App\Http\Controllers\Admin\PackageController;
use App\Http\Controllers\Admin\RoomController;
use App\Http\Controllers\ContactClickController;
use App\Http\Controllers\SiteController;
use Illuminate\Support\Facades\Route;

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
