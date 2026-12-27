<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PetaniRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Checkbox yang tidak dicentang tidak ikut terkirim, jadi nilainya diisi false.
     * RT/RW ditulis tiga angka seperti di KTP: 1 → 001, 12 → 012.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'aktif' => $this->boolean('aktif'),
            'rt' => $this->tigaAngka($this->input('rt')),
            'rw' => $this->tigaAngka($this->input('rw')),
        ]);
    }

    private function tigaAngka(mixed $nilai): mixed
    {
        $nilai = is_string($nilai) ? trim($nilai) : $nilai;

        return is_string($nilai) && ctype_digit($nilai) && strlen($nilai) < 3
            ? str_pad($nilai, 3, '0', STR_PAD_LEFT)
            : $nilai;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'nik' => ['required', 'digits:16', Rule::unique('petani', 'nik')->ignore($this->route('petani'))],
            'no_kk' => ['nullable', 'digits:16'],
            'nama' => ['required', 'string', 'max:100'],
            'tempat_lahir' => ['nullable', 'string', 'max:50'],
            'tanggal_lahir' => ['nullable', 'date', 'before:today'],
            'nama_ibu_kandung' => ['nullable', 'string', 'max:100'],
            'dusun_id' => ['nullable', 'integer', Rule::exists('dusun', 'id')],
            'rt' => ['nullable', 'required_with:rw', 'digits:3'],
            'rw' => ['nullable', 'required_with:rt', 'digits:3'],
            'alamat' => ['nullable', 'string', 'max:255'],
            'no_hp' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\-\s]+$/'],
            'aktif' => ['boolean'],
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
            'nik.required' => 'NIK wajib diisi.',
            'nik.digits' => 'NIK harus terdiri dari 16 angka.',
            'nik.unique' => 'NIK ini sudah terdaftar atas nama petani lain.',
            'no_kk.digits' => 'Nomor KK harus terdiri dari 16 angka.',
            'nama.required' => 'Nama petani wajib diisi.',
            'nama.max' => 'Nama petani maksimal 100 karakter.',
            'no_hp.regex' => 'Nomor HP hanya boleh berisi angka.',
            'tanggal_lahir.date' => 'Tanggal lahir tidak valid.',
            'tanggal_lahir.before' => 'Tanggal lahir harus sebelum hari ini.',
            'dusun_id.exists' => 'Dusun tidak ditemukan di master alamat.',
            'rt.required_with' => 'RT wajib diisi jika RW diisi.',
            'rw.required_with' => 'RW wajib diisi jika RT diisi.',
            'rt.digits' => 'RT berupa angka, paling banyak 3 digit.',
            'rw.digits' => 'RW berupa angka, paling banyak 3 digit.',
        ];
    }
}