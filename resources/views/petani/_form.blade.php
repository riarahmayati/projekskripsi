@csrf

<div class="grid gap-4 sm:grid-cols-2">
    <div>
        <label for="nik" class="mb-1 block text-sm font-medium">NIK <span class="text-red-600">*</span></label>
        <input id="nik" name="nik" type="text" inputmode="numeric" maxlength="16" value="{{ old('nik', $petani->nik) }}" required
               class="w-full rounded-md border border-stone-300 px-3 py-2 font-mono focus:border-green-600 focus:outline-none focus:ring-1 focus:ring-green-600">
        @error('nik')
            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="no_kk" class="mb-1 block text-sm font-medium">Nomor KK</label>
        <input id="no_kk" name="no_kk" type="text" inputmode="numeric" maxlength="16" value="{{ old('no_kk', $petani->no_kk) }}"
               class="w-full rounded-md border border-stone-300 px-3 py-2 font-mono focus:border-green-600 focus:outline-none focus:ring-1 focus:ring-green-600">
        @error('no_kk')
            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div class="sm:col-span-2">
        <label for="nama" class="mb-1 block text-sm font-medium">Nama Petani <span class="text-red-600">*</span></label>
        <input id="nama" name="nama" type="text" maxlength="100" value="{{ old('nama', $petani->nama) }}" required
               class="w-full rounded-md border border-stone-300 px-3 py-2 focus:border-green-600 focus:outline-none focus:ring-1 focus:ring-green-600">
        @error('nama')
            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="tempat_lahir" class="mb-1 block text-sm font-medium">Tempat lahir</label>
        <input id="tempat_lahir" name="tempat_lahir" type="text" maxlength="50" value="{{ old('tempat_lahir', $petani->tempat_lahir) }}"
               class="w-full rounded-md border border-stone-300 px-3 py-2 focus:border-green-600 focus:outline-none focus:ring-1 focus:ring-green-600">
        @error('tempat_lahir')
            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="tanggal_lahir" class="mb-1 block text-sm font-medium">Tanggal lahir</label>
        <input id="tanggal_lahir" name="tanggal_lahir" type="date" value="{{ old('tanggal_lahir', $petani->tanggal_lahir?->toDateString()) }}"
               class="w-full rounded-md border border-stone-300 px-3 py-2 focus:border-green-600 focus:outline-none focus:ring-1 focus:ring-green-600">
        @error('tanggal_lahir')
            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div class="sm:col-span-2">
        <label for="nama_ibu_kandung" class="mb-1 block text-sm font-medium">Nama ibu kandung</label>
        <input id="nama_ibu_kandung" name="nama_ibu_kandung" type="text" maxlength="100" value="{{ old('nama_ibu_kandung', $petani->nama_ibu_kandung) }}"
               class="w-full rounded-md border border-stone-300 px-3 py-2 focus:border-green-600 focus:outline-none focus:ring-1 focus:ring-green-600">
        <p class="mt-1 text-xs text-stone-500">Isi sesuai KK, sama seperti yang diminta pada blangko pengajuan.</p>
        @error('nama_ibu_kandung')
            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
        @enderror
    </div>

    {{-- Alamat (sesuai KTP): dusun dipilih dari master alamat, RT/RW diketik --}}
    <fieldset class="rounded-md border border-stone-200 p-4 sm:col-span-2">
        <legend class="px-1 text-sm font-medium">Alamat (sesuai KTP)</legend>

        <div class="grid gap-4 sm:grid-cols-4">
            <div class="sm:col-span-2">
                <label for="dusun_id" class="mb-1 block text-sm">Dusun / Desa</label>
                <select id="dusun_id" name="dusun_id"
                        class="w-full rounded-md border border-stone-300 bg-white px-3 py-2 focus:border-green-600 focus:outline-none focus:ring-1 focus:ring-green-600">
                    <option value="">— Pilih dusun —</option>
                    @foreach ($daftarDesa as $desa)
                        <optgroup label="{{ $desa->label() }}">
                            @foreach ($desa->dusun as $dusun)
                                <option value="{{ $dusun->id }}" @selected((string) old('dusun_id', $petani->dusun_id) === (string) $dusun->id)>
                                    Dsn. {{ $dusun->nama }}, Ds. {{ $desa->nama }}
                                </option>
                            @endforeach
                        </optgroup>
                    @endforeach
                </select>
                <p class="mt-1 text-xs text-stone-500">Dusun belum ada di pilihan? Minta Super Admin menambahkannya di Master Alamat.</p>
                @error('dusun_id')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="rt" class="mb-1 block text-sm">RT</label>
                <input id="rt" name="rt" type="text" inputmode="numeric" maxlength="3" placeholder="001" value="{{ old('rt', $petani->rt) }}"
                       class="w-full rounded-md border border-stone-300 px-3 py-2 font-mono focus:border-green-600 focus:outline-none focus:ring-1 focus:ring-green-600">
                @error('rt')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="rw" class="mb-1 block text-sm">RW</label>
                <input id="rw" name="rw" type="text" inputmode="numeric" maxlength="3" placeholder="001" value="{{ old('rw', $petani->rw) }}"
                       class="w-full rounded-md border border-stone-300 px-3 py-2 font-mono focus:border-green-600 focus:outline-none focus:ring-1 focus:ring-green-600">
                @error('rw')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="sm:col-span-4">
                <label for="alamat" class="mb-1 block text-sm">Keterangan alamat (jalan, gang, nomor rumah) — boleh kosong</label>
                <input id="alamat" name="alamat" type="text" maxlength="255" value="{{ old('alamat', $petani->alamat) }}"
                       class="w-full rounded-md border border-stone-300 px-3 py-2 focus:border-green-600 focus:outline-none focus:ring-1 focus:ring-green-600">
                @error('alamat')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>
        </div>
    </fieldset>

    <div>
        <label for="no_hp" class="mb-1 block text-sm font-medium">Nomor HP</label>
        <input id="no_hp" name="no_hp" type="text" inputmode="tel" value="{{ old('no_hp', $petani->no_hp) }}"
               class="w-full rounded-md border border-stone-300 px-3 py-2 focus:border-green-600 focus:outline-none focus:ring-1 focus:ring-green-600">
        @error('no_hp')
            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div class="flex items-end">
        <label class="flex items-center gap-2 text-sm">
            <input type="checkbox" name="aktif" value="1" @checked(old('aktif', $petani->aktif)) class="rounded border-stone-300">
            Petani aktif
        </label>
    </div>
</div>

<div class="mt-6 flex gap-2">
    <button type="submit" class="rounded-md bg-green-700 px-4 py-2 text-sm font-medium text-white hover:bg-green-800">Simpan</button>
    <a href="{{ route('petani.index') }}" class="rounded-md border border-stone-300 px-4 py-2 text-sm hover:bg-stone-50">Batal</a>
</div>