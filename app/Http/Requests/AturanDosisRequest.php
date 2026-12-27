<?php

namespace App\Http\Requests;

use App\Models\Desa;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AturanDosisRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     * Kecamatan dipilih dari kecamatan yang ada di master alamat, sehingga penulisannya
     * sama dengan kecamatan poktan dan aturan pasti ditemukan saat estimasi.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'kecamatan' => ['required', 'string', Rule::in(Desa::query()->distinct()->pluck('kecamatan'))],
            'komoditas_id' => [
                'required',
                Rule::exists('komoditas', 'id'),
                Rule::unique('aturan_dosis', 'komoditas_id')
                    ->where('kecamatan', $this->input('kecamatan'))
                    ->where('jenis_pupuk_id', $this->input('jenis_pupuk_id'))
                    ->where('tahun', $this->input('tahun'))
                    ->ignore($this->route('aturan_dosis')),
            ],
            'jenis_pupuk_id' => ['required', Rule::exists('jenis_pupuk', 'id')],
            'tahun' => ['required', 'integer', 'between:2020,2100'],
            'dosis_kg_per_ha' => ['required', 'integer', 'min:1', 'max:2000'],
            'sumber' => ['nullable', 'string', 'max:255'],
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
            'kecamatan.required' => 'Kecamatan wajib dipilih.',
            'kecamatan.in' => 'Kecamatan tidak ada di master alamat.',
            'komoditas_id.required' => 'Komoditas wajib dipilih.',
            'komoditas_id.exists' => 'Komoditas yang dipilih tidak ditemukan.',
            'komoditas_id.unique' => 'Aturan untuk kecamatan, komoditas, jenis pupuk, dan tahun ini sudah ada. Ubah aturan yang lama.',
            'jenis_pupuk_id.required' => 'Jenis pupuk wajib dipilih.',
            'jenis_pupuk_id.exists' => 'Jenis pupuk yang dipilih tidak ditemukan.',
            'tahun.required' => 'Tahun berlaku wajib diisi.',
            'tahun.between' => 'Tahun harus antara 2020 dan 2100.',
            'dosis_kg_per_ha.required' => 'Dosis wajib diisi.',
            'dosis_kg_per_ha.integer' => 'Dosis harus bilangan bulat (kg/ha).',
            'dosis_kg_per_ha.min' => 'Dosis minimal 1 kg/ha.',
            'dosis_kg_per_ha.max' => 'Dosis terlalu besar. Periksa kembali angkanya (kg/ha).',
        ];
    }
}