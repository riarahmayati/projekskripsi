@php
    $kelasIsian = 'w-full rounded-md border border-stone-300 bg-white px-3 py-2 focus:border-green-600 focus:outline-none focus:ring-1 focus:ring-green-600';
@endphp

<div>
    <label for="nama" class="mb-1 block text-sm font-medium">Nama Kios <span class="text-red-600">*</span></label>
    <input id="nama" name="nama" type="text" maxlength="100" required value="{{ old('nama', $kios->nama) }}" class="{{ $kelasIsian }}">
    @error('nama')
        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
    @enderror
</div>

<div>
    <label for="kode" class="mb-1 block text-sm font-medium">Kode Kios (e-RDKK)</label>
    <input id="kode" name="kode" type="text" maxlength="30" placeholder="Contoh: RT0000052205" value="{{ old('kode', $kios->kode) }}" class="{{ $kelasIsian }}">
    @error('kode')
        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
    @enderror
</div>

<div>
    <label for="jenis" class="mb-1 block text-sm font-medium">Jenis Titik Serah <span class="text-red-600">*</span></label>
    <select id="jenis" name="jenis" required class="{{ $kelasIsian }}">
        @foreach (\App\Models\Kios::JENIS as $nilai => $label)
            <option value="{{ $nilai }}" @selected(old('jenis', $kios->jenis ?? 'pengecer') === $nilai)>{{ $label }}</option>
        @endforeach
    </select>
    @error('jenis')
        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
    @enderror
</div>

<div>
    <label for="nama_pemilik" class="mb-1 block text-sm font-medium">Nama Pemilik / Penanggung Jawab</label>
    <input id="nama_pemilik" name="nama_pemilik" type="text" maxlength="100" value="{{ old('nama_pemilik', $kios->nama_pemilik) }}" class="{{ $kelasIsian }}">
</div>

<div>
    <label for="no_hp" class="mb-1 block text-sm font-medium">No. HP</label>
    <input id="no_hp" name="no_hp" type="text" maxlength="20" value="{{ old('no_hp', $kios->no_hp) }}" class="{{ $kelasIsian }}">
    @error('no_hp')
        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
    @enderror
</div>

<div>
    <label for="alamat" class="mb-1 block text-sm font-medium">Alamat</label>
    <input id="alamat" name="alamat" type="text" maxlength="255" value="{{ old('alamat', $kios->alamat) }}" class="{{ $kelasIsian }}">
</div>