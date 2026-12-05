<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RegisterRequest extends FormRequest
{
    /**
     * Registrasi publik untuk akun internal fase pengujian.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Role tidak divalidasi maupun dipakai: registrasi publik selalu "peserta".
     */
    protected function prepareForValidation(): void
    {
        // InputBag request bukan sumber input untuk payload JSON; replace()
        // menimpa sumber yang benar (json/request) sehingga role benar-benar hilang.
        $this->replace($this->except('role'));
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', 'min:8'],
        ];
    }
}
