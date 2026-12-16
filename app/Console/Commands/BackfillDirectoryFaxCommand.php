<?php

namespace App\Console\Commands;

use App\Services\Fax\DirectoryFacilityFaxBackfillService;
use Illuminate\Console\Command;

class BackfillDirectoryFaxCommand extends Command
{
    protected $signature = 'fax:backfill-from-directory
        {--type=all : Facility type to backfill (all|pharmacy|laboratory)}
        {--limit= : Optional limit per entity type}
        {--dry-run : Report matches without updating database rows}';

    protected $description = 'Backfill missing pharmacy and laboratory fax numbers from directory_facilities';

    public function handle(DirectoryFacilityFaxBackfillService $service): int
    {
        $report = $service->backfill([
            'type' => (string) $this->option('type'),
            'limit' => $this->option('limit') ? (int) $this->option('limit') : null,
            'dry_run' => (bool) $this->option('dry-run'),
        ]);

        foreach ($report as $group => $stats) {
            $this->info(sprintf(
                '%s => scanned: %d, matched: %d, updated: %d, unmatched: %d',
                ucfirst($group),
                $stats['scanned'],
                $stats['matched'],
                $stats['updated'],
                $stats['unmatched']
            ));
        }

        return self::SUCCESS;
    }
}
