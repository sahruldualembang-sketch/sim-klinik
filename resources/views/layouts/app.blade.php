<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#4f46e5">

    <title>{{ $title ?? 'Dashboard' }} — {{ config('app.name', 'SIM-Klinik') }}</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    <div x-data="{ sidebarOpen: false }" class="min-h-screen">
        <div class="shell">
            <x-sidebar class="sticky top-5 hidden h-[calc(100vh-2.5rem)] lg:flex" />

            <div class="min-w-0 flex-1">
                <x-topbar />

                <main class="mt-4 pb-10">
                    @if (session('success'))
                        <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 6000)" x-transition
                             class="mb-4 flex items-start gap-3 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-[12.5px] font-semibold text-emerald-800" role="status">
                            <x-icon name="check" class="mt-0.5 h-4 w-4 shrink-0 text-emerald-500" />
                            <span class="flex-1">{{ session('success') }}</span>
                            <button type="button" @click="show = false" class="text-emerald-500 hover:text-emerald-700" aria-label="Tutup"><x-icon name="x" class="h-4 w-4" /></button>
                        </div>
                    @endif

                    @if (session('error'))
                        <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 8000)" x-transition
                             class="mb-4 flex items-start gap-3 rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-[12.5px] font-semibold text-red-700" role="alert">
                            <x-icon name="alert" class="mt-0.5 h-4 w-4 shrink-0 text-red-500" />
                            <span class="flex-1">{{ session('error') }}</span>
                            <button type="button" @click="show = false" class="text-red-400 hover:text-red-600" aria-label="Tutup"><x-icon name="x" class="h-4 w-4" /></button>
                        </div>
                    @endif

                    @if (session('warning'))
                        <div class="mb-4 flex items-start gap-3 rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-[12.5px] font-semibold text-amber-800" role="alert">
                            <x-icon name="alert" class="mt-0.5 h-4 w-4 shrink-0 text-amber-500" />
                            <span class="flex-1">{{ session('warning') }}</span>
                        </div>
                    @endif

                    {{ $slot }}
                </main>
            </div>
        </div>

        <!-- Mobile navigation -->
        <div x-show="sidebarOpen" x-cloak class="fixed inset-0 z-50 lg:hidden" role="dialog" aria-modal="true" aria-label="Navigasi">
            <div class="absolute inset-0 bg-navy/40 backdrop-blur-sm" @click="sidebarOpen = false" x-transition.opacity></div>
            <div class="absolute inset-y-0 left-0 flex max-w-[86vw]" x-show="sidebarOpen"
                 x-transition:enter="transition ease-out duration-200" x-transition:enter-start="-translate-x-full" x-transition:enter-end="translate-x-0"
                 x-transition:leave="transition ease-in duration-150" x-transition:leave-start="translate-x-0" x-transition:leave-end="-translate-x-full">
                <x-sidebar class="m-2 h-[calc(100vh-1rem)] rounded-shell" />
            </div>
        </div>
    </div>

    @stack('scripts')
</body>
</html>