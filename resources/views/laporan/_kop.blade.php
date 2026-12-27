{{-- Kop laporan. Dipanggil dengan: include('laporan._kop', ['judul' => '...', 'keterangan' => '...']) --}}
<div class="border-b-2 border-black pb-2 text-center">
    <h2 class="text-sm font-bold uppercase">{{ $judul }}</h2>
    <p class="text-xs font-semibold uppercase">{{ $poktan->nama }}</p>
    <p class="text-[11px]">
        Desa {{ $poktan->desa }}, Kecamatan {{ $poktan->kecamatan }}{{ $poktan->kabupaten ? ', Kabupaten '.$poktan->kabupaten : '' }}
    </p>
</div>
<p class="mt-2 text-center text-[11px]">{{ $keterangan }}</p>