<?php

namespace App\Http\Requests;

use App\Models\KuotaResmi;
use App\Models\Petani;
use App\Models\TransaksiPenebusan;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class TransaksiPenebusanRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Pemeriksaan bentuk isian. Aturan R-07 dan R-08 diperiksa di after().
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $kuotaSah = Rule::exists('kuota_resmi', 'id')
            ->where(fn ($query) => $query->whereIn('petani_id', Petani::query()->select('id')));

        return [
            'kuota_resmi_id' => [Rule::requiredIf($this->transaksiYangDiubah() === null), $kuotaSah],
            'kios_id' => ['nullable', Rule::exists('kios', 'id')],
            'tanggal' => ['required', 'date', 'before_or_equal:today'],
            'jumlah_kg' => ['required', 'integer', 'min:1', 'max:100000'],
            'sumber_informasi' => ['required', 'in:petani,kios'],
            'media' => ['required', 'in:whatsapp,lisan,lainnya'],
            'status' => ['required', 'in:menunggu,terverifikasi'],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * Aturan bisnis yang membutuhkan data kuota dari database.
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $kuota = $this->kuotaResmi();
                $tanggal = CarbonImmutable::parse($this->input('tanggal'));
                $tahunRdkk = $kuota->musimTanam->tahun;
                $batasSisa = $kuota->batasPengambilanSisa();

                if ($tanggal->year < $tahunRdkk) {
                    $validator->errors()->add('tanggal', "Tanggal berada sebelum tahun RDKK {$tahunRdkk}.");
                }

                if ($tanggal->greaterThan($batasSisa)) {
                    $validator->errors()->add('tanggal', "Melewati batas pengambilan sisa ({$batasSisa->format('d/m/Y')}). Sisa kuota {$kuota->musimTanam->label()} sudah hangus.");
                }

                $sisa = $kuota->sisaUntukTransaksiBaru($this->transaksiYangDiubah());

                if ((int) $this->input('jumlah_kg') > $sisa) {
                    $validator->errors()->add('jumlah_kg', "Melebihi sisa kuota. Yang masih dapat dicatat paling banyak {$sisa} kg.");
                }
            },
        ];
    }

    /**
     * Pesan kesalahan dalam bahasa Indonesia.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'kuota_resmi_id.required' => 'Pilih kuota (musim tanam dan jenis pupuk) yang ditebus.',
            'kuota_resmi_id.exists' => 'Kuota tidak ditemukan.',
            'kios_id.exists' => 'Kios tidak ditemukan.',
            'tanggal.required' => 'Tanggal penebusan wajib diisi.',
            'tanggal.before_or_equal' => 'Tanggal penebusan tidak boleh di masa depan.',
            'jumlah_kg.required' => 'Jumlah yang ditebus wajib diisi.',
            'jumlah_kg.integer' => 'Jumlah diisi dalam kg berupa bilangan bulat.',
            'jumlah_kg.min' => 'Jumlah minimal 1 kg.',
            'sumber_informasi.in' => 'Sumber informasi harus petani atau kios.',
            'media.in' => 'Media harus WhatsApp, lisan, atau lainnya.',
            'status.in' => 'Status harus menunggu atau terverifikasi.',
        ];
    }

    /**
     * Kuota yang menjadi induk transaksi: dari transaksi yang diubah, atau dari pilihan formulir.
     */
    public function kuotaResmi(): KuotaResmi
    {
        $idKuota = $this->transaksiYangDiubah()?->kuota_resmi_id ?? $this->input('kuota_resmi_id');

        return KuotaResmi::with('musimTanam')->findOrFail($idKuota);
    }

    private function transaksiYangDiubah(): ?TransaksiPenebusan
    {
        $transaksi = $this->route('transaksi');

        return $transaksi instanceof TransaksiPenebusan ? $transaksi : null;
    }
}