<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class ValidPersonName implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value)) {
            $fail(__('The :attribute field must contain letters only.'));

            return;
        }

        $trimmed = trim($value);

        if ($trimmed === '' || ! preg_match('/\p{L}/u', $trimmed)) {
            $fail(__('The :attribute field must contain letters only.'));

            return;
        }

        if (! preg_match("/^[\p{L}\s'\x{2019}-]+$/u", $trimmed)) {
            $fail(__('The :attribute may only contain letters, spaces, apostrophes, and hyphens.'));
        }
    }
}
