<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Fax Prescription {{ $prescription->reference_number ?: ('RX-' . $prescription->id) }}</title>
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
        .rx-table th, .rx-table td {
            border: 1px solid #d1d5db;
            padding: 6px 8px;
            text-align: left;
            vertical-align: top;
        }
        .rx-table th {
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
        $ref = $prescription->reference_number ?: ('#PRE' . str_pad($prescription->id, 4, '0', STR_PAD_LEFT));
        $doctorName = optional($prescription->doctor)->display_name ?? 'Attending Physician';
        $patientUser = optional(optional($prescription->patient)->user);
        $patientModel = $prescription->patient;
        $mrn = optional($patientModel)->mrn ?: ('PT' . str_pad($prescription->patient_id, 4, '0', STR_PAD_LEFT));
        $medicines = is_array($prescription->medicines) ? $prescription->medicines : [];
    @endphp

    <div class="fax-cover">
        <div class="fax-title">{{ $siteName }} — Confidential Prescription Fax</div>
        <table class="meta-table">
            <tr>
                <td style="width: 50%;">
                    <strong>TO PHARMACY:</strong> {{ $prescription->destination_pharmacy_name }}<br>
                    @if($prescription->pharmacy_address_snapshot)
                        {{ $prescription->pharmacy_address_snapshot }}<br>
                        {{ implode(', ', array_filter([$prescription->pharmacy_city_snapshot, $prescription->pharmacy_state_snapshot])) }} {{ $prescription->pharmacy_postal_code_snapshot }}<br>
                    @endif
                    @if($prescription->destination_pharmacy_fax)
                        <strong>Fax:</strong> {{ $prescription->destination_pharmacy_fax }}
                    @endif
                    @if($prescription->pharmacy_phone_snapshot)
                        | <strong>Tel:</strong> {{ $prescription->pharmacy_phone_snapshot }}
                    @endif
                </td>
                <td style="width: 50%;">
                    <strong>FROM:</strong> {{ $doctorName }}<br>
                    @if(optional($prescription->doctor)->license_number)
                        <strong>License #:</strong> {{ $prescription->doctor->license_number }}<br>
                    @endif
                    <strong>Prescription Ref:</strong> {{ $ref }}<br>
                    <strong>Date Issued:</strong> {{ ($prescription->created_at ?? now())->format('M d, Y h:i A T') }}
                </td>
            </tr>
        </table>
        <div class="hipaa-box">
            <strong>HIPAA CONFIDENTIALITY NOTICE:</strong> The documents accompanying this facsimile transmission contain confidential Protected Health Information (PHI) intended solely for the recipient named above. Unauthorized review, use, disclosure, or distribution is prohibited by federal and state law. If you received this fax in error, please notify the sender immediately and destroy all pages.
        </div>
    </div>

    <div class="section-heading">Patient Information</div>
    <table class="meta-table">
        <tr>
            <td><strong>Name:</strong> {{ $patientUser->name ?? '—' }}</td>
            <td><strong>MRN:</strong> {{ $mrn }}</td>
            <td>
                <strong>Age / Gender:</strong>
                {{ optional($patientModel)->age ? ($patientModel->age . ' yrs') : '—' }}
                @if(optional($patientModel)->gender) / {{ ucfirst($patientModel->gender) }} @endif
            </td>
        </tr>
    </table>

    @if($prescription->diagnosis)
        <div class="section-heading">Diagnosis / Clinical Indication</div>
        <p style="margin: 0;">{{ $prescription->diagnosis }}</p>
    @endif

    <div class="section-heading">Prescribed Medications</div>
    <table class="rx-table">
        <thead>
            <tr>
                <th style="width: 30px;">#</th>
                <th>Medication &amp; Strength</th>
                <th>Sig / Directions</th>
                <th>Qty / Refills</th>
            </tr>
        </thead>
        <tbody>
            @forelse($medicines as $idx => $med)
                @php
                    $name = $med['name'] ?? '—';
                    $strength = $med['strength'] ?? ($med['dosage'] ?? '');
                    $form = $med['dosage_form'] ?? '';
                    $route = $med['route'] ?? '';
                    $freq = $med['frequency'] ?? '';
                    $duration = $med['duration'] ?? '';
                    $qty = $med['quantity'] ?? '';
                    $unit = $med['unit'] ?? '';
                    $refills = $med['refills'] ?? 0;
                    $directions = $med['directions'] ?? ($med['notes'] ?? '');
                    $subAllowed = isset($med['substitutions_allowed']) ? (bool) $med['substitutions_allowed'] : true;
                @endphp
                <tr>
                    <td>{{ $idx + 1 }}</td>
                    <td>
                        <strong>{{ $name }}</strong>
                        @if($strength || $form || $route)
                            <div class="text-muted">{{ implode(' • ', array_filter([$strength, $form, $route])) }}</div>
                        @endif
                    </td>
                    <td>
                        {{ $directions ?: 'As directed' }}
                        @if($freq || $duration)
                            <div class="text-muted">{{ implode(' • ', array_filter([$freq, $duration])) }}</div>
                        @endif
                    </td>
                    <td>
                        {{ trim($qty . ' ' . $unit) ?: 'As prescribed' }}<br>
                        <span class="text-muted">Refills: {{ (int) $refills }} &bull; {{ $subAllowed ? 'Substitution Allowed' : 'DAW / No Sub' }}</span>
                    </td>
                </tr>
            @empty
                <tr><td colspan="4">No medications recorded.</td></tr>
            @endforelse
        </tbody>
    </table>

    @if($prescription->notes)
        <div class="section-heading">Prescriber Notes</div>
        <p style="margin: 0;">{{ $prescription->notes }}</p>
    @endif

    <div class="signature-row">
        <table class="meta-table">
            <tr>
                <td style="width: 60%;">
                    <strong>Electronically Signed By:</strong> {{ $doctorName }}<br>
                    <span class="text-muted">{{ optional($prescription->doctor)->specialization ?? 'Physician' }}</span>
                </td>
                <td style="width: 40%; text-align: right;">
                    <strong>Reference:</strong> {{ $ref }}<br>
                    <span class="text-muted">Generated via {{ $siteName }} EMR</span>
                </td>
            </tr>
        </table>
    </div>
</body>
</html>
