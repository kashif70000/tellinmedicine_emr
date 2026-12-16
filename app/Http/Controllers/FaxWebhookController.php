<?php

namespace App\Http\Controllers;

use App\Services\Fax\OrderFaxService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;

class FaxWebhookController extends Controller
{
    public function __construct(
        protected OrderFaxService $orderFaxService
    ) {}

    /**
     * Handle inbound FAXAGE delivery status notification (`url_notify`).
     */
    public function handle(Request $request): Response
    {
        $configuredSecret = (string) config('services.faxage.webhook_secret', '');
        $providedToken = (string) ($request->query('token') ?? $request->header('X-Faxage-Token') ?? '');

        if ($configuredSecret !== '' && !hash_equals($configuredSecret, $providedToken)) {
            Log::warning('Rejected FAXAGE webhook with invalid secret token.');

            return response('Unauthorized', 403);
        }

        $this->orderFaxService->handleWebhook($request->all());

        return response('OK', 200);
    }
}
