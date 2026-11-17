<?php

namespace App\Services;

use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\Format;
use Intervention\Image\ImageManager;
use Throwable;

/**
 * Kompresi gambar TANPA mengubah dimensi (tidak ada resize/scale).
 *
 * Simpan di: app/Services/ImageCompressor.php
 *
 * Catatan v4: nama method Intervention (usingDriver/decodePath/encodeUsingFormat)
 * ada di satu tempat saja, yaitu method compressFile() di bawah. Kalau error
 * "method not found", cek dokumentasi versi yang ter-install lalu ganti di situ.
 */
class ImageCompressor
{
    public const MAX_FILE_BYTES = 50 * 1024 * 1024;   // 50 MB per file

    public const MAX_PIXELS = 50_000_000;          // 50 MP

    public const ALLOWED_INPUT_MIMES = ['image/jpeg', 'image/png', 'image/webp'];

    public const ALLOWED_OUTPUT = ['jpg', 'webp', 'png'];

    private ImageManager $manager;

    public function __construct()
    {
        $this->manager = new ImageManager(Driver::class); // alternatif: ImageManager::usingDriver(Driver::class)
    }

    /**
     * @param  string  $sourcePath  path file asli
     * @param  string  $outputFolder  folder tujuan
     * @param  string  $format  jpg | webp | png
     * @param  int  $quality  1-100 (diabaikan untuk png)
     * @param  ?string  $originalName  nama asli file (untuk file upload yang namanya acak)
     * @return array{status:string, message:string, source:string, output:?string, original_size:int, new_size:int, saved_percent:float}
     */
    public function compress(string $sourcePath, string $outputFolder, string $format = 'webp', int $quality = 80, ?string $originalName = null): array
    {
        $format = strtolower($format);
        $quality = max(1, min(100, $quality));

        $result = [
            'status' => 'failed',
            'message' => '',
            'source' => $sourcePath,
            'output' => null,
            'original_size' => 0,
            'new_size' => 0,
            'saved_percent' => 0.0,
        ];

        try {
            $this->validate($sourcePath, $outputFolder, $format);

            $result['original_size'] = filesize($sourcePath);
            $outputPath = $this->uniqueOutputPath($originalName ?? $sourcePath, $outputFolder, $format);

            $this->compressFile($sourcePath, $outputPath, $format, $quality);

            $newSize = filesize($outputPath);
            $result['output'] = $outputPath;
            $result['new_size'] = $newSize;
            $result['saved_percent'] = round((1 - $newSize / $result['original_size']) * 100, 1);
            $result['status'] = 'success';
            $result['message'] = 'Berhasil dikompres.';
        } catch (Throwable $e) {
            $result['message'] = $e->getMessage();
        }

        return $result;
    }

    /** Satu-satunya tempat yang memanggil Intervention Image. */
    private function compressFile(string $source, string $output, string $format, int $quality): void
    {
        $image = $this->manager->decodePath($source); // alternatif: decode()

        // Tidak ada scale()/resize(), jadi dimensi pixel tetap sama.
        $encoded = match ($format) {
            'jpg' => $image->encodeUsingFormat(Format::JPEG, quality: $quality),
            'webp' => $image->encodeUsingFormat(Format::WEBP, quality: $quality),
            'png' => $image->encodeUsingFormat(Format::PNG), // PNG lossless, tanpa quality
        };

        $encoded->save($output);
    }

    private function validate(string $source, string $outputFolder, string $format): void
    {
        if (! is_file($source)) {
            throw new \RuntimeException('File tidak ditemukan.');
        }

        if (! in_array($format, self::ALLOWED_OUTPUT, true)) {
            throw new \RuntimeException("Format output '{$format}' tidak didukung.");
        }

        $size = filesize($source);
        if ($size > self::MAX_FILE_BYTES) {
            $mb = round($size / 1024 / 1024, 1);
            $max = self::MAX_FILE_BYTES / 1024 / 1024;
            throw new \RuntimeException("Ukuran {$mb} MB melebihi batas {$max} MB.");
        }

        // Cek tipe & resolusi tanpa membuka seluruh gambar (hemat memori).
        // Pakai MIME, bukan ekstensi, karena file upload tersimpan sebagai *.tmp.
        $info = @getimagesize($source);
        if ($info === false) {
            throw new \RuntimeException('File bukan gambar yang valid atau rusak.');
        }

        $mime = $info['mime'] ?? '';
        if (! in_array($mime, self::ALLOWED_INPUT_MIMES, true)) {
            throw new \RuntimeException('Format gambar tidak didukung. Gunakan JPG, PNG, atau WebP.');
        }

        $pixels = $info[0] * $info[1];
        if ($pixels > self::MAX_PIXELS) {
            $mp = round($pixels / 1_000_000, 1);
            $max = self::MAX_PIXELS / 1_000_000;
            throw new \RuntimeException("Resolusi {$mp} MP melebihi batas {$max} MP.");
        }

        if (! is_dir($outputFolder) && ! @mkdir($outputFolder, 0775, true)) {
            throw new \RuntimeException('Folder tujuan tidak bisa dibuat.');
        }
        if (! is_writable($outputFolder)) {
            throw new \RuntimeException('Folder tujuan tidak bisa ditulis.');
        }
    }

    /** Hindari menimpa file: nama.webp, nama_compressed.webp, nama_compressed_2.webp, ... */
    private function uniqueOutputPath(string $source, string $folder, string $format): string
    {
        $name = pathinfo($source, PATHINFO_FILENAME);
        $dir = rtrim($folder, '/\\').DIRECTORY_SEPARATOR;

        $candidate = $dir.$name.'_compressed.'.$format;
        $i = 2;
        while (file_exists($candidate)) {
            $candidate = $dir.$name."_compressed_{$i}.".$format;
            $i++;
        }

        return $candidate;
    }
}
