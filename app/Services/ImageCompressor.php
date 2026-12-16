<?php

namespace App\Services;

use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\Format;
use Intervention\Image\ImageManager;
use RuntimeException;
use Throwable;

class ImageCompressor
{
    public const MAX_FILE_BYTES = 50 * 1024 * 1024;

    public const MAX_PIXELS = 50_000_000;

    public const ALLOWED_INPUT_MIMES = ['image/jpeg', 'image/png', 'image/webp'];

    public const ALLOWED_OUTPUT = ['jpg', 'webp', 'png'];

    private ?ImageManager $manager = null;

    /**
     * The $output_folder argument name matches the existing caller (named argument).
     *
     * @return array{status:string, message:string, source:string, output:?string, original_size:int, new_size:int, saved_percent:float}
     */
    public function compress(
        string $source_path,
        string $output_folder,
        string $format = 'webp',
        int $quality = 80,
        ?string $original_name = null,
    ): array {
        $format = strtolower($format);
        $quality = max(1, min(100, $quality));

        $result = [
            'status' => 'failed',
            'message' => '',
            'source' => $source_path,
            'output' => null,
            'original_size' => 0,
            'new_size' => 0,
            'saved_percent' => 0.0,
        ];

        try {
            $result['original_size'] = $this->validate($source_path, $output_folder, $format);

            $output_path = $this->uniqueOutputPath($original_name ?? $source_path, $output_folder, $format);
            $this->encodeAndSave($source_path, $output_path, $format, $quality);

            $result['output'] = $output_path;
            $result['new_size'] = (int) filesize($output_path);
            $result['saved_percent'] = round((1 - $result['new_size'] / $result['original_size']) * 100, 1);
            $result['status'] = 'success';
            $result['message'] = 'Compressed successfully.';
        } catch (Throwable $e) {
            $result['message'] = $e->getMessage();
        }

        return $result;
    }

    // Encode the image and save it to the output path
    private function encodeAndSave(string $source, string $output, string $format, int $quality): void
    {
        $image = $this->manager()->decodePath($source);

        $encoded = match ($format) {
            'jpg' => $image->encodeUsingFormat(Format::JPEG, quality: $quality),
            'webp' => $image->encodeUsingFormat(Format::WEBP, quality: $quality),
            'png' => $image->encodeUsingFormat(Format::PNG),
        };

        $encoded->save($output);
    }

    // Create instance of ImageManager
    private function manager(): ImageManager
    {
        return $this->manager ??= new ImageManager(Driver::class);
    }

    // Validate the input file
    private function validate(string $source, string $outputFolder, string $format): int
    {
        if (! is_file($source)) {
            throw new RuntimeException('File not found.');
        }

        if (! in_array($format, self::ALLOWED_OUTPUT, true)) {
            throw new RuntimeException("Output format '{$format}' is not supported.");
        }

        $size = (int) filesize($source);
        if ($size > self::MAX_FILE_BYTES) {
            $mb = round($size / 1024 / 1024, 1);
            $max = self::MAX_FILE_BYTES / 1024 / 1024;

            throw new RuntimeException("File size {$mb} MB exceeds the {$max} MB limit.");
        }

        // Check type and resolution without loading the full image into memory.
        // Use MIME, not extension, because uploads are stored as *.tmp files.
        $info = @getimagesize($source);
        if ($info === false) {
            throw new RuntimeException('File is not a valid or readable image.');
        }

        $mime = $info['mime'] ?? '';
        if (! in_array($mime, self::ALLOWED_INPUT_MIMES, true)) {
            throw new RuntimeException('Image format is not supported. Use JPG, PNG, or WebP.');
        }

        $pixels = $info[0] * $info[1];
        if ($pixels > self::MAX_PIXELS) {
            $mp = round($pixels / 1_000_000, 1);
            $max = self::MAX_PIXELS / 1_000_000;

            throw new RuntimeException("Resolution {$mp} MP exceeds the {$max} MP limit.");
        }

        if (! is_dir($outputFolder) && ! @mkdir($outputFolder, 0775, true)) {
            throw new RuntimeException('Output folder could not be created.');
        }
        if (! is_writable($outputFolder)) {
            throw new RuntimeException('Output folder is not writable.');
        }

        return $size;
    }

    // Anticipate & avoid if there is file has the same name in the output folder. example: name_compressed.webp, name_compressed_2.webp, name_compressed_3.webp, ...
    private function uniqueOutputPath(string $source, string $folder, string $format): string
    {
        $name = pathinfo(basename(str_replace('\\', '/', $source)), PATHINFO_FILENAME);

        if ($name === '') {
            $name = 'image';
        }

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
