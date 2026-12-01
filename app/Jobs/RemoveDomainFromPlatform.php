<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\Central\Domain;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class RemoveDomainFromPlatform implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct(
        protected Domain $domain,
    ) {}

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        platformManager()->removeDomain($this->domain);
    }
}
