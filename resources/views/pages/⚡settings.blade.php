<?php

use Livewire\Component;

new class extends Component
{
    //
};
?>

<div class="page-content">
    {{-- Header --}}
    <livewire:page-header title="Settings">
        Configure the application settings according to your preferences.
    </livewire:page-header>

    {{-- Content --}}
    <div class="flex flex-col gap-3 overflow-y-auto h-[calc(100dvh-152px)]">
        {{-- Preferences --}}
        <livewire:group-settings title="Preferences">
            {{-- (Theme) --}}
            <div x-data="{
                theme: localStorage.theme ?? 'system',
                setTheme(theme) {
                    this.theme = theme;
                    window.setTheme(theme);
                }
            }" class="space-y-1">
                <div class="flex justify-between items-center text-sm text-primary/70">
                    <label for="theme-app">Theme</label>
                </div>
                <div class="button-group">
                    <button type="button" @click="setTheme('system')" :class="theme === 'system' && 'active'">System</button>
                    <button type="button" @click="setTheme('light')" :class="theme === 'light' && 'active'">Light</button>
                    <button type="button" @click="setTheme('dark')" :class="theme === 'dark' && 'active'">Dark</button>
                </div>
            </div>
            {{-- (Language) --}}
            <div x-data="{ language: 'en' }" class="space-y-1">
                <div class="flex justify-between items-center text-sm text-primary/70">
                    <label for="language-app">Language</label>
                </div>
                <div class="button-group">
                    <button type="button" @click="language = 'en'" :class="language === 'en' && 'active'">English</button>
                    <button type="button" @click="language = 'id'" :class="language === 'id' && 'active'">Indonesia</button>
                </div>
            </div>
        </livewire:group-settings>
        {{-- Compress Image --}}
        <livewire:group-settings title="Compress Image">
            <div x-data="{ quality: 80 }" class="space-y-1">
                <div class="flex justify-between items-center text-sm text-primary/70">
                    <label for="quality-compress">Quality</label>
                    <span x-text="quality"></span>
                </div>
                <input type="range" x-on:input="quality = $event.target.value" id="quality-compress" min="10" max="100" step="10" value="80" class="w-full accent-brand outline-none">
            </div>
        </livewire:group-settings>
    </div>
</div>
