<?php

use Livewire\Component;

new class extends Component
{
    //
};
?>

<div class="page-content">
    {{-- Header --}}
    <livewire:page-header :title="__('About')"></livewire:page-header>

    {{-- Content --}}
    <div class="flex flex-col gap-3">
        <div class="flex bg-secondary rounded-lg justify-between text-sm p-4">
            <div class="flex items-center gap-2">
                <i class="icon-[ic--outline-system-update-alt] text-xl"></i>
                <p class="font-medium">{{ __('App Version') }}</p>
            </div>
            <p>1.0.0</p>
        </div>
    </div>
</div>
