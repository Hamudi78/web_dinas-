@extends('layouts.app')

@section('title', 'Detail Pencairan')
@section('subtitle', $pencairan->nomor_bukti)

@section('content')
    @php
        $statusValue = $pencairan->status->value;
        $ditolak = $statusValue === 'ditolak';
        $diverifikasi = $statusValue !== 'diajukan';
        $disetujui = in_array($statusValue, ['disetujui', 'dicairkan'], true);
        $dicairkan = $statusValue === 'dicairkan';
        $riwayatVerifikasi = $pencairan->histories->first(fn ($h) => $h->status->value === 'diverifikasi');
        $riwayatTolak = $pencairan->histories->first(fn ($h) => $h->status->value === 'ditolak');
    @endphp

    <div class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <a href="{{ route('pencairan.index', ['tahun' => $pencairan->rekening->tahun]) }}" class="text-xs font-semibold text-slate-500 hover:text-slate-800">&larr; Kembali ke daftar pencairan</a>
                <div class="mt-2 flex flex-wrap items-center gap-2.5">
                    <h2 class="text-xl font-bold tracking-tight text-slate-900">{{ $pencairan->nomor_bukti }}</h2>
                    <x-status-badge :status="$pencairan->status" />
                </div>
                <p class="mt-1 text-sm text-slate-500">Diajukan {{ $pencairan->tanggal->translatedFormat('d F Y') }} oleh {{ $pencairan->creator->name }}</p>
            </div>

            <div class="flex items-center gap-2 no-print">
                <a href="{{ route('pencairan.index', ['tahun' => $pencairan->rekening->tahun]) }}" class="btn-secondary">Daftar Pencairan</a>
                <button type="button" onclick="window.print()" class="btn-primary">Cetak</button>
            </div>
        </div>

        <div class="grid gap-6 lg:grid-cols-3">
            <div class="space-y-6 lg:col-span-2">
                <div class="card-panel print-card p-5 md:p-6">
                    <div class="flex flex-wrap items-start justify-between gap-4 border-b border-slate-100 pb-5">
                        <div>
                            <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Jumlah Pencairan</p>
                            <p class="mt-1 text-3xl font-bold tracking-tight text-slate-900 tabular-nums">{{ rupiah($pencairan->jumlah) }}</p>
                            <p class="mt-1 text-sm text-slate-500">{{ $pencairan->keperluan }}</p>
                        </div>
                        <x-status-badge :status="$pencairan->status" class="text-sm" />
                    </div>

                    <dl class="mt-5 grid gap-5 sm:grid-cols-2">
                        <div>
                            <dt class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Rekening Belanja</dt>
                            <dd class="mt-1 text-sm font-semibold text-slate-800">{{ $pencairan->rekening->uraian }}</dd>
                            <dd class="text-xs text-slate-500">{{ $pencairan->rekening->kode_rekening }}</dd>
                        </div>
                        <div>
                            <dt class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Program</dt>
                            <dd class="mt-1 text-sm font-medium text-slate-800">{{ $pencairan->rekening->bidang->nama }}</dd>
                            <dd class="text-xs text-slate-500">Sumber dana {{ $pencairan->rekening->sumber_dana }}</dd>
                        </div>
                        <div>
                            <dt class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Penerima</dt>
                            <dd class="mt-1 text-sm font-medium text-slate-800">{{ $pencairan->penerima }}</dd>
                        </div>
                        <div>
                            <dt class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Tanggal Pengajuan</dt>
                            <dd class="mt-1 text-sm font-medium text-slate-800">{{ $pencairan->tanggal->translatedFormat('d F Y') }}</dd>
                        </div>
                        <div>
                            <dt class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Tanggal Pencairan</dt>
                            <dd class="mt-1 text-sm font-medium text-slate-800">
                                {{ $pencairan->tanggal_pencairan ? $pencairan->tanggal_pencairan->translatedFormat('d F Y') : '—' }}
                            </dd>
                        </div>
                        <div>
                            <dt class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Diajukan Oleh</dt>
                            <dd class="mt-1 text-sm font-medium text-slate-800">{{ $pencairan->creator->name }}</dd>
                        </div>
                        @if ($pencairan->verified_at)
                            <div>
                                <dt class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Diverifikasi Oleh</dt>
                                <dd class="mt-1 text-sm font-medium text-slate-800">{{ $pencairan->verifier->name }}</dd>
                                <dd class="text-xs text-slate-500">{{ $pencairan->verified_at->translatedFormat('d F Y, H:i') }}</dd>
                            </div>
                        @endif
                        @if ($pencairan->approved_at)
                            <div>
                                <dt class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Disetujui Oleh</dt>
                                <dd class="mt-1 text-sm font-medium text-slate-800">{{ $pencairan->approver->name }}</dd>
                                <dd class="text-xs text-slate-500">{{ $pencairan->approved_at->translatedFormat('d F Y, H:i') }}</dd>
                            </div>
                        @endif
                        <div class="sm:col-span-2">
                            <dt class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Keperluan</dt>
                            <dd class="mt-1 whitespace-pre-line text-sm leading-relaxed text-slate-700">{{ $pencairan->keperluan }}</dd>
                        </div>
                        @if ($pencairan->catatan)
                            <div class="sm:col-span-2">
                                <dt class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Catatan Pengajuan</dt>
                                <dd class="mt-1 whitespace-pre-line rounded-xl bg-slate-50 p-3 text-sm leading-relaxed text-slate-600">{{ $pencairan->catatan }}</dd>
                            </div>
                        @endif
                    </dl>
                </div>

                <div class="card-panel p-5 md:p-6">
                    <div class="flex items-center justify-between">
                        <h3 class="text-base font-semibold text-slate-900">Riwayat Proses</h3>
                        <span class="text-xs text-slate-500">{{ $pencairan->histories->count() }} catatan</span>
                    </div>

                    <div class="relative mt-5 space-y-6 before:absolute before:bottom-2 before:left-[7px] before:top-2 before:w-px before:bg-slate-200">
                        @foreach ($pencairan->histories as $riwayat)
                            <div class="relative flex gap-4">
                                <span class="relative z-10 mt-1 flex h-4 w-4 shrink-0 items-center justify-center rounded-full {{ $riwayat->status->dotClasses() }} ring-4 ring-white"></span>
                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <x-status-badge :status="$riwayat->status" />
                                        <span class="text-xs text-slate-400">{{ $riwayat->created_at->translatedFormat('d M Y, H:i') }}</span>
                                    </div>
                                    <p class="mt-1.5 text-sm text-slate-700">{{ $riwayat->catatan ?? '—' }}</p>
                                    <p class="mt-0.5 text-xs text-slate-400">oleh {{ $riwayat->user->name }}</p>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            <div class="space-y-4 no-print">
                <div class="card-panel p-5">
                    <h3 class="text-base font-semibold text-slate-900">Proses Pencairan</h3>
                    <p class="mt-0.5 text-xs text-slate-500">Status saat ini: <span class="font-semibold text-slate-700">{{ $pencairan->status->label() }}</span></p>

                    @if ($errors->has('status') || $errors->has('catatan') || $errors->has('tanggal_pencairan'))
                        <div class="mt-3 rounded-xl border border-rose-200 bg-rose-50 p-3 text-xs text-rose-700">
                            @foreach (['status', 'catatan', 'tanggal_pencairan'] as $kolom)
                                @foreach ($errors->get($kolom) as $pesan)
                                    <p>{{ $pesan }}</p>
                                @endforeach
                            @endforeach
                        </div>
                    @endif

                    @if ($statusValue === 'diajukan')
                        @if (auth()->user()->isBendahara())
                            <div class="mt-4 rounded-xl bg-amber-50 p-3 text-xs leading-relaxed text-amber-800 ring-1 ring-inset ring-amber-600/10">
                                Periksa kelengkapan berkas, kesesuaian kode rekening, dan rincian penggunaan dana sebelum meneruskan pengajuan ke Kepala Dinas.
                            </div>
                            <form method="POST" action="{{ route('pencairan.verifikasi', $pencairan) }}" class="mt-4 space-y-3">
                                @csrf
                                <div>
                                    <label for="catatan_verifikasi" class="field-label text-xs">Catatan hasil verifikasi <span class="font-normal text-slate-400">(opsional)</span></label>
                                    <textarea id="catatan_verifikasi" name="catatan" rows="3" maxlength="1000"
                                              class="field-input" placeholder="Contoh: Berkas lengkap dan rincian sesuai dengan RKA.">{{ old('catatan') }}</textarea>
                                </div>
                                <button type="submit" class="btn-emerald w-full">Verifikasi &amp; Teruskan</button>
                            </form>
                        @else
                            <div class="mt-4 rounded-xl bg-amber-50 p-4 text-sm leading-relaxed text-amber-800 ring-1 ring-inset ring-amber-600/10">
                                <p class="font-semibold">Menunggu verifikasi Bendahara</p>
                                <p class="mt-1 text-xs">Pengajuan akan diteruskan ke Kepala Dinas setelah diperiksa oleh Bendahara Keuangan.</p>
                            </div>
                        @endif
                    @elseif ($statusValue === 'diverifikasi')
                        @if (auth()->user()->isKepalaDinas())
                            <div class="mt-4 rounded-xl bg-indigo-50 p-3 text-xs leading-relaxed text-indigo-800 ring-1 ring-inset ring-indigo-600/10">
                                Sudah diverifikasi {{ $pencairan->verified_at?->translatedFormat('d M Y, H:i') }} oleh {{ $pencairan->verifier->name }}.
                            </div>

                            <div class="mt-4" x-data="{ aksi: 'setujui' }">
                                <div class="grid grid-cols-2 gap-1 rounded-xl bg-slate-100 p-1">
                                    <button type="button" @click="aksi = 'setujui'"
                                            :class="aksi === 'setujui' ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-500 hover:text-slate-700'"
                                            class="rounded-lg px-3 py-2 text-xs font-semibold transition">Setujui</button>
                                    <button type="button" @click="aksi = 'tolak'"
                                            :class="aksi === 'tolak' ? 'bg-white text-rose-600 shadow-sm' : 'text-slate-500 hover:text-slate-700'"
                                            class="rounded-lg px-3 py-2 text-xs font-semibold transition">Tolak</button>
                                </div>

                                <form method="POST" action="{{ route('pencairan.setujui', $pencairan) }}" class="mt-4 space-y-3"
                                      x-show="aksi === 'setujui'">
                                    @csrf
                                    <div>
                                        <label for="catatan_setujui" class="field-label text-xs">Catatan persetujuan <span class="font-normal text-slate-400">(opsional)</span></label>
                                        <textarea id="catatan_setujui" name="catatan" rows="2" maxlength="1000"
                                                  class="field-input" placeholder="Contoh: Disetujui, silakan dicairkan.">{{ old('catatan') }}</textarea>
                                    </div>
                                    <button type="submit" class="btn-emerald w-full">Setujui Pencairan</button>
                                </form>

                                <form method="POST" action="{{ route('pencairan.tolak', $pencairan) }}" class="mt-4 space-y-3"
                                      x-show="aksi === 'tolak'" x-cloak
                                      onsubmit="return confirm('Tolak pengajuan pencairan ini?')">
                                    @csrf
                                    <div>
                                        <label for="catatan_tolak" class="field-label text-xs">Alasan penolakan <span class="text-rose-500">*</span></label>
                                        <textarea id="catatan_tolak" name="catatan" rows="3" required minlength="5" maxlength="1000"
                                                  class="field-input" placeholder="Jelaskan alasan penolakan sesuai kondisi di lapangan...">{{ old('catatan') }}</textarea>
                                        <p class="mt-1 text-[11px] text-slate-500">Alasan wajib diisi dan akan tercatat pada riwayat pencairan.</p>
                                    </div>
                                    <button type="submit" class="btn-danger w-full">Tolak Pengajuan</button>
                                </form>
                            </div>
                        @else
                            <div class="mt-4 rounded-xl bg-indigo-50 p-4 text-sm leading-relaxed text-indigo-800 ring-1 ring-inset ring-indigo-600/10">
                                <p class="font-semibold">Menunggu persetujuan Kepala Dinas</p>
                                <p class="mt-1 text-xs">
                                    Diverifikasi {{ $pencairan->verified_at?->translatedFormat('d M Y, H:i') }} oleh {{ $pencairan->verifier->name }}.
                                </p>
                            </div>
                        @endif
                    @elseif ($statusValue === 'disetujui')
                        <div class="mt-4 space-y-2">
                            <div class="rounded-xl bg-indigo-50 p-3 text-xs leading-relaxed text-indigo-800 ring-1 ring-inset ring-indigo-600/10">
                                Diverifikasi {{ $pencairan->verified_at?->translatedFormat('d M Y, H:i') }} oleh {{ $pencairan->verifier->name }}.
                            </div>
                            <div class="rounded-xl bg-sky-50 p-3 text-xs leading-relaxed text-sky-800 ring-1 ring-inset ring-sky-600/10">
                                Disetujui {{ $pencairan->approved_at?->translatedFormat('d M Y, H:i') }} oleh {{ $pencairan->approver->name }}.
                            </div>
                        </div>

                        @if (auth()->user()->isBendahara())
                            <form method="POST" action="{{ route('pencairan.cairkan', $pencairan) }}" class="mt-4 space-y-3">
                                @csrf
                                <div>
                                    <label for="tanggal_pencairan" class="field-label text-xs">Tanggal Pencairan <span class="text-rose-500">*</span></label>
                                    <input id="tanggal_pencairan" name="tanggal_pencairan" type="date" required
                                           value="{{ old('tanggal_pencairan', now()->toDateString()) }}" class="field-input">
                                </div>
                                <div>
                                    <label for="catatan_cair" class="field-label text-xs">Catatan <span class="font-normal text-slate-400">(opsional)</span></label>
                                    <textarea id="catatan_cair" name="catatan" rows="2" maxlength="1000"
                                              class="field-input" placeholder="Contoh: Transfer via bank daerah.">{{ old('catatan') }}</textarea>
                                </div>
                                <button type="submit" class="btn-emerald w-full">Cairkan Dana</button>
                            </form>
                        @else
                            <div class="mt-4 rounded-xl bg-sky-50 p-4 text-sm leading-relaxed text-sky-800 ring-1 ring-inset ring-sky-600/10">
                                <p class="font-semibold">Menunggu pencairan</p>
                                <p class="mt-1 text-xs">Dana akan dicairkan oleh Bendahara Keuangan.</p>
                            </div>
                        @endif
                    @elseif ($statusValue === 'dicairkan')
                        <div class="mt-4 rounded-xl bg-emerald-50 p-4 text-sm leading-relaxed text-emerald-800 ring-1 ring-inset ring-emerald-600/10">
                            <p class="font-semibold">Dana sudah dicairkan</p>
                            <p class="mt-1 text-xs">
                                Dicairkan {{ $pencairan->disbursed_at?->translatedFormat('d M Y, H:i') }}
                                oleh {{ $pencairan->disburser->name }}
                                @if ($pencairan->tanggal_pencairan)
                                    · tanggal pencairan {{ $pencairan->tanggal_pencairan->translatedFormat('d M Y') }}
                                @endif
                            </p>
                        </div>
                    @else
                        <div class="mt-4 rounded-xl bg-rose-50 p-4 text-sm leading-relaxed text-rose-800 ring-1 ring-inset ring-rose-600/10">
                            <p class="font-semibold">Pengajuan ditolak</p>
                            <p class="mt-1 text-xs">
                                {{ $riwayatTolak?->created_at?->translatedFormat('d M Y, H:i') }}
                                oleh {{ $riwayatTolak?->user?->name ?? 'Sistem' }}
                            </p>
                            @if ($riwayatTolak?->catatan)
                                <p class="mt-2 rounded-lg bg-white/60 p-2 text-xs">{{ $riwayatTolak->catatan }}</p>
                            @endif
                        </div>
                    @endif

                    <div class="mt-5 border-t border-slate-100 pt-4">
                        <h4 class="text-xs font-semibold uppercase tracking-wider text-slate-400">Tahapan</h4>
                        <div class="relative mt-3 space-y-4 before:absolute before:bottom-1 before:left-[7px] before:top-2 before:w-px before:bg-slate-200">
                            <div class="relative flex gap-3">
                                <span class="relative z-10 mt-1 flex h-4 w-4 shrink-0 items-center justify-center rounded-full bg-emerald-500 ring-4 ring-white"></span>
                                <div>
                                    <p class="text-xs font-semibold text-slate-800">Pengajuan dibuat</p>
                                    <p class="text-[11px] text-slate-500">{{ $pencairan->tanggal->translatedFormat('d M Y') }} · {{ $pencairan->creator->name }}</p>
                                </div>
                            </div>
                            <div class="relative flex gap-3">
                                <span class="relative z-10 mt-1 flex h-4 w-4 shrink-0 items-center justify-center rounded-full ring-4 ring-white {{ $diverifikasi ? 'bg-emerald-500' : 'bg-slate-200' }}"></span>
                                <div>
                                    <p class="text-xs font-semibold text-slate-800">Verifikasi Bendahara</p>
                                    <p class="text-[11px] text-slate-500">
                                        @if ($diverifikasi)
                                            {{ $pencairan->verified_at?->translatedFormat('d M Y') }} · {{ $pencairan->verifier->name }}
                                        @else
                                            Menunggu verifikasi bendahara
                                        @endif
                                    </p>
                                </div>
                            </div>
                            <div class="relative flex gap-3">
                                <span class="relative z-10 mt-1 flex h-4 w-4 shrink-0 items-center justify-center rounded-full ring-4 ring-white {{ $ditolak ? 'bg-rose-500' : ($disetujui ? 'bg-emerald-500' : 'bg-slate-200') }}"></span>
                                <div>
                                    <p class="text-xs font-semibold text-slate-800">{{ $ditolak ? 'Ditolak Kepala Dinas' : 'Persetujuan Kepala Dinas' }}</p>
                                    <p class="text-[11px] text-slate-500">
                                        @if ($ditolak)
                                            {{ $riwayatTolak?->created_at?->translatedFormat('d M Y') }}
                                        @elseif ($disetujui)
                                            {{ $pencairan->approved_at?->translatedFormat('d M Y') }} · {{ $pencairan->approver->name }}
                                        @else
                                            Menunggu persetujuan
                                        @endif
                                    </p>
                                </div>
                            </div>
                            <div class="relative flex gap-3">
                                <span class="relative z-10 mt-1 flex h-4 w-4 shrink-0 items-center justify-center rounded-full ring-4 ring-white {{ $dicairkan ? 'bg-emerald-500' : 'bg-slate-200' }}"></span>
                                <div>
                                    <p class="text-xs font-semibold text-slate-800">Pencairan dana</p>
                                    <p class="text-[11px] text-slate-500">
                                        @if ($dicairkan)
                                            {{ $pencairan->tanggal_pencairan?->translatedFormat('d M Y') }} · {{ $pencairan->disburser->name }}
                                        @elseif ($ditolak)
                                            Tidak dilanjutkan
                                        @else
                                            Belum dicairkan
                                        @endif
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card-panel p-5">
                    <h3 class="text-sm font-semibold text-slate-900">Saldo Rekening</h3>
                    <dl class="mt-3 space-y-2 text-sm">
                        <div class="flex items-center justify-between gap-3">
                            <dt class="text-slate-500">Pagu anggaran</dt>
                            <dd class="font-medium tabular-nums text-slate-800">{{ rupiah($pencairan->rekening->pagu_anggaran) }}</dd>
                        </div>
                        <div class="flex items-center justify-between gap-3">
                            <dt class="text-slate-500">Sisa saat ini</dt>
                            <dd class="font-semibold tabular-nums {{ $sisaRekening <= 0 ? 'text-rose-600' : 'text-emerald-700' }}">{{ rupiah($sisaRekening) }}</dd>
                        </div>
                    </dl>
                    <p class="mt-3 text-[11px] leading-relaxed text-slate-500">Sisa dihitung dari pagu dikurangi seluruh dana yang sudah dicairkan.</p>
                    @if (auth()->user()->isAdmin())
                        <a href="{{ route('anggaran.edit', $pencairan->rekening) }}" class="mt-2 inline-block text-xs font-semibold text-emerald-700 hover:text-emerald-800">Lihat rekening &rarr;</a>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
