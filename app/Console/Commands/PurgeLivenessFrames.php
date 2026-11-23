<?php

namespace App\Console\Commands;

use App\Services\LivenessEvidence;
use Illuminate\Console\Command;

/**
 * Deletes the live face scan's step photos once they're no longer needed
 * (Data Privacy Act — keep personal data only as long as necessary):
 * LivenessEvidence::KEEP_DAYS after the ID was approved, or once the account
 * was removed. The selfie itself stays with the ID documents. Runs nightly
 * (routes/console.php).
 */
class PurgeLivenessFrames extends Command
{
    protected $signature = 'identity:purge-liveness-frames';

    protected $description = 'Delete live face scan step photos 90 days after ID approval or once the account is removed, and photos of unfinished registrations after a day';

    public function handle(): int
    {
        $purged = 0;

        LivenessEvidence::dueForPurge()->chunkById(100, function ($users) use (&$purged) {
            foreach ($users as $user) {
                $purged += LivenessEvidence::purge($user) ? 1 : 0;
            }
        });

        $this->info("Deleted the face scan step photos of {$purged} account(s).");

        // Photos kept for a registration that was never finished (RegistrationUploads).
        $abandoned = \App\Support\RegistrationUploads::purgeStale();
        $this->info("Deleted {$abandoned} unfinished registration upload folder(s).");

        return self::SUCCESS;
    }
}
