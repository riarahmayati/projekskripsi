<?php

namespace App\Http\Requests\Admin;

use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\Validator;

class PenggunaRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Isian yang tidak sesuai peran dikosongkan, misalnya akun Super Admin
     * tidak boleh punya poktan maupun gapoktan.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'gapoktan_id' => $this->input('peran') === User::PERAN_GAPOKTAN ? $this->input('gapoktan_id') : null,
            'poktan_id' => $this->input('peran') === User::PERAN_POKTAN ? $this->input('poktan_id') : null,
        ]);
    }

    /**
     * Password hanya wajib saat menambah akun; mengganti password lewat tombol "Reset password".
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $aturan = [
            'name' => ['required', 'string', 'max:100'],
            'username' => [
                'required',
                'string',
                'min:4',
                'max:50',
                'regex:/^[A-Za-z0-9._-]+$/',
                Rule::unique('users', 'username')->ignore($this->route('pengguna')),
            ],
            'peran' => ['required', Rule::in(array_keys(User::LABEL_PERAN))],
            'gapoktan_id' => ['nullable', 'required_if:peran,'.User::PERAN_GAPOKTAN, 'integer', 'exists:gapoktan,id'],
            'poktan_id' => ['nullable', 'required_if:peran,'.User::PERAN_POKTAN, 'integer', 'exists:poktan,id'],
        ];

        if ($this->route('pengguna') === null) {
            $aturan['password'] = ['required', 'confirmed', Password::min(8)];
        }

        return $aturan;
    }

    /**
     * Super Admin tidak boleh menurunkan peran akunnya sendiri,
     * supaya sistem tidak kehilangan pengelola.
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                $akunDiubah = $this->route('pengguna');

                if ($akunDiubah instanceof User
                    && $akunDiubah->is($this->user())
                    && $this->input('peran') !== User::PERAN_SUPER_ADMIN) {
                    $validator->errors()->add('peran', 'Anda tidak dapat mengubah peran akun Anda sendiri.');
                }
            },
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
            'name.required' => 'Nama wajib diisi.',
            'username.required' => 'Username wajib diisi.',
            'username.min' => 'Username minimal 4 karakter.',
            'username.regex' => 'Username hanya boleh berisi huruf, angka, titik (.), strip (-), dan garis bawah (_), tanpa spasi.',
            'username.unique' => 'Username sudah dipakai akun lain.',
            'peran.required' => 'Peran wajib dipilih.',
            'peran.in' => 'Peran tidak dikenal.',
            'gapoktan_id.required_if' => 'Akun gapoktan harus dihubungkan ke salah satu gapoktan.',
            'poktan_id.required_if' => 'Akun ketua poktan harus dihubungkan ke salah satu poktan.',
            'password.required' => 'Password wajib diisi.',
            'password.confirmed' => 'Ulangi password tidak sama.',
            'password.min' => 'Password minimal 8 karakter.',
        ];
    }
}