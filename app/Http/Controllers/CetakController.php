<?php

namespace App\Http\Controllers;

use App\Models\MusimTanam;
use App\Models\PenggunaanLahan;
use App\Models\Petani;
use App\Models\Rdkk;
use App\Services\DokumenAjuan;
use App\Services\EksporRdkkExcel;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CetakController extends Controller
{
    public function __construct(private DokumenAjuan $dokumenAjuan) {}

    /**
     * Halaman pilihan dokumen: daftar petani untuk blangko dan tautan tabel RDKK.
     */
    public function index(Request $request): View
    {
        $daftarTahun = MusimTanam::query()->distinct()->orderByDesc('tahun')->pluck('tahun');
        $tahun = $this->tahunTerpilih($request, $daftarTahun->first());

        // Petani yang sudah punya penggunaan lahan pada tahun ini, cukup satu query.
        $petaniDenganPenggunaan = PenggunaanLahan::query()
            ->with('lahan:id,petani_id')
            ->whereHas('musimTanam', fn ($query) => $query->where('tahun', $tahun))
            ->get()
            ->pluck('lahan.petani_id')
            ->unique();

        $daftarPetani = Petani::query()
            ->where('aktif', true)
            ->withCount('lahan')
            ->orderBy('nama')
            ->get()
            ->map(fn (Petani $petani) => [
                'petani' => $petani,
                'kekurangan' => $this->dokumenAjuan->kekuranganData(
                    $petani,
                    $petani->lahan_count,
                    $petaniDenganPenggunaan->contains($petani->id),
                ),
            ]);

        return view('cetak.index', [
            'daftarTahun' => $daftarTahun,
            'tahun' => $tahun,
            'daftarPetani' => $daftarPetani,
            'jumlahLengkap' => $daftarPetani->filter(fn (array $baris) => $baris['kekurangan'] === [])->count(),
        ]);
    }

    /**
     * Blangko Pengajuan Pupuk Bersubsidi untuk satu petani, siap cetak.
     */
    public function blangko(Request $request, Petani $petani): View
    {
        $tahun = $this->tahunTerpilih($request, MusimTanam::query()->max('tahun'));

        return view('cetak.blangko', [
            'blangko' => $this->dokumenAjuan->isiBlangko($petani, $tahun),
            'poktan' => $request->user()->poktan,
        ]);
    }

    /**
     * Tabel RDKK poktan per komoditas, siap cetak.
     */
    public function rdkk(Request $request): View
    {
        $request->validate([
            'sumber' => ['nullable', Rule::in([DokumenAjuan::SUMBER_ESTIMASI, DokumenAjuan::SUMBER_KUOTA])],
        ]);

        $tahun = $this->tahunTerpilih($request, MusimTanam::query()->max('tahun'));
        $sumber = $request->input('sumber', DokumenAjuan::SUMBER_ESTIMASI);

        return view('cetak.rdkk', [
            'tahun' => $tahun,
            'sumber' => $sumber,
            'tabelRdkk' => $this->dokumenAjuan->tabelRdkk($tahun, $sumber, $request->user()->poktan),
            'rdkk' => Rdkk::untukTahun($tahun),
            'poktan' => $request->user()->poktan,
        ]);
    }
    /**
     * Rekap RDKK poktan dalam file Excel (.xlsx), susunan kolomnya sama dengan file rekap RDKK poktan.
     */
    public function rdkkExcel(Request $request, EksporRdkkExcel $eksporRdkkExcel): StreamedResponse
    {
        $request->validate([
            'sumber' => ['nullable', Rule::in([DokumenAjuan::SUMBER_ESTIMASI, DokumenAjuan::SUMBER_KUOTA])],
        ]);

        $tahun = $this->tahunTerpilih($request, MusimTanam::query()->max('tahun'));
        $sumber = $request->input('sumber', DokumenAjuan::SUMBER_ESTIMASI);
        $poktan = $request->user()->poktan;

        $spreadsheet = $eksporRdkkExcel->buat($poktan, $tahun, $sumber);
        $namaFile = 'RDKK_'.Str::upper(Str::slug($poktan->nama, '_'))."_{$tahun}_{$sumber}.xlsx";

        return response()->streamDownload(
            fn () => (new Xlsx($spreadsheet))->save('php://output'),
            $namaFile,
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
        );
    }

    /**
     * Formulir Pendataan Petani (dikirim ke PPL) untuk satu petani.
     */
    public function formulir(Request $request, Petani $petani): View
    {
        $tahun = $this->tahunTerpilih($request, MusimTanam::query()->max('tahun'));
        $nomorUrut = Petani::query()->where('aktif', true)->orderBy('nama')->pluck('id')->search($petani->id);

        return view('cetak.formulir', [
            'tahun' => $tahun,
            'daftarFormulir' => [[
                'nomor' => $nomorUrut === false ? null : $nomorUrut + 1,
                'blangko' => $this->dokumenAjuan->isiBlangko($petani, $tahun),
            ]],
            'poktan' => $request->user()->poktan,
            'judul' => "Formulir Pendataan {$petani->nama} {$tahun}",
        ]);
    }

    /**
     * Formulir Pendataan Petani untuk semua petani aktif yang punya bidang lahan, satu halaman per petani.
     */
    public function formulirSemua(Request $request): View
    {
        $tahun = $this->tahunTerpilih($request, MusimTanam::query()->max('tahun'));

        $daftarFormulir = Petani::query()
            ->where('aktif', true)
            ->orderBy('nama')
            ->get()
            ->map(fn (Petani $petani, int $indeks) => [
                'nomor' => $indeks + 1,
                'blangko' => $this->dokumenAjuan->isiBlangko($petani, $tahun),
            ])
            ->filter(fn (array $formulir) => $formulir['blangko']['lahan']->isNotEmpty())
            ->values()
            ->all();

        return view('cetak.formulir', [
            'tahun' => $tahun,
            'daftarFormulir' => $daftarFormulir,
            'poktan' => $request->user()->poktan,
            'judul' => "Formulir Pendataan Petani {$tahun}",
        ]);
    }
    
    /**
     * Tahun dari alamat (?tahun=2026); kalau tidak ada, pakai tahun musim tanam terbaru,
     * dan kalau belum ada musim tanam sama sekali, pakai tahun sekarang.
     */
    private function tahunTerpilih(Request $request, mixed $tahunBawaan): int
    {
        return $request->integer('tahun', (int) ($tahunBawaan ?? now()->year));
    }
}