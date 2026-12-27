{{-- Tanda tangan laporan: Penyuluh Pendamping (mengetahui) dan Ketua Kelompok Tani. --}}
<div class="mt-8 grid grid-cols-2 text-center text-[11px] break-inside-avoid">
    <div>
        <p>Mengetahui,</p>
        <p>Penyuluh Pendamping</p>
        <p class="mt-14">( {{ $poktan->nama_ppl ?: '......................................' }} )</p>
    </div>
    <div>
        <p>{{ $poktan->desa }}, {{ now()->locale('id')->translatedFormat('d F Y') }}</p>
        <p>Ketua Kelompok Tani</p>
        <p class="mt-14">( {{ $poktan->nama_ketua ?: '......................................' }} )</p>
    </div>
</div>