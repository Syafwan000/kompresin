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

<div class="fixed z-5 top-0 left-1/2 -translate-x-1/2 max-w-4xl w-full h-10 flex gap-1 justify-end items-center [-webkit-app-region:drag] text-white px-4 pt-7">
    <button type="button" wire:click="minimize" class="transition-all duration-200 ease-in-out flex justify-center items-center outline-none cursor-pointer size-8 rounded-full [-webkit-app-region:no-drag] hover:bg-white/10 active:bg-white/40">
        <i class="icon-[ic--round-minimize] text-lg"></i>
    </button>
    <button type="button" wire:click="close" class="group transition-all duration-200 ease-in-out flex justify-center items-center outline-none cursor-pointer size-8 rounded-full [-webkit-app-region:no-drag] hover:bg-white/10 active:bg-white/40">
        <i class="icon-[ic--round-close] transition-all duration-200 ease-in-out text-lg group-hover:bg-red-300"></i>
    </button>
</div>
