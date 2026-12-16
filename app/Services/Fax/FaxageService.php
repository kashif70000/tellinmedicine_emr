<?php

namespace App\Services\Fax;

use App\Models\FaxTransmission;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class FaxageService
{
    /**
     * Normalize and strictly validate a US/Canada 10-digit NANP fax number.
     *
     * Strips formatting characters and an optional leading country code '1'
     * when given 11 digits starting with '1'. Rejects non-US/CA or malformed numbers.
     *
     * @throws ValidationException
     */
    public function normalizeUsCanadaFax(?string $raw): string
    {
        $trimmed = trim((string) $raw);
        if ($trimmed === '') {
            throw ValidationException::withMessages([
                'fax_number' => ['A US/Canada 10-digit fax number is required to send a fax.'],
            ]);
        }

        // Reject explicit non-NANP international prefixes (+44, +91, 011..., etc.)
        if (str_starts_with($trimmed, '+') && !preg_match('/^\+1\b|\+1[\s\-\.\(]*[2-9]/', $trimmed)) {
            throw ValidationException::withMessages([
                'fax_number' => ['Only US/Canada (+1) 10-digit fax numbers are supported.'],
            ]);
        }

        $digits = preg_replace('/\D+/', '', $trimmed) ?? '';
        if (strlen($digits) === 11 && str_starts_with($digits, '1')) {
            $digits = substr($digits, 1);
        }

        if (!preg_match('/^[2-9]\d{2}[2-9]\d{6}$/', $digits)) {
            throw ValidationException::withMessages([
                'fax_number' => ['Invalid fax number. Please enter a valid 10-digit US/Canada fax number (e.g. 6175550199).'],
            ]);
        }

        return $digits;
    }

    /**
     * Format a US/Canada fax number cleanly for UI/PDF display.
     */
    public function formatFaxDisplay(?string $raw): ?string
    {
        if (empty($raw)) {
            return null;
        }

        $digits = preg_replace('/\D+/', '', (string) $raw) ?? '';
        if (strlen($digits) === 11 && str_starts_with($digits, '1')) {
            $digits = substr($digits, 1);
        }

        if (strlen($digits) === 10) {
            return sprintf('(%s) %s-%s', substr($digits, 0, 3), substr($digits, 3, 3), substr($digits, 6, 4));
        }

        return trim((string) $raw);
    }

    /**
     * Return true when sandbox simulation mode is active.
     */
    public function isSandbox(): bool
    {
        return (bool) config('services.faxage.sandbox', true);
    }

    /**
     * Send a PDF document via FAXAGE HTTPS POST API (`operation=sendfax`) or sandbox simulator.
     *
     * @return array{success: bool, mode: string, status: string, job_id: ?string, detail: string, raw: mixed}
     * @throws ValidationException
     */
    public function sendPdf(
        string $faxNumber,
        string $recipientName,
        string $filename,
        string $pdfBinary,
        ?string $notifyUrl = null
    ): array {
        if (!(bool) config('services.faxage.enabled', true)) {
            throw ValidationException::withMessages([
                'fax' => ['Fax transmission is currently disabled in server configuration.'],
            ]);
        }

        $normalizedFax = $this->normalizeUsCanadaFax($faxNumber);
        if ($pdfBinary === '') {
            throw ValidationException::withMessages([
                'fax' => ['Generated PDF payload is empty and cannot be faxed.'],
            ]);
        }

        $safeRecipient = Str::limit(trim($recipientName) ?: 'Recipient', 32, '');
        $safeFilename = preg_replace('/[^A-Za-z0-9._-]/', '_', $filename) ?: 'document.pdf';
        if (!str_ends_with(strtolower($safeFilename), '.pdf')) {
            $safeFilename .= '.pdf';
        }

        if ($this->isSandbox()) {
            $jobId = 'SBX-' . strtoupper(Str::random(10));

            return [
                'success' => true,
                'mode' => 'sandbox',
                'status' => FaxTransmission::STATUS_QUEUED,
                'job_id' => $jobId,
                'detail' => "Simulated FAXAGE queue accepted for {$this->formatFaxDisplay($normalizedFax)} (Sandbox Mode).",
                'raw' => [
                    'simulated' => true,
                    'jobid' => $jobId,
                    'faxno' => $normalizedFax,
                    'recipname' => $safeRecipient,
                    'filename' => $safeFilename,
                    'bytes' => strlen($pdfBinary),
                ],
            ];
        }

        [$username, $company, $password] = $this->requireLiveCredentials();

        $payload = [
            'username' => $username,
            'company' => $company,
            'password' => $password,
            'operation' => 'sendfax',
            'faxno' => $normalizedFax,
            'recipname' => $safeRecipient,
            'faxfilenames[0]' => $safeFilename,
            'faxfiledata[0]' => base64_encode($pdfBinary),
        ];

        $callerId = trim((string) config('services.faxage.caller_id', ''));
        if ($callerId !== '') {
            $payload['callerid'] = $callerId;
        }

        $effectiveNotifyUrl = trim((string) ($notifyUrl ?: config('services.faxage.notify_url', '')));
        if ($effectiveNotifyUrl !== '') {
            $payload['url_notify'] = $effectiveNotifyUrl;
        }

        try {
            $response = Http::asForm()
                ->timeout((int) config('services.faxage.timeout', 30))
                ->post((string) config('services.faxage.endpoint'), $payload);

            $body = trim($response->body());
            if (!$response->successful()) {
                return [
                    'success' => false,
                    'mode' => 'live',
                    'status' => FaxTransmission::STATUS_FAILED,
                    'job_id' => null,
                    'detail' => "FAXAGE HTTP {$response->status()}: " . Str::limit($body, 250),
                    'raw' => ['http_status' => $response->status(), 'body' => $body],
                ];
            }

            return $this->parseSendResponse($body);
        } catch (\Throwable $e) {
            return [
                'success' => false,
                'mode' => 'live',
                'status' => FaxTransmission::STATUS_FAILED,
                'job_id' => null,
                'detail' => 'FAXAGE transport error: ' . $e->getMessage(),
                'raw' => ['exception' => $e->getMessage()],
            ];
        }
    }

    /**
     * Poll FAXAGE (`operation=status`) for a job status, or advance sandbox job to sent.
     *
     * @return array{success: bool, mode: string, status: string, detail: string, page_count: ?int, raw: mixed}
     */
    public function checkStatus(string $jobId, ?string $mode = null): array
    {
        $effectiveMode = $mode ?: ($this->isSandbox() ? 'sandbox' : 'live');

        if ($effectiveMode === 'sandbox' || str_starts_with($jobId, 'SBX-')) {
            return [
                'success' => true,
                'mode' => 'sandbox',
                'status' => FaxTransmission::STATUS_SENT,
                'detail' => 'Sandbox transmission completed (simulated delivery confirmation).',
                'page_count' => 1,
                'raw' => [
                    'simulated' => true,
                    'jobid' => $jobId,
                    'status' => 'success',
                    'pagecount' => 1,
                ],
            ];
        }

        [$username, $company, $password] = $this->requireLiveCredentials();

        try {
            $response = Http::asForm()
                ->timeout((int) config('services.faxage.timeout', 30))
                ->post((string) config('services.faxage.endpoint'), [
                    'username' => $username,
                    'company' => $company,
                    'password' => $password,
                    'operation' => 'status',
                    'jobid' => $jobId,
                    'pagecount' => '1',
                    'useronly' => '1',
                    'extqueue' => '1',
                ]);

            $body = trim($response->body());
            if (!$response->successful()) {
                return [
                    'success' => false,
                    'mode' => 'live',
                    'status' => FaxTransmission::STATUS_QUEUED,
                    'detail' => "FAXAGE status HTTP {$response->status()}: " . Str::limit($body, 250),
                    'page_count' => null,
                    'raw' => ['http_status' => $response->status(), 'body' => $body],
                ];
            }

            return $this->parseStatusResponse($jobId, $body);
        } catch (\Throwable $e) {
            return [
                'success' => false,
                'mode' => 'live',
                'status' => FaxTransmission::STATUS_QUEUED,
                'detail' => 'FAXAGE status lookup error: ' . $e->getMessage(),
                'page_count' => null,
                'raw' => ['exception' => $e->getMessage()],
            ];
        }
    }

    /**
     * Map FAXAGE short/long status strings into internal transmission states.
     */
    public function mapRemoteStatus(?string $remoteStatus): string
    {
        $normalized = strtolower(trim((string) $remoteStatus));

        return match (true) {
            in_array($normalized, ['success', 'sent', 'completed', 'ok'], true) => FaxTransmission::STATUS_SENT,
            str_contains($normalized, 'fail') || str_contains($normalized, 'err') || in_array($normalized, ['busy', 'noanswer', 'cancel', 'cancelled'], true) => FaxTransmission::STATUS_FAILED,
            default => FaxTransmission::STATUS_QUEUED,
        };
    }

    /**
     * Parse FAXAGE sendfax response body (`JOBID: 123456` or `ERR...`).
     *
     * @return array{success: bool, mode: string, status: string, job_id: ?string, detail: string, raw: mixed}
     */
    protected function parseSendResponse(string $body): array
    {
        if (preg_match('/JOBID\s*:\s*([A-Za-z0-9_-]+)/i', $body, $matches)) {
            $jobId = $matches[1];

            return [
                'success' => true,
                'mode' => 'live',
                'status' => FaxTransmission::STATUS_QUEUED,
                'job_id' => $jobId,
                'detail' => "Accepted by FAXAGE (Job ID: {$jobId}).",
                'raw' => ['body' => $body, 'jobid' => $jobId],
            ];
        }

        return [
            'success' => false,
            'mode' => 'live',
            'status' => FaxTransmission::STATUS_FAILED,
            'job_id' => null,
            'detail' => 'FAXAGE rejected request: ' . Str::limit($body ?: 'Empty response', 250),
            'raw' => ['body' => $body],
        ];
    }

    /**
     * Parse FAXAGE status response lines.
     *
     * FAXAGE returns tab-separated fields such as:
     * jobid\tcommid\tdestname\tdestnum\tshortstatus\tlongstatus\tsendts\tcompletets\txmittime\tpagecount
     * or ERR... on error.
     *
     * @return array{success: bool, mode: string, status: string, detail: string, page_count: ?int, raw: mixed}
     */
    protected function parseStatusResponse(string $jobId, string $body): array
    {
        if ($body === '' || preg_match('/^ERR\b/i', $body)) {
            return [
                'success' => false,
                'mode' => 'live',
                'status' => FaxTransmission::STATUS_QUEUED,
                'detail' => Str::limit($body ?: 'Empty status response from FAXAGE', 250),
                'page_count' => null,
                'raw' => ['body' => $body],
            ];
        }

        $firstLine = trim(explode("\n", $body)[0]);
        $parts = preg_split('/\t+/', $firstLine) ?: [];

        $shortStatus = $parts[4] ?? $firstLine;
        $longStatus = $parts[5] ?? $shortStatus;
        $pageCount = isset($parts[9]) && is_numeric($parts[9]) ? (int) $parts[9] : null;

        $mappedStatus = $this->mapRemoteStatus($shortStatus);

        return [
            'success' => true,
            'mode' => 'live',
            'status' => $mappedStatus,
            'detail' => trim((string) $longStatus) ?: ucfirst($mappedStatus),
            'page_count' => $pageCount,
            'raw' => ['jobid' => $jobId, 'body' => $body, 'columns' => $parts],
        ];
    }

    /**
     * Validate required live FAXAGE credentials.
     *
     * @return array{0: string, 1: string, 2: string}
     * @throws ValidationException
     */
    protected function requireLiveCredentials(): array
    {
        $username = trim((string) config('services.faxage.username', ''));
        $company = trim((string) config('services.faxage.company', ''));
        $password = (string) config('services.faxage.password', '');

        if ($username === '' || $company === '' || $password === '') {
            throw ValidationException::withMessages([
                'fax' => ['Live FAXAGE credentials (FAXAGE_USERNAME, FAXAGE_COMPANY, FAXAGE_PASSWORD) are not configured. Enable FAXAGE_SANDBOX=true for local testing or configure credentials in .env.'],
            ]);
        }

        return [$username, $company, $password];
    }
}
