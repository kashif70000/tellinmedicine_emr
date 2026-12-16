@extends('layouts.layout')

@section('title', $meta['title'])

@section('styles')
<style>
    .locations-hero {
        background: linear-gradient(135deg, #2E37A4 0%, #3538CD 50%, #4338CA 100%);
        color: #ffffff;
        border-radius: 16px;
        padding: 24px 28px;
        margin-bottom: 24px;
        box-shadow: 0 10px 25px -5px rgba(46, 55, 164, 0.25);
    }
    .loc-stat-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        padding: 18px 20px;
        height: 100%;
    }
    .country-pill {
        cursor: pointer;
        transition: all 0.15s ease;
    }
    .country-pill.active {
        background-color: #2E37A4 !important;
        color: #ffffff !important;
        border-color: #2E37A4 !important;
    }
</style>
@endsection

@section('content')
<div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
    <div>
        <h3 class="mb-1 fw-bold text-dark">{{ $meta['title'] }}</h3>
        <span class="text-muted fs-13">Locations &raquo; {{ $meta['plural'] }}</span>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        <a href="{{ route('admin.locations.index', 'hospitals') }}" class="btn btn-sm {{ $facilityType === 'hospital' ? 'btn-primary' : 'btn-outline-secondary' }}">
            <i class="ti ti-building-hospital me-1"></i> Hospitals
        </a>
        <a href="{{ route('admin.locations.index', 'pharmacies') }}" class="btn btn-sm {{ $facilityType === 'pharmacy' ? 'btn-primary' : 'btn-outline-secondary' }}">
            <i class="ti ti-pill me-1"></i> Pharmacies
        </a>
        <a href="{{ route('admin.locations.index', 'laboratories') }}" class="btn btn-sm {{ $facilityType === 'laboratory' ? 'btn-primary' : 'btn-outline-secondary' }}">
            <i class="ti ti-flask me-1"></i> Labs
        </a>
        <a href="{{ route('admin.directory-scraper.index') }}" class="btn btn-sm btn-outline-primary">
            <i class="ti ti-database-import me-1"></i> Scraper
        </a>
    </div>
</div>

<!-- Hero -->
<div class="locations-hero">
    <div class="row align-items-center">
        <div class="col-lg-8">
            <div class="d-flex align-items-center gap-3 mb-2">
                <div class="d-flex align-items-center justify-content-center rounded-3" style="width: 46px; height: 46px; background: rgba(255,255,255,0.18); border: 1px solid rgba(255,255,255,0.35);">
                    <i class="ti {{ $meta['icon'] }} fs-24 text-white"></i>
                </div>
                <h4 class="fw-bold mb-0 text-white">{{ $meta['title'] }}</h4>
            </div>
            <p class="text-white text-opacity-90 fs-14 mb-0">{{ $meta['subtitle'] }}</p>
        </div>
        <div class="col-lg-4 text-lg-end mt-3 mt-lg-0">
            <span class="badge bg-white text-dark fs-12 px-3 py-2 rounded-pill shadow-sm">
                <i class="ti ti-world text-primary me-1"></i> {{ $countryBreakdown->count() }} Countries Indexed
            </span>
        </div>
    </div>
</div>

<!-- Summary Cards -->
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="loc-stat-card d-flex align-items-center justify-content-between">
            <div>
                <span class="fs-12 fw-semibold text-muted text-uppercase">Total {{ $meta['plural'] }}</span>
                <h3 class="fw-bold text-dark mt-1 mb-0">{{ number_format($totalCount) }}</h3>
                <span class="fs-12 text-muted">Across {{ $countryBreakdown->count() }} countries</span>
            </div>
            <div class="p-3 rounded-circle" style="background: #eef2ff; color: #2E37A4;">
                <i class="ti {{ $meta['icon'] }} fs-24"></i>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="loc-stat-card d-flex align-items-center justify-content-between">
            <div>
                <span class="fs-12 fw-semibold text-muted text-uppercase">With GPS Coordinates</span>
                <h3 class="fw-bold text-dark mt-1 mb-0">{{ number_format($withCoordsCount) }}</h3>
                <span class="fs-12 text-success"><i class="ti ti-map-pin me-1"></i>Ready for map lookup</span>
            </div>
            <div class="p-3 rounded-circle" style="background: #ecfdf5; color: #059669;">
                <i class="ti ti-map-pin fs-24"></i>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="loc-stat-card d-flex align-items-center justify-content-between">
            <div>
                <span class="fs-12 fw-semibold text-muted text-uppercase">With Phone Number</span>
                <h3 class="fw-bold text-dark mt-1 mb-0">{{ number_format($withPhoneCount) }}</h3>
                <span class="fs-12 text-info"><i class="ti ti-phone me-1"></i>Verified contact info</span>
            </div>
            <div class="p-3 rounded-circle" style="background: #f0f9ff; color: #0284c7;">
                <i class="ti ti-phone fs-24"></i>
            </div>
        </div>
    </div>
