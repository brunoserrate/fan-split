<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('collective_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('collective_id')->constrained()->cascadeOnDelete();
            $table->string('wallet_address');
            $table->unsignedSmallInteger('split_basis_points');
            $table->timestamps();

            $table->unique(['collective_id', 'wallet_address']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('collective_members');
    }
};
