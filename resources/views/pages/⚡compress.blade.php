<?php

use App\Services\ImageCompressor;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Livewire\Component;
use Livewire\WithFileUploads;
use Native\Desktop\Dialog;
use Native\Desktop\Facades\Window;

new class extends Component
{
    use WithFileUploads;

    private const MAX_FILES = 50;

    public int $max_files = self::MAX_FILES;

    public array $selected_files = [];

    public string $format = 'webp';

    public $quality = 80;

    public string $output_folder = '';

    public ?string $result_token = null;

    public function mount(): void
    {
        $this->output_folder = storage_path('/Users/username/Downloads');
    }

    protected function rules(): array
    {
        return [
            'selected_files' => ['required', 'array', 'min:1', 'max:' . self::MAX_FILES],
            'format' => ['required', 'in:jpg,webp,png'],
            'quality' => ['nullable', 'integer', 'min:10', 'max:100'],
            'output_folder' => ['required', 'string'],
        ];
    }

    public function pickFiles(): void
    {
        try {
            $picked = Dialog::new()
                ->title('Choose images')
                ->button('Choose')
                ->defaultPath($this->output_folder)
                ->files()
                ->multiple()
                ->filter('Gambar', ['jpg', 'jpeg', 'png', 'webp'])
                ->open();
        } catch (\Throwable $e) {
            $this->addError('dialog', 'Gagal membuka dialog file: ' . $e->getMessage());

            return;
        }

        $paths = array_values(array_filter((array) $picked, 'is_string'));

        if ($paths === []) {
            return;
        }

        $merged = array_values(array_merge($this->selected_files, $paths));

        if (count($merged) > self::MAX_FILES) {
            $this->addError('selected_files', 'Maksimal ' . self::MAX_FILES . ' file yang bisa dipilih.');

            return;
        }

        $this->selected_files = $merged;
        $this->result_token = null;
        $this->resetErrorBag('dialog');
        $this->resetErrorBag('selected_files');
    }

    public function pickOutputFolder(): void
    {
        try {
            $folder = Dialog::new()
                ->title('Pilih folder tujuan')
                ->button('Pilih Folder')
                ->defaultPath($this->output_folder)
                ->folders()
                ->open();
        } catch (\Throwable $e) {
            $this->addError('dialog', 'Gagal membuka dialog folder: ' . $e->getMessage());

            return;
        }

        if (is_string($folder) && $folder !== '') {
            $this->output_folder = $folder;
            $this->resetErrorBag('dialog');
        }
    }

    public function removeFile(int $index): void
    {
        unset($this->selected_files[$index]);

        $this->selected_files = array_values($this->selected_files);
        $this->result_token = null;
    }

    public function clearFiles(): void
    {
        $this->selected_files = [];
        $this->result_token = null;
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

        foreach ($this->selected_files as $file) {
            $sourcePath = is_string($file) ? $file : (string) $file->getRealPath();
            $originalName = is_string($file) ? basename($file) : $file->getClientOriginalName();

            $results[] = $compressor->compress(
                sourcePath: $sourcePath,
                output_folder: $this->output_folder,
                format: $this->format,
                quality: (int) $this->quality,
                originalName: $originalName,
            );
        }

        $totalOriginalSize = array_sum(array_column($results, 'original_size'));
        $totalNewSize = array_sum(array_column($results, 'new_size'));
        $successCount = count(array_filter($results, fn (array $r): bool => $r['status'] === 'success'));
        $failedCount = count($results) - $successCount;

        $token = Str::uuid()->toString();

        Cache::put("compress-result:{$token}", [
            'results' => $results,
            'totalOriginalSize' => $totalOriginalSize,
            'totalNewSize' => $totalNewSize,
            'successCount' => $successCount,
            'failedCount' => $failedCount,
        ], now()->addMinutes(30));

        try {
            $this->openNativeResultWindow($token);
            $this->result_token = $token;
            $this->resetErrorBag('window');
        } catch (\Throwable $e) {
            $this->addError('window', 'Gagal membuka window hasil: '.$e->getMessage());
        }
    }

    public function openResultWindow(): void
    {
        if ($this->result_token === null) {
            return;
        }

        try {
            $this->openNativeResultWindow($this->result_token);
            $this->resetErrorBag('window');
        } catch (\Throwable $e) {
            $this->addError('window', 'Gagal membuka window hasil: '.$e->getMessage());
        }
    }

    private function openNativeResultWindow(string $token): void
    {
        Window::open('compress-result-'.$token)
            ->route('compress.result', ['token' => $token])
            ->title('Compression Result')
            ->width(960)
            ->height(640)
            ->minWidth(760)
            ->minHeight(520)
            ->titleBarHidden()
            ->hideMenu()
            ->minimizable(true)
            ->maximizable(true)
            ->closable(true)
            ->resizable(true);
    }
};
?>

