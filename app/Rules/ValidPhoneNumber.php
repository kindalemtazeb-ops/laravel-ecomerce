<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class ValidPhoneNumber implements ValidationRule
{
    public function __construct(private readonly ?string $countryOrDialCode = null) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value)) {
            $fail(__('Enter a valid phone number.'));

            return;
        }

        $raw = trim($value);

        if ($raw === '' || preg_match('/[A-Za-z\p{L}]/u', $raw)) {
            $fail(__('Phone numbers cannot contain letters.'));

            return;
        }

        $normalized = preg_replace('/[\s().-]+/', '', $raw) ?? '';
        if (! preg_match('/^\+?\d+$/', $normalized)) {
            $fail(__('Enter a valid phone number.'));

            return;
        }

        $context = strtolower(trim((string) $this->countryOrDialCode));

        if ($context === '' || $context === 'ethiopia' || $context === '+251') {
            $isLocalEt = preg_match('/^0?[79]\d{8}$/', $normalized) === 1;
            $isIntlEt = preg_match('/^\+?251[79]\d{8}$/', $normalized) === 1;

            if (! $isLocalEt && ! $isIntlEt) {
                $fail(__('Enter a valid Ethiopian phone number (e.g. 0912345678, 0712345678, or +251912345678).'));
            }

            return;
        }

        if ($context === 'india' || $context === '+91') {
            $isValidIndia = preg_match('/^(?:\+?91)?[6-9]\d{9}$/', $normalized) === 1;
            if (! $isValidIndia) {
                $fail(__('Enter a valid Indian phone number (10 digits starting with 6-9 or +91).'));
            }

            return;
        }

        $europeanRules = [
            'united kingdom' => ['code' => '44', 'pattern' => '/^(?:\+?44|0)7\d{9}$|^(?:\+?44|0)\d{9,10}$/'],
            '+44' => ['code' => '44', 'pattern' => '/^(?:\+?44|0)7\d{9}$|^(?:\+?44|0)\d{9,10}$/'],
            'germany' => ['code' => '49', 'pattern' => '/^(?:\+?49|0)\d{8,12}$/'],
            '+49' => ['code' => '49', 'pattern' => '/^(?:\+?49|0)\d{8,12}$/'],
            'france' => ['code' => '33', 'pattern' => '/^(?:\+?33|0)[1-9]\d{8}$/'],
            '+33' => ['code' => '33', 'pattern' => '/^(?:\+?33|0)[1-9]\d{8}$/'],
            'italy' => ['code' => '39', 'pattern' => '/^(?:\+?39)\d{8,11}$|^3\d{8,9}$/'],
            '+39' => ['code' => '39', 'pattern' => '/^(?:\+?39)\d{8,11}$|^3\d{8,9}$/'],
        ];

        if (array_key_exists($context, $europeanRules)) {
            if (preg_match($europeanRules[$context]['pattern'], $normalized) !== 1) {
                $fail(__('Enter a valid phone number for the selected country.'));
            }

            return;
        }

        if (str_starts_with($context, '+')) {
            $dialDigits = ltrim($context, '+');
            $stripped = ltrim($normalized, '+');
            if (str_starts_with($normalized, '+') && ! str_starts_with($stripped, $dialDigits)) {
                $fail(__('The phone number prefix does not match the selected country code.'));

                return;
            }
            $digitsCount = strlen(str_starts_with($stripped, $dialDigits) ? substr($stripped, strlen($dialDigits)) : $stripped);
            if ($digitsCount < 7 || $digitsCount > 13) {
                $fail(__('Enter a valid phone number for the selected country code.'));
            }

            return;
        }

        if (preg_match('/^\+?[1-9]\d{7,14}$/', $normalized) !== 1) {
            $fail(__('Enter a valid international phone number (8 to 15 digits).'));
        }
    }
}
