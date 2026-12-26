<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('gears', function (Blueprint $table) {
            $table->string('cleaning_level', 20)->nullable();
            $table->dateTime('cleaning_done_at')->nullable();
        });

        Schema::create('reservations', function (Blueprint $table) {
            $table->id();
            // The database itself refuses to delete a gear that has reservations.
            $table->foreignId('gear_id')->constrained()->restrictOnDelete();
            $table->string('renter_name', 100);
            $table->unsignedInteger('quantity');
            $table->dateTime('pickup_at');
            $table->dateTime('return_at');
            $table->dateTime('cancelled_at')->nullable();
            $table->timestamps();

            $table->index(['gear_id', 'pickup_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('reservations');

        Schema::table('gears', function (Blueprint $table) {
            $table->dropColumn(['cleaning_level', 'cleaning_done_at']);
        });
    }
};
