<?php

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

// Guest accounts and the staff portal arrive in Phase 3.
foreach (['account/manage' => 'Manage your booking', 'admin/login' => 'Staff sign in'] as $uri => $title) {
    Route::get($uri, fn () => Inertia::render('ComingSoon', ['title' => $title]));
}

// Component previews for checking the design. Never available in production.
if (app()->environment('local', 'testing')) {
    Route::inertia('/styleguide', 'Styleguide/Site');
    Route::inertia('/styleguide/booking', 'Styleguide/Booking');
    Route::inertia('/styleguide/portal', 'Styleguide/Portal');
}
