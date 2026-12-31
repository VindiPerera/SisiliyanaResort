<?php

namespace App\Actions;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Uploads are re-encoded, so only real image data is stored and camera location data is dropped. */
class StorePhoto
{
    public const RULES = ['image', 'mimes:jpg,jpeg,png,webp', 'max:2048', 'dimensions:max_width=4000,max_height=4000'];

    public function __invoke(UploadedFile $file): string
    {
        $image = @imagecreatefromstring($file->getContent());

        if (! $image) {
            throw ValidationException::withMessages(['photo' => 'That file is not a readable photo.']);
        }

        imagepalettetotruecolor($image);

        if (imagesx($image) > 1600) {
            $image = imagescale($image, 1600);
        }

        File::ensureDirectoryExists(public_path('images/uploads'));
        $path = '/images/uploads/'.Str::random(32).'.webp';
        imagewebp($image, public_path($path), 85);

        return $path;
    }

    /** Removes uploaded files only; the photos shipped with the site stay. */
    public static function delete(?string ...$paths): void
    {
        foreach (array_filter($paths) as $path) {
            if (str_starts_with($path, '/images/uploads/')) {
                File::delete(public_path($path));
            }
        }
    }
}
