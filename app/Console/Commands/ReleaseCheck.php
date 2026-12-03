<?php

namespace App\Console\Commands;

use App\Support\Release\ReleaseChecks;
use Illuminate\Console\Command;

/**
 * Read-only release preflight (MVP 17, C85, R58). Run on staging and
 * production before and after deploy.sh. Exits 1 when a check fails.
 */
class ReleaseCheck extends Command
{
    protected $signature = 'release:check';

    protected $description = 'Check that this server is ready for the release (read-only)';

    public function handle(ReleaseChecks $checks): int
    {
        $results = $checks->run();

        $this->table(['Check', 'Result', 'Detail'], array_map(fn ($r) => [
            $r['check'],
            match ($r['status']) {
                ReleaseChecks::OK => '<info>OK</info>',
                ReleaseChecks::WARN => '<comment>WARN</comment>',
                default => '<error>FAIL</error>',
            },
            $r['detail'],
        ], $results));

        $failed = collect($results)->where('status', ReleaseChecks::FAIL)->count();
        $warned = collect($results)->where('status', ReleaseChecks::WARN)->count();

        if ($failed > 0) {
            $this->error("$failed check(s) failed, $warned warning(s). Fix the failures before going live.");

            return self::FAILURE;
        }

        $this->info($warned > 0 ? "No failures, $warned warning(s): review them." : 'All checks passed.');

        return self::SUCCESS;
    }
}
