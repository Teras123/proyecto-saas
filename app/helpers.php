<?php

declare(strict_types=1);

use App\PlatformManager;

if (! function_exists('platformManager')) {
    function platformManager(): PlatformManager
    {
        return app(PlatformManager::class);
    }
}
