<?php

namespace App\Http\Controllers;

use Inertia\Inertia;
use Inertia\Response;

class SiteController extends Controller
{
    /** Each page receives only the content keys it shows. */
    private function page(string $component, array $keys, array $extra = []): Response
    {
        $props = [];

        foreach ($keys as $key) {
            $props[$key] = config("content.$key");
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
        $room = collect(config('content.rooms'))->firstWhere('slug', $slug);

        abort_unless($room !== null, 404);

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
