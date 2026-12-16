<?php

namespace App\Http\Controllers;

use App\Models\Prescription;
use App\Models\Appointment;
use App\Services\Fax\OrderFaxService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PrescriptionController extends Controller
{
    public function __construct(
        protected OrderFaxService $orderFaxService
    ) {}
    // ─── INDEX ─────────────────────────

    public function index()
    {
        $user = Auth::user();

        $this->authorize('viewAny', Prescription::class);

        if ($user->role === 'admin') {

            $prescriptions = Prescription::with([
                'appointment.doctor.user',
                'appointment.patient.user',
                'doctor.user',
                'patient.user',
            ])->latest()->paginate(15);

        } elseif ($user->role === 'doctor') {

            $doctorId = optional($user->doctor)->id;

            if (!$doctorId) {
                abort(403, 'Doctor profile missing.');
            }

            $prescriptions = Prescription::with([
                'appointment',
                'patient.user',
            ])
            ->where('doctor_id', $doctorId)
            ->latest()
            ->paginate(15);

        } else {

            $patientId = optional($user->patient)->id;

            if (!$patientId) {
                abort(403, 'Patient profile missing.');
            }

            $prescriptions = Prescription::with([
                'appointment',
                'doctor.user',
            ])
            ->where('patient_id', $patientId)
            ->latest()
            ->paginate(15);
        }

        return view('prescription.index', compact('prescriptions'));
    }

    // ─── SHOW ───────────────────────────────────────────────

    public function show(Prescription $prescription)
    {
        $this->authorize('view', $prescription);

        $prescription->load(
            'appointment.patient.user',
            'appointment.doctor.user',
            'doctor.user',
            'patient.user',
            'pharmacy',
            'latestFaxTransmission'
        );

        return view('prescription.show', compact('prescription'));
    }

    /**
     * Send or resend a prescription via FAXAGE (doctor/admin only).
     */
    public function sendFax(Request $request, Prescription $prescription)
    {
        $this->authorizeFaxAction($prescription);

        $transmission = $this->orderFaxService->sendOrderFax(
            $prescription,
            Auth::user(),
            $request->input('fax_number')
        );

        $ok = $transmission->status !== 'failed';
        $message = $transmission->status_detail ?: ($ok ? 'Fax queued successfully.' : 'Fax submission failed.');

        if ($request->expectsJson()) {
            return response()->json([
                'success' => $ok,
                'message' => $message,
                'fax_status' => $transmission->status,
                'job_id' => $transmission->job_id,
            ], $ok ? 200 : 422);
        }

        return redirect()
            ->route('prescriptions.show', $prescription->id)
            ->with($ok ? 'success' : 'error', $message);
    }

    /**
     * Refresh FAXAGE status for a prescription (doctor/admin only).
     */
    public function refreshFaxStatus(Request $request, Prescription $prescription)
    {
        $this->authorizeFaxAction($prescription);

        $transmission = $this->orderFaxService->refreshStatus($prescription);
        $message = $transmission->status_detail ?: ('Fax status: ' . ucfirst($transmission->status));

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'fax_status' => $transmission->status,
                'job_id' => $transmission->job_id,
            ]);
        }

        return redirect()
            ->route('prescriptions.show', $prescription->id)
            ->with('success', $message);
    }

    protected function authorizeFaxAction(Prescription $prescription): void
    {
        $user = Auth::user();
        $isAllowed = $user
            && ($user->role === 'admin'
                || ($user->role === 'doctor' && (int) $prescription->doctor_id === (int) optional($user->doctor)->id));

        abort_unless($isAllowed, 403, 'Only the prescribing doctor or an administrator can send prescription faxes.');
    }

    // ─── LIVE STORE (DOCTOR ONLY) ───────────────────────────

    public function liveStore(Request $request, int $id)
    {
        $user = Auth::user();

        $appointment = Appointment::with(['doctor', 'patient'])->findOrFail($id);

        $doctorUserId = optional($appointment->doctor)->user_id;

        if (
            $user->role !== 'doctor' ||
            (int) optional($appointment->doctor)->user_id !== (int) $user->id
        ) {
            return response()->json([
                'error' => 'Unauthorized. Only the appointment doctor can write a prescription.',
            ], 403);
        }

        $validated = $request->validate([
            'diagnosis'            => 'nullable|string|max:2000',
            'medicines'            => 'nullable|array',
            'medicines.*.name'     => 'required_with:medicines|string|max:255',
            'medicines.*.dosage'   => 'nullable|string|max:255',
            'medicines.*.quantity' => 'nullable|string|max:255',
            'medicines.*.intake'   => 'nullable|string|max:255',
            'medicines.*.duration' => 'nullable|string|max:255',
            'notes'                => 'nullable|string|max:5000',
        ]);

        $prescription = Prescription::updateOrCreate(
            ['appointment_id' => $appointment->id],
            [
                'doctor_id'  => $appointment->doctor_id,
                'patient_id' => $appointment->patient_id,
                'diagnosis'  => $validated['diagnosis'] ?? null,
                'medicines' => array_values(array_filter(
                $validated['medicines'] ?? [],
                function ($m) {
                    return !empty(trim($m['name'] ?? ''));
                }
            )),
                'notes'      => $validated['notes'] ?? null,
            ]
        );

        return response()->json([
            'message'      => 'Prescription saved.',
            'prescription' => $prescription,
        ]);
    }

    // ─── LIVE SHOW (SAFE ACCESS) ────────────────────────────

    public function liveShow(int $id)
    {
        $user = Auth::user();

        $appointment = Appointment::with([
            'doctor',
            'patient',
            'prescription'
        ])->findOrFail($id);

        $isDoctor = $user->role === 'doctor'
        && (int) optional($appointment->doctor)->user_id === (int) $user->id;

        $isPatient = $user->role === 'patient'
        && (int) optional($appointment->patient)->user_id === (int) $user->id;

        $isAdmin = $user->role === 'admin';

        if (! $isDoctor && ! $isPatient && ! $isAdmin) {
            return response()->json(['error' => 'Unauthorized.'], 403);
        }

        return response()->json($appointment->prescription);
    }
}