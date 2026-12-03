<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('cart_items', 'mode')) {
            Schema::table('cart_items', function (Blueprint $table) {
                $table->string('mode', 20)->default('retail')->after('variant_id');
            });
        }

        // Ensure standalone indexes exist on FK columns before dropping the composite unique index
        $indexes = collect(Schema::getIndexes('cart_items'))->pluck('name')->all();

        Schema::table('cart_items', function (Blueprint $table) use ($indexes) {
            if (!in_array('cart_items_user_id_index', $indexes, true)) {
                $table->index('user_id', 'cart_items_user_id_index');
            }
            if (!in_array('cart_items_variant_id_index', $indexes, true)) {
                $table->index('variant_id', 'cart_items_variant_id_index');
            }
            if (in_array('cart_items_user_id_variant_id_unique', $indexes, true)) {
                $table->dropUnique('cart_items_user_id_variant_id_unique');
            }
            if (!in_array('cart_items_user_id_variant_id_mode_unique', $indexes, true)) {
                $table->unique(['user_id', 'variant_id', 'mode'], 'cart_items_user_id_variant_id_mode_unique');
            }
        });
    }

    public function down(): void
    {
        $indexes = collect(Schema::getIndexes('cart_items'))->pluck('name')->all();

        Schema::table('cart_items', function (Blueprint $table) use ($indexes) {
            if (in_array('cart_items_user_id_variant_id_mode_unique', $indexes, true)) {
                $table->dropUnique('cart_items_user_id_variant_id_mode_unique');
            }
            if (!in_array('cart_items_user_id_variant_id_unique', $indexes, true)) {
                $table->unique(['user_id', 'variant_id'], 'cart_items_user_id_variant_id_unique');
            }
            if (Schema::hasColumn('cart_items', 'mode')) {
                $table->dropColumn('mode');
            }
        });
    }
};
