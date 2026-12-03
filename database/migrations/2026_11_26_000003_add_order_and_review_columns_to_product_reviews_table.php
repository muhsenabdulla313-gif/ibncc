<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('product_reviews')) {
            return;
        }

        Schema::table('product_reviews', function (Blueprint $table) {
            if (!Schema::hasColumn('product_reviews', 'order_id')) {
                $table->foreignId('order_id')
                    ->nullable()
                    ->after('product_id')
                    ->constrained('orders')
                    ->nullOnDelete();
            }

            if (!Schema::hasColumn('product_reviews', 'order_item_id')) {
                $table->foreignId('order_item_id')
                    ->nullable()
                    ->after('order_id')
                    ->constrained('order_items')
                    ->nullOnDelete();
            }

            if (!Schema::hasColumn('product_reviews', 'review')) {
                $table->text('review')->nullable()->after('title');
            }
        });

        // Backfill review text from legacy comment column if present
        if (Schema::hasColumn('product_reviews', 'comment') && Schema::hasColumn('product_reviews', 'review')) {
            DB::table('product_reviews')
                ->whereNull('review')
                ->whereNotNull('comment')
                ->update(['review' => DB::raw('`comment`')]);
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('product_reviews')) {
            return;
        }

        Schema::table('product_reviews', function (Blueprint $table) {
            if (Schema::hasColumn('product_reviews', 'order_item_id')) {
                $table->dropConstrainedForeignId('order_item_id');
            }
            if (Schema::hasColumn('product_reviews', 'order_id')) {
                $table->dropConstrainedForeignId('order_id');
            }
            if (Schema::hasColumn('product_reviews', 'review')) {
                $table->dropColumn('review');
            }
        });
    }
};
