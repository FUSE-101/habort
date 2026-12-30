<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\SailingSchedule;
use App\Models\ShippingRoute;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RouteController extends Controller
{
    public function index(): View
    {
        return view('admin.routes.index', [
            'routes' => ShippingRoute::with([
                'schedules' => fn ($q) => $q->orderBy('departure_at'),
                'rates' => fn ($q) => $q->orderByDesc('effective_from'),
            ])->orderBy('freight_mode')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateRoute($request);
        $route = ShippingRoute::create($data + ['is_active' => true]);

        AuditLog::record('admin.route_created', 'route', $route->id, ['name' => $route->name]);

        return back()->with('success', "Route {$route->name} created. Add a rate before customers can get a quote.");
    }

    public function update(Request $request, ShippingRoute $route): RedirectResponse
    {
        $data = $this->validateRoute($request);
        $data['is_active'] = $request->boolean('is_active');

        $route->update($data);
        AuditLog::record('admin.route_updated', 'route', $route->id, ['name' => $route->name, 'is_active' => $route->is_active]);

        return back()->with('success', "Route {$route->name} updated.");
    }

    public function storeSchedule(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'route_id' => ['required', 'integer', 'exists:routes,id'],
            'vessel' => ['required', 'string', 'max:100'],
            'departure_at' => ['required', 'date', 'after:now'],
            'booking_cutoff_at' => ['required', 'date', 'after_or_equal:now', 'before:departure_at'],
            'status' => ['required', Rule::in(['scheduled', 'delayed', 'cancelled'])],
        ], [
            'booking_cutoff_at.before' => 'The booking cut-off must be before the departure date.',
        ]);

        $schedule = SailingSchedule::create($data);
        AuditLog::record('admin.schedule_created', 'sailing_schedule', $schedule->id, [
            'route_id' => $schedule->route_id,
            'departure_at' => $schedule->departure_at->toDateTimeString(),
        ]);

        return back()->with('success', 'Departure added to the schedule.');
    }

    public function updateSchedule(Request $request, SailingSchedule $schedule): RedirectResponse
    {
        $data = $request->validate([
            'vessel' => ['required', 'string', 'max:100'],
            'departure_at' => ['required', 'date'],
            'booking_cutoff_at' => ['required', 'date', 'before:departure_at'],
            'status' => ['required', Rule::in(['scheduled', 'delayed', 'departed', 'cancelled'])],
        ], [
            'booking_cutoff_at.before' => 'The booking cut-off must be before the departure date.',
        ]);

        $schedule->update($data);
        AuditLog::record('admin.schedule_updated', 'sailing_schedule', $schedule->id, ['status' => $schedule->status]);

        return back()->with('success', 'Schedule updated. The countdown uses the next scheduled or delayed sea sailing.');
    }

    private function validateRoute(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'freight_mode' => ['required', Rule::in(['air', 'sea'])],
            'origin' => ['required', 'string', 'max:120'],
            'destination' => ['required', 'string', 'max:120'],
            'transit_days' => ['required', 'integer', 'min:1', 'max:120'],
        ]);
    }
}
