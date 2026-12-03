<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('order_items')) {
            return;
        }

        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE `order_items` MODIFY COLUMN `status` ENUM('placed','contacted','confirmed','processing','packed','shipped','out_for_delivery','delivered','cancelled','returned') NOT NULL DEFAULT 'placed'");
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('order_items')) {
            return;
        }

        if (DB::getDriverName() === 'mysql') {
            DB::table('order_items')
                ->whereIn('status', ['processing', 'packed', 'out_for_delivery', 'returned'])
                ->update(['status' => 'confirmed']);

            DB::statement("ALTER TABLE `order_items` MODIFY COLUMN `status` ENUM('placed','contacted','confirmed','shipped','delivered','cancelled') NOT NULL DEFAULT 'placed'");
        }
    }
};
