<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DusunRequest extends FormRequest
{
    /**
     * Pesan kesalahan dusun ditampilkan terpisah dari formulir desa di halaman yang sama.
     *
     * @var string
     */
    protected $errorBag = 'dusun';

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
        // Tambah dusun: desa dari alamat (/admin/desa/{desa}/dusun). Ubah dusun: desa milik dusun itu.
        $desaId = $this->route('desa')?->id ?? $this->route('dusun')?->desa_id;

        return [
            'nama' => [
                'required',
                'string',
                'max:50',
                Rule::unique('dusun', 'nama')->where('desa_id', $desaId)->ignore($this->route('dusun')),
            ],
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
            'nama.required' => 'Nama dusun wajib diisi.',
            'nama.unique' => 'Dusun dengan nama ini sudah ada di desa tersebut.',
        ];
    }
}