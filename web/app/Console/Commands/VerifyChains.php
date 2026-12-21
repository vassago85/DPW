<?php

namespace App\Console\Commands;

use App\Domain\History\ChainVerifier;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

/**
 * php artisan dpw:verify-chains
 *
 * Re-hashes every change_events chain across every tenant and logs any
 * mismatch. Scheduled nightly (bootstrap/app.php). Exits non-zero if
 * any issue is found, so Horizon / the scheduler raises an alert.
 */
class VerifyChains extends Command
{
    protected $signature = 'dpw:verify-chains';

    protected $description = 'Walk every change_event chain and verify sha256 hash integrity.';

    public function handle(ChainVerifier $verifier): int
    {
        $started = microtime(true);
        $issues = $verifier->verifyAll();
        $elapsed = round(microtime(true) - $started, 2);

        if ($issues === []) {
            $this->info("dpw:verify-chains ok ({$elapsed}s)");
            Log::info('dpw.verify_chains.ok', ['elapsed_seconds' => $elapsed]);

            return self::SUCCESS;
        }

        $this->error('dpw:verify-chains FOUND '.count($issues).' issues:');
        foreach ($issues as $i) {
            $this->error(sprintf('  section=%s seq=%d: %s', $i['section_id'], $i['seq'], $i['reason']));
        }
        Log::critical('dpw.verify_chains.mismatch', [
            'count' => count($issues),
            'elapsed_seconds' => $elapsed,
            'issues' => $issues,
        ]);

        return self::FAILURE;
    }
}
