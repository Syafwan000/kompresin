<?php

use App\Services\ImageCompressor;
use Livewire\Component;
use Livewire\WithFileUploads;
use Native\Desktop\Dialog;

new class extends Component
{
    use WithFileUploads;

    private const MAX_FILES = 50;

    public int $maxFiles = self::MAX_FILES;

    public array $selectedFiles = [];

    public string $format = 'webp';

    public $quality = 80;

    public string $outputFolder = '';

    public array $results = [];

    public int $totalOriginalSize = 0;

    public int $totalNewSize = 0;

    public int $successCount = 0;

    public int $failedCount = 0;

    public function mount(): void
    {
        $this->outputFolder = storage_path('app/compressed');
    }

    protected function rules(): array
    {
        return [
            'selectedFiles' => ['required', 'array', 'min:1', 'max:'.self::MAX_FILES],
            'format' => ['required', 'in:jpg,webp,png'],
            'quality' => ['nullable', 'integer', 'min:1', 'max:100'],
            'outputFolder' => ['required', 'string'],
        ];
    }

    public function pickFiles(): void
    {
        try {
            $picked = Dialog::new()
                ->title('Pilih gambar')
                ->button('Pilih')
                ->defaultPath($this->outputFolder)
                ->files()
                ->multiple()
                ->filter('Gambar', ['jpg', 'jpeg', 'png', 'webp'])
                ->open();
        } catch (\Throwable $e) {
            $this->addError('dialog', 'Gagal membuka dialog file: '.$e->getMessage());

            return;
        }

        $paths = array_values(array_filter((array) $picked, 'is_string'));

        if ($paths === []) {
            return;
        }

        $merged = array_values(array_merge($this->selectedFiles, $paths));

        if (count($merged) > self::MAX_FILES) {
            $this->addError('selectedFiles', 'Maksimal '.self::MAX_FILES.' file yang bisa dipilih.');

            return;
        }

        $this->selectedFiles = $merged;
        $this->results = [];
        $this->resetSummary();
        $this->resetErrorBag('dialog');
        $this->resetErrorBag('selectedFiles');
    }

    public function pickOutputFolder(): void
    {
        try {
            $folder = Dialog::new()
                ->title('Pilih folder tujuan')
                ->button('Pilih Folder')
                ->defaultPath($this->outputFolder)
                ->folders()
                ->open();
        } catch (\Throwable $e) {
            $this->addError('dialog', 'Gagal membuka dialog folder: '.$e->getMessage());

            return;
        }

        if (is_string($folder) && $folder !== '') {
            $this->outputFolder = $folder;
            $this->resetErrorBag('dialog');
        }
    }

    public function removeFile(int $index): void
    {
        unset($this->selectedFiles[$index]);

        $this->selectedFiles = array_values($this->selectedFiles);
        $this->results = [];
        $this->resetSummary();
    }

    public function clearFiles(): void
    {
        $this->selectedFiles = [];
        $this->results = [];
        $this->resetSummary();
        $this->resetErrorBag();
    }

    public function compress(): void
    {
        $this->validate();

        if (function_exists('set_time_limit')) {
            set_time_limit(300);
        }

        $compressor = app(ImageCompressor::class);
        $results = [];

        foreach ($this->selectedFiles as $file) {
            $sourcePath = is_string($file) ? $file : (string) $file->getRealPath();
            $originalName = is_string($file) ? basename($file) : $file->getClientOriginalName();

            $results[] = $compressor->compress(
                sourcePath: $sourcePath,
                outputFolder: $this->outputFolder,
                format: $this->format,
                quality: (int) $this->quality,
                originalName: $originalName,
            );
        }

        $this->results = $results;
        $this->totalOriginalSize = array_sum(array_column($results, 'original_size'));
        $this->totalNewSize = array_sum(array_column($results, 'new_size'));
        $this->successCount = count(array_filter($results, fn (array $r): bool => $r['status'] === 'success'));
        $this->failedCount = count($results) - $this->successCount;
    }

    public function formatBytes(int $bytes): string
    {
        if ($bytes < 1024) {
            return $bytes.' B';
        }

        $units = ['KB', 'MB', 'GB'];
        $value = $bytes / 1024;
        $unit = 0;

        while ($value >= 1024 && $unit < count($units) - 1) {
            $value /= 1024;
            $unit++;
        }

        return round($value, 1).' '.$units[$unit];
    }

    private function resetSummary(): void
    {
        $this->totalOriginalSize = 0;
        $this->totalNewSize = 0;
        $this->successCount = 0;
        $this->failedCount = 0;
    }
};
?>

