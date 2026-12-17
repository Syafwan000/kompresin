<?php

use Livewire\Component;
use Native\Desktop\Facades\Window;

new class extends Component
{
    public function minimize(): void
    {
        Window::minimize(Window::current()->getId());
    }

    public function close(): void
    {
        Window::close(Window::current()->getId());
    }
};
?>

<div @class([
    'title-bar',
    'larger-content' => request()->routeIs('compress.result')
])>
    <button type="button" wire:click="minimize">
        <i class="icon-[ic--round-minimize] text-lg"></i>
    </button>
    <button type="button" wire:click="close" class="group">
        <i class="icon-[ic--round-close] text-lg group-hover:text-red-500 group-hover:dark:text-red-300"></i>
    </button>
</div>
