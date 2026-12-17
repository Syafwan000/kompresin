<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>{{ $title ?? config('app.name') }}</title>
        <script>
            window.__theme = @js(\Native\Desktop\Facades\Settings::get('theme', 'system'));

            document.documentElement.classList.toggle(
                'dark',
                window.__theme === 'dark' ||
                    (window.__theme !== 'light' && window.matchMedia('(prefers-color-scheme: dark)').matches),
            );
        </script>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @livewireStyles
    </head>
    <body class="root">
        <livewire:title-bar />
        <main @class([
            'main-content',
            'larger-content' => request()->routeIs('compress.result')
        ])>
            @unless(request()->routeIs('compress.result'))
                <livewire:sidebar />
            @endunless
            <section class="main-section">
                <div class="main-wrapper">
                    {{ $slot }}
                </div>
            </section>
        </main>
        @livewireScripts
    </body>
</html>
