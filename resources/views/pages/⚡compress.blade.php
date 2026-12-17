<?php

use App\Services\ImageCompressor;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Livewire\Component;
use Livewire\WithFileUploads;
use Native\Desktop\Dialog;
use Native\Desktop\Facades\Settings;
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
        $this->quality = Settings::get('quality', 80);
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
                ->title(__('Choose images'))
                ->button(__('Choose'))
                ->defaultPath($this->output_folder)
                ->files()
                ->multiple()
                ->filter(__('Images'), ['jpg', 'jpeg', 'png', 'webp'])
                ->open();
        } catch (\Throwable $e) {
            $this->addError('dialog', __('Failed to open file dialog: :message', ['message' => $e->getMessage()]));

            return;
        }

        $paths = array_values(array_filter((array) $picked, 'is_string'));

        if ($paths === []) {
            return;
        }

        $merged = array_values(array_merge($this->selected_files, $paths));

        if (count($merged) > self::MAX_FILES) {
            $this->addError('selected_files', __('Max :count files', ['count' => self::MAX_FILES]));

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
                source_path: $sourcePath,
                output_folder: $this->output_folder,
                format: $this->format,
                quality: (int) $this->quality,
                original_name: $originalName,
            );
        }

        $totalOriginalSize = array_sum(array_column($results, 'original_size'));
        $totalNewSize = array_sum(array_column($results, 'new_size'));
        $successCount = count(array_filter($results, fn (array $r): bool => $r['status'] === 'success'));
        $failedCount = count($results) - $successCount;

        $token = 'latest';

        Cache::put("compress-result:{$token}", [
            'results' => $results,
            'totalOriginalSize' => $totalOriginalSize,
            'totalNewSize' => $totalNewSize,
            'successCount' => $successCount,
            'failedCount' => $failedCount,
        ], now()->addMinutes(30));

        $this->result_token = $token;
        $this->openResultWindow();

        if ($this->getErrorBag()->has('window')) {
            $this->result_token = null;
        }
    }

    public function openResultWindow(): void
    {
        if ($this->result_token === null) {
            return;
        }

        try {
            try {
                Window::close('compress-result');
            } catch (\Throwable) {
                // The result window may not be open yet.
            }

            Window::open('compress-result')
                ->route('compress.result', ['token' => $this->result_token])
                ->title('Compression Result')
                ->width(880)
                ->height(600)
                ->minWidth(880)
                ->minHeight(600)
                ->titleBarHidden()
                ->hideMenu()
                ->minimizable(true)
                ->maximizable(false)
                ->closable(true)
                ->resizable(false);
            $this->resetErrorBag('window');
        } catch (\Throwable $e) {
            $this->addError('window', 'Gagal membuka window hasil: '. $e->getMessage());
        }
    }
};
?>

