<?php

namespace App\Http\Controllers;

use App\Models\ParcelPhoto;
use App\Models\ProofOfDelivery;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class SecureFileController extends Controller
{
    public function photo(Request $request, ParcelPhoto $photo): BinaryFileResponse
    {
        $photo->loadMissing('parcel');
        $this->authorizeParcel($request, $photo->parcel->customer_id);

        abort_unless(Storage::disk('local')->exists($photo->path), 404);

        return response()->file(Storage::disk('local')->path($photo->path), [
            'Content-Type' => 'image/jpeg',
            'Cache-Control' => 'private, max-age=1800',
        ]);
    }

    public function signature(Request $request, ProofOfDelivery $proof): BinaryFileResponse
    {
        $proof->loadMissing('parcel');
        $this->authorizeParcel($request, $proof->parcel->customer_id);

        abort_unless($proof->signature_path && Storage::disk('local')->exists($proof->signature_path), 404);

        return response()->file(Storage::disk('local')->path($proof->signature_path), [
            'Content-Type' => 'image/jpeg',
            'Cache-Control' => 'private, max-age=1800',
        ]);
    }

    private function authorizeParcel(Request $request, int $ownerId): void
    {
        $user = $request->user();
        abort_unless($user, 403);

        $allowed = $user->isStaff()
            || $user->isAdmin()
            || ($user->isCustomer() && $user->id === $ownerId);

        abort_unless($allowed, 403, 'You cannot view this private file.');
    }
}
