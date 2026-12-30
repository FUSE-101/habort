<?php

namespace App\Services;

use App\Models\Parcel;
use App\Models\ProofOfDelivery;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class DeliveryService
{
    public function __construct(
        private ParcelService $parcels,
        private PhotoService $photos,
        private AlertService $alerts,
    ) {
    }

    /**
     * Make a new six-digit code. The plain code is returned once for the demo screen.
     * Only a hash is stored in the database.
     */
    public function requestCode(Parcel $parcel, User $requester): string
    {
        $parcel->refresh();

        if ($parcel->status !== 'out_for_delivery') {
            throw ValidationException::withMessages([
                'code' => 'A delivery code can only be made when the parcel is out for delivery.',
            ]);
        }

        if ($parcel->proof()->exists()) {
            throw ValidationException::withMessages(['code' => 'This parcel already has proof of delivery.']);
        }

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        $parcel->update([
            'delivery_otp_hash' => Hash::make($code),
            'delivery_otp_expires_at' => now()->addMinutes(30),
            'delivery_otp_used_at' => null,
        ]);

        return $code;
    }

    public function verifyCode(Parcel $parcel, User $staff, string $code, string $recipientName): ProofOfDelivery
    {
        $code = trim($code);
        $recipientName = trim($recipientName);

        if (! preg_match('/^\d{6}$/', $code)) {
            throw ValidationException::withMessages(['delivery_code' => 'Enter the six-digit code from the customer.']);
        }

        if ($recipientName === '') {
            throw ValidationException::withMessages(['recipient_name' => 'Enter the name of the person who received the parcel.']);
        }

        $proof = DB::transaction(function () use ($parcel, $staff, $code, $recipientName) {
            $locked = Parcel::whereKey($parcel->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== 'out_for_delivery') {
                throw ValidationException::withMessages(['delivery_code' => 'This parcel is not out for delivery.']);
            }

            if ($locked->proof()->exists()) {
                throw ValidationException::withMessages(['delivery_code' => 'This parcel already has proof of delivery.']);
            }

            if (! $locked->delivery_otp_hash || ! $locked->delivery_otp_expires_at || $locked->delivery_otp_used_at) {
                throw ValidationException::withMessages(['delivery_code' => 'No active delivery code. Ask the customer to request one in their account.']);
            }

            if ($locked->delivery_otp_expires_at->isPast()) {
                throw ValidationException::withMessages(['delivery_code' => 'That code has expired. Ask the customer to request a new code.']);
            }

            if (! Hash::check($code, $locked->delivery_otp_hash)) {
                throw ValidationException::withMessages(['delivery_code' => 'That code is not correct. Check it with the customer and try again.']);
            }

            $proof = ProofOfDelivery::create([
                'parcel_id' => $locked->id,
                'method' => 'otp',
                'recipient_name' => $recipientName,
                'otp_hash' => $locked->delivery_otp_hash,
                'verified_by' => $staff->id,
                'delivered_at' => now(),
            ]);

            $this->finalize($locked, $proof, $staff, 'one-time code');
            $locked->delivery_otp_used_at = now();
            $locked->save();

            return $proof;
        });

        $proof->load('parcel.customer');
        $this->alerts->statusChanged($proof->parcel, 'delivered', 'Proof of delivery: one-time code.');

        return $proof->fresh(['parcel']);
    }

    public function verifySignature(Parcel $parcel, User $staff, string $recipientName, ?string $signatureData, ?string $signatureText): ProofOfDelivery
    {
        $recipientName = trim($recipientName);
        $signatureText = $signatureText !== null ? trim($signatureText) : null;

        if ($recipientName === '') {
            throw ValidationException::withMessages(['recipient_name' => 'Enter the name of the person who received the parcel.']);
        }

        if (blank($signatureData) && blank($signatureText)) {
            throw ValidationException::withMessages([
                'signature' => 'Ask the customer to draw a signature or type their full name in the signature box.',
            ]);
        }

        $proof = DB::transaction(function () use ($parcel, $staff, $recipientName, $signatureData, $signatureText) {
            $locked = Parcel::whereKey($parcel->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== 'out_for_delivery') {
                throw ValidationException::withMessages(['signature' => 'This parcel is not out for delivery.']);
            }

            if ($locked->proof()->exists()) {
                throw ValidationException::withMessages(['signature' => 'This parcel already has proof of delivery.']);
            }

            $signaturePath = null;
            if (filled($signatureData)) {
                $signaturePath = $this->photos->storeSignatureData($signatureData, $locked);
            }

            $proof = ProofOfDelivery::create([
                'parcel_id' => $locked->id,
                'method' => 'signature',
                'recipient_name' => $recipientName,
                'signature_path' => $signaturePath,
                'signature_text' => filled($signatureData) ? null : $signatureText,
                'verified_by' => $staff->id,
                'delivered_at' => now(),
            ]);

            $this->finalize($locked, $proof, $staff, 'signature');

            return $proof;
        });

        $proof->load('parcel.customer');
        $this->alerts->statusChanged($proof->parcel, 'delivered', 'Proof of delivery: signature.');

        return $proof->fresh(['parcel']);
    }

    private function finalize(Parcel $parcel, ProofOfDelivery $proof, User $staff, string $methodLabel): void
    {
        $parcel->update([
            'status' => 'delivered',
            'delivered_at' => now(),
            'is_delayed' => false,
            'delay_reason' => null,
        ]);

        $this->parcels->recordEvent(
            $parcel,
            'status',
            'delivered',
            "Delivered. Proof of delivery: {$methodLabel}.",
            Parcel::EVENT_LOCATIONS['delivered'],
            $staff,
        );
    }
}