<div class="flex flex-col text-white gap-6 p-6">
    {{-- Header --}}
    <div class="space-y-1">
        <h1 class="text-2xl font-extrabold">Compress Image</h1>
        <div class="flex items-start justify-between gap-4">
            <p class="text-sm text-white/60">
                Select up to {{ $max_files }} images. Compressed files will be saved in the selected folder.
            </p>
            <span class="shrink-0 rounded-full bg-secondary px-3 py-1 text-xs text-white/70">
                Max {{ $max_files }} files
            </span>
        </div>
    </div>

    {{-- Page Content --}}
    <div class="flex flex-col gap-6 overflow-y-auto h-[calc(100dvh-152px)]">
        {{-- Process Section --}}
        <div class="grid grid-cols-1 gap-4">
            <div class="rounded-xl bg-secondary p-4">
                {{-- Filepicker (Input) --}}
                <div class="flex items-center justify-between gap-3">
                    @if($selected_files)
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
                        wire:model="selected_files"
                        multiple
                        accept=".jpg,.jpeg,.png,.webp"
                        class="hidden">
                    <i class="icon-[ic--round-add-photo-alternate] text-2xl"></i>
                    <p class="mt-2 font-bold" x-text="dragging ? 'Drop to add an image' : 'Click to select an image or drag an image here'"></p>
                    <p class="mt-1 text-xs opacity-70">
                        JPG, PNG, WebP · max 50 MB per file · max {{ $max_files }} file
                    </p>
                    <div wire:loading wire:target="pickFiles, selected_files" class="mt-2 text-xs">
                        Adding files...
                    </div>
                </div>
                @error('selected_files')
                    <p class="mt-2 text-sm text-red-300">{{ $message }}</p>
                @enderror

                {{-- Filepicker (Selected Files) --}}
                @if($selected_files)
                    <ul class="mt-4 space-y-2">
                        @foreach ($selected_files as $index => $file)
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
                        class="w-full rounded-lg bg-primary px-3 py-2 text-sm text-white outline-none focus:ring-2 focus:ring-brand">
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
                            wire:model="output_folder"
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
                    @error('output_folder')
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
            @disabled(!$selected_files)>
            <span wire:loading.remove wire:target="compress">Compress</span>
            <span wire:loading wire:target="compress">Processing...</span>
        </button>

        @if ($result_token)
            <div class="flex flex-wrap items-center justify-between gap-3 rounded-lg bg-emerald-500/10 px-4 py-3 text-sm text-emerald-300">
                <span>Compression complete. The result opened in a new window.</span>
                <button
                    type="button"
                    wire:click="openResultWindow"
                    wire:loading.attr="disabled"
                    wire:target="openResultWindow"
                    class="cursor-pointer rounded-lg bg-white/10 px-3 py-1.5 text-xs transition hover:bg-white/15 disabled:opacity-50">
                    Buka lagi
                </button>
            </div>
        @endif
        @error('window')
            <p class="text-sm text-red-300">{{ $message }}</p>
        @enderror
    </div>
</div>
