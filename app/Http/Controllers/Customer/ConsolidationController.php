<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Consolidation;
use App\Models\ShippingRoute;
use App\Services\ConsolidationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ConsolidationController extends Controller
{
    public function __construct(private ConsolidationService $consolidations)
    {
    }

    public function index(Request $request): View
    {
        $user = $request->user();

        return view('customer.consolidations.index', [
            'eligible' => $this->consolidations->eligibleParcels($user),
            'consolidations' => $user->consolidations()
                ->with(['items.parcel', 'route', 'masterParcel'])
                ->latest()
                ->paginate(10),
        ]);
    }

    public function preview(Request $request): View|RedirectResponse
    {
        $data = $request->validate([
            'parcel_ids' => ['required', 'array', 'min:2'],
            'parcel_ids.*' => ['required', 'integer'],
        ], [
            'parcel_ids.required' => 'Choose at least two parcels to combine.',
            'parcel_ids.min' => 'Choose at least two parcels to combine.',
        ]);

        [$parcels, $route] = $this->loadSelection($request, $data['parcel_ids']);
        $preview = $this->consolidations->preview($parcels, $route);

        return view('customer.consolidations.preview', [
            'parcels' => $parcels,
            'route' => $route,
            'preview' => $preview,
            'parcelIds' => $parcels->pluck('id')->all(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'parcel_ids' => ['required', 'array', 'min:2'],
            'parcel_ids.*' => ['required', 'integer'],
        ], [
            'parcel_ids.required' => 'Choose at least two parcels to combine.',
            'parcel_ids.min' => 'Choose at least two parcels to combine.',
        ]);

        $consolidation = $this->consolidations->request($request->user(), $data['parcel_ids']);

        return redirect()->route('customer.consolidations.index')
            ->with('success', "Request sent. Estimated saving: {$consolidation->currency} ".number_format((float) $consolidation->estimated_saving, 2).'. Staff will check and pack the parcels.');
    }

    /**
     * @return array{0: \Illuminate\Support\Collection, 1: ShippingRoute}
     */
    private function loadSelection(Request $request, array $ids): array
    {
        $ids = array_values(array_unique(array_map('intval', $ids)));
        $parcels = $this->consolidations->eligibleParcels($request->user())
            ->whereIn('id', $ids)
            ->values();

        if ($parcels->count() !== count($ids)) {
            throw ValidationException::withMessages([
                'parcel_ids' => 'One or more parcels are not ready to combine. Use only unpaid parcels held at the US warehouse that are not already in a consolidation.',
            ]);
        }

        $routeIds = $parcels->pluck('route_id')->unique()->values();
        if ($routeIds->count() > 1) {
            throw ValidationException::withMessages([
                'parcel_ids' => 'Choose parcels on the same route and freight type.',
            ]);
        }

        return [$parcels, ShippingRoute::findOrFail($routeIds->first())];
    }
}
