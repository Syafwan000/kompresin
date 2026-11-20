<?php

use Livewire\Component;

new class extends Component
{
    //
};
?>

<div class="p-6 text-white">
    {{-- Header --}}
    <div class="space-y-1 mb-6">
        <h1 class="text-2xl font-extrabold">Settings</h1>
        <p class="text-sm text-white/60">
            Configure the application settings according to your preferences.
        </p>
    </div>
    {{-- Settings Section --}}
    <div class="flex flex-col gap-3 overflow-y-auto h-[calc(100dvh-152px)]">
        {{-- Compress Image --}}
        <div class="flex flex-col">
            <h4 class="w-max font-medium text-sm bg-primary border-x-6 border-t-6 border-secondary rounded-t-xl py-2 px-4">Compress Image</h4>
            <div class="rounded-b-xl rounded-tr-xl bg-secondary p-4">
                <div x-data="{ quality: 80 }" class="space-y-1">
                    <div class="flex justify-between items-center text-sm text-white/70">
                        <label for="quality-compress">Quality</label>
                        <span x-text="quality"></span>
                    </div>
                    <input type="range" x-on:input="quality = $event.target.value" id="quality-compress" min="10" max="100" step="10" value="80" class="w-full accent-brand outline-none">
                </div>
            </div>
        </div>
    </div>
</div>
