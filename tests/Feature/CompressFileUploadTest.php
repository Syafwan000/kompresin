<?php

use App\Services\ImageCompressor;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Validator;
use Livewire\Livewire;

beforeEach(function () {
    Http::fake(fn () => Http::response(['value' => 80]));

    config(['filesystems.disks.tmp-for-tests' => [
        'driver' => 'local',
        'root' => storage_path('framework/testing/disks/tmp-for-tests'),
    ]]);
    Storage::fake('tmp-for-tests');
});

it('allows Livewire uploads up to 50 MiB and rejects larger files', function () {
    $url = URL::temporarySignedRoute('livewire.upload-file', now()->addMinutes(5), absolute: false);

    $this->post($url, [
        'files' => [UploadedFile::fake()->create('fifty-mb.jpg', 51200, 'image/jpeg')],
    ])->assertOk()->assertJsonStructure(['paths' => [0]]);

    $this->withHeaders(['Accept' => 'application/json'])->post($url, [
        'files' => [UploadedFile::fake()->create('too-big.jpg', 51201, 'image/jpeg')],
    ])->assertStatus(422)->assertJsonValidationErrors(['files.0']);
});

it('defaults output folder to kompresin-result inside the current user Downloads folder', function () {
    $folder = Livewire::test('pages::compress')->instance()->output_folder;

    expect(basename($folder))->toBe('kompresin-result')
        ->and(basename(dirname($folder)))->toBe('Downloads')
        ->and(str_starts_with($folder, storage_path()))->toBeFalse();
});

it('accepts native dialog file paths and runs compression', function () {
    $path = tempnam(sys_get_temp_dir(), 'kompresin-img-');

    try {
        file_put_contents($path, 'fake-image-content');

        $this->mock(ImageCompressor::class)
            ->shouldReceive('compress')
            ->once()
            ->andReturn([
                'status' => 'success',
                'original_size' => 17,
                'new_size' => 10,
            ]);

        Livewire::test('pages::compress')
            ->set('selected_files', [$path])
            ->set('output_folder', sys_get_temp_dir())
            ->set('format', 'png')
            ->call('compress')
            ->assertHasNoErrors(['selected_files', 'selected_files.*'])
            ->assertSet('result_token', 'latest');

        expect(Cache::get('compress-result-latest')['format'])->toBe('png');
    } finally {
        @unlink($path);
    }
});

it('shows Lossless for PNG results and quality percentage for WebP results', function () {
    $basePayload = [
        'results' => [
            [
                'status' => 'success',
                'message' => 'Compressed successfully.',
                'source' => 'input.png',
                'output' => 'output.png',
                'original_size' => 100,
                'new_size' => 80,
                'saved_percent' => 20.0,
            ],
        ],
        'total_original_size' => 100,
        'total_new_size' => 80,
        'success_count' => 1,
        'failed_count' => 0,
        'output_folder' => sys_get_temp_dir(),
        'quality' => 80,
    ];

    Cache::put('compress-result-png-batch', $basePayload + ['format' => 'png'], now()->addMinutes(10));
    Cache::put('compress-result-webp-batch', $basePayload + ['format' => 'webp'], now()->addMinutes(10));

    Livewire::test('pages::compress-result', ['token' => 'png-batch'])
        ->assertSet('format', 'png')
        ->assertSee('Lossless')
        ->assertDontSee('Quality');

    Livewire::test('pages::compress-result', ['token' => 'webp-batch'])
        ->assertSet('format', 'webp')
        ->assertSee('80%')
        ->assertDontSee('Lossless');
});

it('explains on the settings page that PNG ignores quality', function () {
    Livewire::test('pages::settings')
        ->assertSee('Applies to JPG and WebP output. PNG uses lossless compression, so this setting is ignored.');
});

it('rejects native dialog files larger than 50 MiB', function () {
    $path = tempnam(sys_get_temp_dir(), 'kompresin-big-');
    $fp = fopen($path, 'wb');

    try {
        fseek($fp, ImageCompressor::MAX_FILE_BYTES);
        fwrite($fp, 'x');
        fclose($fp);

        Livewire::test('pages::compress')
            ->set('selected_files', [$path])
            ->call('compress')
            ->assertHasErrors(['selected_files.0' => 'Each file must not exceed 50 MB.']);
    } finally {
        @unlink($path);
    }
});

it('validates UploadedFile sizes and rejects invalid selected_files entries', function () {
    $component = Livewire::test('pages::compress')->instance();
    $method = new ReflectionMethod($component, 'rules');
    $rules = $method->invoke($component);

    $baseData = ['format' => 'webp', 'output_folder' => sys_get_temp_dir()];

    $valid = Validator::make(
        $baseData + ['selected_files' => [UploadedFile::fake()->create('ok.png', 51200, 'image/png')]],
        $rules,
    );
    expect($valid->errors()->has('selected_files.0'))->toBeFalse();

    $tooBig = Validator::make(
        $baseData + ['selected_files' => [UploadedFile::fake()->create('big.png', 51201, 'image/png')]],
        $rules,
    );
    expect($tooBig->errors()->get('selected_files.0'))->toBe(['Each file must not exceed 50 MB.']);

    $invalid = Validator::make(
        $baseData + ['selected_files' => [12345]],
        $rules,
    );
    expect($invalid->errors()->get('selected_files.0'))->toBe(['The selected file is invalid.']);
});
