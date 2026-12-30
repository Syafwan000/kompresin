<?php

use Illuminate\Support\Facades\Cache;
use Livewire\Component;
use Native\Desktop\Facades\Settings;
use Native\Desktop\Facades\Shell;

new class extends Component
{
    public string $token = '';

    public array $results = [];

    public int $total_original_size = 0;

    public int $total_new_size = 0;

    public int $success_count = 0;

    public int $failed_count = 0;

    public string $output_folder = '';

    public int $quality = 80;

    public string $format = 'webp';

    public bool $expired = false;

    public function mount(string $token): void
    {
        $this->token = $token;

        $payload = Cache::get("compress-result-{$token}");

        if (!is_array($payload)) {
            $this->expired = true;

            return;
        }

        $this->results = is_array($payload['results'] ?? null) ? $payload['results'] : [];
        $this->total_original_size = (int) ($payload['total_original_size'] ?? 0);
        $this->total_new_size = (int) ($payload['total_new_size'] ?? 0);
        $this->success_count = (int) ($payload['success_count'] ?? 0);
        $this->failed_count = (int) ($payload['failed_count'] ?? 0);
        $this->output_folder = is_string($payload['output_folder'] ?? null) ? $payload['output_folder'] : '';
        $this->quality = (int) ($payload['quality'] ?? Settings::get('quality', 80));
        $this->format = $this->resolveFormat($payload);
    }

    private function resolveFormat(array $payload): string
    {
        $format = is_string($payload['format'] ?? null) ? strtolower($payload['format']) : '';

        if ($format === '') {
            foreach ($this->results as $result) {
                $output = is_array($result) ? ($result['output'] ?? null) : null;

                if (is_string($output) && $output !== '') {
                    $format = strtolower(pathinfo($output, PATHINFO_EXTENSION));
                    break;
                }
            }
        }

        if ($format === 'jpeg') {
            return 'jpg';
        }

        return in_array($format, ['jpg', 'webp', 'png'], true) ? $format : 'webp';
    }

    public function showOutputFolder(): void
    {
        $path = $this->output_folder !== '' ? $this->output_folder : null;

        if ($path === null) {
            foreach ($this->results as $result) {
                $output = $result['output'] ?? null;

                if (($result['status'] ?? null) === 'success' && is_string($output) && $output !== '') {
                    $path = dirname($output);

                    break;
                }
            }
        }

        if ($path === null || ! is_dir($path)) {
            return;
        }

        Shell::openFile($path);
    }

    public function formatBytes(int $bytes): string
    {
        if ($bytes < 1024) {
            return $bytes . ' B';
        }

        $units = ['KB', 'MB', 'GB'];
        $value = $bytes / 1024;
        $unit = 0;

        while ($value >= 1024 && $unit < count($units) - 1) {
            $value /= 1024;
            $unit++;
        }

        return round($value, 1) . ' ' . $units[$unit];
    }
};
?>

<div class="page-content">
    {{-- Header --}}
    <livewire:page-header :title="__('Compression Result')">
        {{ __('Summary of your compressed images.') }}
    </livewire:page-header>

    <div class="min-h-0 flex-1 overflow-y-auto">
        @if ($expired)
            <div class="rounded-xl bg-secondary p-6 text-sm text-primary/60">
                {{ __('Result data has expired. Please compress your images again.') }}
            </div>
        @else
            <section class="rounded-xl bg-secondary p-4">
                {{-- Table Title --}}
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h2 class="font-bold">{{ __('Result') }}</h2>
                    <div class="flex gap-2 text-xs">
                        <span class="rounded-full px-3 py-1 bg-green-500/20 text-green-700 dark:bg-green-500/10 dark:text-green-300">
                            {{ $success_count }} {{ __('Success') }}
                        </span>
                        @if ($failed_count)
                            <span class="rounded-full px-3 py-1 bg-red-500/20 text-red-700 dark:bg-red-500/10 dark:text-red-300">
                                {{ $failed_count }} {{ __('Failed') }}
                            </span>
                        @endif
                        <span class="rounded-full bg-primary/10 px-3 py-1 text-primary/70">
                            {{ $this->formatBytes($total_original_size) }} → {{ $this->formatBytes($total_new_size) }}
                        </span>
                        <span class="rounded-full bg-primary/10 px-3 py-1 text-primary/70">
                            @if ($format === 'png')
                                {{ __('Lossless') }}
                            @else
                                {{ $this->quality }}% {{ __('Quality') }}
                            @endif
                        </span>
                    </div>
                </div>

                {{-- Table --}}
                <div class="mt-4 overflow-auto h-[328px]">
                    <table class="w-full min-w-[640px] text-left text-sm">
                        <thead class="text-primary/50">
                            <tr class="border-b border-primary/10">
                                <th class="py-2 pr-3 font-medium">{{ __('File') }}</th>
                                <th class="py-2 pr-3 font-medium">{{ __('Status') }}</th>
                                <th class="py-2 pr-3 text-right font-medium">{{ __('Original') }}</th>
                                <th class="py-2 pr-3 text-right font-medium">{{ __('New') }}</th>
                                <th class="py-2 pr-3 text-right font-medium">{{ __('Saved') }}</th>
                                <th class="py-2 font-medium">{{ __('Output') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($results as $index => $result)
                                <tr wire:key="result-{{ $index }}" class="border-b border-primary/5 last:border-0">
                                    <td class="max-w-[180px] truncate py-3 pr-3" title="{{ $result['source'] }}">
                                        {{ basename($result['source']) }}
                                    </td>
                                    <td class="py-3 pr-3">
                                        <span @class([
                                            'rounded-full px-2 py-1 text-xs font-medium',
                                            'bg-green-500/20 text-green-700 dark:bg-green-500/10 dark:text-green-300' => $result['status'] === 'success',
                                            'bg-red-500/20 text-red-700 dark:bg-red-500/10 dark:text-red-300' => $result['status'] !== 'success',
                                        ])>
                                            {{ $result['status'] === 'success' ? __('Success') : __('Failed') }}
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
                                    <td class="max-w-[200px] break-all py-3 text-primary/60">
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

                {{-- Action --}}
                <div class="mt-4 flex flex-wrap items-center justify-end gap-2">
                    <button type="button" wire:click="showOutputFolder" class="shrink-0 rounded-lg bg-primary/10 px-3 py-1.5 text-sm transition-all duration-150 ease-in-out outline-none cursor-pointer hover:bg-primary/15 disabled:opacity-50">
                        {{ __('Show a folder') }}
                    </button>
                </div>
            </section>
        @endif
    </div>
</div>
