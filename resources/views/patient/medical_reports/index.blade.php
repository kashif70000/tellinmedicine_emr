@extends('layouts.layout')

@section('title', 'Medical Records & Test Reports')

@section('content')
<div class="d-flex align-items-sm-center justify-content-between flex-wrap gap-2 mb-4">
    <div>
        <h4 class="fw-bold mb-1">Medical Records &amp; Test Reports</h4>
        <p class="text-muted mb-0">
            Upload your lab results, scans, and clinical documents securely.
            <span class="badge bg-primary-subtle text-primary border border-primary-subtle ms-1">
                MRN: {{ $patient->mrn }}
            </span>
        </p>
    </div>
    <div>
        <button type="button" class="btn btn-primary d-inline-flex align-items-center" data-bs-toggle="modal" data-bs-target="#uploadReportModal">
            <i class="ti ti-upload me-1"></i> Upload Medical Report
        </button>
    </div>
</div>

<!-- Summary Cards -->
<div class="row g-3 mb-4">
    <div class="col-xl-3 col-sm-6">
        <div class="card border-0 shadow-sm h-100 mb-0">
            <div class="card-body d-flex align-items-center justify-content-between">
                <div>
                    <span class="fs-12 fw-semibold text-muted text-uppercase">Total Reports</span>
                    <h3 class="fw-bold mb-0 mt-1">{{ number_format($counts['total']) }}</h3>
                </div>
                <span class="avatar rounded-circle bg-primary-subtle text-primary fs-20">
                    <i class="ti ti-files"></i>
                </span>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-sm-6">
        <div class="card border-0 shadow-sm h-100 mb-0">
            <div class="card-body d-flex align-items-center justify-content-between">
                <div>
                    <span class="fs-12 fw-semibold text-muted text-uppercase">Lab Reports</span>
                    <h3 class="fw-bold mb-0 mt-1">{{ number_format($counts['lab_report']) }}</h3>
                </div>
                <span class="avatar rounded-circle bg-info-subtle text-info fs-20">
                    <i class="ti ti-flask"></i>
                </span>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-sm-6">
        <div class="card border-0 shadow-sm h-100 mb-0">
            <div class="card-body d-flex align-items-center justify-content-between">
                <div>
                    <span class="fs-12 fw-semibold text-muted text-uppercase">Imaging / Scans</span>
                    <h3 class="fw-bold mb-0 mt-1">{{ number_format($counts['imaging']) }}</h3>
                </div>
                <span class="avatar rounded-circle bg-success-subtle text-success fs-20">
                    <i class="ti ti-scan"></i>
                </span>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-sm-6">
        <div class="card border-0 shadow-sm h-100 mb-0">
            <div class="card-body d-flex align-items-center justify-content-between">
                <div>
                    <span class="fs-12 fw-semibold text-muted text-uppercase">Other Documents</span>
                    <h3 class="fw-bold mb-0 mt-1">{{ number_format($counts['other']) }}</h3>
                </div>
                <span class="avatar rounded-circle bg-warning-subtle text-warning fs-20">
                    <i class="ti ti-file-description"></i>
                </span>
            </div>
        </div>
    </div>
</div>

