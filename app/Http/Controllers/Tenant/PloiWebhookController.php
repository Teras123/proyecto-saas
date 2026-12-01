<?php

declare(strict_types=1);

namespace App\Http\Controllers\Tenant;

use Illuminate\Http\Request;

class PloiWebhookController
{
    public function certificateIssued(Request $request)
    {
        if ($request->input('status') === 'success') {
            tenant()->domains()->where('domain', $request->input('tenant'))->firstOrFail()->update(['certificate_status' => 'issued']);
        }
    }

    public function certificateRevoked(Request $request)
    {
        if ($request->input('status') === 'success') {
            tenant()->domains()->where('domain', $request->input('tenant'))->firstOrFail()->update(['certificate_status' => 'revoked']);
        }
    }
}