<div class="flex flex-col text-white gap-6 p-6">
    {{-- Header --}}
    <div class="space-y-1">
        <h1 class="text-2xl font-extrabold">Compress Image</h1>
        <div class="flex items-start justify-between gap-4">
            <p class="text-sm text-white/60">
                Select up to {{ $maxFiles }} images. Compressed files will be saved in the selected folder.
            </p>
            <span class="shrink-0 rounded-full bg-secondary px-3 py-1 text-xs text-white/70">
                Max {{ $maxFiles }} files
            </span>
        </div>
    </div>

    {{-- Process Section --}}
    <div class="grid grid-cols-1 gap-4">
        <div class="rounded-xl bg-secondary p-4">
            {{-- Filepicker (Input) --}}
            <div class="flex items-center justify-between gap-3">
                @if($selectedFiles)
                    <button
                        type="button"
                        wire:click="clearFiles"
                        class="text-xs text-red-300 cursor-pointer mb-4">
                        Hapus semua
                    </button>
                @endif
            </div>
            <div
                x-data="{ dragging: false }"
                x-on:dragenter.prevent="dragging = true"
                x-on:dragover.prevent="dragging = true"
                x-on:dragleave.self.prevent="dragging = false"
                x-on:drop.prevent="
                    dragging = false;
                    $refs.fileInput.files = $event.dataTransfer.files;
                    $refs.fileInput.dispatchEvent(new Event('change', { bubbles: true }));"
                wire:click="pickFiles"
                role="button"
                tabindex="0"
                class="cursor-pointer rounded-lg border border-dashed px-4 py-6 text-center text-sm transition outline-none focus-visible:ring-2 focus-visible:ring-brand"
                x-bind:class="dragging ? 'border-brand bg-brand/10 text-brand' : 'border-white/20 bg-brand text-primary hover:brightness-110'">
                <input
                    x-ref="fileInput"
                    x-on:click.stop
                    type="file"
                    wire:model="selectedFiles"
                    multiple
                    accept=".jpg,.jpeg,.png,.webp"
                    class="hidden">
                <i class="icon-[ic--round-add-photo-alternate] text-2xl"></i>
                <p class="mt-2 font-bold" x-text="dragging ? 'Drop to add an image' : 'Click to select an image or drag an image here'"></p>
                <p class="mt-1 text-xs opacity-70">
                    JPG, PNG, WebP · max 50 MB per file · max {{ $maxFiles }} file
                </p>
                <div wire:loading wire:target="pickFiles, selectedFiles" class="mt-2 text-xs">
                    Adding files...
                </div>
            </div>
            @error('selectedFiles')
                <p class="mt-2 text-sm text-red-300">{{ $message }}</p>
            @enderror

            {{-- Filepicker (Selected Files) --}}
            @if($selectedFiles)
                <ul class="mt-4 space-y-2">
                    @foreach ($selectedFiles as $index => $file)
                        @php($label = is_string($file) ? basename($file) : $file->getClientOriginalName())
                        <li
                            wire:key="selected-file-{{ $index }}"
                            class="flex items-center gap-3 rounded-lg bg-primary/60 px-3 py-2">
                            <i class="icon-[ic--round-image] shrink-0 text-brand"></i>
                            <span class="min-w-0 flex-1 truncate text-sm" title="{{ $label }}">
                                {{ $label }}
                            </span>
                            <button
                                type="button"
                                wire:click="removeFile({{ $index }})"
                                class="shrink-0 text-white/50 transition hover:text-red-300">
                                <i class="icon-[ic--round-close]"></i>
                            </button>
                        </li>
                    @endforeach
                </ul>
            @else
                <p class="mt-4 rounded-lg border border-dashed border-white/15 px-3 py-6 text-center text-sm text-white/50">
                    No files selected yet.
                </p>
            @endif

            {{-- Format Output --}}
            <div class="flex flex-col gap-1 mt-4">
                <label for="format-compress" class="block text-sm text-white/70">Format Output</label>
                <select
                    id="format-compress"
                    wire:model.live="format"
                    class="mt-1 w-full rounded-lg bg-primary px-3 py-2 text-sm text-white outline-none focus:ring-2 focus:ring-brand">
                    <option value="webp">WebP</option>
                    <option value="jpg">JPG</option>
                    <option value="png">PNG</option>
                </select>
                @error('format')
                    <span class="block text-sm text-red-300">{{ $message }}</span>
                @enderror
            </div>

            {{-- Output Folder --}}
            <div class="flex flex-col gap-1 mt-4">
                <label class="block text-sm text-white/70">Output Folder</label>
                <div class="flex gap-2">
                    <input
                        type="text"
                        wire:model="outputFolder"
                        class="min-w-0 flex-1 rounded-lg bg-primary px-3 py-2 text-sm text-white outline-none focus:ring-2 focus:ring-brand">
                    <button
                        type="button"
                        wire:click="pickOutputFolder"
                        wire:loading.attr="disabled"
                        wire:target="pickOutputFolder"
                        class="shrink-0 rounded-lg bg-white/10 px-3 text-sm transition-all duration-150 ease-in-out outline-none cursor-pointer hover:bg-white/15 disabled:opacity-50">
                        Choose
                    </button>
                </div>
                @error('outputFolder')
                    <span class="block text-sm text-red-300">{{ $message }}</span>
                @enderror
            </div>
        </div>
    </div>

    {{-- Action --}}
    <button
        type="button"
        wire:click="compress"
        wire:loading.attr="disabled"
        wire:target="compress"
        class="w-full rounded-lg bg-brand px-4 py-3 font-extrabold text-primary transition hover:brightness-110 disabled:cursor-not-allowed disabled:opacity-50"
        @disabled(!$selectedFiles)>
        <span wire:loading.remove wire:target="compress">Compress</span>
        <span wire:loading wire:target="compress">Processing...</span>
    </button>

    @if ($results)
        <section class="mt-6 rounded-xl bg-secondary p-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 class="font-bold">Hasil</h2>
                <div class="flex gap-2 text-xs">
                    <span class="rounded-full bg-emerald-500/15 px-3 py-1 text-emerald-300">
                        {{ $successCount }} berhasil
                    </span>
                    @if ($failedCount)
                        <span class="rounded-full bg-red-500/15 px-3 py-1 text-red-300">
                            {{ $failedCount }} gagal
                        </span>
                    @endif
                    <span class="rounded-full bg-white/10 px-3 py-1 text-white/70">
                        {{ $this->formatBytes($totalOriginalSize) }} → {{ $this->formatBytes($totalNewSize) }}
                    </span>
                </div>
            </div>

            <div class="mt-4 overflow-x-auto">
                <table class="w-full min-w-[640px] text-left text-sm">
                    <thead class="text-white/50">
                        <tr class="border-b border-white/10">
                            <th class="py-2 pr-3 font-medium">File</th>
                            <th class="py-2 pr-3 font-medium">Status</th>
                            <th class="py-2 pr-3 text-right font-medium">Awal</th>
                            <th class="py-2 pr-3 text-right font-medium">Baru</th>
                            <th class="py-2 pr-3 text-right font-medium">Hemat</th>
                            <th class="py-2 font-medium">Output</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($results as $index => $result)
                            <tr
                                wire:key="result-{{ $index }}"
                                class="border-b border-white/5 last:border-0"
                            >
                                <td class="max-w-[180px] truncate py-3 pr-3" title="{{ $result['source'] }}">
                                    {{ basename($result['source']) }}
                                </td>
                                <td class="py-3 pr-3">
                                    <span @class([
                                        'rounded-full px-2 py-1 text-xs font-semibold',
                                        'bg-emerald-500/15 text-emerald-300' => $result['status'] === 'success',
                                        'bg-red-500/15 text-red-300' => $result['status'] !== 'success',
                                    ])>
                                        {{ $result['status'] === 'success' ? 'Berhasil' : 'Gagal' }}
                                    </span>
                                </td>
                                <td class="py-3 pr-3 text-right tabular-nums">
                                    {{ $this->formatBytes($result['original_size']) }}
                                </td>
                                <td class="py-3 pr-3 text-right tabular-nums">
                                    {{ $result['new_size'] ? $this->formatBytes($result['new_size']) : '-' }}
                                </td>
                                <td class="py-3 pr-3 text-right tabular-nums">
                                    {{ $result['saved_percent'] ? $result['saved_percent'].'%' : '-' }}
                                </td>
                                <td class="max-w-[200px] break-all py-3 text-white/60">
                                    @if ($result['output'])
                                        {{ basename($result['output']) }}
                                    @else
                                        <span class="text-red-300 text-xs">{{ $result['message'] }}</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif
</div>
