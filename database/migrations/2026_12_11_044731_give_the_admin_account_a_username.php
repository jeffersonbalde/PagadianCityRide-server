<?php

use App\Models\User;
use App\UserRole;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * The admin signs in with the username "admin" and the password they already have. The account loses its
     * email address and mobile number, so the owner can use them for their own account in the app. Nothing
     * happens unless there is exactly one admin and the username is free.
     */
    public function up(): void
    {
        $admins = User::where('role', UserRole::Admin)->get();

        if ($admins->count() !== 1 || User::where('email', 'admin')->exists()) {
            return;
        }

        $admin = $admins->first();

        $admin->forceFill([
            'name' => 'Admin',
            'email' => 'admin',
            'phone' => null,
            'email_verified_at' => null,
            'phone_verified_at' => null,
        ])->save();

        // The phones that were signed in with the old email or number are not this account any more.
        $admin->tokens()->delete();
        $admin->deviceTokens()->delete();
    }

    /**
     * Reverse the migrations.
     *
     * The old email address and mobile number are not kept, so there is nothing to put back.
     */
    public function down(): void {}
};
