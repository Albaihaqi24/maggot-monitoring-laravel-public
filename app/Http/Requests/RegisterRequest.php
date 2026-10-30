<?php

namespace App\Http\Requests;

use App\Rules\PasswordBytes;
use Illuminate\Foundation\Http\FormRequest;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['name' => 'required|string|max:80', 'email' => 'required|string|email|max:255|unique:users,email', 'password' => ['required', 'string', 'min:8', 'confirmed', new PasswordBytes]];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['email' => mb_strtolower(trim((string) $this->input('email'))), 'name' => trim((string) $this->input('name'))]);
    }
}
