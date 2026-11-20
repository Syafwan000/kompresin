<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>{{ $title ?? config('app.name') }}</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @livewireStyles
    </head>
    <body class="antialiased bg-secondary overflow-hidden">
        @persist('title-bar')
            <livewire:title-bar />
        @endpersist
        <main class="max-w-4xl h-dvh mx-auto grid grid-cols-12">
            <livewire:sidebar />
            <section class="col-span-8 bg-secondary p-3">
                <div class="bg-primary h-full rounded-xl">
                    {{ $slot }}
                </div>
            </section>
        </main>
        @livewireScripts
    </body>
</html>
