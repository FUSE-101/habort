<?php

namespace App\Http\Controllers;

use App\Models\ShippingRoute;
use App\Services\QuoteService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class QuoteController extends Controller
{
    public function __construct(private QuoteService $quotes)
    {
    }

    public function show(Request $request): View
    {
        return view('public.quote', [
            'routes' => ShippingRoute::active()->orderBy('freight_mode')->orderBy('name')->get(),
            'quote' => null,
            'calc' => null,
            'input' => ['route_id' => $request->query('route_id')],
        ]);
    }

    public function calculate(Request $request): View|RedirectResponse
    {
        $data = $request->validate([
            'route_id' => ['required', 'integer', Rule::exists('routes', 'id')->where('is_active', true)],
            'weight_kg' => ['required', 'numeric', 'min:0.1', 'max:5000'],
            'length_cm' => ['required', 'numeric', 'min:1', 'max:500'],
            'width_cm' => ['required', 'numeric', 'min:1', 'max:500'],
            'height_cm' => ['required', 'numeric', 'min:1', 'max:500'],
            'quantity' => ['required', 'integer', 'min:1', 'max:100'],
        ], [
            'route_id.exists' => 'Choose an active route and freight type.',
        ]);

        $route = ShippingRoute::active()->findOrFail($data['route_id']);

        $result = $this->quotes->createQuote($route, $data, $request->user()?->id);

        return view('public.quote', [
            'routes' => ShippingRoute::active()->orderBy('freight_mode')->orderBy('name')->get(),
            'quote' => $result['quote'],
            'calc' => $result['calc'],
            'input' => $data,
        ]);
    }
}
