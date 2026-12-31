<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Check-out frees the nights, which were the only record of the room numbers.
        Schema::table('bookings', fn (Blueprint $table) => $table->json('room_units')->nullable());
    }

    public function down(): void
    {
        Schema::table('bookings', fn (Blueprint $table) => $table->dropColumn('room_units'));
    }
};
