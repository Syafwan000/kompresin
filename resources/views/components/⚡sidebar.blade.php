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
            <a wire:navigate href="{{ route('compress') }}" @class([
                'sidemenu',
                'menu-active' => request()->routeIs('compress')
            ])>
                <i class="icon-[ic--round-compress]"></i>
                Compress Image
            </a>
            <a wire:navigate href="{{ route('enhance') }}" @class([
                'sidemenu',
                'menu-active' => request()->routeIs('enhance')
            ])>
                <i class="icon-[ic--outline-camera-enhance]"></i>
                Enhance Image
            </a>
            <a wire:navigate href="{{ route('about') }}" @class([
                'sidemenu',
                'menu-active' => request()->routeIs('about')
            ])>
                <i class="icon-[ic--outline-info]"></i>
                About
            </a>
        </div>
        <div class="flex flex-col gap-2">
            <a wire:navigate href="{{ route('settings') }}" @class([
                'sidemenu',
                'menu-active' => request()->routeIs('settings')
            ])>
                <i class="icon-[ic--outline-settings]"></i>
                Settings
            </a>
        </div>
    </div>
</aside>
