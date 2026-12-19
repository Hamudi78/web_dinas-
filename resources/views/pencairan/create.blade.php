@extends('layouts.app')

@section('title', 'Pengajuan Pencairan')
@section('subtitle', 'Buat pengajuan pencairan anggaran baru')

@section('content')
    <div class="mb-5">
        <a href="{{ route('pencairan.index', ['tahun' => $tahun]) }}" class="text-xs font-semibold text-slate-500 hover:text-slate-800">&larr; Kembali ke daftar pencairan</a>
        <h2 class="mt-2 text-lg font-bold tracking-tight text-slate-900">Formulir Pengajuan Pencairan</h2>
        <p class="text-sm text-slate-500">Pastikan rekening dan jumlah pencairan sesuai dengan rencana belanja {{ $tahun }}.</p>
    </div>

    @if ($rekenings->isEmpty())
        <div class="card-panel">
            <x-empty-state title="Belum ada rekening anggaran" description="Tambahkan rekening anggaran terlebih dahulu sebelum membuat pengajuan pencairan.">
                <x-slot:action>
                    <a href="{{ route('anggaran.create', ['tahun' => $tahun]) }}" class="btn-emerald">Tambah Rekening Anggaran</a>
                </x-slot:action>
            </x-empty-state>
        </div>
    @else
        @php
            $tanggalDefault = (int) now()->year === $tahun ? now()->toDateString() : $tahun . '-01-01';
        @endphp

        <div class="grid gap-6 lg:grid-cols-3"
             x-data="{
                 info: { kode: '', pagu: 0, realisasi: 0, komitmen: 0, sisa: 0 },
                 open: false,
                 selectedId: {{ (int) old('rekening_id', $rekeningTerpilih) }},
                 selectedText: '',
                 rp(n) { return 'Rp ' + new Intl.NumberFormat('id-ID').format(Math.round(Number(n) || 0)); },
                 pilihRekening() {
                     const opt = this.$refs.rekening ? this.$refs.rekening.selectedOptions[0] : null;
                     this.selectedId = opt && opt.value ? Number(opt.value) : 0;
                     this.selectedText = opt && opt.value ? (opt.dataset.label || opt.textContent.trim()) : '';
                     if (!opt || !opt.value) {
                         this.info = { kode: '', pagu: 0, realisasi: 0, komitmen: 0, sisa: 0 };
                         return;
                     }
                     this.info = {
                         kode: opt.dataset.kode || '',
                         pagu: Number(opt.dataset.pagu || 0),
                         realisasi: Number(opt.dataset.realisasi || 0),
                         komitmen: Number(opt.dataset.komitmen || 0),
                         sisa: Number(opt.dataset.sisa || 0),
                     };
                 },
                 pilihOpsi(id) {
                     if (!this.$refs.rekening) return;
                     this.$refs.rekening.value = String(id);
                     this.pilihRekening();
                     this.open = false;
                     if (this.$refs.trigger) this.$refs.trigger.focus();
                 }
             }"
             x-init="$nextTick(() => pilihRekening())">

            <form method="POST" action="{{ route('pencairan.store') }}" class="space-y-5 lg:col-span-2">
                @csrf

                <div class="card-panel space-y-5 p-5 md:p-6">
                    <div class="flex items-center justify-between gap-3">
                        <div>
                            <h3 class="text-base font-semibold text-slate-900">Informasi Pencairan</h3>
                            <p class="text-sm text-slate-500">Semua kolom bertanda bintang wajib diisi.</p>
                        </div>
                        <span class="rounded-full bg-amber-50 px-3 py-1 text-xs font-semibold text-amber-700 ring-1 ring-inset ring-amber-600/10">Status awal: Diajukan</span>
                    </div>

                    <div>
                        <label for="rekening_trigger" class="field-label">Rekening Belanja <span class="text-rose-500">*</span></label>
                        <div class="relative" @click.outside="open = false" @keydown.escape.window="open = false">
                            <select id="rekening_id" name="rekening_id" x-ref="rekening" @change="pilihRekening()"
                                    class="hidden" tabindex="-1" aria-hidden="true">
                                <option value="">— Pilih rekening belanja —</option>
                                @foreach ($rekenings->groupBy(fn ($r) => $r->bidang->nama) as $namaBidang => $daftar)
                                    <optgroup label="{{ $namaBidang }}">
                                        @foreach ($daftar as $rekening)
                                            <option value="{{ $rekening->id }}"
                                                    data-label="{{ $rekening->kode_rekening }} — {{ $rekening->uraian }}"
                                                    data-kode="{{ $rekening->kode_rekening }}"
                                                    data-pagu="{{ $rekening->pagu_anggaran }}"
                                                    data-realisasi="{{ $rekening->realisasi }}"
                                                    data-komitmen="{{ $rekening->komitmen }}"
                                                    data-sisa="{{ $rekening->sisa_dapat_diajukan }}"
                                                    @selected((string) old('rekening_id', $rekeningTerpilih) === (string) $rekening->id)
                                                    @disabled($rekening->sisa_dapat_diajukan <= 0 && (string) old('rekening_id', $rekeningTerpilih) !== (string) $rekening->id)>
                                                {{ $rekening->kode_rekening }} — {{ $rekening->uraian }} (sisa {{ rupiah($rekening->sisa_dapat_diajukan) }})
                                            </option>
                                        @endforeach
                                    </optgroup>
                                @endforeach
                            </select>

                            <button type="button" id="rekening_trigger" x-ref="trigger" @click="open = !open"
                                    aria-haspopup="listbox" x-bind:aria-expanded="open" x-bind:title="selectedText"
                                    class="field-input flex w-full items-center justify-between gap-2 border px-3 py-2.5 text-left">
                                <span class="truncate" x-bind:class="selectedText ? 'text-slate-900' : 'text-slate-400'"
                                      x-text="selectedText || '— Pilih rekening belanja —'"></span>
                                <svg class="h-4 w-4 shrink-0 text-slate-400 transition" x-bind:class="open ? 'rotate-180' : ''"
                                     fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" />
                                </svg>
                            </button>

                            <div x-show="open" x-cloak role="listbox" aria-label="Rekening belanja"
                                 class="absolute z-30 mt-1 max-h-72 w-full overflow-y-auto rounded-xl border border-slate-200 bg-white p-1.5 shadow-xl">
                                @foreach ($rekenings->groupBy(fn ($r) => $r->bidang->nama) as $namaBidang => $daftar)
                                    <div role="group" aria-label="{{ $namaBidang }}">
                                        <p class="px-3 pb-1 pt-2 text-[10px] font-semibold uppercase tracking-wider text-slate-400">{{ $namaBidang }}</p>
                                        @foreach ($daftar as $rekening)
                                            <button type="button" role="option"
                                                    @click="pilihOpsi({{ $rekening->id }})"
                                                    x-bind:aria-selected="selectedId === {{ $rekening->id }}"
                                                    x-bind:class="selectedId === {{ $rekening->id }} ? 'bg-emerald-50 ring-1 ring-inset ring-emerald-600/20' : ''"
                                                    @disabled($rekening->sisa_dapat_diajukan <= 0 && (string) old('rekening_id', $rekeningTerpilih) !== (string) $rekening->id)
                                                    class="block w-full rounded-lg px-3 py-2 text-left transition hover:bg-emerald-50 disabled:cursor-not-allowed disabled:opacity-40">
                                                <span class="block whitespace-normal break-words text-sm font-medium leading-snug text-slate-800">
                                                    {{ $rekening->kode_rekening }} — {{ $rekening->uraian }}
                                                </span>
                                                <span class="mt-0.5 block text-xs text-slate-500">
                                                    Sisa dapat diajukan {{ rupiah($rekening->sisa_dapat_diajukan) }} · Pagu {{ rupiah($rekening->pagu_anggaran) }}
                                                </span>
                                            </button>
                                        @endforeach
                                    </div>
                                @endforeach
                            </div>
                        </div>
                        @error('rekening_id') <p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div class="grid gap-5 sm:grid-cols-2">
                        <div>
                            <label for="tanggal" class="field-label">Tanggal Pengajuan <span class="text-rose-500">*</span></label>
                            <input id="tanggal" name="tanggal" type="date" required
                                   value="{{ old('tanggal', $tanggalDefault) }}" class="field-input">
                            @error('tanggal') <p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="jumlah" class="field-label">Jumlah Pencairan <span class="text-rose-500">*</span></label>
                            <div class="relative">
                                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-sm font-medium text-slate-500">Rp</span>
                                <input id="jumlah" name="jumlah" type="text" required inputmode="numeric" data-rupiah
                                       value="{{ old('jumlah') }}" class="field-input pl-11 font-semibold tabular-nums" placeholder="0">
                            </div>
                            @error('jumlah') <p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div>
                        <label for="penerima" class="field-label">Nama Penerima <span class="text-rose-500">*</span></label>
                        <input id="penerima" name="penerima" type="text" required maxlength="150"
                               value="{{ old('penerima') }}" class="field-input" placeholder="Nama penerima / penyedia">
                        @error('penerima') <p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="keperluan" class="field-label">Keperluan / Uraian Belanja <span class="text-rose-500">*</span></label>
                        <textarea id="keperluan" name="keperluan" rows="3" required maxlength="2000"
                                  class="field-input" placeholder="Jelaskan rincian penggunaan dana...">{{ old('keperluan') }}</textarea>
                        @error('keperluan') <p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="catatan" class="field-label">Catatan Tambahan <span class="font-normal text-slate-400">(opsional)</span></label>
                        <textarea id="catatan" name="catatan" rows="2" maxlength="1000"
                                  class="field-input" placeholder="Catatan untuk pemeriksa atau bendahara...">{{ old('catatan') }}</textarea>
                        @error('catatan') <p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2">
                    <a href="{{ route('pencairan.index', ['tahun' => $tahun]) }}" class="btn-secondary">Batal</a>
                    <button type="submit" class="btn-emerald">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 12 3.269 3.125A59.769 59.769 0 0 1 21.485 12 59.768 59.768 0 0 1 3.27 20.875L5.999 12Zm0 0h7.5" />
                        </svg>
                        Kirim Pengajuan
                    </button>
                </div>
            </form>

            <aside class="space-y-4">
                <div class="card-panel p-5">
                    <div class="flex items-center justify-between">
                        <h3 class="text-sm font-semibold text-slate-900">Saldo Rekening Terpilih</h3>
                        <span class="rounded-full bg-slate-100 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wider text-slate-500">Live</span>
                    </div>
                    <p class="mt-2 truncate text-xs font-medium text-slate-500" x-text="info.kode || 'Belum ada rekening dipilih'"></p>

                    <dl class="mt-4 space-y-2.5 text-sm">
                        <div class="flex items-center justify-between gap-3">
                            <dt class="text-slate-500">Pagu anggaran</dt>
                            <dd class="font-semibold tabular-nums text-slate-900" x-text="rp(info.pagu)"></dd>
                        </div>
                        <div class="flex items-center justify-between gap-3">
                            <dt class="text-slate-500">Dana dicairkan</dt>
                            <dd class="font-medium tabular-nums text-emerald-700" x-text="rp(info.realisasi)"></dd>
                        </div>
                        <div class="flex items-center justify-between gap-3">
                            <dt class="text-slate-500">Komitmen berjalan</dt>
                            <dd class="font-medium tabular-nums text-amber-600" x-text="rp(info.komitmen)"></dd>
                        </div>
                    </dl>

                    <div class="mt-4 rounded-xl bg-emerald-50 p-4 ring-1 ring-inset ring-emerald-600/10">
                        <p class="text-[10px] font-semibold uppercase tracking-wider text-emerald-700">Sisa dapat diajukan</p>
                        <p class="mt-1 text-xl font-bold tabular-nums text-emerald-800" x-text="rp(info.sisa)"></p>
                    </div>

                    <p class="mt-3 text-[11px] leading-relaxed text-slate-500">
                        Jumlah pengajuan tidak boleh melebihi sisa anggaran yang dapat diajukan.
                    </p>
                </div>

                <div class="card-panel p-5">
                    <h3 class="text-sm font-semibold text-slate-900">Alur Pencairan</h3>
                    <ol class="mt-4 space-y-4">
                        <li class="flex gap-3">
                            <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-amber-100 text-[11px] font-bold text-amber-700">1</span>
                            <div>
                                <p class="text-sm font-medium text-slate-800">Pengajuan dibuat</p>
                                <p class="text-xs leading-relaxed text-slate-500">Dana dicatat sebagai komitmen dan menunggu verifikasi bendahara.</p>
                            </div>
                        </li>
                        <li class="flex gap-3">
                            <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-indigo-100 text-[11px] font-bold text-indigo-700">2</span>
                            <div>
                                <p class="text-sm font-medium text-slate-800">Verifikasi bendahara</p>
                                <p class="text-xs leading-relaxed text-slate-500">Bendahara memeriksa kelengkapan berkas dan kesesuaian rincian.</p>
                            </div>
                        </li>
                        <li class="flex gap-3">
                            <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-sky-100 text-[11px] font-bold text-sky-700">3</span>
                            <div>
                                <p class="text-sm font-medium text-slate-800">Persetujuan kepala dinas</p>
                                <p class="text-xs leading-relaxed text-slate-500">Kepala Dinas menyetujui atau menolak dengan alasan di lapangan.</p>
                            </div>
                        </li>
                        <li class="flex gap-3">
                            <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-emerald-100 text-[11px] font-bold text-emerald-700">4</span>
                            <div>
                                <p class="text-sm font-medium text-slate-800">Dana dicairkan</p>
                                <p class="text-xs leading-relaxed text-slate-500">Bendahara mencatat pencairan dan saldo rekening berkurang.</p>
                            </div>
                        </li>
                    </ol>
                </div>
            </aside>
        </div>
    @endif
@endsection
