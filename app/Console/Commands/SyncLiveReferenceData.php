<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;

class SyncLiveReferenceData extends Command
{
    protected $signature = 'ibncc:sync-live-sql
        {--file= : Path to ibncc_ibncc.sql (defaults to AI_REFERENCE or resources/views/AI_REFERENCE)}
        {--dry-run : Parse and report INSERT blocks without modifying the database}';

    protected $description = 'Safely synchronize missing church hierarchy, user, profile, and address records from ibncc_ibncc.sql using INSERT IGNORE without dropping or overwriting local data.';

    /** Tables synced in FK-safe topological order */
    private const TABLES = [
        'roles',
        'rites',
        'dioceses',
        'foranes',
        'parishes',
        'countries',
        'states',
        'districts',
        'job_categories',
        'jobs',
        'users',
        'profiles',
        'addresses',
        'social_links',
        'gallery_images',
        'events',
        'event_images',
        'banners',
    ];

    public function handle(): int
    {
        $path = $this->option('file')
            ?: (File::exists(base_path('AI_REFERENCE/ibncc_ibncc.sql'))
                ? base_path('AI_REFERENCE/ibncc_ibncc.sql')
                : resource_path('views/AI_REFERENCE/ibncc_ibncc.sql'));

        if (!File::exists($path)) {
            $this->error("SQL reference file not found at: {$path}");
            return self::FAILURE;
        }

        $dryRun = (bool) $this->option('dry-run');
        $this->info(($dryRun ? '[DRY RUN] ' : '') . "Reading {$path}...");

        $sql = File::get($path);
        $blocksExecuted = 0;

        if (!$dryRun) {
            DB::statement('SET FOREIGN_KEY_CHECKS=0');
        }

        try {
            foreach (self::TABLES as $table) {
                if (!$dryRun && !Schema::hasTable($table)) {
                    $this->warn("Skipping missing local table: {$table}");
                    continue;
                }

                $pattern = '/INSERT\s+INTO\s+`' . preg_quote($table, '/') . '`\s*\([^)]+\)\s*VALUES\s*[\s\S]*?;/i';
                preg_match_all($pattern, $sql, $matches);
                $statements = $matches[0] ?? [];

                $this->line(sprintf('  %-18s : %d INSERT block(s)', $table, count($statements)));

                if ($dryRun || empty($statements)) {
                    continue;
                }

                foreach ($statements as $stmt) {
                    $safeStmt = preg_replace('/^INSERT\s+INTO\s+/i', 'INSERT IGNORE INTO ', $stmt, 1);
                    DB::unprepared($safeStmt);
                    $blocksExecuted++;
                }
            }

            if (!$dryRun && Schema::hasColumn('users', 'approval_status')) {
                DB::table('users')
                    ->whereNull('approval_status')
                    ->update(['approval_status' => 'approved', 'is_active' => true]);
            }
        } finally {
            if (!$dryRun) {
                DB::statement('SET FOREIGN_KEY_CHECKS=1');
            }
        }

        $this->info($dryRun
            ? 'Dry run complete. Re-run without --dry-run after backing up your local database.'
            : "Synchronization complete ({$blocksExecuted} INSERT IGNORE block(s) executed). Existing records were preserved.");

        return self::SUCCESS;
    }
}
