<?php

use Livewire\Component;

new class extends Component
{
    //
};
?>

<aside class="col-span-4 flex flex-col w-full h-dvh bg-primary gap-8 pt-8 pb-6 px-6">
    <div class="flex items-center gap-4 cursor-default">
        <div class="flex justify-center items-center bg-linear-90 from-brand to-white size-8 rounded-lg rotate-45">
            <span class="font-extrabold text-2xl text-primary -rotate-45">K</span>
        </div>
        <h2 class="text-white text-xl font-semibold">Kompresin</h2>
    </div>
    <div class="flex flex-col justify-between h-full text-white">
        <div class="flex flex-col gap-2">
            <livewire:sidebar-menu
                wire:key="compress"
                name="Compress Image"
                route="compress"
                icon="icon-[ic--round-compress]">
            </livewire:sidebar-menu>
            <livewire:sidebar-menu
                wire:key="enhance"
                name="Enhance Image"
                route="enhance"
                icon="icon-[ic--outline-camera-enhance]">
            </livewire:sidebar-menu>
            <livewire:sidebar-menu
                wire:key="about"
                name="About"
                route="about"
                icon="icon-[ic--outline-info]">
            </livewire:sidebar-menu>
        </div>
        <div class="flex flex-col gap-2">
            <livewire:sidebar-menu
                wire:key="settings"
                name="Settings"
                route="settings"
                icon="icon-[ic--outline-settings]">
            </livewire:sidebar-menu>
        </div>
    </div>
</aside>
