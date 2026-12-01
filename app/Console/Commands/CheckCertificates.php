<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\ForgeManager;
use App\Models\Central\Domain;
use Illuminate\Console\Command;

/**
 * Checks the status of SSL certificates for all domains with 'pending' certificate_status.
 * Updates certificate_status to 'issued' when certificates are issued,
 * and 'revoked' when certificates are revoked.
 *
 * Used only with Laravel Forge.
 *
 * @see ForgeManager
 */
class CheckCertificates extends Command
{
    protected $signature = 'forge:check-certificates';

    protected $description = 'Check status of pending SSL certificates';

    public function handle(): int
    {
        $manager = platformManager();

        if (! ($manager instanceof ForgeManager)) {
            return static::FAILURE;
        }

        $domains = Domain::where('certificate_status', 'pending')->get();

        $this->info("{$domains->count()} pending certificate(s).");

        foreach ($domains as $domain) {
            $status = $manager->getCertificateStatus($domain);

            if ($status === 'installed') {
                $domain->update(['certificate_status' => 'issued']);
                $this->info("Certificate issued for {$domain->domain}");
            } elseif ($status === 'revoked') {
                $domain->update(['certificate_status' => 'revoked']);
                $this->info("Certificate revoked for {$domain->domain}");
            }
        }

        return static::SUCCESS;
    }
}
