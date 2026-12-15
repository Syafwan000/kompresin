<?php

use Illuminate\Support\Facades\Cache;
use Livewire\Component;

new class extends Component
{
    public string $token = '';

    public array $results = [];

    public int $totalOriginalSize = 0;

    public int $totalNewSize = 0;

    public int $successCount = 0;

    public int $failedCount = 0;

    public bool $expired = false;

    public function mount(string $token): void
    {
        $this->token = $token;

        $payload = Cache::get("compress-result:{$token}");

        if (! is_array($payload)) {
            $this->expired = true;

            return;
        }

        $this->results = is_array($payload['results'] ?? null) ? $payload['results'] : [];
        $this->totalOriginalSize = (int) ($payload['totalOriginalSize'] ?? 0);
        $this->totalNewSize = (int) ($payload['totalNewSize'] ?? 0);
        $this->successCount = (int) ($payload['successCount'] ?? 0);
        $this->failedCount = (int) ($payload['failedCount'] ?? 0);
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
};
?>

<div class="flex h-dvh flex-col text-primary">
    <div class="shrink-0 space-y-1 p-6 pb-2">
        <h1 class="text-2xl font-extrabold">{{ __('Compression Result') }}</h1>
        <p class="text-sm text-primary/60">{{ __('Summary of your compressed images.') }}</p>
    </div>

    <div class="min-h-0 flex-1 overflow-y-auto px-6 pb-6">
        @if ($expired)
            <div class="rounded-xl bg-secondary p-6 text-sm text-primary/60">
                {{ __('Result data has expired. Please compress your images again.') }}
            </div>
        @else
            <section class="rounded-xl bg-secondary p-4">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h2 class="font-bold">{{ __('Result') }}</h2>
                    <div class="flex gap-2 text-xs">
                        <span class="rounded-full bg-emerald-500/15 px-3 py-1 text-emerald-300">
                            {{ $successCount }} {{ __('success') }}
                        </span>
                        @if ($failedCount)
                            <span class="rounded-full bg-red-500/15 px-3 py-1 text-red-300">
                                {{ $failedCount }} {{ __('failed') }}
                            </span>
                        @endif
                        <span class="rounded-full bg-primary/10 px-3 py-1 text-primary/70">
                            {{ $this->formatBytes($totalOriginalSize) }} → {{ $this->formatBytes($totalNewSize) }}
                        </span>
                    </div>
                </div>

                <div class="mt-4 overflow-x-auto">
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
                                <tr
                                    wire:key="result-{{ $index }}"
                                    class="border-b border-primary/5 last:border-0"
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
            </section>
        @endif
    </div>
</div>
