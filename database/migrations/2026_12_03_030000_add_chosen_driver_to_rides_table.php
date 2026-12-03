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
        Schema::table('rides', function (Blueprint $table) {
            // The driver the passenger chose, and until when the request is held for that driver alone.
            $table->foreignId('requested_driver_id')->nullable()->after('driver_id')->constrained('users')->nullOnDelete();
            $table->dateTime('requested_driver_until')->nullable()->after('requested_driver_id');

            $table->index(['status', 'requested_driver_until']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('rides', function (Blueprint $table) {
            $table->dropIndex(['status', 'requested_driver_until']);
            $table->dropConstrainedForeignId('requested_driver_id');
            $table->dropColumn('requested_driver_until');
        });
    }
};
