<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Patient;
use App\Models\PatientMedicalReport;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class PatientMedicalReportController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        abort_unless($user && $user->role === 'patient', 403, 'Only patients can manage their medical records.');

        $patient = Patient::firstOrCreate(['user_id' => $user->id]);
        $patient->ensureMrn();

        $search = trim((string) $request->query('q', ''));
        $reportType = trim((string) $request->query('report_type', ''));

        $reportsQuery = PatientMedicalReport::query()
            ->where('patient_id', $patient->id)
            ->with('appointment.doctor.user')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('title', 'like', "%{$search}%")
                        ->orWhere('provider_or_lab', 'like', "%{$search}%")
                        ->orWhere('original_filename', 'like', "%{$search}%")
                        ->orWhere('notes', 'like', "%{$search}%");
                });
            })
            ->when($reportType !== '' && array_key_exists($reportType, PatientMedicalReport::REPORT_TYPES), function ($query) use ($reportType) {
                $query->where('report_type', $reportType);
            });

        $reports = $reportsQuery
            ->orderByDesc('report_date')
            ->orderByDesc('created_at')
            ->paginate(12)
            ->withQueryString();

        $counts = [
            'total' => PatientMedicalReport::where('patient_id', $patient->id)->count(),
            'lab_report' => PatientMedicalReport::where('patient_id', $patient->id)->where('report_type', 'lab_report')->count(),
            'imaging' => PatientMedicalReport::where('patient_id', $patient->id)->where('report_type', 'imaging')->count(),
            'other' => PatientMedicalReport::where('patient_id', $patient->id)->whereNotIn('report_type', ['lab_report', 'imaging'])->count(),
        ];

        $appointments = Appointment::where('patient_id', $patient->id)
            ->with('doctor.user')
            ->orderByDesc('appointment_date')
            ->limit(25)
            ->get();

        return view('patient.medical_reports.index', [
            'patient' => $patient,
            'reports' => $reports,
            'counts' => $counts,
            'appointments' => $appointments,
            'reportTypes' => PatientMedicalReport::REPORT_TYPES,
            'search' => $search,
            'selectedType' => $reportType,
        ]);
    }

    public function store(Request $request)
    {
        $user = Auth::user();
        abort_unless($user && $user->role === 'patient', 403, 'Only patients can upload medical reports.');

        $patient = Patient::firstOrCreate(['user_id' => $user->id]);
        $patient->ensureMrn();

        Gate::authorize('create', PatientMedicalReport::class);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'report_type' => ['required', 'string', Rule::in(array_keys(PatientMedicalReport::REPORT_TYPES))],
            'report_date' => ['nullable', 'date', 'before_or_equal:today'],
            'provider_or_lab' => ['nullable', 'string', 'max:255'],
            'appointment_id' => [
                'nullable',
                'integer',
                Rule::exists('appointments', 'id')->where(fn ($q) => $q->where('patient_id', $patient->id)),
            ],
            'notes' => ['nullable', 'string', 'max:2000'],
            'file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:' . PatientMedicalReport::MAX_FILE_SIZE_KB],
        ]);

        $file = $request->file('file');
        $extension = strtolower($file->getClientOriginalExtension() ?: $file->guessExtension() ?: 'bin');
        $storageDir = 'medical-reports/' . $patient->id;
        $storedName = Str::uuid()->toString() . '.' . $extension;
        $storedPath = $file->storeAs($storageDir, $storedName, 'local');

        $report = PatientMedicalReport::create([
            'patient_id' => $patient->id,
            'uploaded_by_user_id' => $user->id,
            'appointment_id' => $validated['appointment_id'] ?? null,
            'title' => trim($validated['title']),
            'report_type' => $validated['report_type'],
            'report_date' => $validated['report_date'] ?? null,
            'provider_or_lab' => isset($validated['provider_or_lab']) ? trim($validated['provider_or_lab']) : null,
            'notes' => isset($validated['notes']) ? trim($validated['notes']) : null,
            'file_disk' => 'local',
            'file_path' => $storedPath,
            'original_filename' => $file->getClientOriginalName(),
            'mime_type' => $file->getMimeType() ?: 'application/octet-stream',
            'file_size' => (int) $file->getSize(),
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Medical report uploaded successfully.',
                'report' => [
                    'id' => $report->id,
                    'title' => $report->title,
                    'report_type' => $report->report_type,
                    'report_type_label' => $report->report_type_label,
                    'formatted_size' => $report->formatted_size,
                ],
            ], 201);
        }

        return redirect()
            ->route('patient.medical-reports.index')
            ->with('success', 'Medical report uploaded securely to your private records.');
    }

    public function file(Request $request, PatientMedicalReport $report)
    {
        Gate::authorize('view', $report);

        $disk = Storage::disk($report->file_disk ?: 'local');
        if (! $disk->exists($report->file_path)) {
            abort(404, 'Medical report file not found.');
        }

        $disposition = $request->boolean('inline') ? 'inline' : 'attachment';
        $safeFilename = str_replace(['"', "\r", "\n"], '', $report->original_filename ?: ('report-' . $report->id));

        return $disk->response($report->file_path, $safeFilename, [
            'Content-Type' => $report->mime_type ?: 'application/octet-stream',
            'Content-Disposition' => $disposition . '; filename="' . $safeFilename . '"',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store, no-cache, must-revalidate',
        ]);
    }

    public function destroy(Request $request, PatientMedicalReport $report)
    {
        Gate::authorize('delete', $report);

        $report->delete();

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Medical report removed.',
            ]);
        }

        return redirect()
            ->route('patient.medical-reports.index')
            ->with('success', 'Medical report deleted.');
    }
}
