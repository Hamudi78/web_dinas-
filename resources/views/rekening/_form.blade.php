@props(['rekening' => null, 'tahunDefault' => null])

@php($tahunDefault = $tahunDefault ?? tahun_anggaran_aktif())

<div class="grid gap-5 md:grid-cols-2">
    <div>
        <label for="bidang_id" class="field-label">Program <span class="text-rose-500">*</span></label>
        <select id="bidang_id" name="bidang_id" required class="field-input">
            <option value="">— Pilih program —</option>
            @foreach ($bidangs as $bidang)
                <option value="{{ $bidang->id }}" @selected((string) old('bidang_id', $rekening?->bidang_id) === (string) $bidang->id)>
                    {{ $bidang->nama }}
                </option>
            @endforeach
        </select>
        @error('bidang_id') <p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p> @enderror
    </div>

    <div>
        <label for="kode_rekening" class="field-label">Kode Rekening <span class="text-rose-500">*</span></label>
        <input id="kode_rekening" name="kode_rekening" type="text" required maxlength="30"
               value="{{ old('kode_rekening', $rekening?->kode_rekening) }}"
               class="field-input tabular-nums" placeholder="5.1.02.01.01.0001">
        @error('kode_rekening') <p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p> @enderror
    </div>

    <div class="md:col-span-2">
        <label for="uraian" class="field-label">Uraian Rekening <span class="text-rose-500">*</span></label>
        <input id="uraian" name="uraian" type="text" required maxlength="255"
               value="{{ old('uraian', $rekening?->uraian) }}"
               class="field-input" placeholder="Contoh: Belanja Alat Tulis Kantor">
        @error('uraian') <p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p> @enderror
    </div>

    <div>
        <label for="sumber_dana" class="field-label">Sumber Dana <span class="text-rose-500">*</span></label>
        <input id="sumber_dana" name="sumber_dana" type="text" required maxlength="50" list="sumber-dana-options"
               value="{{ old('sumber_dana', $rekening?->sumber_dana ?? 'APBD') }}"
               class="field-input" placeholder="APBD">
        <datalist id="sumber-dana-options">
            <option value="APBD"></option>
            <option value="APBD-P"></option>
            <option value="DAU"></option>
            <option value="DAK"></option>
            <option value="DBH"></option>
            <option value="BLUD"></option>
        </datalist>
        @error('sumber_dana') <p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p> @enderror
    </div>

    <div>
        <label for="tahun" class="field-label">Tahun Anggaran <span class="text-rose-500">*</span></label>
        <input id="tahun" name="tahun" type="number" required min="2020" max="2100"
               value="{{ old('tahun', $rekening?->tahun ?? $tahunDefault) }}"
               class="field-input tabular-nums">
        @error('tahun') <p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p> @enderror
    </div>

    <div class="md:col-span-2">
        <label for="pagu_anggaran" class="field-label">Pagu Anggaran <span class="text-rose-500">*</span></label>
        <div class="relative">
            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-sm font-medium text-slate-500">Rp</span>
            <input id="pagu_anggaran" name="pagu_anggaran" type="text" required inputmode="numeric" data-rupiah
                   value="{{ old('pagu_anggaran', $rekening?->pagu_anggaran !== null ? (int) $rekening->pagu_anggaran : null) }}"
                   class="field-input pl-11 text-base font-semibold tabular-nums" placeholder="0">
        </div>
        <p class="mt-1.5 text-xs text-slate-500">Masukkan nominal tanpa tanda titik. Pemisah ribuan otomatis ditambahkan.</p>
        @error('pagu_anggaran') <p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p> @enderror
    </div>

    <div class="md:col-span-2">
        <label for="keterangan" class="field-label">Keterangan <span class="font-normal text-slate-400">(opsional)</span></label>
        <textarea id="keterangan" name="keterangan" rows="3" class="field-input" placeholder="Catatan tambahan mengenai rekening ini...">{{ old('keterangan', $rekening?->keterangan) }}</textarea>
        @error('keterangan') <p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p> @enderror
    </div>
</div>
