<?php

use Livewire\Component;

new class extends Component
{
    //
};
?>

<div class="page-content">
    <livewire:page-header :title="__('Enhance Image')"></livewire:page-header>

    <div class="flex justify-center items-center h-[calc(100dvh-152px)]">
        <div class="rounded-lg px-3 py-6 max-w-xs flex flex-col items-center text-primary bg-secondary">
            <i class="icon-[ic--outline-construction] text-4xl mb-3"></i>
            <h3 class="font-medium mb-1">{{ __('Under Development') }}</h3>
            <p class="text-primary/70 text-center">{{ __('This feature is currently under development and will be available.') }}</p>
        </div>
    </div>
</div>
