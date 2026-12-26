<?php

namespace App\Services;

use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PhotoService
{
    /** Gambar selalu ditulis ulang agar metadata EXIF (termasuk koordinat GPS) hilang. */
    public function storeItemPhoto(UploadedFile $file): string
    {
        $path = 'items/'.Str::uuid().'.jpg';
        Storage::disk('public')->put($path, $this->jpeg($this->scaled($file->getContent(), 1280)));

        return $path;
    }

    /** @return array{path: string, hash: string} foto ber-watermark, tersimpan terenkripsi di disk privat */
    public function storeClaimantPhoto(UploadedFile $file, array $lines): array
    {
        $img = $this->scaled($file->getContent(), 1280);
        $this->watermark($img, $lines);
        $jpeg = $this->jpeg($img);
        $path = 'handovers/'.Str::uuid().'.enc';
        Storage::disk('local')->put($path, Crypt::encryptString(base64_encode($jpeg)));

        return ['path' => $path, 'hash' => hash('sha256', $jpeg)];
    }

    public function readClaimantPhoto(string $path): string
    {
        return base64_decode(Crypt::decryptString(Storage::disk('local')->get($path)));
    }

    public function hasClaimantPhoto(string $path): bool
    {
        return Storage::disk('local')->exists($path);
    }

    public function deleteClaimantPhoto(string $path): bool
    {
        return $this->hasClaimantPhoto($path) && Storage::disk('local')->delete($path);
    }

    private function scaled(string $bytes, int $max): GdImage
    {
        $size = @getimagesizefromstring($bytes);
        if (! $size || $size[0] * $size[1] > 40_000_000) {
            throw ValidationException::withMessages(['photo' => 'Foto tidak dapat dibaca. Coba foto lain.']);
        }
        $src = @imagecreatefromstring($bytes);
        if (! $src) {
            throw ValidationException::withMessages(['photo' => 'Foto tidak dapat dibaca. Coba foto lain.']);
        }
        $ratio = min(1, $max / max($size[0], $size[1]));
        [$w, $h] = [max(1, (int) round($size[0] * $ratio)), max(1, (int) round($size[1] * $ratio))];
        $out = imagecreatetruecolor($w, $h);
        imagefill($out, 0, 0, imagecolorallocate($out, 255, 255, 255));
        imagecopyresampled($out, $src, 0, 0, 0, 0, $w, $h, $size[0], $size[1]);

        return $out;
    }

    private function watermark(GdImage $img, array $lines): void
    {
        [$w, $h] = [imagesx($img), imagesy($img)];
        $font = resource_path('fonts/Figtree-SemiBold.ttf');
        $size = max(9, $w / 52);
        $lineHeight = $size * 1.8;
        $box = (int) ($lineHeight * count($lines) + $size * 1.6);
        imagefilledrectangle($img, 0, $h - $box, $w, $h, imagecolorallocatealpha($img, 15, 23, 42, 40));
        $white = imagecolorallocate($img, 255, 255, 255);
        foreach (array_values($lines) as $i => $line) {
            imagettftext($img, $size, 0, (int) ($size * 1.4), (int) ($h - $box + $size * 1.9 + $i * $lineHeight), $white, $font, $line);
        }
    }

    private function jpeg(GdImage $img): string
    {
        ob_start();
        imagejpeg($img, null, 82);

        return ob_get_clean();
    }
}
