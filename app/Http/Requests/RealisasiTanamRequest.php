<?php

namespace App\Http\Requests;

use App\Models\Petani;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RealisasiTanamRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Setiap bidang lahan milik petani wajib dicatat: ditanami atau tidak.
     * Komoditas dan luas hanya diperiksa jika bidang itu ditanami.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var Petani $petani */
        $petani = $this->route('petani');

        $aturan = ['bidang' => ['required', 'array']];

        foreach ($petani->lahan as $lahan) {
            $kunci = "bidang.{$lahan->id}";

            $aturan["{$kunci}.ditanam"] = ['required', 'boolean'];
            $aturan["{$kunci}.komoditas_id"] = ["exclude_unless:{$kunci}.ditanam,1", 'required', Rule::exists('komoditas', 'id')];
            $aturan["{$kunci}.luas_tanam_m2"] = ["exclude_unless:{$kunci}.ditanam,1", 'required', 'integer', 'min:1', "max:{$lahan->luas_m2}"];
            $aturan["{$kunci}.keterangan"] = ['nullable', 'string', 'max:255'];
        }

        return $aturan;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'bidang.*.ditanam.required' => 'Tandai apakah bidang ini ditanami.',
            'bidang.*.komoditas_id.required' => 'Pilih komoditas yang benar-benar ditanam.',
            'bidang.*.komoditas_id.exists' => 'Komoditas yang dipilih tidak ditemukan.',
            'bidang.*.luas_tanam_m2.required' => 'Luas tanam wajib diisi.',
            'bidang.*.luas_tanam_m2.integer' => 'Luas tanam diisi dalam m² berupa bilangan bulat.',
            'bidang.*.luas_tanam_m2.min' => 'Luas tanam minimal 1 m².',
            'bidang.*.luas_tanam_m2.max' => 'Luas tanam tidak boleh melebihi luas bidang (:max m²).',
            'bidang.*.keterangan.max' => 'Keterangan paling banyak 255 karakter.',
        ];
    }
}