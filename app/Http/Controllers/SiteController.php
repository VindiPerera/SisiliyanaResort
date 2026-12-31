<?php

namespace App\Http\Controllers;

use App\Models\GalleryPhoto;
use App\Models\Package;
use App\Models\RoomType;
use Inertia\Inertia;
use Inertia\Response;

class SiteController extends Controller
{
    /** Each page receives only the content keys it shows. */
    private function page(string $component, array $keys, array $extra = []): Response
    {
        $props = [];

        foreach ($keys as $key) {
            // Rooms and packages are edited in the portal, so they come from the database.
            $props[$key] = match ($key) {
                'rooms' => RoomType::where('is_published', true)->orderBy('id')->get(),
                'roomPackages' => self::packages('room'),
                'poolPackages' => self::packages('pool'),
                'dayouts' => self::packages('dayout'),
                'weddings' => self::packages('wedding'),
                'specials' => self::packages('special'),
                'gallery' => GalleryPhoto::orderBy('id')->get(),
                default => config("content.$key"),
            };
        }

        return Inertia::render($component, $props + $extra);
    }

    public function home(): Response
    {
        return $this->page('Home', ['dayouts', 'specials']);
    }

    public function rooms(): Response
    {
        return $this->page('Rooms', ['rooms', 'roomPackages']);
    }

    public function room(string $slug): Response
    {
        $room = RoomType::where('is_published', true)->where('slug', $slug)->firstOrFail();

        return $this->page('RoomDetail', ['rooms'], ['room' => $room, 'roomPackages' => self::packages('room')->where('room_type_id', $room->id)->values()]);
    }

    public function restaurant(): Response
    {
        return $this->page('Restaurant', ['menu']);
    }

    public function dayOut(): Response
    {
        return $this->page('DayOut', ['dayouts', 'poolPackages', 'activities']);
    }

    public function wedding(): Response
    {
        return $this->page('Wedding', ['weddings']);
    }

    public function offers(): Response
    {
        return $this->page('Offers', ['specials']);
    }

    public function gallery(): Response
    {
        return $this->page('Gallery', ['gallery']);
    }

    public function about(): Response
    {
        return $this->page('About', ['facilities', 'activities']);
    }

    public function contact(): Response
    {
        return $this->page('Contact', []);
    }

    public function faq(): Response
    {
        return $this->page('Faq', ['faqs']);
    }

    public function package(int $id): Response
    {
        return $this->page('PackageDetail', [], ['item' => Package::onSite()->with('roomType:id,name,slug,bed,sleeps')->findOrFail($id)]);
    }

    private static function packages(string $kind)
    {
        return Package::onSite()->where('kind', $kind)->orderBy('id')->get();
    }
}
