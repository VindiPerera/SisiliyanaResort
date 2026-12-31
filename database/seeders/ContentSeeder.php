<?php

namespace Database\Seeders;

use App\Models\GalleryPhoto;
use App\Models\Package;
use App\Models\RoomType;
use Illuminate\Database\Seeder;

/** Starting content, loaded only into empty tables so nothing deleted in the panel comes back. */
class ContentSeeder extends Seeder
{
    public function run(): void
    {
        $path = fn (string $name) => "/images/photos/$name.webp";

        if (RoomType::doesntExist()) {
            foreach (config('content.rooms') as $room) {
                RoomType::create($room + ['photos' => [$path('rooms-exterior')]]);
            }
        }

        if (Package::doesntExist()) {
            foreach (config('content.dayouts') as $i => $p) {
                Package::create(['kind' => 'dayout', 'photo' => $path($p['photo']), 'capacity' => [10, 40, 60][$i] ?? 40] + $p);
            }

            foreach (config('content.weddings') as $p) {
                Package::create(['kind' => 'wedding', 'photo' => $path($p['photo']), 'unit' => 'per plate'] + $p);
            }
        }

        if (GalleryPhoto::doesntExist()) {
            foreach (config('content.gallery') as $shot) {
                GalleryPhoto::create(['path' => $path($shot['photo'])] + collect($shot)->only('category', 'alt')->all());
            }
        }
    }
}
