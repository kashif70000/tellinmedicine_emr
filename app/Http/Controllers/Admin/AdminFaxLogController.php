<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FaxTransmission;
use App\Services\Fax\FaxageService;
use App\Services\Fax\OrderFaxService;
use Illuminate\Http\Request;

class AdminFaxLogController extends Controller
{
    public function __construct(
        protected OrderFaxService $orderFaxService,
        protected FaxageService $faxageService
    ) {}

    public function index(Request $request)
    {
        abort_unless($request->user()?->role === 'admin', 403);

        $status = trim((string) $request->query('status', ''));
        $search = trim((string) $request->query('q', ''));

        $transmissions = FaxTransmission::query()
            ->with(['faxable', 'sentBy'])
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('recipient_name', 'like', "%{$search}%")
                        ->orWhere('recipient_fax', 'like', "%{$search}%")
                        ->orWhere('job_id', 'like', "%{$search}%");
                });
            })
            ->latest()
            ->paginate(20)
            ->withQueryString();

        $summary = [
            'total' => FaxTransmission::count(),
            'queued' => FaxTransmission::where('status', FaxTransmission::STATUS_QUEUED)->count(),
            'sent' => FaxTransmission::where('status', FaxTransmission::STATUS_SENT)->count(),
            'failed' => FaxTransmission::where('status', FaxTransmission::STATUS_FAILED)->count(),
        ];

        return view('admin.fax_logs.index', [
            'transmissions' => $transmissions,
            'summary' => $summary,
            'isSandbox' => $this->faxageService->isSandbox(),
            'status' => $status,
            'search' => $search,
        ]);
    }

    public function refresh(Request $request, FaxTransmission $transmission)
    {
        abort_unless($request->user()?->role === 'admin', 403);

        $updated = $this->orderFaxService->refreshStatus($transmission);

        return redirect()
            ->back()
            ->with('success', "Fax Job {$updated->job_id} status refreshed: " . ucfirst($updated->status));
    }
}
