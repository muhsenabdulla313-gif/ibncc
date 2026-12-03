<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'approval_status')) {
                $table->enum('approval_status', ['pending', 'approved', 'rejected'])
                    ->default('approved')
                    ->after('role_id')
                    ->index();
            }
            if (!Schema::hasColumn('users', 'is_active')) {
                $table->boolean('is_active')
                    ->default(true)
                    ->after('approval_status')
                    ->index();
            }
            if (!Schema::hasColumn('users', 'approved_by')) {
                $table->foreignId('approved_by')
                    ->nullable()
                    ->after('is_active')
                    ->constrained('users')
                    ->nullOnDelete();
            }
            if (!Schema::hasColumn('users', 'approved_at')) {
                $table->timestamp('approved_at')->nullable()->after('approved_by');
            }
            if (!Schema::hasColumn('users', 'rejected_by')) {
                $table->foreignId('rejected_by')
                    ->nullable()
                    ->after('approved_at')
                    ->constrained('users')
                    ->nullOnDelete();
            }
            if (!Schema::hasColumn('users', 'rejected_at')) {
                $table->timestamp('rejected_at')->nullable()->after('rejected_by');
            }
            if (!Schema::hasColumn('users', 'rejection_reason')) {
                $table->text('rejection_reason')->nullable()->after('rejected_at');
            }
        });

        // Ensure existing users remain approved and active
        DB::table('users')->whereNull('approval_status')->update(['approval_status' => 'approved']);

        // Ensure the 'approver' role exists in roles table
        if (Schema::hasTable('roles') && !DB::table('roles')->where('name', 'approver')->exists()) {
            $row = ['name' => 'approver'];
            if (Schema::hasColumn('roles', 'label')) {
                $row['label'] = 'Approval Staff';
            }
            if (Schema::hasColumn('roles', 'created_at')) {
                $row['created_at'] = now();
                $row['updated_at'] = now();
            }
            DB::table('roles')->insert($row);
        }
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            foreach (['approved_by', 'rejected_by'] as $fk) {
                if (Schema::hasColumn('users', $fk)) {
                    $table->dropConstrainedForeignId($fk);
                }
            }
            $cols = array_filter(
                ['approval_status', 'is_active', 'approved_at', 'rejected_at', 'rejection_reason'],
                fn ($c) => Schema::hasColumn('users', $c)
            );
            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