</div>

<!-- Quick Country Pills -->
<div class="card border-0 shadow-sm rounded-3 mb-3">
    <div class="card-body py-2 px-3 d-flex align-items-center flex-wrap gap-2">
        <span class="fs-12 fw-semibold text-muted me-1">Countries:</span>
        <button type="button" class="btn btn-sm btn-outline-secondary country-pill active" data-country="" onclick="selectCountryPill(this, '')">
            All ({{ number_format($totalCount) }})
        </button>
        @foreach($countryBreakdown as $c)
            <button type="button" class="btn btn-sm btn-outline-secondary country-pill" data-country="{{ $c['code'] }}" onclick="selectCountryPill(this, '{{ $c['code'] }}')">
                {{ $c['name'] }} ({{ number_format($c['total']) }})
            </button>
        @endforeach
    </div>
</div>

<!-- Filter & Directory Table -->
<div class="card border-0 shadow-sm rounded-3">
    <div class="card-header bg-white border-bottom py-3">
        <div class="row g-2 align-items-center">
            <div class="col-lg-4 col-md-6">
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-light"><i class="ti ti-search text-muted"></i></span>
                    <input type="text" class="form-control" id="filterSearch" placeholder="Search name, city, street, postal code, NPI...">
                </div>
            </div>
            <div class="col-lg-2 col-md-3 col-6">
                <select class="form-select form-select-sm" id="filterCountry">
                    <option value="">All Countries</option>
                    @foreach($countryBreakdown as $c)
                        <option value="{{ $c['code'] }}">{{ $c['name'] }} ({{ $c['code'] }})</option>
                    @endforeach
                </select>
            </div>
            <div class="col-lg-2 col-md-3 col-6">
                <select class="form-select form-select-sm" id="filterState">
                    <option value="">All States / Regions</option>
                </select>
            </div>
            <div class="col-lg-2 col-md-4 col-6">
                <select class="form-select form-select-sm" id="filterSource">
                    <option value="">All Sources</option>
                    @foreach($sources as $src)
                        <option value="{{ $src->primary_source }}">{{ $src->primary_source }} ({{ number_format($src->total) }})</option>
                    @endforeach
                </select>
            </div>
            <div class="col-lg-2 col-md-8 col-6 d-flex align-items-center justify-content-end gap-2">
                <div class="form-check form-check-inline mb-0">
                    <input class="form-check-input" type="checkbox" id="filterHasCoords">
                    <label class="form-check-label fs-12" for="filterHasCoords">GPS</label>
                </div>
                <div class="form-check form-check-inline mb-0">
                    <input class="form-check-input" type="checkbox" id="filterHasPhone">
                    <label class="form-check-label fs-12" for="filterHasPhone">Phone</label>
                </div>
                <button type="button" class="btn btn-sm btn-outline-secondary" onclick="resetFilters()" title="Reset Filters">
                    <i class="ti ti-rotate"></i>
                </button>
            </div>
        </div>
    </div>

    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 fs-13">
                <thead class="table-light">
                    <tr>
                        <th class="ps-3">Name</th>
                        <th>Address</th>
                        <th>City / State</th>
                        <th>Country</th>
                        <th>Phone</th>
                        <th>Source</th>
                        <th class="text-end pe-3">Actions</th>
                    </tr>
                </thead>
                <tbody id="locationsTableBody">
                    <tr>
                        <td colspan="7" class="text-center py-5 text-muted">
                            <div class="spinner-border spinner-border-sm text-primary me-2"></div> Loading {{ strtolower($meta['plural']) }}...
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card-footer bg-white d-flex justify-content-between align-items-center flex-wrap gap-2 py-3">
        <span class="fs-12 text-muted" id="paginationInfo">Showing 0 records</span>
        <div class="btn-group btn-group-sm" id="paginationControls"></div>
    </div>
</div>

