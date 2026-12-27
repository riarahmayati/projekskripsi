@php
    $kelasIsian = 'w-full rounded-md border border-stone-300 bg-white px-3 py-2 focus:border-green-600 focus:outline-none focus:ring-1 focus:ring-green-600';
@endphp

<div class="sm:col-span-2">
    <label for="gapoktan_id" class="mb-1 block text-sm font-medium">Gapoktan <span class="text-red-600">*</span></label>
    <select id="gapoktan_id" name="gapoktan_id" required class="{{ $kelasIsian }}">
        <option value="">— Pilih gapoktan —</option>
        @foreach ($daftarGapoktan as $gapoktan)
            <option value="{{ $gapoktan->id }}" @selected((string) old('gapoktan_id', $poktan->gapoktan_id) === (string) $gapoktan->id)>
                {{ $gapoktan->nama }} (Desa {{ $gapoktan->desa }})
            </option>
        @endforeach
    </select>
    @error('gapoktan_id')
        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
    @enderror
</div>

<div class="sm:col-span-2">
    <label for="nama" class="mb-1 block text-sm font-medium">Nama kelompok tani <span class="text-red-600">*</span></label>
    <input id="nama" name="nama" type="text" maxlength="100" required value="{{ old('nama', $poktan->nama) }}" class="{{ $kelasIsian }}">
    @error('nama')
        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
    @enderror
</div>

<div class="sm:col-span-2">
    <label for="dusun_id" class="mb-1 block text-sm font-medium">Wilayah hamparan (dusun) <span class="text-red-600">*</span></label>
    <select id="dusun_id" name="dusun_id" required class="{{ $kelasIsian }}">
        <option value="">— Pilih dusun —</option>
        @foreach ($daftarDesa as $desa)
            <optgroup label="{{ $desa->label() }}">
                @foreach ($desa->dusun as $dusun)
                    <option value="{{ $dusun->id }}" @selected((string) old('dusun_id', $poktan->dusun_id) === (string) $dusun->id)>Dsn. {{ $dusun->nama }}, Ds. {{ $desa->nama }}</option>
                @endforeach
            </optgroup>
        @endforeach
    </select>
    <p class="mt-1 text-xs text-stone-500">Keanggotaan poktan mengikuti letak lahan (hamparan), jadi petani beralamat di dusun lain tetap boleh menjadi anggota.</p>
    @error('dusun_id')
        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
    @enderror
</div>

<div>
    <label for="nama_ketua" class="mb-1 block text-sm font-medium">Nama ketua poktan <span class="text-red-600">*</span></label>
    <input id="nama_ketua" name="nama_ketua" type="text" maxlength="100" required value="{{ old('nama_ketua', $poktan->nama_ketua) }}" class="{{ $kelasIsian }}">
    @error('nama_ketua')
        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
    @enderror
</div>

<div>
    <label for="nama_ppl" class="mb-1 block text-sm font-medium">Nama PPL pendamping</label>
    <input id="nama_ppl" name="nama_ppl" type="text" maxlength="100" value="{{ old('nama_ppl', $poktan->nama_ppl) }}" class="{{ $kelasIsian }}">
    @error('nama_ppl')
        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
    @enderror
</div>