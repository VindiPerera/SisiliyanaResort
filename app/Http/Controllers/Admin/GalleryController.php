<?php

namespace App\Http\Controllers\Admin;

use App\Actions\StorePhoto;
use App\Http\Controllers\Controller;
use App\Models\GalleryPhoto;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class GalleryController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Admin/Gallery', ['photos' => GalleryPhoto::latest('id')->get()]);
    }

    public function store(Request $request, StorePhoto $photo): RedirectResponse
    {
        $data = $request->validate([
            'category' => ['required', 'in:Resort,Rooms,Food,Day-outs,Weddings'],
            'alt' => ['required', 'string', 'max:150'],
            'photo' => ['required', ...StorePhoto::RULES],
        ]);

        GalleryPhoto::create(['path' => $photo($request->file('photo'))] + collect($data)->only('category', 'alt')->all());

        return back()->with('success', 'Photo added.');
    }

    public function destroy(GalleryPhoto $photo): RedirectResponse
    {
        $photo->delete();
        StorePhoto::delete($photo->path);

        return back()->with('success', 'Photo removed.');
    }
}
