@csrf

<div class="space-y-4">
    <div>
        <label for="kecamatan" class="mb-1 block text-sm font-medium">Kecamatan <span class="text-red-600">*</span></label>
        <select id="kecamatan" name="kecamatan" required
                class="w-full rounded-md border border-stone-300 bg-white px-3 py-2 focus:border-green-600 focus:outline-none focus:ring-1 focus:ring-green-600">
            <option value="">— Pilih —</option>
            @foreach ($daftarKecamatan as $kecamatan)
                <option value="{{ $kecamatan }}" @selected(old('kecamatan', $aturan->kecamatan ?? null) === $kecamatan)>Kec. {{ $kecamatan }}</option>
            @endforeach
        </select>
        <p class="mt-1 text-xs text-stone-500">Diambil dari master alamat. Semua poktan di kecamatan ini memakai aturan yang sama.</p>
        @error('kecamatan')
            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div class="grid grid-cols-2 gap-3">
        <div>
            <label for="komoditas_id" class="mb-1 block text-sm font-medium">Komoditas <span class="text-red-600">*</span></label>
            <select id="komoditas_id" name="komoditas_id" required
                    class="w-full rounded-md border border-stone-300 bg-white px-3 py-2 focus:border-green-600 focus:outline-none focus:ring-1 focus:ring-green-600">
                <option value="">— Pilih —</option>
                @foreach ($daftarKomoditas as $komoditas)
                    <option value="{{ $komoditas->id }}" @selected((int) old('komoditas_id', $aturan->komoditas_id ?? null) === $komoditas->id)>{{ $komoditas->nama }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="jenis_pupuk_id" class="mb-1 block text-sm font-medium">Jenis Pupuk <span class="text-red-600">*</span></label>
            <select id="jenis_pupuk_id" name="jenis_pupuk_id" required
                    class="w-full rounded-md border border-stone-300 bg-white px-3 py-2 focus:border-green-600 focus:outline-none focus:ring-1 focus:ring-green-600">
                <option value="">— Pilih —</option>
                @foreach ($daftarJenisPupuk as $jenisPupuk)
                    <option value="{{ $jenisPupuk->id }}" @selected((int) old('jenis_pupuk_id', $aturan->jenis_pupuk_id ?? null) === $jenisPupuk->id)>{{ $jenisPupuk->nama }}</option>
                @endforeach
            </select>
        </div>
    </div>
    @error('komoditas_id')
        <p class="text-sm text-red-600">{{ $message }}</p>
    @enderror
    @error('jenis_pupuk_id')
        <p class="text-sm text-red-600">{{ $message }}</p>
    @enderror

    <div class="grid grid-cols-2 gap-3">
        <div>
            <label for="tahun" class="mb-1 block text-sm font-medium">Tahun berlaku <span class="text-red-600">*</span></label>
            <input id="tahun" name="tahun" type="number" min="2020" max="2100" required
                   value="{{ old('tahun', $aturan->tahun ?? now()->year) }}"
                   class="w-full rounded-md border border-stone-300 px-3 py-2 focus:border-green-600 focus:outline-none focus:ring-1 focus:ring-green-600">
        </div>
        <div>
            <label for="dosis_kg_per_ha" class="mb-1 block text-sm font-medium">Dosis (kg/ha) <span class="text-red-600">*</span></label>
            <input id="dosis_kg_per_ha" name="dosis_kg_per_ha" type="number" min="1" max="2000" step="1" required
                   value="{{ old('dosis_kg_per_ha', $aturan->dosis_kg_per_ha ?? null) }}"
                   class="w-full rounded-md border border-stone-300 px-3 py-2 focus:border-green-600 focus:outline-none focus:ring-1 focus:ring-green-600">
        </div>
    </div>
    @error('tahun')
        <p class="text-sm text-red-600">{{ $message }}</p>
    @enderror
    @error('dosis_kg_per_ha')
        <p class="text-sm text-red-600">{{ $message }}</p>
    @enderror

    <div>
        <label for="sumber" class="mb-1 block text-sm font-medium">Sumber / dasar dosis</label>
        <input id="sumber" name="sumber" type="text" maxlength="255" placeholder="Contoh: Lampiran Permentan ..."
               value="{{ old('sumber', $aturan->sumber ?? null) }}"
               class="w-full rounded-md border border-stone-300 px-3 py-2 focus:border-green-600 focus:outline-none focus:ring-1 focus:ring-green-600">
        @error('sumber')
            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
        @enderror
    </div>
</div>