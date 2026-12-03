<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('approver_parish')) {
            return;
        }

        Schema::create('approver_parish', function (Blueprint $table) {
            $table->id();
            $table->foreignId('approver_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('parish_id')->constrained('parishes')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['approver_id', 'parish_id']);
            $table->index(['parish_id', 'approver_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('approver_parish');
    }
};
