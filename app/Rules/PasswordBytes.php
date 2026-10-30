<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** BCrypt memakai paling banyak 72 byte; tolak input yang akan terpotong. */
class PasswordBytes implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (is_string($value) && (strlen($value) > 72 || str_contains($value, "\0"))) {
            $fail('Kata sandi maksimal 72 byte dan tidak boleh mengandung karakter nol.');
        }
    }
}
