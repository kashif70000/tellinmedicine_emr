@php
    $faxStatus = $order->fax_status ?? 'not_sent';
    $statusBadge = match ($faxStatus) {
        'sent' => ['bg-success-subtle text-success border-success', 'Sent via Fax'],
        'queued', 'pending' => ['bg-warning-subtle text-warning border-warning', 'Queued'],
        'failed' => ['bg-danger-subtle text-danger border-danger', 'Fax Failed'],
        default => ['bg-secondary-subtle text-secondary border-secondary', 'Not Faxed'],
    };
@endphp

@if(session('success'))
    <div class="alert alert-success alert-dismissible fade show no-print" role="alert">
        {{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif

@if(session('error') || $errors->has('fax_number') || $errors->has('fax'))
    <div class="alert alert-danger alert-dismissible fade show no-print" role="alert">
        {{ session('error') ?: ($errors->first('fax_number') ?: $errors->first('fax')) }}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif

<div class="card border shadow-sm mb-3 no-print">
    <div class="card-body py-3">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <i class="ti ti-printer text-primary fs-18"></i>
                <span class="fw-semibold text-dark">FAXAGE {{ $recipientLabel }} Transmission</span>
                <span class="badge border {{ $statusBadge[0] }}">{{ $statusBadge[1] }}</span>
                @if(config('services.faxage.sandbox'))
                    <span class="badge bg-info-subtle text-info border border-info-subtle">Sandbox Mode</span>
                @endif
            </div>
            <div class="text-muted fs-12">
                @if($order->fax_job_id)
                    Job ID: <code class="text-dark">{{ $order->fax_job_id }}</code>
                @endif
                @if($order->fax_sent_at)
                    <span class="ms-2">Sent: {{ $order->fax_sent_at->format('d M Y, h:i A') }}</span>
                @endif
            </div>
        </div>

        @if($order->fax_error)
            <div class="text-danger fs-12 mb-2">
                <i class="ti ti-alert-circle me-1"></i>{{ $order->fax_error }}
            </div>
        @endif

        @if($canFax)
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pt-2 border-top">
                <form method="POST" action="{{ $sendRoute }}" class="d-flex flex-wrap align-items-center gap-2 flex-grow-1">
                    @csrf
                    <div class="input-group input-group-sm" style="max-width: 340px;">
                        <span class="input-group-text bg-light">US/CA Fax</span>
                        <input
                            type="text"
                            name="fax_number"
                            class="form-control"
                            value="{{ old('fax_number', $destinationFax) }}"
                            placeholder="10-digit fax e.g. 6175550199"
                            required
                        >
                    </div>
                    <button type="submit" class="btn btn-primary btn-sm d-inline-flex align-items-center gap-1">
                        <i class="ti ti-send"></i>
                        {{ in_array($faxStatus, ['queued', 'sent'], true) ? 'Resend Fax' : 'Send Fax' }}
                    </button>
                </form>

                @if($order->fax_job_id && $refreshRoute)
                    <form method="POST" action="{{ $refreshRoute }}">
                        @csrf
                        <button type="submit" class="btn btn-outline-secondary btn-sm d-inline-flex align-items-center gap-1">
                            <i class="ti ti-refresh"></i> Refresh Status
                        </button>
                    </form>
                @endif
            </div>
        @endif
    </div>
</div>
