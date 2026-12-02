<?php

namespace App\Console\Commands;

use App\Models\PaymentRecord;
use App\Support\Memberships\LegacyBackfill;
use App\Support\Money;
use Illuminate\Console\Command;

/**
 * Dry run by default. Shows what would be migrated, what is skipped and why,
 * and money totals for reconciliation. Pass --execute to create the legacy
 * memberships. Safe to run repeatedly.
 */
class BackfillLegacyMemberships extends Command
{
    protected $signature = 'memberships:backfill-legacy {--execute : Create the memberships (default is a dry run)}';

    protected $description = 'Create legacy memberships from existing payment records (dry run unless --execute)';

    public function handle(LegacyBackfill $backfill): int
    {
        $report = $backfill->analyse();
        $this->printReport($report);

        if (! $this->option('execute')) {
            $this->newLine();
            $this->info('Dry run only: nothing was changed. Re-run with --execute to create the memberships.');

            return self::SUCCESS;
        }

        $before = $this->paymentTotals();
        $created = $backfill->run();
        $after = $this->paymentTotals();

        $this->newLine();
        $this->info("Created {$created} legacy membership(s).");
        $this->line('Payment rows before/after: ' . $before['count'] . ' / ' . $after['count']);
        $this->line('Payment total before/after: ' . Money::formatCents($before['cents']) . ' / ' . Money::formatCents($after['cents']));

        if ($before !== $after) {
            $this->error('Reconciliation mismatch: payment totals changed. Investigate before continuing.');

            return self::FAILURE;
        }

        $this->info('Reconciliation OK: payment rows and totals are unchanged.');

        return self::SUCCESS;
    }

    private function printReport(array $report): void
    {
        $this->info('Legacy membership backfill report');
        $this->table(['Item', 'Count'], [
            ['Payment records (including deleted)', $report['total']],
            ['Already linked to a membership', $report['already_linked']],
            ['Soft-deleted (skipped)', $report['deleted']],
            ['Invalid (skipped)', count($report['invalid'])],
            ['Ambiguous: overlapping or duplicate (skipped)', count($report['ambiguous'])],
            ['Eligible = memberships to create', $report['eligible']->count()],
        ]);

        $this->table(['Reconciliation', 'Amount (JMD)'], [
            ['All non-deleted payments', Money::formatCents($report['totals']['all_active_cents'])],
            ['Already linked', Money::formatCents($report['totals']['linked_cents'])],
            ['Eligible (to be linked)', Money::formatCents($report['totals']['eligible_cents'])],
        ]);

        foreach (['invalid' => 'Invalid payments', 'ambiguous' => 'Ambiguous payments'] as $key => $title) {
            if ($report[$key] !== []) {
                $this->warn($title . ' (left unchanged, review manually):');
                $this->table(['Payment #', 'Client #', 'Reason'], array_map(
                    fn ($row) => [$row['payment_id'], $row['client_id'], $row['reason']],
                    $report[$key]
                ));
            }
        }
    }

    private function paymentTotals(): array
    {
        $rows = PaymentRecord::withTrashed()->get(['amount']);

        return [
            'count' => $rows->count(),
            'cents' => $rows->sum(fn ($p) => Money::isValid((string) $p->amount) ? Money::toCents((string) $p->amount) : 0),
        ];
    }
}
