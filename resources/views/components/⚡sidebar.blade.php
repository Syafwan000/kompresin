<?php

use Livewire\Component;

new class extends Component
{
    //
};
?>

<aside class="sidebar">
    <div class="sidebar-header">
        <div class="sidebar-logo">
            <img src="{{ asset('images/logo.svg') }}">
        </div>
        <h2>kompresin</h2>
    </div>
    <div class="sidebar-list">
        <div class="wrapper-list">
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
        <div class="wrapper-list">
            <livewire:sidebar-menu
                wire:key="settings"
                name="Settings"
                route="settings"
                icon="icon-[ic--outline-settings]">
            </livewire:sidebar-menu>
        </div>
    </div>
</aside>