<!-- Detail Modal -->
<div class="modal fade" id="facilityDetailModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header">
                <h5 class="modal-title fw-bold" id="modalFacilityTitle">Facility Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="modalFacilityBody">
                <div class="text-center py-4 text-muted">Loading...</div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
    const locRoutes = {
        data: "{{ route('admin.locations.data', $slug) }}",
        states: "{{ route('admin.locations.states', $slug) }}",
        showBase: "{{ url('/admin/locations/item') }}",
    };

    let currentPage = 1;
    let searchTimer = null;

    function escapeHtml(str) {
        if (str === null || str === undefined) return '';
        return String(str).replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));
    }

    function selectCountryPill(btn, code) {
        document.querySelectorAll('.country-pill').forEach(el => el.classList.remove('active'));
        btn.classList.add('active');
        document.getElementById('filterCountry').value = code;
        loadStatesForCountry(code);
        loadLocations(1);
    }

    function syncCountryPill(code) {
        document.querySelectorAll('.country-pill').forEach(el => {
            el.classList.toggle('active', (el.dataset.country || '') === (code || ''));
        });
    }

    function loadStatesForCountry(country) {
        const stateSel = document.getElementById('filterState');
        stateSel.innerHTML = '<option value="">All States / Regions</option>';

        fetch(`${locRoutes.states}?country=${encodeURIComponent(country || '')}`, { headers: { 'Accept': 'application/json' } })
            .then(r => r.json())
            .then(res => {
                (res.states || []).forEach(st => {
                    const opt = document.createElement('option');
                    opt.value = st;
                    opt.textContent = st;
                    stateSel.appendChild(opt);
                });
            })
            .catch(() => {});
    }

    function loadLocations(page = 1) {
        currentPage = page;
        const tbody = document.getElementById('locationsTableBody');
        tbody.innerHTML = '<tr><td colspan="7" class="text-center py-5 text-muted"><div class="spinner-border spinner-border-sm text-primary me-2"></div> Loading...</td></tr>';

        const params = new URLSearchParams({
            page: page,
            q: document.getElementById('filterSearch').value.trim(),
            country: document.getElementById('filterCountry').value,
            state: document.getElementById('filterState').value,
            source: document.getElementById('filterSource').value,
            has_coords: document.getElementById('filterHasCoords').checked ? '1' : '',
            has_phone: document.getElementById('filterHasPhone').checked ? '1' : '',
        });

        fetch(`${locRoutes.data}?${params.toString()}`, { headers: { 'Accept': 'application/json' } })
            .then(r => r.json())
            .then(res => {
                const rows = res.data || [];
                if (rows.length === 0) {
                    tbody.innerHTML = '<tr><td colspan="7" class="text-center py-5 text-muted"><i class="ti ti-folder-off fs-24 d-block mb-1"></i>No matching records found.</td></tr>';
                    document.getElementById('paginationInfo').innerText = 'Showing 0 records';
                    document.getElementById('paginationControls').innerHTML = '';
                    return;
                }

                let html = '';
                rows.forEach(item => {
                    const locationParts = [item.city, item.state, item.postal_code].filter(Boolean).join(', ');
                    const coordsBadge = (item.latitude !== null && item.longitude !== null)
                        ? `<a href="https://www.google.com/maps?q=${item.latitude},${item.longitude}" target="_blank" class="badge bg-success-subtle text-success border border-success-subtle text-decoration-none ms-1" title="Open on Map"><i class="ti ti-map-pin"></i></a>`
                        : '';
                    const idMeta = item.npi ? `<div class="fs-11 text-muted">NPI: ${escapeHtml(item.npi)}</div>`
                        : (item.cms_facility_id ? `<div class="fs-11 text-muted">CMS: ${escapeHtml(item.cms_facility_id)}</div>` : '');

                    html += `
                        <tr>
                            <td class="ps-3">
                                <div class="fw-semibold text-dark">${escapeHtml(item.name)}${coordsBadge}</div>
                                ${idMeta}
                            </td>
                            <td class="text-muted">${escapeHtml(item.street_address || '—')}</td>
                            <td>${escapeHtml(locationParts || '—')}</td>
                            <td><span class="badge bg-light text-dark border">${escapeHtml(item.country)}</span></td>
                            <td class="text-muted">${escapeHtml(item.phone || '—')}</td>
                            <td><span class="badge bg-secondary-subtle text-secondary fs-11">${escapeHtml(item.primary_source || 'directory')}</span></td>
                            <td class="text-end pe-3">
                                <button type="button" class="btn btn-sm btn-outline-primary" onclick="openFacilityModal(${item.id})">
                                    <i class="ti ti-eye me-1"></i> Details
                                </button>
                            </td>
                        </tr>
                    `;
                });
                tbody.innerHTML = html;

                const total = Number(res.total || 0).toLocaleString();
                document.getElementById('paginationInfo').innerText = `Showing ${res.from || 0} to ${res.to || 0} of ${total} records`;

                let pag = '';
                if (res.current_page > 1) {
                    pag += `<button type="button" class="btn btn-outline-secondary" onclick="loadLocations(1)">&laquo; First</button>`;
                    pag += `<button type="button" class="btn btn-outline-secondary" onclick="loadLocations(${res.current_page - 1})">&lsaquo; Prev</button>`;
                }
                pag += `<button type="button" class="btn btn-secondary disabled">Page ${Number(res.current_page).toLocaleString()} of ${Number(res.last_page).toLocaleString()}</button>`;
                if (res.current_page < res.last_page) {
                    pag += `<button type="button" class="btn btn-outline-secondary" onclick="loadLocations(${res.current_page + 1})">Next &rsaquo;</button>`;
                    pag += `<button type="button" class="btn btn-outline-secondary" onclick="loadLocations(${res.last_page})">Last &raquo;</button>`;
                }
                document.getElementById('paginationControls').innerHTML = pag;
            })
            .catch(() => {
                tbody.innerHTML = '<tr><td colspan="7" class="text-center py-5 text-danger">Failed to load directory records.</td></tr>';
            });
    }

    function openFacilityModal(id) {
        const modalEl = document.getElementById('facilityDetailModal');
        const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
        document.getElementById('modalFacilityTitle').innerText = 'Loading...';
        document.getElementById('modalFacilityBody').innerHTML = '<div class="text-center py-4"><div class="spinner-border spinner-border-sm text-primary"></div></div>';
        modal.show();

        fetch(`${locRoutes.showBase}/${id}`, { headers: { 'Accept': 'application/json' } })
            .then(r => r.json())
            .then(d => {
                document.getElementById('modalFacilityTitle').innerText = d.display_name || d.name;
                const mapBtn = d.map_url
                    ? `<a href="${escapeHtml(d.map_url)}" target="_blank" class="btn btn-sm btn-outline-success"><i class="ti ti-map-pin me-1"></i> View on Google Maps (${d.latitude}, ${d.longitude})</a>`
                    : '<span class="text-muted fs-12">No coordinates available</span>';
                const webLink = d.website
                    ? `<a href="${escapeHtml(d.website)}" target="_blank">${escapeHtml(d.website)}</a>`
                    : '—';
                const srcBadges = (d.sources_found || []).map(s => `<span class="badge bg-primary-subtle text-primary border me-1">${escapeHtml(s)}</span>`).join('') || escapeHtml(d.primary_source || '—');

                document.getElementById('modalFacilityBody').innerHTML = `
                    <div class="row g-3 fs-13">
                        <div class="col-md-6"><strong>Official Name:</strong><br>${escapeHtml(d.name)}</div>
                        <div class="col-md-6"><strong>Category / Type:</strong><br>${escapeHtml(d.category || d.facility_type)}</div>
                        <div class="col-md-6"><strong>Address:</strong><br>${escapeHtml([d.street_address, d.city, d.state, d.postal_code].filter(Boolean).join(', ') || '—')}</div>
                        <div class="col-md-6"><strong>Country:</strong><br>${escapeHtml(d.country_name)} (${escapeHtml(d.country)})</div>
                        <div class="col-md-6"><strong>Phone:</strong><br>${escapeHtml(d.phone || '—')}</div>
                        <div class="col-md-6"><strong>Fax:</strong><br>${escapeHtml(d.fax || '—')}</div>
                        <div class="col-md-6"><strong>Website:</strong><br>${webLink}</div>
                        <div class="col-md-6"><strong>Registry IDs:</strong><br>
                            ${d.npi ? `NPI: <code>${escapeHtml(d.npi)}</code> ` : ''}
                            ${d.cms_facility_id ? `CMS: <code>${escapeHtml(d.cms_facility_id)}</code> ` : ''}
                            ${d.clia_number ? `CLIA: <code>${escapeHtml(d.clia_number)}</code> ` : ''}
                            ${!d.npi && !d.cms_facility_id && !d.clia_number ? '—' : ''}
                        </div>
                        <div class="col-12"><strong>Sources:</strong><br>${srcBadges}</div>
                        <div class="col-12"><strong>Coordinates:</strong><br>${mapBtn}</div>
                    </div>
                `;
            })
            .catch(() => {
                document.getElementById('modalFacilityBody').innerHTML = '<div class="text-danger">Failed to load details.</div>';
            });
    }

    function resetFilters() {
        document.getElementById('filterSearch').value = '';
        document.getElementById('filterCountry').value = '';
        document.getElementById('filterState').value = '';
        document.getElementById('filterSource').value = '';
        document.getElementById('filterHasCoords').checked = false;
        document.getElementById('filterHasPhone').checked = false;
        syncCountryPill('');
        loadStatesForCountry('');
        loadLocations(1);
    }

    document.getElementById('filterSearch').addEventListener('input', () => {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(() => loadLocations(1), 300);
    });
    document.getElementById('filterCountry').addEventListener('change', (e) => {
        syncCountryPill(e.target.value);
        loadStatesForCountry(e.target.value);
        loadLocations(1);
    });
    document.getElementById('filterState').addEventListener('change', () => loadLocations(1));
    document.getElementById('filterSource').addEventListener('change', () => loadLocations(1));
    document.getElementById('filterHasCoords').addEventListener('change', () => loadLocations(1));
    document.getElementById('filterHasPhone').addEventListener('change', () => loadLocations(1));

    document.addEventListener('DOMContentLoaded', () => {
        loadStatesForCountry('');
        loadLocations(1);
    });
</script>
@endsection
