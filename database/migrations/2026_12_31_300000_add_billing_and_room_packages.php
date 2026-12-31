<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Money rows are never deleted: a mistake is voided, with who and why.
        $voidable = function (Blueprint $table) {
            $table->timestamp('voided_at')->nullable();
            $table->foreignId('voided_by')->nullable()->constrained('users');
            $table->string('void_reason', 200)->nullable();
        };

        Schema::create('booking_charges', function (Blueprint $table) use ($voidable) {
            $table->id();
            $table->foreignId('booking_id')->constrained();
            $table->string('category', 20);
            $table->string('description', 120);
            $table->unsignedSmallInteger('qty');
            $table->bigInteger('unit_price'); // LKR, negative for a discount
            $table->bigInteger('amount');
            $table->foreignId('created_by')->constrained('users');
            $table->timestamps();
            $voidable($table);
        });

        Schema::create('payments', function (Blueprint $table) use ($voidable) {
            $table->id();
            $table->foreignId('booking_id')->constrained();
            $table->string('kind', 8); // payment | refund
            $table->string('method', 15);
            $table->bigInteger('amount'); // LKR, always positive
            $table->date('paid_on')->index();
            $table->string('reference', 80)->nullable(); // bank slip, card slip or cheque number
            $table->string('note', 200)->nullable();
            // The bill as it stood when the receipt was issued, so a reprint says the same thing.
            $table->bigInteger('bill_total')->nullable();
            $table->bigInteger('paid_to_date');
            $table->foreignId('received_by')->constrained('users');
            $table->timestamps();
            $voidable($table);
        });

        Schema::create('expenses', function (Blueprint $table) use ($voidable) {
            $table->id();
            $table->date('spent_on')->index();
            $table->string('category', 40);
            $table->string('description', 150);
            $table->string('method', 15);
            $table->bigInteger('amount');
            $table->string('reference', 80)->nullable();
            $table->foreignId('created_by')->constrained('users');
            $table->timestamps();
            $voidable($table);
        });

        Schema::table('packages', function (Blueprint $table) {
            // MySQL reorders the keys of a JSON column; text keeps the list as typed.
            $table->text('includes')->nullable()->change();
            $table->foreignId('room_type_id')->nullable()->constrained(); // room packages only
            $table->text('description')->nullable();
            $table->text('terms')->nullable();
            $table->json('photos')->nullable(); // extra photos, beside the main one
            $table->unsignedTinyInteger('min_nights')->nullable();
            $table->unsignedTinyInteger('max_guests')->nullable(); // per room
            $table->date('valid_from')->nullable();
            $table->date('valid_to')->nullable();
        });

        Schema::table('room_types', function (Blueprint $table) {
            $table->text('description')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('room_types', fn (Blueprint $table) => $table->dropColumn('description'));
        Schema::table('packages', function (Blueprint $table) {
            $table->dropConstrainedForeignId('room_type_id');
            $table->dropColumn(['description', 'terms', 'photos', 'min_nights', 'max_guests', 'valid_from', 'valid_to']);
        });
        Schema::dropIfExists('expenses');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('booking_charges');
    }
};
