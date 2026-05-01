<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role')->default('fan')->after('id');
            $table->string('auth_type')->default('wallet')->after('role');
            $table->string('wallet_address')->nullable()->unique()->after('auth_type');
            $table->string('nonce')->nullable()->after('wallet_address');
            $table->string('google_id')->nullable()->unique()->after('nonce');
            $table->string('avatar_url')->nullable()->after('google_id');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('email')->nullable()->change();
            $table->string('password')->nullable()->change();
            $table->string('name')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['role', 'auth_type', 'wallet_address', 'nonce', 'google_id', 'avatar_url']);
        });
    }
};
