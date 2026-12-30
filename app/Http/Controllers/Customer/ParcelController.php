<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Parcel;
use App\Services\DeliveryService;
use App\Services\QrService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ParcelController extends Controller
{
    public function index(Request $request): View
    {
        $parcels = $request->user()->parcels()
            ->with(['route', 'parent', 'consolidation'])
            ->latest()
            ->paginate(10);

        return view('customer.parcels.index', ['parcels' => $parcels]);
    }

    public function show(Request $request, Parcel $parcel): View
    {
        $this->authorizeOwner($request, $parcel);

        $parcel->load([
            'route', 'customer', 'parent', 'children.route', 'consolidation.items.parcel',
            'events.creator', 'photos', 'proof', 'payments.receipt',
        ]);

        $activeCode = $parcel->delivery_otp_hash
            && ! $parcel->delivery_otp_used_at
            && $parcel->delivery_otp_expires_at
            && $parcel->delivery_otp_expires_at->isFuture();

        return view('customer.parcels.show', [
            'parcel' => $parcel,
            'activeCode' => $activeCode,
            'qrSvg' => app(QrService::class)->svg(route('track.show', $parcel->tracking_number)),
        ]);
    }

    public function requestDeliveryCode(Request $request, Parcel $parcel, DeliveryService $delivery): RedirectResponse
    {
        $this->authorizeOwner($request, $parcel);

        if ($parcel->isMergedChild()) {
            return back()->with('error', 'This parcel is inside a combined parcel. Use the combined parcel tracking number.');
        }

        $code = $delivery->requestCode($parcel, $request->user());

        return back()
            ->with('success', 'Demo delivery code created. Give this code to the staff member when your parcel arrives. It expires in 30 minutes.')
            ->with('delivery_code', $code);
    }

    private function authorizeOwner(Request $request, Parcel $parcel): void
    {
        abort_unless($parcel->customer_id === $request->user()->id, 403, 'You can only view your own parcels.');
    }
}
