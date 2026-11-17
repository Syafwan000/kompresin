<?php

namespace App\Http\Controllers;

use App\Services\ImageCompressor;
use Illuminate\Http\Request;

/**
 * Simpan di: app/Http/Controllers/CompressController.php
 */
class CompressController extends Controller
{
    public const MAX_FILES = 100;

    public function index()
    {
        return view('compress', [
            'results'      => [],
            'maxFiles'     => self::MAX_FILES,
            'outputFolder' => storage_path('app/compressed'),
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'files'         => ['required', 'array', 'min:1', 'max:' . self::MAX_FILES],
            'files.*'       => ['file', 'mimes:jpg,jpeg,png,webp'],
            'format'        => ['required', 'in:jpg,webp,png'],
            'quality'       => ['nullable', 'integer', 'min:1', 'max:100'], // kosong saat PNG (slider dinonaktifkan)
            'output_folder' => ['required', 'string'],
        ], [
            'files.required' => 'Pilih minimal satu gambar.',
            'files.max'      => 'Maksimal ' . self::MAX_FILES . ' file per proses.',
            'files.*.mimes'  => 'Hanya JPG, PNG, dan WebP yang didukung.',
        ]);

        // Naikkan batas waktu untuk batch yang banyak (nilai sementara, boleh diubah)
        set_time_limit(300);

        $compressor = new ImageCompressor();
        $results = [];

        foreach ($request->file('files') as $file) {
            $hasil = $compressor->compress(
                sourcePath:   $file->getRealPath(),
                outputFolder: $request->input('output_folder'),
                format:       $request->input('format'),
                quality:      (int) $request->input('quality', 80),
                originalName: $file->getClientOriginalName(),
            );
            $hasil['name'] = $file->getClientOriginalName();
            $results[] = $hasil;
        }

        return view('compress', [
            'results'      => $results,
            'maxFiles'     => self::MAX_FILES,
            'outputFolder' => $request->input('output_folder'),
        ]);
    }
}
