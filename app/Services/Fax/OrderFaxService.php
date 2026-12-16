<?php

namespace App\Services\Fax;

use App\Models\FaxTransmission;
use App\Models\LabOrder;
use App\Models\Prescription;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Validation\ValidationException;

class OrderFaxService
{
    public function __construct(
        protected FaxageService $faxage
    ) {}

    /**
     * Manually send a Prescription or LabOrder to its destination facility via FAXAGE.
     *
     * @throws ValidationException
     */
    public function sendOrderFax(
        Prescription|LabOrder $order,
        User $actor,
        ?string $overrideFax = null
    ): FaxTransmission {
        [$recipientName, $defaultFax, $pdfBinary, $filename] = $this->prepareOrderPayload($order);

        $rawFax = trim((string) ($overrideFax ?? ''));
        if ($rawFax === '') {
            $rawFax = trim((string) ($defaultFax ?? ''));
        }

        $normalizedFax = $this->faxage->normalizeUsCanadaFax($rawFax);

        $notifyUrl = trim((string) config('services.faxage.notify_url', ''));
        if ($notifyUrl === '') {
            $secret = (string) config('services.faxage.webhook_secret', '');
            $notifyUrl = route('webhooks.faxage', $secret !== '' ? ['token' => $secret] : []);
        }

        $result = $this->faxage->sendPdf(
            $normalizedFax,
            $recipientName,
            $filename,
            $pdfBinary,
            $notifyUrl
        );

        $now = now();
        $transmission = FaxTransmission::create([
            'faxable_type' => $order::class,
            'faxable_id' => $order->id,
            'provider' => 'faxage',
            'mode' => $result['mode'],
            'recipient_name' => $recipientName,
            'recipient_fax' => $normalizedFax,
            'job_id' => $result['job_id'],
            'status' => $result['status'],
            'status_detail' => $result['detail'],
            'sent_by_user_id' => $actor->id,
            'sent_at' => $result['success'] ? $now : null,
            'response_payload' => $result['raw'],
        ]);

        // Keep fax delivery state and destination fax snapshot synced on the order
        $orderUpdates = [
            'fax_status' => $result['status'],
            'fax_job_id' => $result['job_id'],
            'fax_sent_at' => $result['success'] ? $now : $order->fax_sent_at,
            'fax_error' => $result['success'] ? null : $result['detail'],
        ];

        $displayFax = $this->faxage->formatFaxDisplay($normalizedFax);
        if ($order instanceof Prescription && empty($order->pharmacy_fax_snapshot)) {
            $orderUpdates['pharmacy_fax_snapshot'] = $displayFax;
        } elseif ($order instanceof LabOrder && empty($order->laboratory_fax_snapshot)) {
            $orderUpdates['laboratory_fax_snapshot'] = $displayFax;
        }

        $order->updateQuietly($orderUpdates);

        return $transmission;
    }

    /**
     * Refresh the latest transmission status from FAXAGE for an order or a specific FaxTransmission.
     *
     * @throws ValidationException
     */
    public function refreshStatus(Prescription|LabOrder|FaxTransmission $target): FaxTransmission
    {
        $transmission = $target instanceof FaxTransmission
            ? $target
            : $target->latestFaxTransmission()->first();

        if (!$transmission || empty($transmission->job_id)) {
            throw ValidationException::withMessages([
                'fax' => ['No fax job ID found for this order yet. Send the fax first.'],
            ]);
        }

        $statusResult = $this->faxage->checkStatus($transmission->job_id, $transmission->mode);

        $transmission->update([
            'status' => $statusResult['status'],
            'status_detail' => $statusResult['detail'],
            'page_count' => $statusResult['page_count'] ?? $transmission->page_count,
            'completed_at' => $statusResult['status'] === FaxTransmission::STATUS_SENT
                ? ($transmission->completed_at ?: now())
                : $transmission->completed_at,
            'response_payload' => array_merge($transmission->response_payload ?? [], [
                'last_status_check' => $statusResult['raw'],
            ]),
        ]);

        $faxable = $transmission->faxable;
        if ($faxable instanceof Prescription || $faxable instanceof LabOrder) {
            $faxable->updateQuietly([
                'fax_status' => $statusResult['status'],
                'fax_error' => $statusResult['status'] === FaxTransmission::STATUS_FAILED ? $statusResult['detail'] : null,
            ]);
        }

        return $transmission->fresh();
    }

    /**
     * Process an inbound FAXAGE `url_notify` delivery status callback.
     */
    public function handleWebhook(array $payload): ?FaxTransmission
    {
        $jobId = trim((string) ($payload['jobid'] ?? $payload['job_id'] ?? ''));
        if ($jobId === '') {
            return null;
        }

        $transmission = FaxTransmission::where('job_id', $jobId)->latest()->first();
        if (!$transmission) {
            return null;
        }

        $remoteStatus = (string) ($payload['shortstatus'] ?? $payload['status'] ?? '');
        $detail = trim((string) ($payload['longstatus'] ?? $payload['detail'] ?? $remoteStatus));
        $pageCount = isset($payload['pagecount']) && is_numeric($payload['pagecount'])
            ? (int) $payload['pagecount']
            : (isset($payload['pages']) && is_numeric($payload['pages']) ? (int) $payload['pages'] : null);

        $mappedStatus = $this->faxage->mapRemoteStatus($remoteStatus);

        $transmission->update([
            'status' => $mappedStatus,
            'status_detail' => $detail ?: ucfirst($mappedStatus),
            'page_count' => $pageCount ?? $transmission->page_count,
            'completed_at' => $mappedStatus === FaxTransmission::STATUS_SENT ? now() : $transmission->completed_at,
            'webhook_payload' => $payload,
        ]);

        $faxable = $transmission->faxable;
        if ($faxable instanceof Prescription || $faxable instanceof LabOrder) {
            $faxable->updateQuietly([
                'fax_status' => $mappedStatus,
                'fax_error' => $mappedStatus === FaxTransmission::STATUS_FAILED ? ($detail ?: 'Delivery failed') : null,
            ]);
        }

        return $transmission->fresh();
    }

    /**
     * Build destination metadata and standalone DomPDF binary for either Prescription or LabOrder.
     *
     * @return array{0: string, 1: ?string, 2: string, 3: string}
     */
    protected function prepareOrderPayload(Prescription|LabOrder $order): array
    {
        if ($order instanceof Prescription) {
            $order->loadMissing(['patient.user', 'doctor.user', 'pharmacy']);
            $recipientName = $order->destination_pharmacy_name;
            $defaultFax = $order->destination_pharmacy_fax;
            $ref = $order->reference_number ?: ('RX-' . $order->id);
            $pdfBinary = Pdf::loadView('fax.prescription_pdf', [
                'prescription' => $order,
            ])->output();

            return [$recipientName, $defaultFax, $pdfBinary, "prescription-{$ref}.pdf"];
        }

        $order->loadMissing(['patient.user', 'doctor.user', 'laboratory', 'items']);
        $recipientName = $order->destination_laboratory_name;
        $defaultFax = $order->destination_laboratory_fax;
        $ref = $order->reference_number ?: ('LAB-' . $order->id);
        $pdfBinary = Pdf::loadView('fax.lab_order_pdf', [
            'labOrder' => $order,
            'patient' => $order->patient,
            'doctor' => $order->doctor,
        ])->output();

        return [$recipientName, $defaultFax, $pdfBinary, "lab-requisition-{$ref}.pdf"];
    }
}
