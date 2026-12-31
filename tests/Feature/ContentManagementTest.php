<?php

use App\Models\GalleryPhoto;
use App\Models\Package;
use App\Models\RoomType;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Inertia\Testing\AssertableInertia as Page;

beforeEach(function () {
    $this->withoutVite();
    $this->seed();
    $this->actingAs(User::factory()->create(['role' => 'owner']));
});

function packageData(array $change = []): array
{
    return $change + [
        'kind' => 'special', 'name' => 'Children\'s Day', 'text' => 'A day for the little ones.', 'price' => 1500, 'unit' => 'per person',
        'includes' => "Lunch: Buffet\nPool", 'is_published' => 1,
    ];
}

test('a special package is created, shown, changed and deleted', function () {
    $this->post('/admin/packages', packageData(['photo' => UploadedFile::fake()->image('kids.jpg', 2400, 1600)]))->assertSessionHasNoErrors();

    $package = Package::where('kind', 'special')->sole();
    $file = public_path($package->photo);
    expect($package->includes)->toBe(['Lunch' => 'Buffet', 'Pool' => '✓'])
        ->and($package->photo)->toStartWith('/images/uploads/')
        ->and(getimagesize($file)[0])->toBe(1600);

    $this->get('/offers')->assertInertia(fn (Page $p) => $p->where('specials.0.name', 'Children\'s Day'));
    $this->get('/')->assertInertia(fn (Page $p) => $p->has('specials', 1));

    $this->put("/admin/packages/{$package->id}", packageData(['is_published' => 0]))->assertSessionHasNoErrors();
    $this->get('/offers')->assertInertia(fn (Page $p) => $p->has('specials', 0));

    $this->delete("/admin/packages/{$package->id}");
    expect(Package::where('kind', 'special')->count())->toBe(0)->and($file)->not->toBeFile();
});

test('a special package leaves the website after its date', function () {
    $this->post('/admin/packages', packageData(['event_date' => today()->subDay()->toDateString()]));

    $this->get('/offers')->assertInertia(fn (Page $p) => $p->has('specials', 0));
});

test('a room is created with photos, edited and deleted', function () {
    $data = ['name' => 'Garden Cabana', 'bed' => '1 double bed', 'sleeps' => 2, 'quantity' => 2, 'price' => 8000, 'summary' => 'By the garden.', 'amenities' => "Fan\nDesk", 'is_published' => 1];
    $this->post('/admin/rooms', $data + ['new_photos' => [UploadedFile::fake()->image('a.jpg'), UploadedFile::fake()->image('b.png')]])->assertSessionHasNoErrors();

    $room = RoomType::where('slug', 'garden-cabana')->sole();
    [$first, $second] = $room->photos;
    $this->get('/rooms/garden-cabana')->assertOk();

    $this->put("/admin/rooms/{$room->id}", ['keep' => [$second, '/images/logo.png'], 'price' => 9000] + $data)->assertSessionHasNoErrors();
    expect($room->refresh()->photos)->toBe([$second])->and(public_path($first))->not->toBeFile();

    $this->delete("/admin/rooms/{$room->id}");
    expect(RoomType::where('slug', 'garden-cabana')->exists())->toBeFalse()->and(public_path($second))->not->toBeFile();
});

test('a package with bookings cannot be deleted', function () {
    $package = Package::where('kind', 'dayout')->first();
    $this->post('/admin/bookings', ['type' => 'dayout', 'package_id' => $package->id, 'date' => today()->addWeek()->toDateString(), 'guests' => 2, 'name' => 'T', 'phone' => '0771234567']);

    $this->delete("/admin/packages/{$package->id}")->assertSessionHasErrors('delete');
    expect($package->fresh())->not->toBeNull();
});

test('gallery photos can be added and removed, and built-in files are kept', function () {
    $this->post('/admin/gallery', ['category' => 'Food', 'alt' => 'Cake', 'photo' => UploadedFile::fake()->image('cake.jpg')])->assertSessionHasNoErrors();
    $added = GalleryPhoto::latest('id')->first();
    $this->delete("/admin/gallery/{$added->id}");
    expect(public_path($added->path))->not->toBeFile();

    $builtIn = GalleryPhoto::first();
    $this->delete("/admin/gallery/{$builtIn->id}");
    expect(public_path($builtIn->path))->toBeFile();
});

test('files that are not photos are refused', function () {
    $this->post('/admin/gallery', ['category' => 'Food', 'alt' => 'x', 'photo' => UploadedFile::fake()->create('shell.php', 10, 'application/x-php')])->assertSessionHasErrors('photo');
});

test('admin content pages render', function (string $url) {
    $this->get($url)->assertOk();
})->with(['/admin/rooms', '/admin/rooms/create', '/admin/packages', '/admin/packages/create', '/admin/gallery']);
