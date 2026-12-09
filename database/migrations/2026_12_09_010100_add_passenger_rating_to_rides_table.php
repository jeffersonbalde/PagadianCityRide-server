<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The stars the driver gives the passenger after the trip. `rating` is the other way: the passenger's stars for
     * the driver.
     */
    public function up(): void
    {
        Schema::table('rides', function (Blueprint $table) {
            $table->unsignedTinyInteger('passenger_rating')->nullable()->after('rated_at');
            $table->timestamp('passenger_rated_at')->nullable()->after('passenger_rating');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('rides', function (Blueprint $table) {
            $table->dropColumn(['passenger_rating', 'passenger_rated_at']);
        });
    }
};
