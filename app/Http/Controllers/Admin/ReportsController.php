<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Consolidation;
use App\Models\NotificationDelivery;
use App\Models\Parcel;
use App\Models\Payment;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportsController extends Controller
{
    public function index(): View
    {
        $statusCounts = Parcel::whereNull('parent_parcel_id')
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $routeVolume = DB::table('parcels')
            ->join('routes', 'routes.id', '=', 'parcels.route_id')
            ->whereNull('parcels.parent_parcel_id')
            ->selectRaw('routes.name as route_name, count(*) as parcels_count, coalesce(sum(parcels.quoted_amount), 0) as quoted_total')
            ->groupBy('routes.name')
            ->orderByDesc('parcels_count')
            ->get();

        $deliveryCounts = NotificationDelivery::selectRaw('channel, status, count(*) as total')
            ->groupBy('channel', 'status')
            ->orderBy('channel')
            ->orderBy('status')
            ->get();

        return view('admin.reports.index', [
            'statusCounts' => $statusCounts,
            'routeVolume' => $routeVolume,
            'deliveryCounts' => $deliveryCounts,
            'delayedCount' => Parcel::whereNull('parent_parcel_id')->where('is_delayed', true)->where('status', '!=', 'delivered')->count(),
            'testRevenue' => (float) Payment::where('status', 'paid')->where('is_test', true)->sum('amount'),
            'testPayments' => Payment::where('status', 'paid')->where('is_test', true)->count(),
            'outstanding' => (float) Parcel::where('payment_status', 'unpaid')->sum('balance_due'),
            'unpaidCount' => Parcel::where('payment_status', 'unpaid')->count(),
            'packedConsolidations' => Consolidation::where('status', 'packed')->count(),
            'savings' => (float) Consolidation::where('status', 'packed')->sum('estimated_saving'),
            'recentDeliveries' => NotificationDelivery::with(['user', 'parcel'])->latest('id')->take(30)->get(),
        ]);
    }

    public function exportParcels(): StreamedResponse
    {
        AuditLog::record('admin.report_exported', 'report', null, ['type' => 'parcels_csv']);

        $filename = 'hobort-demo-parcels-'.now()->format('Y-m-d').'.csv';

        return response()->streamDownload(function () {
            $out = fopen('php://output', 'w');
            fputcsv($out, [
                'Tracking number', 'Customer', 'Route', 'Freight mode', 'Status', 'Delayed',
                'Payment status', 'Quoted amount', 'Balance due', 'Currency', 'Received at',
                'Delivered at', 'Is combined parcel', 'Parent tracking number',
            ]);

            $parcels = Parcel::with(['route', 'customer', 'parent'])->orderBy('id')->cursor();

            foreach ($parcels as $parcel) {
                fputcsv($out, [
                    $this->safeCsv($parcel->tracking_number),
                    $this->safeCsv($parcel->customer?->name),
                    $this->safeCsv($parcel->route?->name),
                    $parcel->route?->freight_mode,
                    $parcel->status,
                    $parcel->is_delayed ? 'yes' : 'no',
                    $parcel->payment_status,
                    number_format((float) $parcel->quoted_amount, 2, '.', ''),
                    number_format((float) $parcel->balance_due, 2, '.', ''),
                    $parcel->currency,
                    $parcel->received_at?->format('Y-m-d H:i'),
                    $parcel->delivered_at?->format('Y-m-d H:i'),
                    $parcel->is_consolidated ? 'yes' : 'no',
                    $parcel->parent?->tracking_number,
                ]);
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function safeCsv(?string $value): string
    {
        $value = (string) $value;

        return preg_match('/^[=+\-@]/', $value) ? "'".$value : $value;
    }
}
