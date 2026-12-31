<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('room_types', function (Blueprint $table) {
            $table->json('photos')->nullable();
            $table->boolean('is_published')->default(true);
        });

        Schema::table('packages', function (Blueprint $table) {
            $table->string('photo')->nullable()->change();
            $table->date('event_date')->nullable(); // special packages, e.g. Children's Day
            $table->boolean('is_published')->default(true);
        });

        Schema::create('gallery_photos', function (Blueprint $table) {
            $table->id();
            $table->string('path');
            $table->string('category', 40);
            $table->string('alt', 150);
        });

        // Photos were stored as bare names; keep full paths so uploads and built-in photos work alike.
        foreach (DB::table('packages')->whereNotNull('photo')->get() as $package) {
            if (! str_starts_with($package->photo, '/')) {
                DB::table('packages')->where('id', $package->id)->update(['photo' => "/images/photos/{$package->photo}.webp"]);
            }
        }

        DB::table('room_types')->update(['photos' => json_encode(['/images/photos/rooms-exterior.webp'])]);
    }

    public function down(): void
    {
        Schema::dropIfExists('gallery_photos');
        Schema::table('packages', fn (Blueprint $table) => $table->dropColumn(['event_date', 'is_published']));
        Schema::table('room_types', fn (Blueprint $table) => $table->dropColumn(['photos', 'is_published']));
    }
};
