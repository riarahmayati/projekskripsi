<?php

namespace App\Http\Requests;

use App\Models\Petani;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PenggunaanLahanRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Aturan dibuat untuk setiap bidang lahan milik petani yang sedang diisi.
     * Komoditas dan luas tanam hanya diperiksa jika bidang itu dicentang "ditanami".
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var Petani $petani */
        $petani = $this->route('petani');
        $komoditasSah = Rule::exists('komoditas', 'id');


        $aturan = ['bidang' => ['array']];

        foreach ($petani->lahan as $lahan) {
            $kunci = "bidang.{$lahan->id}";

            $aturan["{$kunci}.ditanam"] = ['boolean'];
            $aturan["{$kunci}.komoditas_id"] = ["exclude_unless:{$kunci}.ditanam,1", 'required', $komoditasSah];
            $aturan["{$kunci}.luas_tanam_m2"] = ["exclude_unless:{$kunci}.ditanam,1", 'required', 'integer', 'min:1', "max:{$lahan->luas_m2}"];
        }

        return $aturan;
    }

    /**
     * Pesan kesalahan dalam bahasa Indonesia.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'bidang.*.komoditas_id.required' => 'Pilih komoditas untuk bidang yang ditanami.',
            'bidang.*.komoditas_id.exists' => 'Komoditas yang dipilih tidak ditemukan.',
            'bidang.*.luas_tanam_m2.required' => 'Luas tanam wajib diisi.',
            'bidang.*.luas_tanam_m2.integer' => 'Luas tanam diisi dalam m² berupa bilangan bulat.',
            'bidang.*.luas_tanam_m2.min' => 'Luas tanam minimal 1 m².',
            'bidang.*.luas_tanam_m2.max' => 'Luas tanam tidak boleh melebihi luas bidang (:max m²).',
        ];
    }
}