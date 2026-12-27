<?php

namespace App\Http\Requests\Admin;

use App\Models\Dusun;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class PoktanRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Wilayah poktan = dusun hamparan lahannya, dipilih dari master alamat.
     * Nama dusun, desa, kecamatan, dan kabupaten disalin otomatis dari master.
     */
    protected function prepareForValidation(): void
    {
        $dusun = $this->filled('dusun_id') ? Dusun::with('desa')->find($this->integer('dusun_id')) : null;

        $this->merge([
            'dusun' => $dusun?->nama,
            'desa' => $dusun?->desa->nama,
            'kecamatan' => $dusun?->desa->kecamatan,
            'kabupaten' => $dusun?->desa->kabupaten,
        ]);
    }

    /**
     * Identitas poktan. Saat poktan baru dibuat, akun ketuanya ikut dibuat,
     * jadi username dan password hanya wajib pada formulir tambah.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $aturan = [
            'gapoktan_id' => ['required', 'integer', 'exists:gapoktan,id'],
            'nama' => [
                'required',
                'string',
                'max:100',
                Rule::unique('poktan', 'nama')
                    ->where('desa', $this->input('desa'))
                    ->where('kecamatan', $this->input('kecamatan'))
                    ->ignore($this->route('poktan')),
            ],
            'dusun_id' => ['required', 'integer', Rule::exists('dusun', 'id')],
            'dusun' => ['nullable', 'string'],
            'desa' => ['nullable', 'string'],
            'kecamatan' => ['nullable', 'string'],
            'kabupaten' => ['nullable', 'string'],
            'nama_ketua' => ['required', 'string', 'max:100'],
            'nama_ppl' => ['nullable', 'string', 'max:100'],
        ];

        if ($this->sedangMenambah()) {
            $aturan['username'] = ['required', 'string', 'min:4', 'max:50', 'regex:/^[A-Za-z0-9._-]+$/', 'unique:users,username'];
            $aturan['password'] = ['required', 'confirmed', Password::min(8)];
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
            'gapoktan_id.required' => 'Pilih gapoktan yang membawahi poktan ini.',
            'gapoktan_id.exists' => 'Gapoktan tidak ditemukan.',
            'nama.required' => 'Nama kelompok tani wajib diisi.',
            'nama.unique' => 'Kelompok tani dengan nama ini sudah terdaftar di desa tersebut.',
            'dusun_id.required' => 'Pilih dusun wilayah hamparan poktan.',
            'dusun_id.exists' => 'Dusun tidak ditemukan di master alamat.',
            'nama_ketua.required' => 'Nama ketua poktan wajib diisi.',
            'username.required' => 'Username akun ketua wajib diisi.',
            'username.min' => 'Username minimal 4 karakter.',
            'username.regex' => 'Username hanya boleh berisi huruf, angka, titik (.), strip (-), dan garis bawah (_), tanpa spasi.',
            'username.unique' => 'Username sudah dipakai akun lain.',
            'password.required' => 'Password akun ketua wajib diisi.',
            'password.confirmed' => 'Ulangi password tidak sama.',
            'password.min' => 'Password minimal 8 karakter.',
        ];
    }

    /**
     * Formulir tambah (belum ada poktan di alamat), bukan formulir ubah.
     */
    public function sedangMenambah(): bool
    {
        return $this->route('poktan') === null;
    }
}