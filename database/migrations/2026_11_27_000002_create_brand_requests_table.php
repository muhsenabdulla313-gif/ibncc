<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('brand_requests')) {
            Schema::create('brand_requests', function (Blueprint $table) {
                $table->id();
                $table->foreignId('seller_id')->constrained('users')->cascadeOnDelete();
                $table->string('brand_name', 120);
                $table->foreignId('category_id')->constrained('categories')->cascadeOnDelete();
                $table->string('logo')->nullable();
                $table->text('description')->nullable();
                $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending');
                $table->text('admin_notes')->nullable();
                $table->foreignId('approved_brand_id')->nullable()->constrained('brands')->nullOnDelete();
                $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('reviewed_at')->nullable();
                $table->timestamps();

                $table->index(['seller_id', 'status'], 'br_seller_status_idx');
                $table->index(['status', 'created_at'], 'br_status_created_idx');
                $table->index(['category_id', 'status'], 'br_category_status_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('brand_requests');
    }
};
