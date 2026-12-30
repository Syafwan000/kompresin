<?php

use Livewire\Component;
use Native\Desktop\Facades\Shell;

new class extends Component
{
    public function openExternal(string $url): void
    {
        Shell::openExternal($url);
    }
};
?>

<div class="page-content">
    {{-- Header --}}
    <livewire:page-header :title="__('About')"></livewire:page-header>

    {{-- Content --}}
    <div class="text-sm text-justify space-y-3 indent-6 leading-relaxed">
        <p>{{ __('Kompresin is a desktop app for processing images, developed as an internship project at PT. Desain Tiga Selaras. It is built to help with everyday image work, from reducing file sizes to choosing the output format and folder.') }}</p>
        <p>{{ __('Everything runs directly on your computer with no internet needed, and your original files are never overwritten.') }}</p>
    </div>
    <div class="flex flex-col gap-3">
        {{-- GitHub --}}
        <livewire:group-about
            wire:key="github"
            name="GitHub"
            icon="icon-[bi--github]">
            <button type="button" wire:click.prevent="openExternal('https://github.com/Syafwan000/kompresin')" class="text-blue-500 dark:text-blue-400">
                github.com/Syafwan000/kompresin
            </button>
        </livewire:group-about>
        {{-- App Version --}}
        <livewire:group-about
            wire:key="app-version"
            :name="__('App Version')"
            icon="icon-[ic--outline-system-update-alt]">
            <p>
                {{ config('nativephp.version') }}
            </p>
        </livewire:group-about>
    </div>
</div>
