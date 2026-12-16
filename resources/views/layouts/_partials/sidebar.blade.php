<div class="sidebar" id="sidebar">
    
    <!-- Start Logo -->
    <div class="sidebar-logo">
        <div>
            <!-- Logo Normal -->
            <a href="{{ route('dashboard') }}" class="logo logo-normal">
                <img src="{{ \App\Models\Setting::getLogo('normal') }}" alt="Logo">
            </a>

            <a href="{{ route('dashboard') }}" class="logo-small">
                <img src="{{ \App\Models\Setting::getLogo('small') }}" alt="Logo">
            </a>

            <a href="{{ route('dashboard') }}" class="dark-logo">
                <img src="{{ \App\Models\Setting::getLogo('dark') }}" alt="Logo">
            </a>



           
        </div>
        <button class="sidenav-toggle-btn btn border-0 p-0 active" id="toggle_btn"> 
            <i class="ti ti-arrow-left text-body"></i>
        </button>

        <!-- Sidebar Menu Close -->
        <button class="sidebar-close">
            <i class="ti ti-x align-middle"></i>
        </button>                
    </div>
    <!-- End Logo -->

    <!-- Sidenav Menu -->
    <div class="sidebar-inner" data-simplebar>                
        <div id="sidebar-menu" class="sidebar-menu">
            
            <!-- User Profile Section -->
            <div class="sidebar-top shadow-sm p-2 rounded-1 mb-3">
                <div class="d-flex justify-content-between align-items-center">
                    <div class="d-flex align-items-center">
                        <span class="avatar rounded-circle flex-shrink-0" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); display: flex; align-items: center; justify-content: center; width: 40px; height: 40px; color: white;">
                            <i class="ti ti-user fs-20"></i>
                        </span>
                        <div class="ms-2">
                            <h6 class="fs-14 fw-semibold mb-0">{{ auth()->user()->name ?? 'User' }}</h6>
                            <p class="fs-13 mb-0 text-capitalize">{{ auth()->user()->role ?? 'guest' }}</p>
                        </div>
                    </div>                           
                </div>
            </div>

            @php
                $userRole   = auth()->user()->role ?? null;
                // Helper: returns 'active' CSS class when the current route name starts with $prefix
                // or the current URL starts with $url.
                $nav = function (string $routeName) use (&$nav): string {
                    try {
                        return request()->routeIs($routeName) ? 'active' : '';
                    } catch (\Throwable $e) {
                        return '';
                    }
                };
            @endphp

            <!-- CLINIC SECTION -->
            <ul>
                <li class="menu-title"><span></span></li>
                <li>
                    <ul>
                        <!-- ───── Doctor Menu ───── -->
                        @if($userRole === 'doctor')
                            <ul>
                                <li class="{{ $nav('dashboard') }}">
                                    <a href="{{ route('dashboard') }}">
                                        <i class="ti ti-layout-dashboard"></i><span>Dashboard</span>
                                    </a>
                                </li>
                                <li class="{{ $nav('doctor.schedules.*') }}">
                                    <a href="{{ route('doctor.schedules.index') }}">
                                        <i class="ti ti-calendar-time"></i><span>Doctor Schedule</span>
                                    </a>
                                </li>
                                <li class="{{ $nav('appointments.*') }}">
                                    <a href="{{ route('appointments.index') }}">
                                        <i class="ti ti-calendar-check"></i><span>Appointments</span>
                                    </a>
                                </li>
                                <li class="{{ $nav('doctor.my-patients') }}">
                                    <a href="{{ route('doctor.my-patients') }}">
                                        <i class="ti ti-user-heart"></i><span>Patients</span>
                                    </a>
                                </li>
                                <li class="{{ $nav('prescriptions.*') }}">
                                    <a href="{{ route('prescriptions.index') }}">
                                        <i class="ti ti-prescription"></i><span>Prescriptions</span>
                                    </a>
                                </li>
                                <li class="{{ $nav('invoices.*') }}">
                                    <a href="{{ route('invoices.index') }}">
                                        <i class="ti ti-file-invoice"></i><span>Invoices</span>
                                    </a>
                                </li>
                                {{-- <li class="{{ $nav('payments.*') }}">
                                    <a href="{{ route('payments.index') }}">
                                        <i class="ti ti-cards"></i><span>Payments</span>
                                    </a>
                                </li> --}}
                                <li class="submenu">
                                    <a href="javascript:void(0);">
                                        <i class="ti ti-settings"></i><span>Settings</span>
                                        <span class="menu-arrow"></span>
                                    </a>
                                    <ul>
                                        <li><a href="{{ route('profile.show', auth()->user()->ensureUuid()) }}">Profile Settings</a></li>
                                        <li><a href="{{ route('password.change.form') }}">Change Password</a></li>
                                    </ul>
                                </li>                                      

                                
                            </ul>
                        @endif

                        <!-- ───── Admin Menu ───── -->
                        @if($userRole === 'admin')
                            <ul>
                                <li class="{{ $nav('dashboard') }}">
                                    <a href="{{ route('dashboard') }}">
                                        <i class="ti ti-layout-dashboard"></i><span>Dashboard</span>
                                    </a>
                                </li>
                                <li class="{{ $nav('doctor-verifications') }}">
                                    <a href="{{ route('doctor-verifications') }}">
                                        <i class="ti ti-user-check"></i><span>Doctor Verifications</span>
                                    </a>
                                </li>
                                <li class="{{ $nav('doctors.*') }}">
                                    <a href="{{ route('doctors.index') }}">
                                        <i class="ti ti-user-plus"></i><span>Doctors</span>
                                    </a>
                                </li>
                                <li class="{{ $nav('patients.*') }}">
                                    <a href="{{ route('patients.index') }}">
                                        <i class="ti ti-user-heart"></i><span>Patients</span>
                                    </a>
                                </li>
                                <li class="{{ $nav('appointments.*') }}">
                                    <a href="{{ route('appointments.index') }}">
                                        <i class="ti ti-calendar-check"></i><span>Appointments</span>
                                    </a>
                                </li>
                                <li class="{{ $nav('prescriptions.*') }}">
                                    <a href="{{ route('prescriptions.index') }}">
                                        <i class="ti ti-prescription"></i><span>Prescriptions</span>
                                    </a>
                                </li>
                                <li class="{{ $nav('invoices.*') }}">
                                    <a href="{{ route('invoices.index') }}">
                                        <i class="ti ti-file-invoice"></i><span>Invoices</span>
                                    </a>
                                </li>
                                {{-- <li class="{{ $nav('payments.*') }}">
                                    <a href="{{ route('payments.index') }}">
                                        <i class="ti ti-cards"></i><span>Payments</span>
                                    </a>
                                </li> --}}
                                <li class="{{ $nav('ratings.*') }}">
                                    <a href="{{ route('ratings.index') }}">
                                        <i class="ti ti-star"></i><span>Ratings</span>
                                    </a>
                                </li>
                                 <li class="{{ $nav('admin.npi.index') }}">
                                    <a href="{{ route('admin.npi.index') }}">
                                        <i class="ti ti-file-invoice"></i><span>NPI Verification</span>
                                    </a>
                                </li>
                                <li class="{{ $nav('admin.license-verification.*') }}">
                                    <a href="{{ route('admin.license-verification.index') }}">
                                        <i class="ti ti-shield-check"></i><span>License Verification</span>
                                    </a>
                                </li>
                                <li class="{{ $nav('admin.fax-logs.*') }}">
                                    <a href="{{ route('admin.fax-logs.index') }}">
                                        <i class="ti ti-printer"></i><span>Fax Logs</span>
                                    </a>
                                </li>
                                {{-- <li class="{{ $nav('admin.doctor-license-lookup.*') }}">
                                    <a href="{{ route('admin.doctor-license-lookup.index') }}">
                                        <i class="ti ti-stethoscope"></i><span>DoctorLicenseLookup</span>
                                    </a>
                                </li> --}}
                                <li class="submenu">
                                    <a href="javascript:void(0);" class="{{ request()->routeIs('admin.locations.*', 'admin.directory-scraper.*') ? 'active subdrop' : '' }}">
                                        <i class="ti ti-map-pins"></i><span>Locations</span>
                                        <span class="menu-arrow"></span>
                                    </a>
                                    <ul>
                                        <li><a class="{{ request()->is('admin/locations/hospitals*') ? 'active' : '' }}" href="{{ route('admin.locations.index', 'hospitals') }}">Hospitals</a></li>
                                        <li><a class="{{ request()->is('admin/locations/pharmacies*') ? 'active' : '' }}" href="{{ route('admin.locations.index', 'pharmacies') }}">Pharmacies</a></li>
                                        <li><a class="{{ request()->is('admin/locations/laboratories*') ? 'active' : '' }}" href="{{ route('admin.locations.index', 'laboratories') }}">Labs</a></li>
                                        <li><a class="{{ request()->routeIs('admin.directory-scraper.*') ? 'active' : '' }}" href="{{ route('admin.directory-scraper.index') }}">Scraper</a></li>
                                    </ul>
                                </li>
                            <li class="submenu">
                                    <a href="javascript:void(0);" class="{{ $nav('admin.settings.*') }}">
                                        <i class="ti ti-settings"></i><span>Settings</span>
                                        <span class="menu-arrow"></span>
                                    </a>
                                    <ul>
                                        <li><a href="{{ route('admin.settings.site') }}">Site & Logo Settings</a></li>
                                        <li><a href="{{ route('profile.show', auth()->user()->ensureUuid()) }}">Profile Settings</a></li>
                                        <li><a href="{{ route('password.change.form') }}">Change Password</a></li>
                                    </ul>
                                </li>
                                        
                                    
                            </ul>
                        @endif

                        <!-- ───── Patient Menu ───── -->
                        @if($userRole === 'patient')
                            <ul>
                                <li class="{{ $nav('dashboard') }}">
                                    <a href="{{ route('dashboard') }}">
                                        <i class="ti ti-layout-dashboard"></i><span>Dashboard</span>
                                    </a>
                                </li>
                                <li class="{{ $nav('appointments.*') }}">
                                    <a href="{{ route('appointments.index') }}">
                                        <i class="ti ti-calendar-check"></i><span>Appointments</span>
                                    </a>
                                </li>
                                <li class="{{ $nav('doctors.*') }}">
                                    <a href="{{ route('doctors.index') }}">
                                        <i class="ti ti-stethoscope"></i><span>Doctors</span>
                                    </a>
                                </li>
                                <li class="{{ $nav('prescriptions.*') }}">
                                    <a href="{{ route('prescriptions.index') }}">
                                        <i class="ti ti-prescription"></i><span>Prescriptions</span>
                                    </a>
                                </li>
                                <li class="{{ $nav('patient.medical-reports.*') }}">
                                    <a href="{{ route('patient.medical-reports.index') }}">
                                        <i class="ti ti-file-medical"></i><span>Medical Records</span>
                                    </a>
                                </li>
                                <li class="{{ $nav('invoices.*') }}">
                                    <a href="{{ route('invoices.index') }}">
                                        <i class="ti ti-file-invoice"></i><span>Invoices</span>
                                    </a>
                                </li>
                             <li class="submenu">
                                    <a href="javascript:void(0);">
                                        <i class="ti ti-settings"></i><span>Settings</span>
                                        <span class="menu-arrow"></span>
                                    </a>
                                    <ul>
                                        <li><a href="{{ route('profile.show', auth()->user()->ensureUuid()) }}">Profile Settings</a></li>
                                        <li><a href="{{ route('password.change.form') }}">Change Password</a></li>
                                    </ul>
                                </li>
                            </ul>
                        @endif

                    </ul>
                </li>
            </ul>
        </div>
    </div>
</div>
