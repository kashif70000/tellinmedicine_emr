<?php

namespace App\Policies;

use App\Models\Appointment;
use App\Models\PatientMedicalReport;
use App\Models\User;

class PatientMedicalReportPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->role === 'patient';
    }

    public function create(User $user): bool
    {
        return $user->role === 'patient' && $user->patient !== null;
    }

    public function view(User $user, PatientMedicalReport $report): bool
    {
        if ($user->role === 'admin') {
            return true;
        }

        if ($user->role === 'patient') {
            return $user->patient && (int) $user->patient->id === (int) $report->patient_id;
        }

        if ($user->role === 'doctor' && $user->doctor) {
            return Appointment::query()
                ->where('doctor_id', $user->doctor->id)
                ->where('patient_id', $report->patient_id)
                ->exists();
        }

        return false;
    }

    public function delete(User $user, PatientMedicalReport $report): bool
    {
        if ($user->role === 'admin') {
            return true;
        }

        if ($user->role === 'patient' && $user->patient) {
            return (int) $user->patient->id === (int) $report->patient_id
                && (int) $user->id === (int) $report->uploaded_by_user_id;
        }

        return false;
    }
}
