@csrf

<div class="grid gap-4 sm:grid-cols-2">
    <div class="sm:col-span-2">
        <label for="petani_id" class="mb-1 block text-sm font-medium">Petani (pemilik/penggarap) <span class="text-red-600">*</span></label>
        <select id="petani_id" name="petani_id" required
                class="w-full rounded-md border border-stone-300 bg-white px-3 py-2 focus:border-green-600 focus:outline-none focus:ring-1 focus:ring-green-600">
            <option value="">— Pilih petani —</option>
            @foreach ($daftarPetani as $petani)
                <option value="{{ $petani->id }}" @selected((int) old('petani_id', $lahan->petani_id) === $petani->id)>
                    {{ $petani->nama }}{{ $petani->aktif ? '' : ' (tidak aktif)' }}
                </option>
            @endforeach
        </select>
        @error('petani_id')
            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="nomor_sppt" class="mb-1 block text-sm font-medium">Nomor SPPT</label>
        <input id="nomor_sppt" name="nomor_sppt" type="text" maxlength="30" placeholder="004.001-0025.0"
               value="{{ old('nomor_sppt', $lahan->nomor_sppt) }}"
               class="w-full rounded-md border border-stone-300 px-3 py-2 font-mono focus:border-green-600 focus:outline-none focus:ring-1 focus:ring-green-600">
        @error('nomor_sppt')
            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="luas_m2" class="mb-1 block text-sm font-medium">Luas (m²) <span class="text-red-600">*</span></label>
        <input id="luas_m2" name="luas_m2" type="number" min="1" step="1" required
               value="{{ old('luas_m2', $lahan->luas_m2) }}"
               class="w-full rounded-md border border-stone-300 px-3 py-2 focus:border-green-600 focus:outline-none focus:ring-1 focus:ring-green-600">
        <p class="mt-1 text-xs text-stone-500">Isi dalam meter persegi, sesuai SPPT. 1 ha = 10.000 m².</p>
        @error('luas_m2')
            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="status_kepemilikan" class="mb-1 block text-sm font-medium">Status <span class="text-red-600">*</span></label>
        <select id="status_kepemilikan" name="status_kepemilikan" required
                class="w-full rounded-md border border-stone-300 bg-white px-3 py-2 focus:border-green-600 focus:outline-none focus:ring-1 focus:ring-green-600">
            <option value="pemilik" @selected(old('status_kepemilikan', $lahan->status_kepemilikan) === 'pemilik')>Pemilik</option>
            <option value="penggarap" @selected(old('status_kepemilikan', $lahan->status_kepemilikan) === 'penggarap')>Penggarap</option>
        </select>
        @error('status_kepemilikan')
            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="koordinat" class="mb-1 block text-sm font-medium">Titik Koordinat</label>
        <input id="koordinat" name="koordinat" type="text" maxlength="50" placeholder="-7.480936,112.342861"
               value="{{ old('koordinat', $lahan->koordinat) }}"
               class="w-full rounded-md border border-stone-300 px-3 py-2 font-mono focus:border-green-600 focus:outline-none focus:ring-1 focus:ring-green-600">
        @error('koordinat')
            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div class="sm:col-span-2">
        <p class="text-sm font-medium">Batas lahan <span class="font-normal text-stone-500">(untuk sketsa pada blangko)</span></p>
    </div>

    @foreach (['utara', 'selatan', 'barat', 'timur'] as $arah)
        <div>
            <label for="batas_{{ $arah }}" class="mb-1 block text-sm font-medium">Batas sebelah {{ $arah }}</label>
            <input id="batas_{{ $arah }}" name="batas_{{ $arah }}" type="text" maxlength="100" placeholder="Contoh: sawah Pak A"
                   value="{{ old('batas_'.$arah, $lahan->{'batas_'.$arah}) }}"
                   class="w-full rounded-md border border-stone-300 px-3 py-2 focus:border-green-600 focus:outline-none focus:ring-1 focus:ring-green-600">
            @error('batas_'.$arah)
                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>
    @endforeach

    <div class="sm:col-span-2">
        <label for="keterangan" class="mb-1 block text-sm font-medium">Keterangan</label>
        <input id="keterangan" name="keterangan" type="text" maxlength="255"
               value="{{ old('keterangan', $lahan->keterangan) }}"
               class="w-full rounded-md border border-stone-300 px-3 py-2 focus:border-green-600 focus:outline-none focus:ring-1 focus:ring-green-600">
        @error('keterangan')
            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
        @enderror
    </div>
</div>

<div class="mt-6 flex gap-2">
    <button type="submit" class="rounded-md bg-green-700 px-4 py-2 text-sm font-medium text-white hover:bg-green-800">Simpan</button>
    <a href="{{ route('lahan.index', $lahan->petani_id ? ['petani_id' => $lahan->petani_id] : []) }}"
       class="rounded-md border border-stone-300 px-4 py-2 text-sm hover:bg-stone-50">Batal</a>
</div>