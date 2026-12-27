@php
    $kelasIsian = 'w-full rounded-md border border-stone-300 bg-white px-3 py-2 focus:border-green-600 focus:outline-none focus:ring-1 focus:ring-green-600';
@endphp

<div>
    <label for="nama" class="mb-1 block text-sm font-medium">Nama gapoktan <span class="text-red-600">*</span></label>
    <input id="nama" name="nama" type="text" maxlength="100" required value="{{ old('nama', $gapoktan->nama) }}" class="{{ $kelasIsian }}">
    @error('nama')
        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
    @enderror
</div>

<div>
    <label for="desa_id" class="mb-1 block text-sm font-medium">Desa wilayah <span class="text-red-600">*</span></label>
    <select id="desa_id" name="desa_id" required class="{{ $kelasIsian }}">
        <option value="">— Pilih desa —</option>
        @foreach ($daftarDesa as $desa)
            <option value="{{ $desa->id }}" @selected((string) old('desa_id', $gapoktan->desa_id) === (string) $desa->id)>{{ $desa->label() }}</option>
        @endforeach
    </select>
    <p class="mt-1 text-xs text-stone-500">Desa belum ada? Tambahkan dulu di menu Master Alamat.</p>
    @error('desa_id')
        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
    @enderror
</div>

<div>
    <label for="nama_ketua" class="mb-1 block text-sm font-medium">Nama ketua gapoktan</label>
    <input id="nama_ketua" name="nama_ketua" type="text" maxlength="100" value="{{ old('nama_ketua', $gapoktan->nama_ketua) }}" class="{{ $kelasIsian }}">
    @error('nama_ketua')
        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
    @enderror
</div>