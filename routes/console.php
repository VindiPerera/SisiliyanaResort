<?php

use App\Enums\Role;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Validator;

Artisan::command('staff:create', function () {
    $data = [
        'name' => $this->ask('Name'),
        'email' => $this->ask('Email'),
        'role' => $this->choice('Role', array_column(Role::cases(), 'value'), 'owner'),
        'password' => $this->secret('Password (at least 10 characters)'),
    ];

    $errors = Validator::make($data, [
        'name' => ['required'], 'email' => ['required', 'email', 'unique:users'], 'password' => ['required', 'min:10'],
    ])->errors()->all();

    if ($errors) {
        array_map($this->error(...), $errors);

        return 1;
    }

    User::create($data);
    $this->info('Staff account created. Sign in at /admin/login.');
})->purpose('Create a staff portal account');
