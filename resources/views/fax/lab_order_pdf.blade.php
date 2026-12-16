<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Fax Lab Requisition {{ $labOrder->reference_number ?: ('LAB-' . $labOrder->id) }}</title>
    <style>
        body {
            margin: 0;
            padding: 20px;
            font-family: DejaVu Sans, sans-serif;
            color: #111827;
            font-size: 12px;
            line-height: 1.45;
        }
        .fax-cover {
            border: 2px solid #111827;
            padding: 12px 14px;
            margin-bottom: 16px;
        }
        .fax-title {
            font-size: 15px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 6px;
        }
        .hipaa-box {
            background: #f3f4f6;
            border: 1px solid #d1d5db;
            padding: 8px 10px;
            font-size: 10px;
            color: #374151;
            margin-top: 8px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        .meta-table td {
            padding: 4px 6px;
            vertical-align: top;
        }
        .section-heading {
            font-size: 12px;
            font-weight: bold;
            text-transform: uppercase;
            border-bottom: 1.5px solid #111827;
            padding-bottom: 3px;
            margin: 14px 0 8px;
        }
        .lab-table th, .lab-table td {
            border: 1px solid #d1d5db;
            padding: 6px 8px;
            text-align: left;
            vertical-align: top;
        }
        .lab-table th {
            background: #f3f4f6;
            font-size: 11px;
        }
        .text-muted { color: #4b5563; font-size: 11px; }
        .signature-row {
            margin-top: 24px;
            border-top: 1px solid #d1d5db;
            padding-top: 12px;
        }
    </style>
</head>
<body>
    @php
        $siteName = \App\Models\Setting::getSiteName();
        $ref = $labOrder->reference_number ?: ('#LAB' . str_pad($labOrder->id, 4, '0', STR_PAD_LEFT));
        $patientObj = $labOrder->patient ?? ($patient ?? null);
        $doctorObj = $labOrder->doctor ?? ($doctor ?? null);
        $doctorName = optional($doctorObj)->display_name ?? 'Ordering Physician';
        $mrn = optional($patientObj)->mrn ?: ('PT' . str_pad(optional($patientObj)->id ?? $labOrder->patient_id, 4, '0', STR_PAD_LEFT));
        $items = $labOrder->items ?? collect();
    @endphp

    <div class="fax-cover">
        <div class="fax-title">{{ $siteName }} — Confidential Laboratory Requisition Fax</div>
        <table class="meta-table">
            <tr>
                <td style="width: 50%;">
                    <strong>TO LABORATORY:</strong> {{ $labOrder->destination_laboratory_name }}<br>
                    @if($labOrder->laboratory_address_snapshot)
                        {{ $labOrder->laboratory_address_snapshot }}<br>
                        {{ implode(', ', array_filter([$labOrder->laboratory_city_snapshot, $labOrder->laboratory_state_snapshot])) }} {{ $labOrder->laboratory_postal_code_snapshot }}<br>
                    @endif
                    @if($labOrder->destination_laboratory_fax)
                        <strong>Fax:</strong> {{ $labOrder->destination_laboratory_fax }}
                    @endif
                    @if($labOrder->laboratory_phone_snapshot)
                        | <strong>Tel:</strong> {{ $labOrder->laboratory_phone_snapshot }}
                    @endif
                </td>
                <td style="width: 50%;">
                    <strong>ORDERING PROVIDER:</strong> {{ $doctorName }}<br>
                    @if(optional($doctorObj)->license_number)
                        <strong>License #:</strong> {{ $doctorObj->license_number }}<br>
                    @endif
                    <strong>Order Ref:</strong> {{ $ref }}<br>
                    <strong>Ordered On:</strong> {{ ($labOrder->created_at ?? now())->format('M d, Y h:i A T') }}
                </td>
            </tr>
        </table>
        <div class="hipaa-box">
            <strong>HIPAA CONFIDENTIALITY NOTICE:</strong> The documents accompanying this facsimile transmission contain confidential Protected Health Information (PHI) intended solely for the laboratory recipient named above. Unauthorized review, use, disclosure, or distribution is strictly prohibited.
        </div>
    </div>

    <div class="section-heading">Patient Information</div>
    <table class="meta-table">
        <tr>
            <td><strong>Name:</strong> {{ optional(optional($patientObj)->user)->name ?? '—' }}</td>
            <td><strong>MRN:</strong> {{ $mrn }}</td>
            <td>
                <strong>Age / Gender:</strong>
                {{ optional($patientObj)->age ? ($patientObj->age . ' yrs') : '—' }}
                @if(optional($patientObj)->gender) / {{ ucfirst($patientObj->gender) }} @endif
            </td>
        </tr>
    </table>

    <div class="section-heading">Ordered Diagnostic Tests ({{ $items->count() }})</div>
    <table class="lab-table">
        <thead>
            <tr>
                <th style="width: 30px;">#</th>
                <th>Test Name</th>
                <th>Category</th>
                <th>LOINC</th>
                <th>Specimen</th>
            </tr>
        </thead>
        <tbody>
            @forelse($items as $idx => $item)
                <tr>
                    <td>{{ $idx + 1 }}</td>
                    <td>
                        <strong>{{ $item->test_name_snapshot }}</strong>
                        @if($item->short_name_snapshot)
                            <div class="text-muted">{{ $item->short_name_snapshot }}</div>
                        @endif
                    </td>
                    <td>{{ $item->category_snapshot ?: '—' }}</td>
                    <td>{{ $item->loinc_code_snapshot ?: '—' }}</td>
                    <td>{{ $item->specimen_snapshot ?: 'Routine' }}</td>
                </tr>
            @empty
                <tr><td colspan="5">No tests selected.</td></tr>
            @endforelse
        </tbody>
    </table>

    @if($labOrder->clinical_notes)
        <div class="section-heading">Clinical Indications / Notes</div>
        <p style="margin: 0;">{{ $labOrder->clinical_notes }}</p>
    @endif

    <div class="signature-row">
        <table class="meta-table">
            <tr>
                <td style="width: 60%;">
                    <strong>Ordering Provider Signature:</strong> {{ $doctorName }}<br>
                    <span class="text-muted">{{ optional($doctorObj)->specialization ?? 'Physician' }}</span>
                </td>
                <td style="width: 40%; text-align: right;">
                    <strong>Order Ref:</strong> {{ $ref }}<br>
                    <span class="text-muted">Generated via {{ $siteName }} EMR</span>
                </td>
            </tr>
        </table>
    </div>
</body>
</html>
