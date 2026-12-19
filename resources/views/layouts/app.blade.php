<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-slate-100">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'Dashboard') — {{ config('app.name') }}</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full antialiased">
<div x-data="{ sidebar: false }" class="min-h-full">

    <div x-show="sidebar" x-transition.opacity style="display: none"
         class="fixed inset-0 z-30 bg-slate-950/60 backdrop-blur-sm lg:hidden"
         @click="sidebar = false"></div>

    <aside :class="sidebar ? 'translate-x-0' : '-translate-x-full'"
           class="fixed inset-y-0 left-0 z-40 flex w-72 flex-col bg-gradient-to-b from-slate-950 via-slate-900 to-slate-950 transition-transform duration-200 lg:translate-x-0">

        <div class="flex items-center gap-3 border-b border-white/5 px-6 py-5">
            <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-gradient-to-br from-emerald-400 to-teal-600 shadow-lg shadow-emerald-900/30">
                <svg class="h-6 w-6 text-white" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18.75a60.07 60.07 0 0 1 15.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 0 1 3 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375m1.5-1.5H21a.75.75 0 0 0-.75.75v.75m0 0H3.75m0 0h-.375a1.125 1.125 0 0 1-1.125-1.125V15m1.5 1.5v-.75A.75.75 0 0 0 3 15h-.75M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Zm3 0h.008v.008H18V10.5Zm-12 0h.008v.008H6V10.5Z" />
                </svg>
            </span>
            <div class="min-w-0">
                <p class="text-xl font-bold tracking-tight text-white">SAB<span class="text-emerald-400">.</span></p>
                <p class="text-[10px] font-semibold uppercase tracking-[0.18em] text-slate-400">Dinas Indag</p>
            </div>
        </div>

        <div class="mx-4 mt-5 rounded-xl bg-white/5 px-3.5 py-3 ring-1 ring-inset ring-white/10">
            <p class="text-[10px] font-semibold uppercase tracking-wider text-slate-400">Sistem Anggaran Belanja</p>
            <p class="mt-1 text-xs leading-snug text-slate-300">Dinas Industri dan Perdagangan</p>
        </div>

        <nav class="flex-1 space-y-6 overflow-y-auto px-4 py-6">
            <div>
                <p class="px-3 text-[10px] font-semibold uppercase tracking-[0.16em] text-slate-500">Menu Utama</p>
                <div class="mt-2 space-y-1">
                    <x-sidebar-link :href="route('dashboard')" :active="request()->routeIs('dashboard')" icon="dashboard" @click="sidebar = false">Dashboard</x-sidebar-link>
                    @if (auth()->user()->isAdmin())
                        <x-sidebar-link :href="route('anggaran.index')" :active="request()->routeIs('anggaran.*')" icon="anggaran" @click="sidebar = false">Anggaran Belanja</x-sidebar-link>
                        <x-sidebar-link :href="route('rka.index')" :active="request()->routeIs('rka.*')" icon="rka" @click="sidebar = false">Data RKA</x-sidebar-link>
                    @endif
                    <x-sidebar-link :href="route('pencairan.index')" :active="request()->routeIs('pencairan.*')" icon="pencairan" @click="sidebar = false">Pencairan Dana</x-sidebar-link>
                    <x-sidebar-link :href="route('laporan.index')" :active="request()->routeIs('laporan.*')" icon="laporan" @click="sidebar = false">Laporan</x-sidebar-link>
                </div>
            </div>

            <div>
                <p class="px-3 text-[10px] font-semibold uppercase tracking-[0.16em] text-slate-500">Pengaturan</p>
                <div class="mt-2 space-y-1">
                    @if (auth()->user()->isAdmin())
                        <x-sidebar-link :href="route('bidang.index')" :active="request()->routeIs('bidang.*')" icon="bidang" @click="sidebar = false">Data Program</x-sidebar-link>
                    @endif
                    <x-sidebar-link :href="route('profile.edit')" :active="request()->routeIs('profile.*')" icon="user" @click="sidebar = false">Profil Saya</x-sidebar-link>
                </div>
            </div>
        </nav>

        <div class="border-t border-white/5 p-4">
            <div class="flex items-center gap-3 rounded-xl bg-white/5 px-3 py-2.5">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-emerald-500/20 text-sm font-bold text-emerald-300">
                    {{ strtoupper(substr(auth()->user()->name ?? 'A', 0, 1)) }}
                </span>
                <div class="min-w-0 flex-1">
                    <p class="truncate text-sm font-semibold text-white">{{ auth()->user()->name ?? 'Admin' }}</p>
                    <p class="text-[11px] text-slate-400">{{ auth()->user()->role?->label() ?? 'Administrator' }}</p>
                </div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" title="Keluar"
                            class="rounded-lg p-2 text-slate-400 transition hover:bg-white/10 hover:text-white">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0 0 13.5 3h-6a2.25 2.25 0 0 0-2.25 2.25v13.5A2.25 2.25 0 0 0 7.5 21h6a2.25 2.25 0 0 0 2.25-2.25V15m3 0 3-3m0 0-3-3m3 3H9" />
                        </svg>
                    </button>
                </form>
            </div>
        </div>
    </aside>

    <div id="app-shell" class="lg:pl-72">
        <header class="app-header sticky top-0 z-20 border-b border-slate-200 bg-white/80 backdrop-blur">
            <div class="flex h-16 items-center gap-3 px-4 md:px-8">
                <button type="button" @click="sidebar = true"
                        class="rounded-lg p-2 text-slate-500 transition hover:bg-slate-100 hover:text-slate-900 lg:hidden">
                    <span class="sr-only">Buka menu</span>
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                    </svg>
                </button>

                <div class="min-w-0 flex-1">
                    <h1 class="truncate text-base font-bold text-slate-900">@yield('title', 'Dashboard')</h1>
                    <p class="truncate text-xs text-slate-500">@yield('subtitle', 'Sistem Anggaran Belanja — Dinas Industri dan Perdagangan')</p>
                </div>

                <div class="hidden items-center gap-2 rounded-full border border-slate-200 bg-white px-3.5 py-2 text-xs font-medium text-slate-600 md:flex">
                    <svg class="h-4 w-4 text-slate-400" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5" />
                    </svg>
                    {{ now()->translatedFormat('d F Y') }}
                </div>
            </div>
        </header>

        <main class="px-4 py-6 md:px-8 md:py-8">
            @if (session('success'))
                <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 8000)" x-transition.opacity
                     class="mb-5 flex items-start gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                    <svg class="mt-0.5 h-5 w-5 shrink-0 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                    </svg>
                    <p class="flex-1">{{ session('success') }}</p>
                    <button type="button" @click="show = false" class="text-emerald-500 hover:text-emerald-700">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
            @endif

            @if (session('error'))
                <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 10000)" x-transition.opacity
                     class="mb-5 flex items-start gap-3 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                    <svg class="mt-0.5 h-5 w-5 shrink-0 text-rose-600" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" />
                    </svg>
                    <p class="flex-1">{{ session('error') }}</p>
                    <button type="button" @click="show = false" class="text-rose-500 hover:text-rose-700">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
            @endif

            @if ($errors->any())
                <div class="mb-5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                    <p class="font-semibold">Periksa kembali data yang Anda masukkan.</p>
                    <ul class="mt-1 list-disc space-y-0.5 pl-5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </main>
    </div>
</div>

@stack('scripts')
</body>
</html>
