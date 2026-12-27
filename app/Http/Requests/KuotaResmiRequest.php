<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class KuotaResmiRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Isian kuota berbentuk kuota[petani_id][musim_tanam_id][jenis_pupuk_id] = jumlah kg.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $poktanId = $this->user()->poktan_id;
        return [
            'tahun' => ['required', 'integer', Rule::exists('musim_tanam', 'tahun')->where('poktan_id', $poktanId)],
            'komoditas_id' => ['required', Rule::exists('komoditas', 'id')],
            'sumber_dokumen' => ['nullable', 'string', 'max:255'],
            'kuota' => ['array'],
            'kuota.*.*.*' => ['nullable', 'integer', 'min:0', 'max:100000'],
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
            'tahun.exists' => 'Belum ada musim tanam untuk tahun ini.',
            'komoditas_id.exists' => 'Komoditas tidak ditemukan.',
            'kuota.*.*.*.integer' => 'Isi dengan bilangan bulat (kg).',
            'kuota.*.*.*.min' => 'Kuota tidak boleh negatif.',
            'kuota.*.*.*.max' => 'Angka terlalu besar. Periksa kembali.',
        ];
    }
}