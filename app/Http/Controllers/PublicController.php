<?php

namespace App\Http\Controllers;

use App\Models\Parcel;
use App\Models\SailingSchedule;
use App\Services\QrService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PublicController extends Controller
{
    public function home(): View
    {
        return view('public.home', [
            'services' => config('hobort.services'),
            'nextSailing' => SailingSchedule::nextSailing()->with('route')->first(),
            'nextDeparture' => SailingSchedule::nextDeparture()->with('route')->first(),
            'sampleTracking' => 'HB-100001',
        ]);
    }

    public function services(): View
    {
        return view('public.services', [
            'services' => config('hobort.services'),
            'nextSailing' => SailingSchedule::nextSailing()->with('route')->first(),
        ]);
    }

    public function trackForm(Request $request): View|RedirectResponse
    {
        $number = trim((string) $request->query('number', ''));

        if ($number !== '') {
            return redirect()->route('track.show', ['trackingNumber' => strtoupper($number)]);
        }

        return view('public.track');
    }

    public function trackShow(string $trackingNumber): View|RedirectResponse
    {
        $tracking = strtoupper(trim($trackingNumber));

        $parcel = Parcel::with([
            'route',
            'parent',
            'events' => fn ($query) => $query->where('is_public', true)->orderBy('occurred_at')->orderBy('id'),
            'proof',
        ])->where('tracking_number', $tracking)->first();

        if (! $parcel) {
            return redirect()->route('track.form')
                ->with('error', "No parcel was found with tracking number {$tracking}. Check the number and try again.");
        }

        return view('public.track-result', [
            'parcel' => $parcel->load('children'),
            'statuses' => Parcel::STATUSES,
            'qrSvg' => app(QrService::class)->svg(route('track.show', $tracking)),
        ]);
    }
}
