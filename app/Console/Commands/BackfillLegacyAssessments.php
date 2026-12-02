<?php

namespace App\Console\Commands;

use App\Support\Assessments\LegacyAssessmentBackfill;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Copies the old measurement strings (client initial measurements and progress
 * reports) into body_assessments. Dry run by default; --execute writes.
 * Output shows record ids only, no client names.
 */
class BackfillLegacyAssessments extends Command
{
    protected $signature = 'assessments:backfill-legacy {--execute : Create the assessments (default is a dry run)}';

    protected $description = 'Copy legacy client measurements and progress reports into body_assessments';

    public function handle(LegacyAssessmentBackfill $backfill): int
    {
        $report = $backfill->analyse();
        $this->printReport($report);

        if (! $this->option('execute')) {
            $this->info('Dry run only: nothing was changed. Re-run with --execute to create the assessments.');

            return self::SUCCESS;
        }

        $before = $this->sourceFingerprint();
        $created = $backfill->run();
        $after = $this->sourceFingerprint();

        $this->info("Created {$created} assessment(s).");

        if ($before !== $after) {
            $this->error('Source data changed during the backfill. Investigate before continuing.');

            return self::FAILURE;
        }
        $this->info('Source rows (clients, progress_reports) are unchanged.');

        return self::SUCCESS;
    }

    private function printReport(array $r): void
    {
        $this->info('Legacy assessment backfill report');
        $this->table(['Item', 'Count'], [
            ['Clients', $r['clients']['total']],
            ['  already migrated', $r['clients']['already']],
            ['  no initial measurements', $r['clients']['no_values']],
            ['  initial assessments to create', $r['clients']['to_create']],
            ['Progress reports (including deleted)', $r['reports']['total']],
            ['  soft-deleted (skipped, kept in old table)', $r['reports']['deleted']],
            ['  already migrated', $r['reports']['already']],
            ['  assessments to create', $r['reports']['to_create']],
            ['Values converted', $r['values']['converted']],
            ['Values blank', $r['values']['blank']],
            ['Values NOT converted (kept as original text)', $r['values']['unparsed']],
            ['Rows skipped', count($r['skipped'])],
        ]);

        if ($r['unparsed']) {
            $this->warn('Values that could not be converted (left empty, original kept in legacy_unparsed):');
            $this->table(['Source', 'Row id', 'Client id', 'Field', 'Original', 'Reason'],
                array_map(fn ($u) => [$u['source'], $u['id'], $u['client_id'], $u['field'], $u['original'], $u['reason']], $r['unparsed']));
        }
        if ($r['skipped']) {
            $this->warn('Rows skipped:');
            $this->table(['Source', 'Row id', 'Client id', 'Reason'],
                array_map(fn ($s) => [$s['source'], $s['id'], $s['client_id'], $s['reason']], $r['skipped']));
        }
    }

    /** Row counts and a checksum of the legacy columns, to prove they weren't modified. */
    private function sourceFingerprint(): array
    {
        $hash = fn (string $table, array $cols) => md5(DB::table($table)->orderBy('id')->get(array_merge(['id'], $cols))->toJson());

        return [
            DB::table('clients')->count(),
            DB::table('progress_reports')->count(),
            $hash('clients', array_keys(LegacyAssessmentBackfill::CLIENT_COLUMNS)),
            $hash('progress_reports', array_merge(['date', 'deleted_at'], array_keys(LegacyAssessmentBackfill::REPORT_COLUMNS))),
        ];
    }
}
