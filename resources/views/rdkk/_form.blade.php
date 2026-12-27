@php
    $kelasIsian = 'w-full rounded-md border border-stone-300 bg-white px-3 py-2 focus:border-green-600 focus:outline-none focus:ring-1 focus:ring-green-600';
@endphp

<div>
    <label for="tahun" class="mb-1 block text-sm font-medium">Tahun RDKK <span class="text-red-600">*</span></label>
    <input id="tahun" name="tahun" type="number" min="2020" max="2100" required value="{{ old('tahun', $rdkk->tahun) }}" class="{{ $kelasIsian }}">
    @error('tahun')
        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
    @enderror
</div>

<div>
    <label for="kios_id" class="mb-1 block text-sm font-medium">Kios (titik serah)</label>
    <select id="kios_id" name="kios_id" class="{{ $kelasIsian }}">
        <option value="">— Belum diketahui —</option>
        @foreach ($daftarKios as $kios)
            <option value="{{ $kios->id }}" @selected((string) old('kios_id', $rdkk->kios_id) === (string) $kios->id)>{{ $kios->label() }}</option>
        @endforeach
    </select>
    <p class="mt-1 text-xs text-stone-500">Sesuai yang tercantum pada cetakan e-RDKK. Kios ditunjuk oleh BUMN Pupuk, bukan oleh poktan.</p>
    @error('kios_id')
        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
    @enderror
</div>

<div>
    <label for="status" class="mb-1 block text-sm font-medium">Status <span class="text-red-600">*</span></label>
    <select id="status" name="status" required class="{{ $kelasIsian }}">
        @foreach (\App\Models\Rdkk::STATUS as $nilai => $label)
            <option value="{{ $nilai }}" @selected(old('status', $rdkk->status) === $nilai)>{{ $label }}</option>
        @endforeach
    </select>
    @error('status')
        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
    @enderror
</div>

<div>
    <label for="tanggal_diserahkan" class="mb-1 block text-sm font-medium">Tanggal diserahkan ke PPL</label>
    <input id="tanggal_diserahkan" name="tanggal_diserahkan" type="date" value="{{ old('tanggal_diserahkan', $rdkk->tanggal_diserahkan?->format('Y-m-d')) }}" class="{{ $kelasIsian }}">
    @error('tanggal_diserahkan')
        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
    @enderror
</div>

<div>
    <label for="tanggal_ditetapkan" class="mb-1 block text-sm font-medium">Tanggal ditetapkan (tercatat di e-RDKK)</label>
    <input id="tanggal_ditetapkan" name="tanggal_ditetapkan" type="date" value="{{ old('tanggal_ditetapkan', $rdkk->tanggal_ditetapkan?->format('Y-m-d')) }}" class="{{ $kelasIsian }}">
    @error('tanggal_ditetapkan')
        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
    @enderror
</div>

<div>
    <label for="keterangan" class="mb-1 block text-sm font-medium">Keterangan</label>
    <input id="keterangan" name="keterangan" type="text" maxlength="255" placeholder="Contoh: cetak e-RDKK tanggal 24 Desember 2025" value="{{ old('keterangan', $rdkk->keterangan) }}" class="{{ $kelasIsian }}">
</div>