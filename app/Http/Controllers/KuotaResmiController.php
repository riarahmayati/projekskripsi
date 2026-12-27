<?php

namespace App\Http\Controllers;

use App\Http\Requests\KuotaResmiRequest;
use App\Models\JenisPupuk;
use App\Models\Komoditas;
use App\Models\KuotaResmi;
use App\Models\MusimTanam;
use App\Models\Petani;
use App\Services\EstimasiPupuk;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class KuotaResmiController extends Controller
{
    /**
     * Formulir kuota resmi berbentuk seperti tabel PDF RDKK: satu tahun, satu komoditas.
     */
    public function index(Request $request, EstimasiPupuk $estimasiPupuk): View
    {
        $daftarTahun = MusimTanam::query()->distinct()->orderByDesc('tahun')->pluck('tahun');
        $tahun = $daftarTahun->contains($request->integer('tahun')) ? $request->integer('tahun') : $daftarTahun->first();

        $daftarKomoditas = Komoditas::orderBy('nama')->get();
        $komoditas = $daftarKomoditas->firstWhere('id', $request->integer('komoditas_id')) ?? $daftarKomoditas->first();

        $data = [
            'daftarTahun' => $daftarTahun,
            'tahun' => $tahun,
            'daftarKomoditas' => $daftarKomoditas,
            'komoditas' => $komoditas,
        ];

        if (! $tahun || ! $komoditas) {
            return view('kuota-resmi.index', $data);
        }

        $daftarMusimTanam = MusimTanam::where('tahun', $tahun)->orderBy('periode')->get();
        $kuotaTersimpan = $this->kuotaTersimpan($komoditas, $daftarMusimTanam);

        $daftarJenisPupuk = JenisPupuk::query()
            ->where(fn ($query) => $query
                ->whereHas('aturanDosis', fn ($query) => $query->where('komoditas_id', $komoditas->id)->where('tahun', $tahun))
                ->orWhereIn('id', $kuotaTersimpan->pluck('jenis_pupuk_id')))
            ->orderBy('id')
            ->get();

        $daftarPetani = Petani::query()
            ->where(fn ($query) => $query->where('aktif', true)->orWhereIn('id', $kuotaTersimpan->pluck('petani_id')))
            ->orderBy('nama')
            ->get();

        return view('kuota-resmi.index', $data + [
            'daftarMusimTanam' => $daftarMusimTanam,
            'daftarJenisPupuk' => $daftarJenisPupuk,
            'daftarPetani' => $daftarPetani,
            'kuotaTersimpan' => $kuotaTersimpan,
            'estimasi' => $this->estimasiUntukPembanding($estimasiPupuk, $komoditas, $daftarMusimTanam),
        ]);
    }

    /**
     * Menyimpan seluruh isian kuota sekaligus. Kosong atau 0 berarti tidak ada kuota pada sel itu.
     */
    public function store(KuotaResmiRequest $request): RedirectResponse
    {
        $komoditas = Komoditas::findOrFail($request->validated('komoditas_id'));
        $tahun = (int) $request->validated('tahun');
        $daftarMusimTanam = MusimTanam::where('tahun', $tahun)->get()->keyBy('id');
        $kuotaTersimpan = $this->kuotaTersimpan($komoditas, $daftarMusimTanam);
        $idPetaniSah = Petani::pluck('id');
        $idJenisPupukSah = JenisPupuk::pluck('id');

        $kesalahan = [];
        $perubahan = [];

        foreach ($request->validated('kuota', []) as $petaniId => $isianPerMusim) {
            foreach ($isianPerMusim as $musimTanamId => $isianPerPupuk) {
                foreach ($isianPerPupuk as $jenisPupukId => $jumlah) {
                    if (! $idPetaniSah->contains($petaniId) || ! $daftarMusimTanam->has($musimTanamId) || ! $idJenisPupukSah->contains($jenisPupukId)) {
                        continue;
                    }

                    $kunci = "{$petaniId}-{$musimTanamId}-{$jenisPupukId}";
                    $jumlah = (int) $jumlah;
                    $tersimpan = $kuotaTersimpan->get($kunci);

                    if ($tersimpan && $jumlah === 0 && $tersimpan->transaksi_count > 0) {
                        $kesalahan["kuota.{$petaniId}.{$musimTanamId}.{$jenisPupukId}"] = 'Kuota yang sudah memiliki transaksi tidak dapat dikosongkan.';

                        continue;
                    }

                    if ($tersimpan && $jumlah < (int) $tersimpan->total_ditebus) {
                        $kesalahan["kuota.{$petaniId}.{$musimTanamId}.{$jenisPupukId}"] = "Tidak boleh lebih kecil dari yang sudah ditebus ({$tersimpan->total_ditebus} kg).";

                        continue;
                    }

                    if ($jumlah !== ($tersimpan?->jumlah_kg ?? 0)) {
                        $perubahan[] = compact('petaniId', 'musimTanamId', 'jenisPupukId', 'jumlah', 'tersimpan');
                    }
                }
            }
        }

        if ($kesalahan !== []) {
            throw ValidationException::withMessages($kesalahan);
        }

        $sumberDokumen = $request->validated('sumber_dokumen') ?: "PDF RDKK {$komoditas->nama} {$tahun}";

        DB::transaction(function () use ($perubahan, $komoditas, $sumberDokumen) {
            foreach ($perubahan as $baris) {
                if ($baris['jumlah'] === 0) {
                    $baris['tersimpan']?->delete();

                    continue;
                }

                KuotaResmi::updateOrCreate(
                    [
                        'petani_id' => $baris['petaniId'],
                        'musim_tanam_id' => $baris['musimTanamId'],
                        'komoditas_id' => $komoditas->id,
                        'jenis_pupuk_id' => $baris['jenisPupukId'],
                    ],
                    ['jumlah_kg' => $baris['jumlah'], 'sumber_dokumen' => $sumberDokumen],
                );
            }
        });

        return redirect()
            ->route('kuota-resmi.index', ['tahun' => $tahun, 'komoditas_id' => $komoditas->id])
            ->with('status', 'Kuota resmi '.$komoditas->nama.' '.$tahun.' disimpan ('.count($perubahan).' angka berubah).');
    }

    /**
     * Kuota yang sudah tersimpan, dengan kunci "petani-musim-pupuk" agar mudah dicari.
     *
     * @param  Collection<int, MusimTanam>  $daftarMusimTanam
     * @return Collection<string, KuotaResmi>
     */
    private function kuotaTersimpan(Komoditas $komoditas, Collection $daftarMusimTanam): Collection
    {
        return KuotaResmi::query()
            ->withCount('transaksi')
            ->withSum(['transaksi as total_ditebus' => fn ($query) => $query->where('status', 'terverifikasi')], 'jumlah_kg')
            ->where('komoditas_id', $komoditas->id)
            ->whereIn('musim_tanam_id', $daftarMusimTanam->pluck('id'))
            ->get()
            ->keyBy(fn (KuotaResmi $kuota) => "{$kuota->petani_id}-{$kuota->musim_tanam_id}-{$kuota->jenis_pupuk_id}");
    }

    /**
     * Hasil estimasi sistem untuk dibandingkan dengan kuota resmi, dengan kunci "petani-musim-pupuk".
     *
     * @param  Collection<int, MusimTanam>  $daftarMusimTanam
     * @return Collection<string, int>
     */
    private function estimasiUntukPembanding(EstimasiPupuk $estimasiPupuk, Komoditas $komoditas, Collection $daftarMusimTanam): Collection
    {
        $estimasi = collect();

        foreach ($daftarMusimTanam as $musimTanam) {
            foreach ($estimasiPupuk->hitung($musimTanam) as $hasil) {
                foreach ($hasil['rincian'] as $rincian) {
                    if ($rincian['komoditas']->id !== $komoditas->id) {
                        continue;
                    }

                    foreach ($rincian['pupuk'] as $jenisPupukId => $hasilPupuk) {
                        $estimasi->put("{$hasil['petani']->id}-{$musimTanam->id}-{$jenisPupukId}", $hasilPupuk['kebutuhan_kg']);
                    }
                }
            }
        }

        return $estimasi;
    }
}