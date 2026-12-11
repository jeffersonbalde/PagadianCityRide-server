<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Many tricycles in Pagadian have no franchise, so a driver may leave the
     * number out. The number stays unique among the drivers who have one.
     */
    public function up(): void
    {
        Schema::table('driver_profiles', function (Blueprint $table) {
            $table->string('franchise_number', 30)->nullable()->change();
        });
    }

    /**
     * Reverse the migrations. This only works while every driver has a
     * franchise number.
     */
    public function down(): void
    {
        Schema::table('driver_profiles', function (Blueprint $table) {
            $table->string('franchise_number', 30)->nullable(false)->change();
        });
    }
};