<div class="page-content">
    {{-- Header --}}
    <livewire:page-header :title="__('Compress Image')">
        {{ __('Select up to :count images. Compressed files will be saved in the selected folder.', ['count' => $max_files]) }}
        <livewire:slot name="note">
            {{ __('Max :count files', ['count' => $max_files]) }}
        </livewire:slot>
    </livewire:page-header>

    {{-- Content --}}
    <div class="flex flex-col gap-6 overflow-y-auto h-[calc(100dvh-175px)]">
        {{-- Process Section --}}
        <div class="grid grid-cols-1 gap-4">
            <div class="rounded-xl bg-secondary p-4">
                {{-- Format Output --}}
                <div class="flex flex-col gap-1 mb-4">
                    <label for="format-compress" class="block text-sm text-primary/70">{{ __('Format Output') }}</label>
                    <select
                        id="format-compress"
                        wire:model.live="format"
                        class="w-full rounded-lg bg-surface px-3 py-2 text-sm text-primary outline-none focus:ring-2 focus:ring-brand">
                        <option value="webp">WebP</option>
                        <option value="jpg">JPG</option>
                        <option value="png">PNG</option>
                    </select>
                    @error('format')
                        <span class="block text-sm font-medium text-red-500 dark:font-normal dark:text-red-300">{{ $message }}</span>
                    @enderror
                </div>

                {{-- Output Folder --}}
                <div class="flex flex-col gap-1 mb-4">
                    <label class="block text-sm text-primary/70">{{ __('Output Folder') }}</label>
                    <div class="flex gap-2">
                        <input
                            type="text"
                            wire:model="output_folder"
                            class="min-w-0 flex-1 rounded-lg bg-surface px-3 py-2 text-sm text-primary outline-none focus:ring-2 focus:ring-brand">
                        <button
                            type="button"
                            wire:click="pickOutputFolder"
                            wire:loading.attr="disabled"
                            wire:target="pickOutputFolder"
                            class="shrink-0 rounded-lg bg-primary/10 px-3 text-sm transition-all duration-150 ease-in-out outline-none cursor-pointer hover:bg-primary/15 disabled:opacity-50">
                            {{ __('Choose') }}
                        </button>
                    </div>
                    @error('output_folder')
                        <span class="block text-sm font-medium text-red-500 dark:font-normal dark:text-red-300">{{ $message }}</span>
                    @enderror
                </div>

                {{-- Filepicker (Input & Selected) --}}
                {{-- (Input) --}}
                <div class="flex items-center justify-between gap-3">
                    @if($selected_files)
                        <button
                            type="button"
                            wire:click="clearFiles"
                            class="text-xs text-red-500 cursor-pointer font-medium mb-3.5 dark:font-normal dark:text-red-300">
                            {{ __('Clear all') }}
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
                    x-bind:class="dragging ? 'border-brand bg-brand/10 text-brand' : 'border-primary/20 bg-brand text-on-brand hover:brightness-110'">
                    <input
                        x-ref="fileInput"
                        x-on:click.stop
                        type="file"
                        wire:model="selected_files"
                        multiple
                        accept=".jpg,.jpeg,.png,.webp"
                        class="hidden">
                    <i class="icon-[ic--round-add-photo-alternate] text-2xl"></i>
                    <p class="mt-2 font-bold" x-text="dragging ? @js(__('Drop to add an image')) : @js(__('Click to select an image or drag an image here'))"></p>
                    <p class="mt-1 text-xs opacity-70">
                        {{ __('JPG, PNG, WebP · max :size MB per file · max :count file', ['size' => 50, 'count' => $max_files]) }}
                    </p>
                    <div wire:loading wire:target="pickFiles, selected_files" class="mt-2 text-xs">
                        {{ __('Adding files...') }}
                    </div>
                </div>
                @error('selected_files')
                    <p class="mt-2 text-sm text-red-500 font-medium dark:font-normal dark:text-red-300">{{ $message }}</p>
                @enderror
                {{-- (Selected Files) --}}
                @if($selected_files)
                    <ul class="mt-4 space-y-2">
                        @foreach ($selected_files as $index => $file)
                            @php($label = is_string($file) ? basename($file) : $file->getClientOriginalName())
                            <li wire:key="selected-file-{{ $index }}" class="flex items-center gap-3 rounded-lg bg-surface/60 px-3 py-2">
                                <i class="icon-[ic--round-image] shrink-0 text-brand"></i>
                                <span class="min-w-0 flex-1 truncate text-sm" title="{{ $label }}">
                                    {{ $label }}
                                </span>
                                <button
                                    type="button"
                                    wire:click="removeFile({{ $index }})"
                                    class="flex justify-center items-center shrink-0 text-primary/50 transition cursor-pointer font-medium hover:text-red-500 hover:dark:text-red-300 dark:font-normal">
                                    <i class="icon-[ic--round-close]"></i>
                                </button>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <p class="mt-4 rounded-lg border border-dashed border-primary/15 px-3 py-6 text-center text-sm text-primary/50">
                        {{ __('No files selected yet.') }}
                    </p>
                @endif
            </div>
        </div>

        {{-- Action --}}
        <button
            type="button"
            wire:click="compress"
            wire:loading.attr="disabled"
            wire:target="compress"
            class="w-full rounded-lg bg-brand px-4 py-3 font-extrabold text-on-brand transition cursor-pointer hover:brightness-110 disabled:cursor-not-allowed disabled:opacity-50"
            @disabled(!$selected_files)>
            <span wire:loading.remove wire:target="compress">{{ __('Compress') }}</span>
            <span wire:loading wire:target="compress">{{ __('Processing...') }}</span>
        </button>

        @if ($result_token)
            <div class="flex flex-wrap items-center justify-between gap-3 rounded-lg bg-emerald-500/10 px-4 py-3 text-sm text-emerald-300">
                <span>{{ __('Compression complete. The result opened in a new window.') }}</span>
                <button
                    type="button"
                    wire:click="openResultWindow"
                    wire:loading.attr="disabled"
                    wire:target="openResultWindow"
                    class="cursor-pointer rounded-lg bg-primary/10 px-3 py-1.5 text-xs transition hover:bg-primary/15 disabled:opacity-50">
                    {{ __('Open again') }}
                </button>
            </div>
        @endif
        @error('window')
            <p class="block text-sm font-medium text-red-500 dark:font-normal dark:text-red-300">{{ $message }}</p>
        @enderror
    </div>
</div>
