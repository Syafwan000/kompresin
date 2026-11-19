<?php

use Livewire\Component;

new class extends Component
{
    //
};
?>

<div class="p-6">
    <h1 class="text-2xl text-white font-extrabold mb-6">Settings</h1>
    <div class="flex flex-col gap-3 overflow-y-auto h-[calc(100dvh-130px)]">
        <div class="rounded-lg bg-secondary p-4">
            <h4 class="relative -left-2 -top-2 inline-block text-white font-bold text-sm bg-primary rounded-lg py-2 px-4 mb-2">Compress Image</h4>
            <div x-data="{ quality: 80 }" class="space-y-1">
                <div class="flex justify-between items-center text-white text-sm">
                    <label for="quality-compress">Quality</label>
                    <span x-text="quality"></span>
                </div>
                <input type="range" x-on:input="quality = $event.target.value" id="quality-compress" min="10" max="100" step="10" value="80" class="w-full accent-brand outline-none">
            </div>
        </div>
    </div>
</div>