<!-- Filter & Reports Table -->
<div class="card border-0 shadow-sm">
    <div class="card-header bg-white py-3">
        <form method="GET" action="{{ route('patient.medical-reports.index') }}" class="row g-2 align-items-center">
            <div class="col-md-5">
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-light"><i class="ti ti-search text-muted"></i></span>
                    <input type="text" name="q" class="form-control" value="{{ $search }}" placeholder="Search by report title, lab name, filename...">
                </div>
            </div>
            <div class="col-md-4">
                <select name="report_type" class="form-select form-select-sm">
                    <option value="">All Report Types</option>
                    @foreach($reportTypes as $key => $label)
                        <option value="{{ $key }}" {{ $selectedType === $key ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-sm btn-primary flex-fill">
                    <i class="ti ti-filter me-1"></i> Filter
                </button>
                <a href="{{ route('patient.medical-reports.index') }}" class="btn btn-sm btn-outline-secondary">
                    Reset
                </a>
            </div>
        </form>
    </div>

    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 fs-13">
                <thead class="table-light">
                    <tr>
                        <th class="ps-3">Report Title</th>
                        <th>Type</th>
                        <th>Test Date</th>
                        <th>Lab / Provider</th>
                        <th>File</th>
                        <th>Uploaded</th>
                        <th class="text-end pe-3">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($reports as $report)
                        <tr>
                            <td class="ps-3">
                                <div class="fw-semibold text-dark">{{ $report->title }}</div>
                                @if($report->notes)
                                    <div class="text-muted fs-12 text-truncate" style="max-width: 260px;" title="{{ $report->notes }}">{{ $report->notes }}</div>
                                @endif
                            </td>
                            <td>
                                <span class="badge bg-light text-dark border">{{ $report->report_type_label }}</span>
                            </td>
                            <td>{{ $report->report_date ? $report->report_date->format('M d, Y') : '—' }}</td>
                            <td class="text-muted">{{ $report->provider_or_lab ?: '—' }}</td>
                            <td>
                                <span class="badge {{ $report->isPdf() ? 'bg-danger-subtle text-danger' : 'bg-info-subtle text-info' }}">
                                    <i class="ti {{ $report->isPdf() ? 'ti-file-type-pdf' : 'ti-photo' }} me-1"></i>
                                    {{ strtoupper(pathinfo($report->original_filename, PATHINFO_EXTENSION) ?: 'FILE') }}
                                </span>
                                <span class="fs-11 text-muted ms-1">{{ $report->formatted_size }}</span>
                            </td>
                            <td class="text-muted">{{ $report->created_at->format('M d, Y') }}</td>
                            <td class="text-end pe-3">
                                <div class="btn-group btn-group-sm">
                                    <button type="button"
                                        class="btn btn-outline-primary"
                                        onclick="previewMedicalReport({{ json_encode(route('medical-reports.file', [$report->id, 'inline' => 1])) }}, {{ json_encode($report->title) }}, {{ json_encode($report->isPdf()) }})">
                                        <i class="ti ti-eye"></i>
                                    </button>
                                    <a href="{{ route('medical-reports.file', $report->id) }}" class="btn btn-outline-success" title="Download">
                                        <i class="ti ti-download"></i>
                                    </a>
                                    <form action="{{ route('patient.medical-reports.destroy', $report->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Remove this medical report?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-outline-danger" title="Delete">
                                            <i class="ti ti-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-5 text-muted">
                                <i class="ti ti-file-medical fs-32 d-block mb-2 opacity-50"></i>
                                No medical reports uploaded yet. Click <strong>Upload Medical Report</strong> to add your lab tests or scans.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if($reports->hasPages())
        <div class="card-footer bg-white">
            {{ $reports->links() }}
        </div>
    @endif
</div>

<!-- Upload Report Modal -->
<div class="modal fade" id="uploadReportModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <form action="{{ route('patient.medical-reports.store') }}" method="POST" enctype="multipart/form-data" id="uploadReportForm">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title fw-bold"><i class="ti ti-file-upload text-primary me-1"></i> Upload Medical Report</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-info py-2 fs-12 mb-3">
                        <i class="ti ti-lock me-1"></i> Files are stored privately and visible only to you, your treating doctors, and administrators. Allowed: <strong>PDF, JPG, PNG, WEBP</strong> (Max <strong>30 MB</strong>).
                    </div>

                    <div class="row g-3">
                        <div class="col-md-7">
                            <label class="form-label fw-semibold">Report Title <span class="text-danger">*</span></label>
                            <input type="text" name="title" class="form-control" value="{{ old('title') }}" placeholder="e.g. Complete Blood Count (CBC)" required>
                        </div>
                        <div class="col-md-5">
                            <label class="form-label fw-semibold">Report Type <span class="text-danger">*</span></label>
                            <select name="report_type" class="form-select" required>
                                @foreach($reportTypes as $key => $label)
                                    <option value="{{ $key }}" {{ old('report_type') === $key ? 'selected' : '' }}>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Test / Report Date</label>
                            <input type="date" name="report_date" class="form-control" value="{{ old('report_date') }}" max="{{ date('Y-m-d') }}">
                        </div>
                        <div class="col-md-8">
                            <label class="form-label fw-semibold">Laboratory / Hospital Name</label>
                            <input type="text" name="provider_or_lab" class="form-control" value="{{ old('provider_or_lab') }}" placeholder="e.g. Quest Diagnostics, Lowell General Hospital">
                        </div>

                        @if($appointments->isNotEmpty())
                            <div class="col-12">
                                <label class="form-label fw-semibold">Link to Appointment (Optional)</label>
                                <select name="appointment_id" class="form-select">
                                    <option value="">— Not linked to a specific appointment —</option>
                                    @foreach($appointments as $appt)
                                        <option value="{{ $appt->id }}" {{ old('appointment_id') == $appt->id ? 'selected' : '' }}>
                                            {{ $appt->appointment_date->format('M d, Y') }} — Dr. {{ $appt->doctor?->user?->name ?? 'Doctor' }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        @endif

                        <div class="col-12">
                            <label class="form-label fw-semibold">Report File (PDF / Image, Max 30 MB) <span class="text-danger">*</span></label>
                            <input type="file" name="file" id="reportFileInput" class="form-control" accept=".pdf,.jpg,.jpeg,.png,.webp,application/pdf,image/*" required>
                            <div class="text-danger small mt-1 d-none" id="fileSizeError">Selected file exceeds the 30 MB limit.</div>
                        </div>

                        <div class="col-12">
                            <label class="form-label fw-semibold">Notes (Optional)</label>
                            <textarea name="notes" rows="2" class="form-control" placeholder="Any symptoms or context for your doctor...">{{ old('notes') }}</textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary" id="uploadReportSubmitBtn">
                        <i class="ti ti-upload me-1"></i> Upload Report
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Preview Modal -->
<div class="modal fade" id="previewReportModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header">
                <h5 class="modal-title fw-bold" id="previewReportTitle">Report Preview</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-0" id="previewReportBody" style="min-height: 70vh; background: #f8fafc;"></div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
    document.getElementById('reportFileInput')?.addEventListener('change', function () {
        const err = document.getElementById('fileSizeError');
        const btn = document.getElementById('uploadReportSubmitBtn');
        const file = this.files && this.files[0];
        if (file && file.size > 30 * 1024 * 1024) {
            err.classList.remove('d-none');
            btn.disabled = true;
        } else {
            err.classList.add('d-none');
            btn.disabled = false;
        }
    });

    function previewMedicalReport(url, title, isPdf) {
        document.getElementById('previewReportTitle').innerText = title || 'Report Preview';
        const body = document.getElementById('previewReportBody');
        if (isPdf) {
            body.innerHTML = `<iframe src="${url}" style="width:100%;height:75vh;border:0;"></iframe>`;
        } else {
            body.innerHTML = `<div class="p-3 text-center"><img src="${url}" alt="${title}" class="img-fluid rounded shadow-sm" style="max-height:72vh;"></div>`;
        }
        bootstrap.Modal.getOrCreateInstance(document.getElementById('previewReportModal')).show();
    }
</script>
@endsection
