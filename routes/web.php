<?php

use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::inertia('/', 'Home')->name('home');

// Placeholders so navigation works until each page is built.
foreach ([
    'rooms' => 'Rooms',
    'restaurant' => 'Restaurant',
    'day-out' => 'Day-out packages',
    'wedding-hall' => 'Wedding hall',
    'offers' => 'Offers',
    'gallery' => 'Gallery',
    'about' => 'About',
    'contact' => 'Contact',
    'faq' => 'Questions and policies',
    'account/manage' => 'Manage your booking',
    'admin/login' => 'Staff sign in',
] as $uri => $title) {
    Route::get($uri, fn () => Inertia::render('ComingSoon', ['title' => $title]));
}

// Component previews for checking the design. Never available in production.
if (app()->environment('local', 'testing')) {
    Route::inertia('/styleguide', 'Styleguide/Site');
    Route::inertia('/styleguide/booking', 'Styleguide/Booking');
    Route::inertia('/styleguide/portal', 'Styleguide/Portal');
}
