<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Parcel;
use App\Models\Payment;
use App\Models\Receipt;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PaymentController extends Controller
{
    public function index(Request $request): View
    {
        $payments = $request->user()->payments()
            ->with(['parcel', 'receipt'])
            ->latest()
            ->paginate(10);

        return view('customer.payments.index', ['payments' => $payments]);
    }

    public function create(Request $request, Parcel $parcel): View|RedirectResponse
    {
        $this->authorizeOwner($request, $parcel);

        if ($parcel->isMergedChild()) {
            return redirect()->route('customer.parcels.show', $parcel)
                ->with('error', 'This parcel is included in a combined parcel. Pay for the combined parcel instead.');
        }

        if ((float) $parcel->balance_due <= 0 || $parcel->payment_status !== 'unpaid') {
            return redirect()->route('customer.parcels.show', $parcel)
                ->with('info', 'Nothing is due on this parcel.');
        }

        return view('customer.payments.create', ['parcel' => $parcel]);
    }

    public function store(Request $request, Parcel $parcel): RedirectResponse
    {
        $this->authorizeOwner($request, $parcel);

        if ($parcel->isMergedChild()) {
            return redirect()->route('customer.parcels.show', $parcel)
                ->with('error', 'This parcel is included in a combined parcel. Pay for the combined parcel instead.');
        }

        $request->merge([
            'card_number' => preg_replace('/\s+/', '', (string) $request->input('card_number', '')),
        ]);

        $method = (string) $request->input('method');
        $rules = ['method' => ['required', Rule::in(['mobile_money', 'card'])]];

        if ($method === 'mobile_money') {
            $rules += [
                'momo_network' => ['required', Rule::in(['MTN MoMo', 'Telecel Cash', 'AT Money'])],
                'momo_phone' => ['required', 'string', 'max:30', 'regex:/^[0-9 ]{9,20}$/'],
            ];
        }

        if ($method === 'card') {
            $rules += [
                'card_name' => ['required', 'string', 'max:100'],
                'card_number' => ['required', 'digits:16'],
                'card_expiry' => ['required', 'regex:/^(0[1-9]|1[0-2])\/\d{2}$/'],
                'card_cvc' => ['required', 'digits_between:3,4'],
            ];
        }

        $data = $request->validate($rules, [
            'card_number.digits' => 'Use a 16-digit test card number, for example 4242424242424242.',
            'card_expiry.regex' => 'Use a test expiry date in MM/YY form, for example 12/30.',
        ]);

        [$payment, $receipt] = DB::transaction(function () use ($request, $parcel, $method, $data) {
            $locked = Parcel::whereKey($parcel->id)->lockForUpdate()->firstOrFail();

            if ($locked->isMergedChild()) {
                throw ValidationException::withMessages(['payment' => 'This parcel is included in a combined parcel.']);
            }

            if ($locked->payment_status !== 'unpaid' || (float) $locked->balance_due <= 0) {
                throw ValidationException::withMessages(['payment' => 'This parcel has already been paid.']);
            }

            $amount = (float) $locked->balance_due;

            $payment = Payment::create([
                'parcel_id' => $locked->id,
                'customer_id' => $locked->customer_id,
                'amount' => $amount,
                'currency' => $locked->currency,
                'method' => $method,
                'provider' => 'demo',
                'provider_ref' => 'TEST-'.strtoupper(Str::random(14)),
                'status' => 'paid',
                'is_test' => true,
                'paid_at' => now(),
            ]);

            // No real money moves. These test details are checked above and never stored.
            $receiptNumber = $this->newReceiptNumber();
            $receipt = Receipt::create([
                'payment_id' => $payment->id,
                'receipt_number' => $receiptNumber,
                'amount' => $amount,
                'currency' => $locked->currency,
                'issued_at' => now(),
            ]);

            $locked->update([
                'payment_status' => 'paid',
                'balance_due' => 0,
            ]);

            AuditLog::record('payment.test_paid', 'payment', $payment->id, [
                'parcel' => $locked->tracking_number,
                'amount' => $amount,
                'method' => $method,
                'test' => true,
            ]);

            return [$payment, $receipt];
        });

        return redirect()->route('customer.receipts.show', $receipt)
            ->with('success', 'Test payment complete. No real money moved. This receipt is marked TEST / DEMO.');
    }

    public function showReceipt(Request $request, Receipt $receipt): View
    {
        $receipt->load(['payment.parcel.route', 'payment.customer']);

        abort_unless($receipt->payment->customer_id === $request->user()->id, 403, 'You can only view your own receipts.');

        return view('customer.payments.receipt', ['receipt' => $receipt]);
    }

    private function newReceiptNumber(): string
    {
        do {
            $number = 'RCPT-'.now()->format('Ymd').'-'.str_pad((string) random_int(1, 999999), 6, '0', STR_PAD_LEFT);
        } while (Receipt::where('receipt_number', $number)->exists());

        return $number;
    }

    private function authorizeOwner(Request $request, Parcel $parcel): void
    {
        abort_unless($parcel->customer_id === $request->user()->id, 403, 'You can only pay for your own parcels.');
    }
}
