@extends('layouts.app')

@section('title', 'Profil Saya')
@section('subtitle', 'Kelola informasi akun administrator')

@section('content')
    @php
        $tahunAktif = tahun_anggaran_aktif();
    @endphp

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <section class="card-panel p-6">
                <h2 class="text-base font-bold text-slate-900">Informasi Akun</h2>
                <p class="mt-1 text-sm text-slate-500">Perbarui nama dan alamat email yang digunakan untuk masuk ke sistem.</p>

                <form method="POST" action="{{ route('profile.update') }}" class="mt-5 max-w-xl space-y-4">
                    @csrf
                    @method('patch')

                    <div>
                        <label for="name" class="field-label">Nama</label>
                        <input type="text" name="name" id="name" value="{{ old('name', $user->name) }}"
                               required autocomplete="name" class="field-input">
                        @error('name')
                            <p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="email" class="field-label">Email</label>
                        <input type="email" name="email" id="email" value="{{ old('email', $user->email) }}"
                               required autocomplete="username" class="field-input">
                        @error('email')
                            <p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="pt-1">
                        <button type="submit" class="btn-primary">Simpan Perubahan</button>
                    </div>
                </form>
            </section>

            <section class="card-panel p-6">
                <h2 class="text-base font-bold text-slate-900">Ubah Kata Sandi</h2>
                <p class="mt-1 text-sm text-slate-500">Gunakan kata sandi yang panjang dan sulit ditebak agar akun tetap aman.</p>

                <form method="POST" action="{{ route('password.update') }}" class="mt-5 max-w-xl space-y-4">
                    @csrf
                    @method('put')

                    <div>
                        <label for="current_password" class="field-label">Kata Sandi Saat Ini</label>
                        <input type="password" name="current_password" id="current_password"
                               autocomplete="current-password" class="field-input">
                        @error('current_password')
                            <p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="password" class="field-label">Kata Sandi Baru</label>
                        <input type="password" name="password" id="password"
                               autocomplete="new-password" class="field-input">
                        @error('password')
                            <p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="password_confirmation" class="field-label">Konfirmasi Kata Sandi Baru</label>
                        <input type="password" name="password_confirmation" id="password_confirmation"
                               autocomplete="new-password" class="field-input">
                    </div>

                    <div class="pt-1">
                        <button type="submit" class="btn-primary">Perbarui Kata Sandi</button>
                    </div>
                </form>
            </section>
        </div>

        <aside class="space-y-6">
            <section class="card-panel p-6 text-center">
                <span class="mx-auto flex h-20 w-20 items-center justify-center rounded-full bg-gradient-to-br from-emerald-400 to-teal-600 text-3xl font-bold text-white shadow-lg shadow-emerald-900/20">
                    {{ strtoupper(substr($user->name, 0, 1)) }}
                </span>
                <p class="mt-4 text-base font-bold text-slate-900">{{ $user->name }}</p>
                <p class="text-sm text-slate-500">{{ $user->email }}</p>
                <span class="mt-3 inline-flex items-center gap-1.5 rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-700 ring-1 ring-inset ring-slate-200">
                    <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                    {{ $user->role?->label() ?? 'Administrator' }}
                </span>

                <dl class="mt-6 space-y-3 border-t border-slate-100 pt-5 text-left text-sm">
                    <div class="flex items-center justify-between gap-3">
                        <dt class="text-slate-500">Tahun Anggaran</dt>
                        <dd class="font-semibold text-slate-900">{{ $tahunAktif }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-3">
                        <dt class="text-slate-500">Terdaftar sejak</dt>
                        <dd class="font-semibold text-slate-900">{{ $user->created_at?->translatedFormat('d M Y') ?? '—' }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-3">
                        <dt class="text-slate-500">Peran</dt>
                        <dd class="font-semibold text-slate-900">{{ $user->role?->label() ?? 'Administrator' }}</dd>
                    </div>
                </dl>
            </section>

            <section class="rounded-2xl border border-amber-200 bg-amber-50 p-5">
                <h3 class="flex items-center gap-2 text-sm font-bold text-amber-800">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126ZM12 15.75h.008v.008H12v-.008Z" />
                    </svg>
                    Tips Keamanan
                </h3>
                <ul class="mt-2 list-disc space-y-1 pl-5 text-xs leading-relaxed text-amber-800">
                    <li>Ganti kata sandi bawaan sebelum sistem digunakan.</li>
                    <li>Jangan bagikan akun admin kepada pihak lain.</li>
                    <li>Selalu keluar setelah selesai menggunakan komputer bersama.</li>
                </ul>
            </section>
        </aside>
    </div>
@endsection
