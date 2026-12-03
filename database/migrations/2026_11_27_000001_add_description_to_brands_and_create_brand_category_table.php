<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('brands') && !Schema::hasColumn('brands', 'description')) {
            Schema::table('brands', function (Blueprint $table) {
                $table->text('description')->nullable()->after('logo');
            });
        }

        if (!Schema::hasTable('brand_category')) {
            Schema::create('brand_category', function (Blueprint $table) {
                $table->id();
                $table->foreignId('brand_id')->constrained('brands')->cascadeOnDelete();
                $table->foreignId('category_id')->constrained('categories')->cascadeOnDelete();
                $table->timestamps();

                $table->unique(['brand_id', 'category_id'], 'brand_category_unique');
                $table->index('category_id', 'brand_category_category_idx');
            });
        }

        // Safely backfill clear brand-category associations from existing product assignments
        if (Schema::hasTable('products') && Schema::hasTable('brand_category')) {
            $pairs = DB::table('products')
                ->whereNotNull('brand_id')
                ->whereNotNull('category_id')
                ->select('brand_id', 'category_id')
                ->distinct()
                ->get();

            $now = now();
            $rows = [];
            foreach ($pairs as $pair) {
                $rows[] = [
                    'brand_id'    => (int) $pair->brand_id,
                    'category_id' => (int) $pair->category_id,
                    'created_at'  => $now,
                    'updated_at'  => $now,
                ];
            }

            if (!empty($rows)) {
                DB::table('brand_category')->insertOrIgnore($rows);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('brand_category');

        if (Schema::hasTable('brands') && Schema::hasColumn('brands', 'description')) {
            Schema::table('brands', function (Blueprint $table) {
                $table->dropColumn('description');
            });
        }
    }
};
