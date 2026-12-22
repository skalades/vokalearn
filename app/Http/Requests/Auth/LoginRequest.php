<?php

namespace App\Http\Requests\Auth;

use Closure;
use Illuminate\Foundation\Http\FormRequest;

class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('email')) {
            $this->merge([
                'email' => trim((string) $this->input('email')),
            ]);
        }
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'email' => [
                'required',
                'string',
                'max:190',
                function (string $attribute, mixed $value, Closure $fail): void {
                    $identifier = trim((string) $value);
                    if ($identifier === '') {
                        return;
                    }

                    if (str_contains($identifier, '@')) {
                        if (! filter_var($identifier, FILTER_VALIDATE_EMAIL)) {
                            $fail('Format email tidak valid. Contoh: nama@sekolah.vokalearn.id.');
                        }

                        return;
                    }

                    if (! preg_match('/^[A-Za-z0-9._-]{4,30}$/', $identifier)) {
                        $fail('Masukkan NIS/NISN siswa (tanpa spasi) atau alamat email sekolah yang valid.');
                    }
                },
            ],
            'password' => ['required', 'string'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'email.required' => 'Masukkan NIS/NISN siswa atau alamat email sekolah Anda terlebih dahulu.',
            'email.max' => 'Identitas masuk terlalu panjang.',
            'password.required' => 'Masukkan kata sandi akun Anda.',
        ];
    }
}
