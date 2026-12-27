<div class="grid gap-4 sm:grid-cols-2">
    <div class="sm:col-span-2">
        <label for="kios_id" class="mb-1 block text-sm font-medium">Kios (titik serah)</label>
        <select id="kios_id" name="kios_id"
                class="w-full rounded-md border border-stone-300 bg-white px-3 py-2 focus:border-green-600 focus:outline-none focus:ring-1 focus:ring-green-600">
            <option value="">— Pilih kios —</option>
            @foreach ($daftarKios as $kios)
                <option value="{{ $kios->id }}" @selected((string) old('kios_id', $transaksi->kios_id) === (string) $kios->id)>{{ $kios->label() }}</option>
            @endforeach
        </select>
        @error('kios_id')
            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
        @enderror
        @if ($daftarKios->isEmpty())
            <p class="mt-1 text-xs text-stone-500">Belum ada kios. Kios ditambahkan oleh Super Admin; daftarnya dapat dilihat di menu <a href="{{ route('kios.index') }}" class="underline">Kios (Titik Serah)</a>.</p>
        @endif
    </div>

    <div>
        <label for="tanggal" class="mb-1 block text-sm font-medium">Tanggal penebusan <span class="text-red-600">*</span></label>
        <input id="tanggal" name="tanggal" type="date" required max="{{ now()->format('Y-m-d') }}"
               value="{{ old('tanggal', $transaksi->tanggal?->format('Y-m-d')) }}"
               class="w-full rounded-md border border-stone-300 px-3 py-2 focus:border-green-600 focus:outline-none focus:ring-1 focus:ring-green-600">
        @error('tanggal')
            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="jumlah_kg" class="mb-1 block text-sm font-medium">Jumlah ditebus (kg) <span class="text-red-600">*</span></label>
        <input id="jumlah_kg" name="jumlah_kg" type="number" min="1" step="1" required
               value="{{ old('jumlah_kg', $transaksi->jumlah_kg) }}"
               class="w-full rounded-md border border-stone-300 px-3 py-2 focus:border-green-600 focus:outline-none focus:ring-1 focus:ring-green-600">
        @error('jumlah_kg')
            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="sumber_informasi" class="mb-1 block text-sm font-medium">Sumber informasi <span class="text-red-600">*</span></label>
        <select id="sumber_informasi" name="sumber_informasi" required
                class="w-full rounded-md border border-stone-300 bg-white px-3 py-2 focus:border-green-600 focus:outline-none focus:ring-1 focus:ring-green-600">
            <option value="kios" @selected(old('sumber_informasi', $transaksi->sumber_informasi) === 'kios')>Kios</option>
            <option value="petani" @selected(old('sumber_informasi', $transaksi->sumber_informasi) === 'petani')>Petani</option>
        </select>
    </div>

    <div>
        <label for="media" class="mb-1 block text-sm font-medium">Media <span class="text-red-600">*</span></label>
        <select id="media" name="media" required
                class="w-full rounded-md border border-stone-300 bg-white px-3 py-2 focus:border-green-600 focus:outline-none focus:ring-1 focus:ring-green-600">
            <option value="whatsapp" @selected(old('media', $transaksi->media) === 'whatsapp')>WhatsApp</option>
            <option value="lisan" @selected(old('media', $transaksi->media) === 'lisan')>Lisan</option>
            <option value="lainnya" @selected(old('media', $transaksi->media) === 'lainnya')>Lainnya</option>
        </select>
    </div>

    <div>
        <label for="status" class="mb-1 block text-sm font-medium">Status <span class="text-red-600">*</span></label>
        <select id="status" name="status" required
                class="w-full rounded-md border border-stone-300 bg-white px-3 py-2 focus:border-green-600 focus:outline-none focus:ring-1 focus:ring-green-600">
            <option value="terverifikasi" @selected(old('status', $transaksi->status) === 'terverifikasi')>Terverifikasi</option>
            <option value="menunggu" @selected(old('status', $transaksi->status) === 'menunggu')>Menunggu verifikasi</option>
        </select>
        <p class="mt-1 text-xs text-stone-500">Hanya transaksi terverifikasi yang mengurangi sisa kuota.</p>
    </div>

    <div>
        <label for="keterangan" class="mb-1 block text-sm font-medium">Keterangan</label>
        <input id="keterangan" name="keterangan" type="text" maxlength="255" placeholder="Contoh: pengambilan sisa bulan November"
               value="{{ old('keterangan', $transaksi->keterangan) }}"
               class="w-full rounded-md border border-stone-300 px-3 py-2 focus:border-green-600 focus:outline-none focus:ring-1 focus:ring-green-600">
    </div>
</div>