<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 20)->default('front_office');
        });

        Schema::create('room_types', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('name');
            $table->string('bed');
            $table->unsignedTinyInteger('sleeps');
            $table->unsignedSmallInteger('quantity')->default(1);
            $table->unsignedInteger('price')->nullable(); // LKR per night
            $table->string('summary');
            $table->json('tags');
            $table->json('amenities');
        });

        Schema::create('packages', function (Blueprint $table) {
            $table->id();
            $table->string('kind', 10)->index(); // dayout | wedding
            $table->string('name');
            $table->string('photo');
            $table->string('text');
            $table->string('hours')->nullable();
            $table->string('unit');
            $table->unsignedInteger('price')->nullable(); // LKR per unit
            $table->unsignedSmallInteger('capacity')->nullable(); // guests per day, day-outs only
            $table->json('includes')->nullable();
        });

        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 12)->unique();
            $table->string('type', 10)->index(); // room | dayout | wedding | table
            $table->string('status', 12)->index();
            $table->string('source', 10);
            $table->string('name');
            $table->string('phone', 20)->index();
            $table->string('email')->nullable();
            $table->date('date')->index();
            $table->date('end_date')->nullable();
            $table->string('time', 10)->nullable();
            $table->unsignedSmallInteger('guests');
            $table->unsignedSmallInteger('children')->default(0);
            $table->unsignedTinyInteger('rooms')->nullable();
            $table->foreignId('room_type_id')->nullable()->constrained();
            $table->foreignId('package_id')->nullable()->constrained();
            $table->unsignedBigInteger('total')->nullable(); // LKR, null until a price is agreed
            $table->text('notes')->nullable();
            $table->text('staff_notes')->nullable();
            // Set only while a wedding is confirmed. Unique, so one date can never be confirmed twice.
            $table->date('hall_date')->nullable()->unique();
            $table->timestamps();
        });

        // One row per room per night. The unique key is the last line of defence against double booking.
        Schema::create('room_nights', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->foreignId('room_type_id')->constrained();
            $table->unsignedSmallInteger('unit');
            $table->date('date');
            $table->unique(['room_type_id', 'unit', 'date']);
        });

        // Locked while day-out places are counted for that date.
        Schema::create('dayout_days', function (Blueprint $table) {
            $table->date('date')->primary();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dayout_days');
        Schema::dropIfExists('room_nights');
        Schema::dropIfExists('bookings');
        Schema::dropIfExists('packages');
        Schema::dropIfExists('room_types');
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('role'));
    }
};
