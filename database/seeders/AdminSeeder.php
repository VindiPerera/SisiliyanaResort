<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * The first owner account. Keep this repository private: the password is written here.
 * An existing account is left as it is, so a changed password is not overwritten.
 */
class AdminSeeder extends Seeder
{
    public function run(): void
    {
        User::firstOrCreate(
            ['email' => 'admin@sisiliyana.local'],
            ['name' => 'Admin', 'password' => '479d10a56c0d1c83', 'role' => 'owner'],
        );
    }
}
