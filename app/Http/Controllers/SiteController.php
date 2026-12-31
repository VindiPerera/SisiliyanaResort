<?php

namespace App\Http\Controllers;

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
                'rooms' => RoomType::orderBy('id')->get(),
                'dayouts' => Package::where('kind', 'dayout')->orderBy('id')->get(),
                'weddings' => Package::where('kind', 'wedding')->orderBy('id')->get(),
                default => config("content.$key"),
            };
        }

        return Inertia::render($component, $props + $extra);
    }

    public function home(): Response
    {
        return $this->page('Home', ['dayouts']);
    }

    public function rooms(): Response
    {
        return $this->page('Rooms', ['rooms']);
    }

    public function room(string $slug): Response
    {
        $room = RoomType::where('slug', $slug)->firstOrFail();

        return $this->page('RoomDetail', ['rooms'], ['room' => $room]);
    }

    public function restaurant(): Response
    {
        return $this->page('Restaurant', ['menu']);
    }

    public function dayOut(): Response
    {
        return $this->page('DayOut', ['dayouts', 'activities']);
    }

    public function wedding(): Response
    {
        return $this->page('Wedding', ['weddings']);
    }

    public function offers(): Response
    {
        return $this->page('Offers', ['offers']);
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
}
