<?php

namespace App\Services;

use App\Models\Parcel;
use App\Models\ParcelPhoto;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PhotoService
{
    public function storeParcelPhoto(UploadedFile $file, Parcel $parcel, ?User $uploader, string $kind = 'arrival'): ParcelPhoto
    {
        $raw = @file_get_contents($file->getRealPath());
        $source = $raw !== false ? @imagecreatefromstring($raw) : false;

        if (! $source) {
            throw ValidationException::withMessages([
                'photo' => 'The photo must be a JPEG, PNG, WebP or GIF image.',
            ]);
        }

        $width = imagesx($source);
        $height = imagesy($source);
        $maxSide = 1400;
        $scale = min(1, $maxSide / max($width, $height));
        $newWidth = max(1, (int) round($width * $scale));
        $newHeight = max(1, (int) round($height * $scale));

        // Re-encode the image. This strips camera metadata and makes the file smaller.
        $target = imagecreatetruecolor($newWidth, $newHeight);
        imagefill($target, 0, 0, imagecolorallocate($target, 255, 255, 255));
        imagecopyresampled($target, $source, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);

        Storage::disk('local')->makeDirectory('parcel-photos');
        $relative = 'parcel-photos/'.Str::uuid()->toString().'.jpg';
        imagejpeg($target, Storage::disk('local')->path($relative), 78);

        imagedestroy($source);
        imagedestroy($target);

        return ParcelPhoto::create([
            'parcel_id' => $parcel->id,
            'kind' => $kind,
            'path' => $relative,
            'original_name' => Str::limit($file->getClientOriginalName(), 120),
            'uploaded_by' => $uploader?->id,
        ]);
    }

    public function storeSignatureData(string $dataUrl, Parcel $parcel): string
    {
        if (! preg_match('#^data:image/png;base64,#', $dataUrl)) {
            throw ValidationException::withMessages([
                'signature_data' => 'The drawn signature could not be read. Please draw it again or type the name.',
            ]);
        }

        $encoded = substr($dataUrl, strpos($dataUrl, ',') + 1);
        $raw = base64_decode($encoded, true);

        if ($raw === false || strlen($raw) > 2_000_000) {
            throw ValidationException::withMessages([
                'signature_data' => 'The drawn signature is too large or not valid.',
            ]);
        }

        $source = @imagecreatefromstring($raw);
        if (! $source) {
            throw ValidationException::withMessages([
                'signature_data' => 'The drawn signature could not be read. Please draw it again or type the name.',
            ]);
        }

        $width = imagesx($source);
        $height = imagesy($source);
        $target = imagecreatetruecolor($width, $height);
        imagefill($target, 0, 0, imagecolorallocate($target, 255, 255, 255));
        imagecopy($target, $source, 0, 0, 0, 0, $width, $height);

        Storage::disk('local')->makeDirectory('signatures');
        $relative = 'signatures/'.Str::uuid()->toString().'.jpg';
        imagejpeg($target, Storage::disk('local')->path($relative), 85);

        imagedestroy($source);
        imagedestroy($target);

        return $relative;
    }

    /**
     * Create a sample arrival image for seeded demo parcels.
     * When a stock image is given, copy a resized version of it. Otherwise draw the fallback placeholder.
     */
    public function createDemoParcelPhoto(Parcel $parcel, string $label = 'Sample arrival photo', ?string $sourceImage = null): ParcelPhoto
    {
        Storage::disk('local')->makeDirectory('parcel-photos');
        $relative = 'parcel-photos/demo-'.$parcel->tracking_number.'.jpg';
        $path = Storage::disk('local')->path($relative);

        if ($sourceImage) {
            $sourcePath = public_path('images/'.$sourceImage);
            $raw = is_file($sourcePath) ? @file_get_contents($sourcePath) : false;
            $src = $raw !== false ? @imagecreatefromstring($raw) : false;

            if ($src) {
                $width = imagesx($src);
                $height = imagesy($src);
                $scale = min(1, 1400 / max($width, $height));
                $newWidth = max(1, (int) round($width * $scale));
                $newHeight = max(1, (int) round($height * $scale));
                $target = imagecreatetruecolor($newWidth, $newHeight);
                imagecopyresampled($target, $src, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);
                imagejpeg($target, $path, 82);
                imagedestroy($src);
                imagedestroy($target);

                return ParcelPhoto::create([
                    'parcel_id' => $parcel->id,
                    'kind' => 'arrival',
                    'path' => $relative,
                    'original_name' => 'sample-'.$sourceImage,
                    'uploaded_by' => null,
                ]);
            }
        }

        $img = imagecreatetruecolor(900, 600);
        $navy = imagecolorallocate($img, 6, 56, 74);
        $sun = imagecolorallocate($img, 255, 197, 61);
        $white = imagecolorallocate($img, 255, 255, 255);
        $pale = imagecolorallocate($img, 232, 242, 244);
        $ink = imagecolorallocate($img, 12, 32, 40);
        $card = imagecolorallocate($img, 205, 224, 228);

        imagefill($img, 0, 0, $pale);
        imagefilledrectangle($img, 0, 0, 900, 64, $navy);
        imagestring($img, 5, 24, 22, 'HOBORT SHIPPING - UNOFFICIAL DEMO', $white);
        imagefilledrectangle($img, 70, 390, 830, 560, $card);
        imagefilledrectangle($img, 70, 390, 830, 420, imagecolorallocate($img, 165, 193, 199));
        imagefilledrectangle($img, 400, 390, 470, 560, imagecolorallocate($img, 232, 242, 244));
        imagefilledrectangle($img, 150, 160, 750, 390, imagecolorallocate($img, 215, 176, 120));
        imagefilledrectangle($img, 150, 160, 750, 200, imagecolorallocate($img, 190, 150, 95));
        imagefilledrectangle($img, 520, 300, 720, 365, $white);
        imagestring($img, 5, 535, 320, $parcel->tracking_number, $ink);
        imagestring($img, 3, 535, 342, 'SAMPLE LABEL - NOT REAL', $ink);
        imagestring($img, 5, 30, 578, Str::limit($label, 70), $navy);
        imagefilledrectangle($img, 780, 80, 870, 120, $sun);
        imagestring($img, 3, 806, 94, 'DEMO', $ink);

        imagejpeg($img, $path, 78);
        imagedestroy($img);

        return ParcelPhoto::create([
            'parcel_id' => $parcel->id,
            'kind' => 'arrival',
            'path' => $relative,
            'original_name' => 'sample-arrival-photo.jpg',
            'uploaded_by' => null,
        ]);
    }

    public function createDemoSignature(Parcel $parcel, string $name): string
    {
        Storage::disk('local')->makeDirectory('signatures');
        $relative = 'signatures/demo-'.$parcel->tracking_number.'.jpg';
        $path = Storage::disk('local')->path($relative);

        $img = imagecreatetruecolor(720, 220);
        $white = imagecolorallocate($img, 255, 255, 255);
        $ink = imagecolorallocate($img, 20, 48, 92);
        $grey = imagecolorallocate($img, 110, 125, 130);
        imagefill($img, 0, 0, $white);
        imageline($img, 24, 170, 696, 170, $grey);
        imagestring($img, 5, 36, 60, strtoupper($name).'  [SIGNED SAMPLE]', $ink);
        imagestring($img, 3, 36, 184, 'Unofficial demo signature - not a real person', $grey);
        imagejpeg($img, $path, 85);
        imagedestroy($img);

        return $relative;
    }
}
