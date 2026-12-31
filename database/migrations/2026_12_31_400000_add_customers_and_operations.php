<?php

use App\Models\Customer;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('phone', 20);
            $table->string('phone_key', 20)->unique(); // digits only, so 077… and +9477… are one person
            $table->string('email', 150)->nullable();
            $table->string('address')->nullable();
            $table->text('id_number')->nullable(); // NIC or passport, encrypted
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::table('bookings', fn (Blueprint $table) => $table->foreignId('customer_id')->nullable()->constrained());

        foreach (DB::table('bookings')->orderBy('id')->get() as $b) {
            $key = Customer::key($b->phone);
            DB::table('customers')->insertOrIgnore(['name' => $b->name, 'phone' => $b->phone, 'phone_key' => $key, 'email' => $b->email, 'created_at' => $b->created_at, 'updated_at' => $b->created_at]);
            DB::table('bookings')->where('id', $b->id)->update(['customer_id' => DB::table('customers')->where('phone_key', $key)->value('id')]);
        }

        Schema::create('booking_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained();
            $table->string('action', 300);
            $table->timestamp('created_at');
        });

        Schema::create('room_blocks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('room_type_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('unit');
            $table->date('from');
            $table->date('to'); // first night the room is free again
            $table->string('reason', 150);
            $table->foreignId('created_by')->constrained('users');
            $table->timestamps();
        });

        // A night is held by a booking or by a block.
        Schema::table('room_nights', function (Blueprint $table) {
            $table->unsignedBigInteger('booking_id')->nullable()->change();
            $table->foreignId('room_block_id')->nullable()->constrained()->cascadeOnDelete();
        });

        // Rooms waiting to be cleaned. No row means clean.
        Schema::create('dirty_rooms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('room_type_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('unit');
            $table->timestamp('since');
            $table->unique(['room_type_id', 'unit']);
        });

        Schema::table('users', fn (Blueprint $table) => $table->boolean('is_active')->default(true));
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('is_active'));
        Schema::dropIfExists('dirty_rooms');
        DB::table('room_nights')->whereNull('booking_id')->delete();
        Schema::table('room_nights', fn (Blueprint $table) => $table->dropConstrainedForeignId('room_block_id'));
        Schema::dropIfExists('room_blocks');
        Schema::dropIfExists('booking_events');
        Schema::table('bookings', fn (Blueprint $table) => $table->dropConstrainedForeignId('customer_id'));
        Schema::dropIfExists('customers');
    }
};
