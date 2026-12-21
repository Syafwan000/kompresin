<?php

use Livewire\Component;

new class extends Component
{
    public string $name = '';

    public string $icon = '';
};
?>

<div class="flex bg-secondary rounded-lg justify-between gap-3 text-sm p-4">
    <div class="flex items-center gap-2">
        <i class="{{ $icon }} text-xl"></i>
        <p class="font-medium">{{ $name }}</p>
    </div>
    {{ $slot }}
</div>
