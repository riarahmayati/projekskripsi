<?php

namespace App\Http\Controllers;

use App\Models\KuotaResmi;
use App\Models\MusimTanam;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PemantauanController extends Controller
{
    /** Bulan penebusan tiap musim tanam: MT 1 Januari, MT 2 April, MT 3 Juli. */
    public const BULAN_PENEBUSAN = [1 => 'Januari', 2 => 'April', 3 => 'Juli'];

    /**
     * Pemantauan sisa kuota: kuota resmi, yang sudah ditebus, yang menunggu verifikasi, dan sisanya.
     */
    public function index(Request $request): View
    {
        $filter = $request->validate([
            'tahun' => ['nullable', 'integer'],
            'periode' => ['nullable', 'integer', 'between:1,3'],
            'status' => ['nullable', Rule::in([KuotaResmi::SISA_TERSEDIA, KuotaResmi::SISA_HABIS, KuotaResmi::SISA_HANGUS])],
            'cari' => ['nullable', 'string', 'max:100'],
        ]);

        $daftarTahun = MusimTanam::query()->distinct()->orderByDesc('tahun')->pluck('tahun');
        $tahun = (int) ($filter['tahun'] ?? $daftarTahun->first() ?? now()->year);

        // Satu query untuk semua kuota, lengkap dengan jumlah ditebus dan menunggu.
        $semuaKuota = KuotaResmi::query()
            ->denganRekapPenebusan()
            ->with(['petani.poktan', 'musimTanam', 'komoditas', 'jenisPupuk'])
            ->whereHas('musimTanam', fn ($query) => $query
                ->where('tahun', $tahun)
                ->when($filter['periode'] ?? null, fn ($query, $periode) => $query->where('periode', $periode)))
            ->when($filter['cari'] ?? null, fn ($query, $cari) => $query->whereHas('petani', fn ($query) => $query->where('nama', 'like', "%{$cari}%")))
            ->get();

        // Status (tersedia/habis/hangus) dihitung oleh model, jadi filternya dilakukan setelah data diambil.
        $daftarKuota = $semuaKuota
            ->when($filter['status'] ?? null, fn (Collection $kuota, $status) => $kuota->filter(fn (KuotaResmi $baris) => $baris->statusSisa() === $status))
            ->sortBy([
                fn (KuotaResmi $a, KuotaResmi $b) => $a->petani->nama <=> $b->petani->nama,
                fn (KuotaResmi $a, KuotaResmi $b) => $a->musimTanam->periode <=> $b->musimTanam->periode,
                fn (KuotaResmi $a, KuotaResmi $b) => $a->komoditas->nama <=> $b->komoditas->nama,
                fn (KuotaResmi $a, KuotaResmi $b) => $a->jenisPupuk->nama <=> $b->jenisPupuk->nama,
            ])
            ->values();

        return view('pemantauan.index', [
            'filter' => $filter,
            'tahun' => $tahun,
            'daftarTahun' => $daftarTahun,
            'daftarKuota' => $daftarKuota,
            'ringkasan' => $this->ringkasanPerPupuk($daftarKuota),
            'jumlahPerStatus' => $semuaKuota->countBy(fn (KuotaResmi $kuota) => $kuota->statusSisa()),
            'batasSisa' => KuotaResmi::batasPengambilanSisaTahun($tahun),
        ]);
    }

    /**
     * Ringkasan per jenis pupuk: total kuota, ditebus, menunggu, sisa, dan persen realisasi.
     *
     * @param  Collection<int, KuotaResmi>  $daftarKuota
     * @return Collection<string, array<string, int|float>>
     */
    private function ringkasanPerPupuk(Collection $daftarKuota): Collection
    {
        return $daftarKuota
            ->groupBy(fn (KuotaResmi $kuota) => $kuota->jenisPupuk->nama)
            ->map(function (Collection $kuotaPupuk) {
                $kuotaKg = (int) $kuotaPupuk->sum('jumlah_kg');
                $ditebusKg = $kuotaPupuk->sum(fn (KuotaResmi $kuota) => $kuota->totalDitebus());

                return [
                    'kuota_kg' => $kuotaKg,
                    'ditebus_kg' => $ditebusKg,
                    'menunggu_kg' => $kuotaPupuk->sum(fn (KuotaResmi $kuota) => $kuota->totalMenunggu()),
                    'sisa_kg' => $kuotaKg - $ditebusKg,
                    'persen' => $kuotaKg > 0 ? round($ditebusKg / $kuotaKg * 100, 1) : 0,
                ];
            })
            ->sortKeys();
    }
}