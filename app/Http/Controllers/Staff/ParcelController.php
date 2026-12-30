<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Parcel;
use App\Services\DeliveryService;
use App\Services\ParcelService;
use App\Services\QrService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ParcelController extends Controller
{
    public function __construct(
        private ParcelService $parcels,
        private DeliveryService $delivery,
    ) {
    }

    public function show(Parcel $parcel): View
    {
        $parcel->load([
            'route', 'customer', 'preAlert', 'parent', 'children.route',
            'consolidation.items.parcel', 'events.creator', 'photos', 'proof.verifier', 'payments.receipt',
        ]);

        $hasActiveCode = $parcel->delivery_otp_hash
            && ! $parcel->delivery_otp_used_at
            && $parcel->delivery_otp_expires_at
            && $parcel->delivery_otp_expires_at->isFuture();

        return view('staff.parcels.show', [
            'parcel' => $parcel,
            'hasActiveCode' => $hasActiveCode,
            'qrSvg' => app(QrService::class)->svg(route('track.show', $parcel->tracking_number)),
        ]);
    }

    public function updateStatus(Request $request, Parcel $parcel): RedirectResponse
    {
        $data = $request->validate([
            'note' => ['nullable', 'string', 'max:500'],
            'location' => ['nullable', 'string', 'max:150'],
        ]);

        $old = $parcel->status;
        $updated = $this->parcels->advanceStatus($parcel, $request->user(), $data['note'] ?? null, $data['location'] ?? null);

        AuditLog::record('parcel.status_updated', 'parcel', $parcel->id, [
            'tracking' => $parcel->tracking_number,
            'from' => $old,
            'to' => $updated->status,
        ]);

        return back()->with('success', "Status changed to: {$updated->statusLabelText()}. Customer alerts were recorded for their chosen channels.");
    }

    public function setDelay(Request $request, Parcel $parcel): RedirectResponse
    {
        $data = $request->validate([
            'action' => ['required', Rule::in(['set', 'clear'])],
            'delay_reason' => ['exclude_unless:action,set', 'required', 'string', 'max:500'],
        ], [
            'delay_reason.required' => 'Say why the parcel is delayed.',
        ]);

        $updated = $this->parcels->setDelay(
            $parcel,
            $request->user(),
            $data['action'] === 'set',
            $data['delay_reason'] ?? null,
        );

        AuditLog::record('parcel.delay_updated', 'parcel', $parcel->id, [
            'tracking' => $parcel->tracking_number,
            'delayed' => $updated->is_delayed,
            'reason' => $data['delay_reason'] ?? null,
        ]);

        return back()->with(
            'success',
            $updated->is_delayed
                ? 'Delay saved and a delay alert was recorded for the customer.'
                : 'Delay cleared and a status note was recorded for the customer.',
        );
    }

    public function reminder(Request $request, Parcel $parcel): RedirectResponse
    {
        $data = $request->validate(['type' => ['required', Rule::in(['unpaid', 'pickup'])]]);

        if ($data['type'] === 'unpaid') {
            $this->parcels->sendUnpaidReminder($parcel);
            $message = 'Unpaid balance reminder recorded for the customer.';
        } else {
            $this->parcels->sendPickupReminder($parcel);
            $message = 'Pickup reminder recorded for the customer.';
        }

        AuditLog::record('parcel.reminder_sent', 'parcel', $parcel->id, [
            'tracking' => $parcel->tracking_number,
            'type' => $data['type'],
            'simulated' => true,
        ]);

        return back()->with('success', $message.' SMS, WhatsApp and email are simulated in this demo.');
    }

    public function requestCode(Request $request, Parcel $parcel): RedirectResponse
    {
        $code = $this->delivery->requestCode($parcel, $request->user());

        AuditLog::record('parcel.delivery_code_requested', 'parcel', $parcel->id, [
            'tracking' => $parcel->tracking_number,
            'by' => 'staff',
        ]);

        return back()
            ->with('success', "Demo delivery code: {$code}. It expires in 30 minutes. Read it to the customer, then enter it in the proof form below.")
            ->with('delivery_code', $code);
    }

    public function verifyCode(Request $request, Parcel $parcel): RedirectResponse
    {
        $data = $request->validate([
            'delivery_code' => ['required', 'digits:6'],
            'recipient_name' => ['required', 'string', 'max:100'],
        ], [
            'delivery_code.digits' => 'Enter the six-digit code from the customer.',
        ]);

        $this->delivery->verifyCode($parcel, $request->user(), $data['delivery_code'], $data['recipient_name']);

        AuditLog::record('parcel.delivered_otp', 'parcel', $parcel->id, ['tracking' => $parcel->tracking_number]);

        return back()->with('success', 'One-time code accepted. Proof of delivery saved and the parcel is marked delivered.');
    }

    public function signature(Request $request, Parcel $parcel): RedirectResponse
    {
        $data = $request->validate([
            'recipient_name' => ['required', 'string', 'max:100'],
            'signature_text' => ['nullable', 'string', 'max:120'],
            'signature_data' => ['nullable', 'string', 'max:2800000'],
        ]);

        $this->delivery->verifySignature(
            $parcel,
            $request->user(),
            $data['recipient_name'],
            $data['signature_data'] ?? null,
            $data['signature_text'] ?? null,
        );

        AuditLog::record('parcel.delivered_signature', 'parcel', $parcel->id, ['tracking' => $parcel->tracking_number]);

        return back()->with('success', 'Signature proof saved and the parcel is marked delivered.');
    }
}
