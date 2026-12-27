<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class LahanRequest extends FormRequest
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
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'petani_id' => ['required', Rule::exists('petani', 'id')->where('poktan_id', $this->user()->poktan_id)],
            'nomor_sppt' => ['nullable', 'string', 'max:30'],
            'luas_m2' => ['required', 'integer', 'min:1', 'max:1000000'],
            'status_kepemilikan' => ['required', 'in:pemilik,penggarap'],
            'koordinat' => ['nullable', 'string', 'max:50', 'regex:/^-?\d{1,2}\.\d+,\s*-?\d{1,3}\.\d+$/'],
            'batas_utara' => ['nullable', 'string', 'max:100'],
            'batas_selatan' => ['nullable', 'string', 'max:100'],
            'batas_barat' => ['nullable', 'string', 'max:100'],
            'batas_timur' => ['nullable', 'string', 'max:100'],
            'keterangan' => ['nullable', 'string', 'max:255'],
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
            'petani_id.required' => 'Pemilik/penggarap lahan wajib dipilih.',
            'petani_id.exists' => 'Petani yang dipilih tidak ditemukan.',
            'nomor_sppt.max' => 'Nomor SPPT maksimal 30 karakter.',
            'luas_m2.required' => 'Luas lahan wajib diisi.',
            'luas_m2.integer' => 'Luas lahan diisi dalam m² berupa bilangan bulat, tanpa koma.',
            'luas_m2.min' => 'Luas lahan minimal 1 m².',
            'luas_m2.max' => 'Luas lahan terlalu besar. Periksa kembali satuannya (m²).',
            'status_kepemilikan.required' => 'Status kepemilikan wajib dipilih.',
            'status_kepemilikan.in' => 'Status kepemilikan harus pemilik atau penggarap.',
            'koordinat.regex' => 'Format koordinat: lintang,bujur. Contoh: -7.480936,112.342861',
        ];
    }
}