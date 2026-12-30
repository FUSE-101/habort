<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Consolidation;
use App\Services\ConsolidationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ConsolidationController extends Controller
{
    public function __construct(private ConsolidationService $consolidations)
    {
    }

    public function index(): View
    {
        return view('staff.consolidations.index', [
            'requests' => Consolidation::where('status', 'requested')
                ->with(['customer', 'route', 'items.parcel'])
                ->oldest()
                ->get(),
            'recent' => Consolidation::where('status', '!=', 'requested')
                ->with(['customer', 'route', 'masterParcel', 'reviewer'])
                ->latest('reviewed_at')
                ->take(10)
                ->get(),
        ]);
    }

    public function approve(Request $request, Consolidation $consolidation): RedirectResponse
    {
        $data = $request->validate(['staff_note' => ['nullable', 'string', 'max:500']]);

        $master = $this->consolidations->approve($consolidation, $request->user(), $data['staff_note'] ?? null);

        AuditLog::record('consolidation.approved', 'consolidation', $consolidation->id, [
            'master_tracking' => $master->tracking_number,
            'combined_total' => $master->quoted_amount,
        ]);

        return redirect()->route('staff.parcels.show', $master)
            ->with('success', "Parcels packed into combined parcel {$master->tracking_number}. The customer can now track and pay for the combined parcel.");
    }

    public function cancel(Request $request, Consolidation $consolidation): RedirectResponse
    {
        $data = $request->validate(['staff_note' => ['nullable', 'string', 'max:500']]);

        $this->consolidations->cancel($consolidation, $request->user(), $data['staff_note'] ?? null);

        AuditLog::record('consolidation.cancelled', 'consolidation', $consolidation->id);

        return back()->with('success', 'Request cancelled. The parcels are free to be chosen again.');
    }
}
