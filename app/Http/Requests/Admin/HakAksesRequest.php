<?php

namespace App\Http\Requests\Admin;

use App\Models\HakAkses;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class HakAksesRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Setiap isian akses[peran][fitur] hanya boleh berisi pilihan yang tersedia untuk fitur itu.
     * Fitur yang dikunci ("tetap") tidak punya isian sehingga tidak dapat diubah lewat formulir.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $aturan = [];

        foreach (HakAkses::FITUR as $fitur => $definisi) {
            foreach ($definisi['atur'] ?? [] as $peran => $pengaturan) {
                $aturan["akses.{$peran}.{$fitur}"] = ['required', Rule::in($pengaturan['pilihan'])];
            }
        }

        return $aturan;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'akses.*.*.required' => 'Tingkat akses wajib dipilih.',
            'akses.*.*.in' => 'Tingkat akses ini tidak tersedia untuk fitur tersebut.',
        ];
    }
}