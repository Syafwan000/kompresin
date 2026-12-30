<?php

use Livewire\Component;
use Illuminate\Support\Facades\Log;
use Native\Desktop\Facades\Settings;
use Native\Desktop\Facades\Window;

new class extends Component
{
    public string $theme = 'system';

    public int $quality = 80;

    public string $language = 'en';

    public function mount(): void
    {
        $this->theme = Settings::get('theme', 'system');
        $this->quality = Settings::get('quality', 80);
        $this->language = Settings::get('language', 'en');
    }

    public function setTheme(string $theme): void
    {
        $this->theme = in_array($theme, ['system', 'light', 'dark']) ? $theme : 'system';
        Settings::set('theme', $this->theme);
        $this->refreshResultWindow();
    }

    public function setQuality(int $quality): void
    {
        $this->quality = max(1, min(100, $quality));
        Settings::set('quality', $this->quality);
    }

    public function setLanguage(string $language): void
    {
        $this->language = in_array($language, ['en', 'id']) ? $language : 'en';
        Settings::set('language', $this->language);
        app()->setLocale($this->language);

        $this->refreshResultWindow();
        $this->redirectRoute('settings', navigate: true);
    }

    private function refreshResultWindow(): void
    {
        try {
            Window::get('compress-result')
                ->url(route('compress.result', ['token' => 'latest']));
        } catch (\Throwable $e) {
            Log::error('Failed to open compress-result window: ' . $e->getMessage());
        }
    }
};
?>

<div class="page-content">
    {{-- Header --}}
    <livewire:page-header :title="__('Settings')">
        {{ __('Configure the application settings according to your preferences.') }}
    </livewire:page-header>

    {{-- Content --}}
    <div class="flex flex-col gap-3 overflow-y-auto h-[calc(100dvh-152px)]">
        {{-- Preferences --}}
        <livewire:group-settings :title="__('Preferences')">
            {{-- (Theme) --}}
            <div x-data="{
                theme: @js($theme),
                setTheme(theme) {
                    this.theme = theme;
                    window.setTheme(theme);
                    $wire.setTheme(theme);
                }
            }" class="space-y-1">
                <div class="flex justify-between items-center text-sm text-primary/70">
                    <label for="theme-app">{{ __('Theme') }}</label>
                </div>
                <div class="button-group">
                    <button type="button" @click="setTheme('system')" :class="theme === 'system' && 'active'">{{ __('System') }}</button>
                    <button type="button" @click="setTheme('light')" :class="theme === 'light' && 'active'">{{ __('Light') }}</button>
                    <button type="button" @click="setTheme('dark')" :class="theme === 'dark' && 'active'">{{ __('Dark') }}</button>
                </div>
            </div>
            {{-- (Language) --}}
            <div x-data="{
                language: @js($language),
                setLanguage(language) {
                    this.language = language;
                    $wire.setLanguage(language);
                }
            }" class="space-y-1">
                <div class="flex justify-between items-center text-sm text-primary/70">
                    <label for="language-app">{{ __('Language') }}</label>
                </div>
                <div class="button-group">
                    <button type="button" @click="setLanguage('en')" :class="language === 'en' && 'active'">{{ __('English') }}</button>
                    <button type="button" @click="setLanguage('id')" :class="language === 'id' && 'active'">{{ __('Indonesian') }}</button>
                </div>
            </div>
        </livewire:group-settings>
        {{-- Compress Image --}}
        <livewire:group-settings :title="__('Compress Image')">
            <div x-data="{ quality: @js($quality) }" class="space-y-1">
                <div class="flex justify-between items-center text-sm text-primary/70">
                    <label for="quality-compress">{{ __('Quality') }}</label>
                    <span x-text="quality"></span>
                </div>
                <input
                    type="range"
                    min="10"
                    max="100"
                    step="10"
                    :value="quality"
                    x-on:input="quality = $event.target.value"
                    x-on:change="$wire.setQuality(Number(quality))"
                    id="quality-compress"
                    class="w-full accent-brand outline-none">
                <p class="text-xs text-primary/50 dark:font-normal">
                    {{ __('Applies to JPG and WebP output. PNG uses lossless compression, so this setting is ignored.') }}
                </p>
            </div>
        </livewire:group-settings>
    </div>
</div>
