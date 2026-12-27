<?php

namespace App\Http\Requests;

use App\Models\Kios;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class KiosRequest extends FormRequest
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
            'kode' => ['nullable', 'string', 'max:30'],
            'nama' => [
                'required',
                'string',
                'max:100',
                Rule::unique('kios', 'nama')->ignore($this->route('kios')),
            ],
            'jenis' => ['required', Rule::in(array_keys(Kios::JENIS))],
            'nama_pemilik' => ['nullable', 'string', 'max:100'],
            'no_hp' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\- ]+$/'],
            'alamat' => ['nullable', 'string', 'max:255'],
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
            'nama.required' => 'Nama kios wajib diisi.',
            'nama.unique' => 'Kios dengan nama ini sudah ada.',
            'jenis.required' => 'Jenis titik serah wajib dipilih.',
            'jenis.in' => 'Jenis titik serah harus pengecer, gapoktan, pokdakan, atau koperasi.',
            'no_hp.regex' => 'Nomor HP hanya boleh berisi angka, spasi, tanda + atau -.',
        ];
    }
}