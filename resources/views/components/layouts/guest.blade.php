<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Sign in' }} — Bugverse</title>
    <script>
        if (localStorage.getItem('bugverse-theme') === 'dark') {
            document.documentElement.classList.add('dark');
        }
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full bg-bv-bg text-bv-text antialiased">
    <div class="min-h-full flex flex-col justify-center py-10 px-4 sm:px-6 lg:px-8">
        <div class="sm:mx-auto sm:w-full sm:max-w-md text-center mb-6">
            <div class="inline-flex items-center gap-2.5">
                <x-logo size="lg" />
                <div class="text-left">
                    <span class="text-lg font-semibold tracking-tight text-bv-text block leading-none">Bugverse</span>
                    <span class="text-[11px] text-bv-subtle">Find it. Track it. Fix it. Ship it.</span>
                </div>
            </div>
        </div>

        <div class="sm:mx-auto sm:w-full sm:max-w-md">
            <div class="bv-card p-6 sm:p-7">
                {{ $slot }}
            </div>
        </div>
    </div>
</body>
</html>
