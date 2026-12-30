<?php

use App\Services\ImageCompressor;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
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
        $this->output_folder = $this->defaultOutputFolder();
        $this->quality = Settings::get('quality', 80);
    }

    private function defaultOutputFolder(): string
    {
        $downloads = $this->userDownloadsDirectory();

        return rtrim($downloads, '/\\').DIRECTORY_SEPARATOR.'kompresin-result';
    }

    private function userDownloadsDirectory(): string
    {
        if (PHP_OS_FAMILY === 'Windows' && function_exists('exec')) {
            try {
                $output = [];
                $guid = '{374DE290-123F-4565-9164-39C4925E467B}';
                exec('reg query "HKCU\\Software\\Microsoft\\Windows\\CurrentVersion\\Explorer\\User Shell Folders" /v '.$guid.' 2>NUL', $output);

                foreach ($output as $line) {
                    if (preg_match('/REG_(?:EXPAND_)?SZ\s+(.+)$/i', $line, $matches) === 1) {
                        $raw = trim($matches[1]);
                        $expanded = preg_replace_callback(
                            '/%([^%]+)%/',
                            fn (array $m): string => getenv($m[1]) !== false ? (string) getenv($m[1]) : $m[0],
                            $raw,
                        );

                        if (is_string($expanded) && $expanded !== '' && ! str_contains($expanded, '%')) {
                            return rtrim($expanded, '/\\');
                        }
                    }
                }
            } catch (\Throwable) {
                // Fall back to standard profile paths below.
            }
        }

        $base = getenv('USERPROFILE') ?: getenv('HOME') ?: sys_get_temp_dir();

        return rtrim((string) $base, '/\\').DIRECTORY_SEPARATOR.'Downloads';
    }

    private function dialogDefaultPath(): string
    {
        return is_dir($this->output_folder)
            ? $this->output_folder
            : dirname($this->output_folder);
    }

    protected function rules(): array
    {
        return [
            'selected_files' => ['required', 'array', 'min:1', 'max:' . self::MAX_FILES],
            'selected_files.*' => [
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if ($value instanceof UploadedFile) {
                        $sizeInBytes = $value->getSize();
                    } elseif (is_string($value)) {
                        $sizeInBytes = is_file($value) ? filesize($value) : null;
                    } else {
                        $fail(__('The selected file is invalid.'));

                        return;
                    }

                    if ($sizeInBytes !== false && $sizeInBytes !== null && $sizeInBytes > ImageCompressor::MAX_FILE_BYTES) {
                        $fail(__('Each file must not exceed :size MB.', ['size' => ImageCompressor::MAX_FILE_BYTES / 1024 / 1024]));
                    }
                },
            ],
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
                ->defaultPath($this->dialogDefaultPath())
                ->files()
                ->multiple()
                ->filter(__('Images'), ['jpg', 'jpeg', 'png', 'webp'])
                ->open();
        } catch (\Throwable $e) {
            $this->addError('dialog', __('Failed to open file dialog: :message', ['message' => $e->getMessage()]));
            Log::error('Failed to open file dialog when picking files: ' . $e->getMessage());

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
                ->defaultPath($this->dialogDefaultPath())
                ->folders()
                ->open();
        } catch (\Throwable $e) {
            $this->addError('dialog', __('Failed to open file dialog: :message', ['message' => $e->getMessage()]));
            Log::error('Failed to open file dialog when picking output folder: ' . $e->getMessage());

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
            set_time_limit(1800);
        }

        $compressor = app(ImageCompressor::class);
        $results = [];

        foreach ($this->selected_files as $file) {
            $source_path = is_string($file) ? $file : (string) $file->getRealPath();
            $original_name = is_string($file) ? basename($file) : $file->getClientOriginalName();

            $results[] = $compressor->compress(
                source_path: $source_path,
                output_folder: $this->output_folder,
                format: $this->format,
                quality: (int) $this->quality,
                original_name: $original_name,
            );
        }

        $total_original_size = array_sum(array_column($results, 'original_size'));
        $total_new_size = array_sum(array_column($results, 'new_size'));
        $success_count = count(array_filter($results, fn (array $r): bool => $r['status'] === 'success'));
        $failed_count = count($results) - $success_count;

        $token = 'latest';

        Cache::put("compress-result-{$token}", [
            'results' => $results,
            'total_original_size' => $total_original_size,
            'total_new_size' => $total_new_size,
            'success_count' => $success_count,
            'failed_count' => $failed_count,
            'output_folder' => $this->output_folder,
            'format' => $this->format,
            'quality' => (int) $this->quality,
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
            } catch (\Throwable $e) {
                Log::error('Failed to close compress-result window: ' . $e->getMessage());
            }

            Window::open('compress-result')
                ->url(url("/compress/result/{$this->result_token}"))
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
            $this->addError('window', __('Failed to open result window: :message', ['message' => $e->getMessage()]));
            Log::error('Failed to open result window: ' . $e->getMessage());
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

    @unless (config('nativephp-internal.running'))
        <div class="rounded-lg border px-4 py-3 text-sm bg-red-500/20 text-red-700 dark:bg-red-500/10 dark:text-red-300">
            {{ __('Accessing the application through a browser has certain limitations. Some features, such as window control buttons, file or folder selection dialogs, and settings storage, are only available in the desktop application when launched using the composer native:dev command.') }}
        </div>
    @endunless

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

        {{-- Result --}}
        @if ($result_token)
            <div class="flex items-center justify-between gap-5 rounded-lg px-4 py-3 text-sm bg-green-500/20 text-green-700 dark:bg-green-500/10 dark:text-green-300">
                <span>{{ __('Compression complete. The result opened in a new window.') }}</span>
                <button
                    type="button"
                    wire:click="openResultWindow"
                    wire:loading.attr="disabled"
                    wire:target="openResultWindow"
                    class="cursor-pointer rounded-lg shrink-0 bg-primary/10 px-3 py-1.5 text-xs transition hover:bg-primary/15 disabled:opacity-50">
                    {{ __('Open') }}
                </button>
            </div>
        @endif

        {{-- Error --}}
        @error('window')
            <div class="rounded-lg px-4 py-3 text-sm bg-red-500/20 text-red-700 dark:bg-red-500/10 dark:text-red-300">
                <p class="block font-medium">{{ $message }}</p>
            </div>
        @enderror
        @error('dialog')
            <div class="rounded-lg px-4 py-3 text-sm bg-red-500/20 text-red-700 dark:bg-red-500/10 dark:text-red-300">
                <p class="block font-medium">{{ $message }}</p>
            </div>
        @enderror
    </div>
</div>
