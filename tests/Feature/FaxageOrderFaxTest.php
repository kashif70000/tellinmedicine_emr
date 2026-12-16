<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\DirectoryFacility;
use App\Models\Doctor;
use App\Models\FaxTransmission;
use App\Models\Laboratory;
use App\Models\LabOrder;
use App\Models\LabTest;
use App\Models\Patient;
use App\Models\Pharmacy;
use App\Models\Prescription;
use App\Models\User;
use App\Services\Fax\DirectoryFacilityFaxBackfillService;
use App\Services\Fax\FaxageService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class FaxageOrderFaxTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.faxage.enabled' => true,
            'services.faxage.sandbox' => true,
            'services.faxage.webhook_secret' => 'test-webhook-secret',
        ]);
    }

    protected function createDoctor(string $email = 'doc.fax@example.com'): array
    {
        $user = User::factory()->create([
            'role' => 'doctor',
            'email' => $email,
            'name' => 'Dr. Alice Faxwell',
        ]);

        $doctor = Doctor::create([
            'user_id' => $user->id,
            'specialization' => 'Internal Medicine',
            'license_number' => 'MD-991122',
            'experience_years' => 10,
            'consultation_fee' => 100,
        ]);

        return [$user, $doctor];
    }

    protected function createPatient(string $email = 'patient.fax@example.com'): array
    {
        $user = User::factory()->create([
            'role' => 'patient',
            'email' => $email,
            'name' => 'John Patient',
        ]);

        $patient = Patient::create([
            'user_id' => $user->id,
            'age' => 42,
            'gender' => 'male',
            'blood_group' => 'O+',
        ]);

        return [$user, $patient];
    }

    protected function createAdmin(string $email = 'admin.fax@example.com'): User
    {
        $user = User::factory()->create([
            'role' => 'admin',
            'email' => $email,
            'name' => 'System Admin',
        ]);

        Admin::create(['user_id' => $user->id]);

        return $user;
    }

    public function test_strict_us_canada_fax_number_normalization_and_validation(): void
    {
        $faxage = app(FaxageService::class);

        $this->assertSame('6175550199', $faxage->normalizeUsCanadaFax('(617) 555-0199'));
        $this->assertSame('6175550199', $faxage->normalizeUsCanadaFax('+1 617-555-0199'));
        $this->assertSame('4165550142', $faxage->normalizeUsCanadaFax('1-416-555-0142'));

        foreach (['', '12345', '1234567890', '+442079460192', '+2348064362953'] as $invalid) {
            try {
                $faxage->normalizeUsCanadaFax($invalid);
                $this->fail("Expected validation failure for fax number [{$invalid}].");
            } catch (ValidationException $e) {
                $this->assertArrayHasKey('fax_number', $e->errors());
            }
        }
    }

    public function test_orders_remain_not_sent_until_doctor_clicks_send_fax_in_sandbox(): void
    {
        Mail::fake();

        [$doctorUser] = $this->createDoctor();
        [$patientUser, $patient] = $this->createPatient();

        $pharmacy = Pharmacy::create([
            'name' => 'Boston Care Pharmacy',
            'street_address' => '100 Boylston St',
            'city' => 'Boston',
            'state' => 'MA',
            'postal_code' => '02116',
            'phone' => '617-555-0100',
            'fax' => '617-555-0199',
        ]);

        $lab = Laboratory::create([
            'name' => 'Beacon Diagnostics Lab',
            'street_address' => '200 Beacon St',
            'city' => 'Boston',
            'state' => 'MA',
            'postal_code' => '02116',
            'phone' => '617-555-0200',
            'fax' => '(617) 555-0299',
        ]);

        $test = LabTest::create([
            'name' => 'Complete Blood Count',
            'short_name' => 'CBC',
            'category' => 'Hematology',
            'is_active' => true,
        ]);

        $rxRes = $this->actingAs($doctorUser)->postJson(
            route('doctor.clinical.prescriptions.store', $patient->getRouteKey()),
            [
                'pharmacy_id' => $pharmacy->id,
                'medicines' => [['name' => 'Amoxicillin 500mg']],
            ]
        );
        $rxRes->assertOk()->assertJsonPath('prescription.fax_status', 'not_sent');

        $labRes = $this->actingAs($doctorUser)->postJson(
            route('doctor.clinical.lab-orders.store', $patient->getRouteKey()),
            [
                'laboratory_id' => $lab->id,
                'test_ids' => [$test->id],
            ]
        );
        $labRes->assertOk()->assertJsonPath('lab_order.fax_status', 'not_sent');

        $this->assertSame(0, FaxTransmission::count());

        $rx = Prescription::firstOrFail();
        $order = LabOrder::firstOrFail();

        // Manually dispatch Prescription fax
        $sendRx = $this->actingAs($doctorUser)->postJson(
            route('doctor.clinical.prescriptions.fax', [$patient->getRouteKey(), $rx->id])
        );
        $sendRx->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('fax.status', 'queued')
            ->assertJsonPath('fax.mode', 'sandbox')
            ->assertJsonPath('fax.recipient_fax', '(617) 555-0199');

        // Manually dispatch Lab Order fax
        $sendLab = $this->actingAs($doctorUser)->postJson(
            route('doctor.clinical.lab-orders.fax', [$patient->getRouteKey(), $order->id])
        );
        $sendLab->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('fax.status', 'queued')
            ->assertJsonPath('fax.mode', 'sandbox')
            ->assertJsonPath('fax.recipient_fax', '(617) 555-0299');

        // Refresh Sandbox Status -> sent
        $refreshRx = $this->actingAs($doctorUser)->postJson(
            route('doctor.clinical.prescriptions.fax-status', [$patient->getRouteKey(), $rx->id])
        );
        $refreshRx->assertOk()->assertJsonPath('fax.status', 'sent');

        $this->assertSame('sent', $rx->fresh()->fax_status);
        $this->assertSame('queued', $order->fresh()->fax_status);
        $this->assertSame(2, FaxTransmission::count());

        // Patient cannot trigger fax endpoints
        $this->actingAs($patientUser)
            ->postJson(route('doctor.clinical.prescriptions.fax', [$patient->getRouteKey(), $rx->id]))
            ->assertForbidden();
    }

    public function test_live_faxage_client_sends_expected_payload_and_processes_status_and_webhook(): void
    {
        Mail::fake();

        config([
            'services.faxage.sandbox' => false,
            'services.faxage.endpoint' => 'https://api.faxage.com/httpsfax.php',
            'services.faxage.username' => 'emr_user',
            'services.faxage.company' => 'tellinmed',
            'services.faxage.password' => 'secret123',
            'services.faxage.webhook_secret' => 'wh_sec_123',
        ]);

        Http::fake(function ($request) {
            $data = $request->data();
            if (($data['operation'] ?? null) === 'sendfax') {
                return Http::response('JOBID: 9876543', 200);
            }
            if (($data['operation'] ?? null) === 'status') {
                return Http::response("9876543\tCOMM1\tCVS Pharmacy\t6175550188\tsuccess\tSent OK\t2026-12-06\t2026-12-06\t14\t2", 200);
            }
            return Http::response('ERR: Unknown op', 400);
        });

        [$doctorUser, $doctor] = $this->createDoctor();
        [, $patient] = $this->createPatient();
        $pharmacy = Pharmacy::create(['name' => 'CVS Pharmacy', 'fax' => null]);

        $rx = Prescription::create([
            'reference_number' => 'RX-20261206-1111',
            'doctor_id' => $doctor->id,
            'patient_id' => $patient->id,
            'pharmacy_id' => $pharmacy->id,
            'pharmacy_name_snapshot' => 'CVS Pharmacy',
            'medicines' => [['name' => 'Lisinopril 10mg', 'directions' => 'Take 1 daily']],
            'status' => 'finalized',
            'source' => 'patient_profile',
        ]);

        $res = $this->actingAs($doctorUser)->postJson(
            route('prescriptions.fax', $rx->id),
            ['fax_number' => '(617) 555-0188']
        );

        $res->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('job_id', '9876543')
            ->assertJsonPath('fax_status', 'queued');

        Http::assertSent(function ($request) {
            $d = $request->data();
            $pdfBytes = base64_decode((string) ($d['faxfiledata[0]'] ?? ''), true);
            return $request->url() === 'https://api.faxage.com/httpsfax.php'
                && ($d['operation'] ?? null) === 'sendfax'
                && ($d['faxno'] ?? null) === '6175550188'
                && ($d['username'] ?? null) === 'emr_user'
                && is_string($pdfBytes)
                && str_starts_with($pdfBytes, '%PDF-');
        });

        // Wrong webhook secret rejected
        $this->post('/webhooks/faxage?token=wrong', ['jobid' => '9876543', 'status' => 'success'])
            ->assertForbidden();

        // Valid webhook updates job & prescription to sent
        $this->post('/webhooks/faxage?token=wh_sec_123', [
            'jobid' => '9876543',
            'shortstatus' => 'success',
            'longstatus' => 'Completed cleanly',
            'pagecount' => 2,
        ])->assertOk();

        $tx = FaxTransmission::where('job_id', '9876543')->firstOrFail();
        $this->assertSame('sent', $tx->status);
        $this->assertSame(2, $tx->page_count);
        $this->assertSame('sent', $rx->fresh()->fax_status);
        $this->assertSame('(617) 555-0188', $rx->fresh()->pharmacy_fax_snapshot);

        // Status polling also succeeds
        $this->actingAs($doctorUser)
            ->postJson(route('prescriptions.fax-status', $rx->id))
            ->assertOk()
            ->assertJsonPath('fax_status', 'sent');
    }

    public function test_admin_can_view_fax_logs_and_directory_backfill_populates_missing_fax(): void
    {
        $adminUser = $this->createAdmin();
        [$doctorUser] = $this->createDoctor();

        $pharmacy = Pharmacy::create([
            'name' => 'Harbor Health Pharmacy',
            'street_address' => '150 Main St',
            'city' => 'Boston',
            'state' => 'MASSACHUSETTS',
            'postal_code' => '02116',
            'phone' => '617-555-1000',
        ]);

        DirectoryFacility::create([
            'facility_type' => DirectoryFacility::TYPE_PHARMACY,
            'name' => 'Harbor Health Pharmacy',
            'street_address' => '150 Main St',
            'city' => 'Boston',
            'state' => 'MA',
            'postal_code' => '02116',
            'country' => 'US',
            'phone' => '617-555-1000',
            'fax' => '617-555-1099',
            'npi' => '1234567890',
            'dedupe_key' => 'test-harbor-health-02116',
        ]);

        $report = app(DirectoryFacilityFaxBackfillService::class)->backfill(['type' => 'pharmacy']);
        $this->assertSame(1, $report['pharmacies']['updated']);
        $this->assertSame('+16175551099', $pharmacy->fresh()->fax);
        $this->assertSame('6175551099', app(FaxageService::class)->normalizeUsCanadaFax($pharmacy->fresh()->fax));

        $this->actingAs($adminUser)->get(route('admin.fax-logs.index'))->assertOk();
        $this->actingAs($doctorUser)->get(route('admin.fax-logs.index'))->assertForbidden();
    }
}
