@extends('layouts.layout')

@section('title', 'Fax Transmission Logs')

@section('content')
<div class="d-flex align-items-sm-center flex-sm-row flex-column gap-2 pb-3 mb-3 border-1 border-bottom">
    <div class="flex-grow-1">
        <h4 class="fw-bold mb-0">
            <i class="ti ti-printer me-2 text-primary"></i>FAXAGE Transmission Logs
        </h4>
        <p class="text-muted mb-0 fs-13">
            Audit trail for outbound prescription and laboratory order faxes.
        </p>
    </div>
    <div>
        @if($isSandbox)
            <span class="badge bg-info-subtle text-info border border-info px-3 py-2 fs-12">
                <i class="ti ti-flask me-1"></i> FAXAGE Sandbox Mode Active
            </span>
        @else
            <span class="badge bg-success-subtle text-success border border-success px-3 py-2 fs-12">
                <i class="ti ti-shield-check me-1"></i> FAXAGE Live HIPAA API
            </span>
        @endif
    </div>
</div>

@if(session('success'))
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        {{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif

<div class="row g-3 mb-4">
    <div class="col-md-3 col-sm-6">
        <div class="card border shadow-sm h-100">
            <div class="card-body">
                <div class="text-muted fs-12 mb-1">Total Transmissions</div>
                <div class="fs-22 fw-bold text-dark">{{ $summary['total'] }}</div>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-sm-6">
        <div class="card border shadow-sm h-100">
            <div class="card-body">
                <div class="text-muted fs-12 mb-1">Queued</div>
                <div class="fs-22 fw-bold text-warning">{{ $summary['queued'] }}</div>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-sm-6">
        <div class="card border shadow-sm h-100">
            <div class="card-body">
                <div class="text-muted fs-12 mb-1">Sent / Delivered</div>
                <div class="fs-22 fw-bold text-success">{{ $summary['sent'] }}</div>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-sm-6">
        <div class="card border shadow-sm h-100">
            <div class="card-body">
                <div class="text-muted fs-12 mb-1">Failed</div>
                <div class="fs-22 fw-bold text-danger">{{ $summary['failed'] }}</div>
            </div>
        </div>
    </div>
</div>

<div class="card shadow-sm mb-3">
    <div class="card-body py-3">
        <form method="GET" action="{{ route('admin.fax-logs.index') }}" class="row g-2 align-items-center">
            <div class="col-md-5">
                <input type="text" name="q" value="{{ $search }}" class="form-control form-control-sm" placeholder="Search recipient name, fax number, or Job ID...">
            </div>
            <div class="col-md-3">
                <select name="status" class="form-select form-select-sm">
                    <option value="">All Statuses</option>
                    <option value="queued" @selected($status === 'queued')>Queued</option>
                    <option value="sent" @selected($status === 'sent')>Sent</option>
                    <option value="failed" @selected($status === 'failed')>Failed</option>
                </select>
            </div>
            <div class="col-md-4 d-flex gap-2">
                <button type="submit" class="btn btn-primary btn-sm">Filter</button>
                <a href="{{ route('admin.fax-logs.index') }}" class="btn btn-light border btn-sm">Reset</a>
            </div>
        </form>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>ID</th>
                        <th>Order</th>
                        <th>Recipient</th>
                        <th>Fax Number</th>
                        <th>Job ID</th>
                        <th>Mode</th>
                        <th>Status</th>
                        <th>Sent By</th>
                        <th>Timestamp</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($transmissions as $tx)
                        @php
                            $badgeClass = match ($tx->status) {
                                'sent' => 'bg-success-subtle text-success border-success',
                                'queued', 'pending' => 'bg-warning-subtle text-warning border-warning',
                                'failed' => 'bg-danger-subtle text-danger border-danger',
                                default => 'bg-secondary-subtle text-secondary border-secondary',
                            };
                        @endphp
                        <tr>
                            <td>#{{ $tx->id }}</td>
                            <td>
                                <span class="fw-semibold text-dark">{{ $tx->order_type_label }}</span>
                                <div class="text-muted fs-12">
                                    {{ $tx->faxable?->reference_number ?? ('#' . $tx->faxable_id) }}
                                </div>
                            </td>
                            <td>{{ $tx->recipient_name }}</td>
                            <td><code>{{ $tx->formatted_recipient_fax }}</code></td>
                            <td><code>{{ $tx->job_id ?? '—' }}</code></td>
                            <td>
                                <span class="badge bg-light text-dark border text-uppercase fs-11">{{ $tx->mode }}</span>
                            </td>
                            <td>
                                <span class="badge border {{ $badgeClass }}">{{ ucfirst($tx->status) }}</span>
                                @if($tx->status_detail)
                                    <div class="text-muted fs-11 text-truncate" style="max-width: 220px;" title="{{ $tx->status_detail }}">
                                        {{ $tx->status_detail }}
                                    </div>
                                @endif
                            </td>
                            <td>{{ $tx->sentBy?->name ?? 'System' }}</td>
                            <td class="fs-12 text-muted">
                                {{ ($tx->sent_at ?? $tx->created_at)?->format('d M Y, h:i A') }}
                            </td>
                            <td class="text-end">
                                @if($tx->job_id)
                                    <form method="POST" action="{{ route('admin.fax-logs.refresh', $tx->id) }}" class="d-inline">
                                        @csrf
                                        <button type="submit" class="btn btn-outline-secondary btn-sm py-0 px-2 fs-12">
                                            <i class="ti ti-refresh"></i> Refresh
                                        </button>
                                    </form>
                                @else
                                    <span class="text-muted fs-12">—</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="text-center py-5 text-muted">
                                No fax transmissions recorded yet.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @if($transmissions->hasPages())
        <div class="card-footer border-top d-flex justify-content-end">
            {{ $transmissions->links() }}
        </div>
    @endif
</div>
@endsection
