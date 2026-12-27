<?php

namespace App\Http\Controllers;

use App\Http\Requests\TransaksiPenebusanRequest;
use App\Models\Kios;
use App\Models\MusimTanam;
use App\Models\Petani;
use App\Models\Rdkk;
use App\Models\TransaksiPenebusan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TransaksiPenebusanController extends Controller
{
    /**
     * Riwayat transaksi penebusan, bisa disaring per petani, musim tanam, dan status.
     */
    public function index(Request $request): View
    {
        $petaniTerpilih = $request->filled('petani_id') ? Petani::find($request->integer('petani_id')) : null;
        $musimTerpilih = $request->filled('musim_tanam_id') ? MusimTanam::find($request->integer('musim_tanam_id')) : null;
        $statusTerpilih = in_array($request->input('status'), ['menunggu', 'terverifikasi'], true) ? $request->input('status') : null;

        $daftarTransaksi = TransaksiPenebusan::query()
            ->with(['kios', 'kuotaResmi.petani', 'kuotaResmi.musimTanam', 'kuotaResmi.komoditas', 'kuotaResmi.jenisPupuk'])
            ->when($petaniTerpilih, fn ($query) => $query->whereHas('kuotaResmi', fn ($query) => $query->where('petani_id', $petaniTerpilih->id)))
            ->when($musimTerpilih, fn ($query) => $query->whereHas('kuotaResmi', fn ($query) => $query->where('musim_tanam_id', $musimTerpilih->id)))
            ->when($statusTerpilih, fn ($query) => $query->where('status', $statusTerpilih))
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        return view('transaksi.index', [
            'daftarTransaksi' => $daftarTransaksi,
            'daftarPetani' => Petani::orderBy('nama')->get(['id', 'nama']),
            'daftarMusimTanam' => MusimTanam::orderByDesc('tahun')->orderBy('periode')->get(),
            'petaniTerpilih' => $petaniTerpilih,
            'musimTerpilih' => $musimTerpilih,
            'statusTerpilih' => $statusTerpilih,
        ]);
    }

    /**
     * Formulir catat transaksi: pilih petani dulu, lalu pilih kuota yang ditebus.
     */
    public function create(Request $request): View
    {
        $petani = $request->filled('petani_id') ? Petani::find($request->integer('petani_id')) : null;

        $daftarKuota = $petani
            ? $petani->kuotaResmi()
                ->with(['musimTanam', 'komoditas', 'jenisPupuk'])
                ->orderBy('musim_tanam_id')
                ->orderBy('jenis_pupuk_id')
                ->get()
            : collect();

        return view('transaksi.create', [
            'daftarPetani' => Petani::where('aktif', true)->orderBy('nama')->get(['id', 'nama']),
            'petani' => $petani,
            'daftarKuota' => $daftarKuota,
            'daftarKios' => Kios::orderBy('nama')->get(),
            'transaksi' => new TransaksiPenebusan([
                'tanggal' => now(),
                'sumber_informasi' => 'kios',
                'media' => 'whatsapp',
                'status' => 'terverifikasi',
                'kios_id' => $this->kiosBawaan(),
            ]),
        ]);
    }

    /**
     * Kios yang langsung terpilih di formulir: kios pada RDKK tahun terbaru;
     * jika belum ada, satu-satunya kios yang tercatat.
     */
    private function kiosBawaan(): ?int
    {
        $kiosRdkk = Rdkk::query()->whereNotNull('kios_id')->orderByDesc('tahun')->value('kios_id');

        if ($kiosRdkk !== null) {
            return $kiosRdkk;
        }

        return Kios::query()->count() === 1 ? Kios::query()->value('id') : null;
    }

    /**
     * Menyimpan transaksi baru setelah lolos R-07 dan R-08.
     */
    public function store(TransaksiPenebusanRequest $request): RedirectResponse
    {
        $transaksi = TransaksiPenebusan::create($request->validated());
        $kuota = $transaksi->kuotaResmi()->with(['petani', 'musimTanam', 'komoditas', 'jenisPupuk'])->first();

        return redirect()
            ->route('transaksi.index', ['petani_id' => $kuota->petani_id])
            ->with('status', "Penebusan {$transaksi->jumlah_kg} kg ({$kuota->label()}) oleh {$kuota->petani->nama} tersimpan. Sisa kuota: {$kuota->sisaKuota()} kg.");
    }

    /**
     * Formulir ubah transaksi. Kuota induknya tidak dapat dipindah.
     */
    public function edit(TransaksiPenebusan $transaksi): View
    {
        $transaksi->load(['kuotaResmi.petani', 'kuotaResmi.musimTanam', 'kuotaResmi.komoditas', 'kuotaResmi.jenisPupuk']);

        return view('transaksi.edit', [
            'transaksi' => $transaksi,
            'daftarKios' => Kios::orderBy('nama')->get(),
        ]);
    }

    /**
     * Menyimpan perubahan transaksi.
     */
    public function update(TransaksiPenebusanRequest $request, TransaksiPenebusan $transaksi): RedirectResponse
    {
        $transaksi->update($request->safe()->except('kuota_resmi_id'));

        return redirect()
            ->route('transaksi.index', ['petani_id' => $transaksi->kuotaResmi->petani_id])
            ->with('status', 'Transaksi berhasil diperbarui.');
    }

    /**
     * Menandai transaksi yang menunggu sebagai terverifikasi.
     */
    public function verifikasi(TransaksiPenebusan $transaksi): RedirectResponse
    {
        $transaksi->update(['status' => 'terverifikasi']);

        return back()->with('status', 'Transaksi ditandai terverifikasi dan kini mengurangi sisa kuota.');
    }

    /**
     * Menghapus transaksi yang salah catat.
     */
    public function destroy(TransaksiPenebusan $transaksi): RedirectResponse
    {
        $transaksi->delete();

        return back()->with('status', 'Transaksi berhasil dihapus.');
    }
}