<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('product_reviews')) {
            Schema::create('product_reviews', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
                $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
                $table->foreignId('order_item_id')->constrained('order_items')->cascadeOnDelete();
                $table->unsignedTinyInteger('rating');
                $table->string('title', 150)->nullable();
                $table->text('review');
                $table->boolean('is_verified_purchase')->default(true);
                $table->enum('status', ['pending', 'approved', 'rejected'])->default('approved');
                $table->timestamps();

                $table->unique(['user_id', 'product_id']);
                $table->index(['product_id', 'status', 'created_at']);
                $table->index(['status', 'rating']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('product_reviews');
    }
};
