<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class PatientMedicalReport extends Model
{
    use SoftDeletes;

    public const MAX_FILE_SIZE_KB = 30720; // 30 MB

    public const REPORT_TYPES = [
        'lab_report' => 'Lab Test Report',
        'imaging' => 'Imaging / X-Ray / MRI',
        'prescription' => 'External Prescription',
        'discharge_summary' => 'Discharge Summary',
        'vaccination' => 'Vaccination Record',
        'clinical_note' => 'Clinical Note',
        'other' => 'Other Medical Document',
    ];

    protected $fillable = [
        'patient_id',
        'uploaded_by_user_id',
        'appointment_id',
        'title',
        'report_type',
        'report_date',
        'provider_or_lab',
        'notes',
        'file_disk',
        'file_path',
        'original_filename',
        'mime_type',
        'file_size',
    ];

    protected function casts(): array
    {
        return [
            'report_date' => 'date',
            'file_size' => 'integer',
        ];
    }

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function uploader()
    {
        return $this->belongsTo(User::class, 'uploaded_by_user_id');
    }

    public function appointment()
    {
        return $this->belongsTo(Appointment::class);
    }

    public function getReportTypeLabelAttribute(): string
    {
        return self::REPORT_TYPES[$this->report_type] ?? ucfirst(str_replace('_', ' ', (string) $this->report_type));
    }

    public function getFormattedSizeAttribute(): string
    {
        $bytes = (int) $this->file_size;
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 2) . ' MB';
        }
        if ($bytes >= 1024) {
            return number_format($bytes / 1024, 1) . ' KB';
        }

        return $bytes . ' B';
    }

    public function isPdf(): bool
    {
        return str_contains(strtolower((string) $this->mime_type), 'pdf');
    }

    public function isImage(): bool
    {
        return str_starts_with(strtolower((string) $this->mime_type), 'image/');
    }
}
