<?php

namespace Database\Seeders;

use App\Models\Package;
use App\Models\RoomType;
use Illuminate\Database\Seeder;

/** Loads the starting rooms and packages. Never overwrites what staff have edited in the portal. */
class ContentSeeder extends Seeder
{
    public function run(): void
    {
        foreach (config('content.rooms') as $room) {
            RoomType::firstOrCreate(['slug' => $room['slug']], $room);
        }

        foreach (config('content.dayouts') as $i => $p) {
            Package::firstOrCreate(['kind' => 'dayout', 'name' => $p['name']], $p + ['capacity' => [10, 40, 60][$i] ?? 40]);
        }

        foreach (config('content.weddings') as $p) {
            Package::firstOrCreate(['kind' => 'wedding', 'name' => $p['name']], $p + ['unit' => 'per plate']);
        }
    }
}
