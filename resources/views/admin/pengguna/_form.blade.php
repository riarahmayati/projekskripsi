@php
    $kelasIsian = 'w-full rounded-md border border-stone-300 bg-white px-3 py-2 focus:border-green-600 focus:outline-none focus:ring-1 focus:ring-green-600';
    $peranDipilih = old('peran', $pengguna->peran);
@endphp

<div>
    <label for="name" class="mb-1 block text-sm font-medium">Nama <span class="text-red-600">*</span></label>
    <input id="name" name="name" type="text" maxlength="100" value="{{ old('name', $pengguna->name) }}" required class="{{ $kelasIsian }}">
    @error('name')
        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
    @enderror
</div>

<div>
    <label for="username" class="mb-1 block text-sm font-medium">Username <span class="text-red-600">*</span></label>
    <input id="username" name="username" type="text" maxlength="50" value="{{ old('username', $pengguna->username) }}" required autocomplete="off" class="{{ $kelasIsian }}">
    @error('username')
        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
    @enderror
</div>

<div class="sm:col-span-2">
    <label for="peran" class="mb-1 block text-sm font-medium">Peran <span class="text-red-600">*</span></label>
    <select id="peran" name="peran" required class="{{ $kelasIsian }}">
        @foreach (\App\Models\User::LABEL_PERAN as $nilai => $label)
            <option value="{{ $nilai }}" @selected($peranDipilih === $nilai)>{{ $label }}</option>
        @endforeach
    </select>
    @error('peran')
        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
    @enderror
</div>

{{-- Hanya untuk peran gapoktan --}}
<div class="sm:col-span-2" data-untuk-peran="gapoktan">
    <label for="gapoktan_id" class="mb-1 block text-sm font-medium">Gapoktan yang dikelola</label>
    <select id="gapoktan_id" name="gapoktan_id" class="{{ $kelasIsian }}">
        <option value="">— Pilih gapoktan —</option>
        @foreach ($daftarGapoktan as $gapoktan)
            <option value="{{ $gapoktan->id }}" @selected((string) old('gapoktan_id', $pengguna->gapoktan_id) === (string) $gapoktan->id)>{{ $gapoktan->nama }}</option>
        @endforeach
    </select>
    @error('gapoktan_id')
        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
    @enderror
</div>

{{-- Hanya untuk peran ketua poktan --}}
<div class="sm:col-span-2" data-untuk-peran="poktan">
    <label for="poktan_id" class="mb-1 block text-sm font-medium">Poktan yang dikelola</label>
    <select id="poktan_id" name="poktan_id" class="{{ $kelasIsian }}">
        <option value="">— Pilih poktan —</option>
        @foreach ($daftarPoktan as $poktan)
            <option value="{{ $poktan->id }}" @selected((string) old('poktan_id', $pengguna->poktan_id) === (string) $poktan->id)>
                {{ $poktan->nama }}{{ $poktan->gapoktan ? ' ('.$poktan->gapoktan->nama.')' : '' }}
            </option>
        @endforeach
    </select>
    @error('poktan_id')
        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
    @enderror
</div>

{{-- Menampilkan pilihan gapoktan/poktan hanya untuk peran yang membutuhkannya. --}}
<script>
    (function () {
        const pilihanPeran = document.getElementById('peran');
        const sesuaikan = () => {
            document.querySelectorAll('[data-untuk-peran]').forEach((kotak) => {
                kotak.hidden = kotak.dataset.untukPeran !== pilihanPeran.value;
            });
        };
        pilihanPeran.addEventListener('change', sesuaikan);
        sesuaikan();
    })();
</script>