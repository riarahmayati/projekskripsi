@php
    $kelasIsian = 'w-full rounded-md border border-stone-300 bg-white px-3 py-2 focus:border-green-600 focus:outline-none focus:ring-1 focus:ring-green-600';
    $kolomDesa = [
        ['nama', 'Nama desa / kelurahan'],
        ['kecamatan', 'Kecamatan'],
        ['kabupaten', 'Kabupaten / kota'],
        ['provinsi', 'Provinsi'],
    ];
@endphp

@foreach ($kolomDesa as [$nama, $label])
    <div>
        <label for="{{ $nama }}" class="mb-1 block text-sm font-medium">{{ $label }} <span class="text-red-600">*</span></label>
        <input id="{{ $nama }}" name="{{ $nama }}" type="text" maxlength="50" required value="{{ old($nama, $desa->{$nama}) }}" class="{{ $kelasIsian }}">
        @error($nama)
            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
        @enderror
    </div>
@endforeach
<p class="text-xs text-stone-500">Tulis nama wilayah tanpa awalan "Desa", "Kec.", atau "Kab.", sama seperti pada KTP.</p>