<?php

namespace App\Helpers;

use Illuminate\Support\Facades\Storage;

class ImageHelper
{
    /**
     * Kompres file gambar (JPEG/PNG) ke ukuran maksimal resolusi tertentu dan kualitas 75%
     *
     * @param \Illuminate\Http\UploadedFile $file
     * @param string $folder
     * @param string $disk
     * @param int $maxWidth
     * @param int $maxHeight
     * @param int $quality
     * @return string Path file yang disimpan
     */
    public static function compressAndStore($file, $folder = 'complaints', $disk = 'public', $maxWidth = 1000, $maxHeight = 1000, $quality = 70)
    {
        $extension = strtolower($file->getClientOriginalExtension());
        
        // Jika bukan format gambar standard, simpan langsung tanpa kompresi (misal PDF, Excel)
        if (!in_array($extension, ['jpg', 'jpeg', 'png'])) {
            return $file->store($folder, $disk);
        }

        $filePath = $file->getRealPath();
        
        // Deteksi tipe file gambar
        if ($extension === 'png') {
            $image = @imagecreatefrompng($filePath);
        } else {
            $image = @imagecreatefromjpeg($filePath);
        }

        if (!$image) {
            // Fallback jika GD gagal me-load gambar
            return $file->store($folder, $disk);
        }

        // Dapatkan dimensi asli
        $origWidth = imagesx($image);
        $origHeight = imagesy($image);

        // Hitung skala aspect ratio
        $width = $origWidth;
        $height = $origHeight;

        if ($width > $maxWidth || $height > $maxHeight) {
            $ratio = min($maxWidth / $width, $maxHeight / $height);
            $width = (int)($width * $ratio);
            $height = (int)($height * $ratio);
        }

        // Buat canvas baru
        $canvas = imagecreatetruecolor($width, $height);

        // Pertahankan transparansi untuk PNG
        if ($extension === 'png') {
            imagealphablending($canvas, false);
            imagesavealpha($canvas, true);
            $transparent = imagecolorallocatealpha($canvas, 255, 255, 255, 127);
            imagefilledrectangle($canvas, 0, 0, $width, $height, $transparent);
        }

        // Copy dan resize gambar ke canvas baru
        imagecopyresampled($canvas, $image, 0, 0, 0, 0, $width, $height, $origWidth, $origHeight);

        // Tentukan nama file unik baru
        $fileName = $folder . '/' . md5(uniqid(microtime(), true)) . '.jpg'; // Convert all to jpg for max efficiency

        // Tangkap output stream gd
        ob_start();
        imagejpeg($canvas, null, $quality);
        $imageData = ob_get_clean();

        // Bersihkan memori GD
        imagedestroy($image);
        imagedestroy($canvas);

        // Simpan gambar yang dikompresi ke Storage disk
        Storage::disk($disk)->put($fileName, $imageData);

        return $fileName;
    }
}
