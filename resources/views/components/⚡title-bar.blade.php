<?php

use Livewire\Component;
use Native\Desktop\Facades\Window;

new class extends Component
{
    private const WINDOW_ID = 'main';

    public function minimize()
    {
        Window::minimize(self::WINDOW_ID);
    }

    public function close()
    {
        Window::close(self::WINDOW_ID);
    }
};
?>

<div class="fixed z-5 top-0 left-1/2 -translate-x-1/2 max-w-4xl w-full h-10 flex gap-2 justify-end items-center [-webkit-app-region:drag] text-white px-6 pt-7">
    <button type="button" wire:click="minimize" class="flex justify-center items-center outline-none cursor-pointer [-webkit-app-region:no-drag]">
        <i class="icon-[ic--round-minimize] text-lg"></i>
    </button>
    <button type="button" wire:click="close" class="flex justify-center items-center outline-none cursor-pointer [-webkit-app-region:no-drag]">
        <i class="icon-[ic--round-close] text-lg"></i>
    </button>
</div>
