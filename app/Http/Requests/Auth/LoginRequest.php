<?php

namespace App\Http\Requests\Auth;

use App\Models\User;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
{
    private const DUMMY_HASH = '$2y$12$abcdefghijklmnopqrstuuABCDEFGHIJKLMNOPQRSTUVWXYZ01234';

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
        $rules = [
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ];

        if ($this->requiresSecurityPuzzle()) {
            $rules['security_answer'] = ['required', 'integer', 'between:1,9'];
            $rules['security_token'] = ['nullable', 'string'];
        }

        return $rules;
    }

    public function requiresSecurityPuzzle(): bool
    {
        return (int) $this->session()->get('login_failed_attempts', 0) >= 2
            || RateLimiter::tooManyAttempts($this->throttleKey(), 5);
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('email'))) {
            $this->merge([
                'email' => Str::lower(trim($this->input('email'))),
            ]);
        }
    }

    /**
     * Attempt to authenticate the request's credentials.
     *
     * @throws ValidationException
     */
    public function authenticate(): void
    {
        $this->ensureIsNotRateLimited();

        if ($this->requiresSecurityPuzzle()) {
            $expectedAnswer = filter_var($this->session()->get('login_security_challenge'), FILTER_VALIDATE_INT);
            $expectedToken = $expectedAnswer !== false
                ? hash_hmac('sha256', $expectedAnswer.'|'.$this->session()->getId(), (string) config('app.key'))
                : '';
            $providedToken = (string) $this->input('security_token', '');
            $tokenValid = $providedToken === '' || ($expectedToken !== '' && hash_equals($expectedToken, $providedToken));

            if ($expectedAnswer === false || (int) $this->input('security_answer') !== $expectedAnswer || ! $tokenValid) {
                $this->session()->put('login_security_challenge', random_int(1, 9));

                throw ValidationException::withMessages([
                    'security_answer' => __('The security puzzle answer did not match. Please try again.'),
                ]);
            }
        }

        $user = User::query()
            ->whereRaw('LOWER(email) = ?', [$this->string('email')->toString()])
            ->first();

        $passwordMatches = Hash::check(
            $this->string('password')->toString(),
            $user?->password ?? self::DUMMY_HASH,
        );

        if (! $passwordMatches || $user === null || $user->isAdmin()) {
            RateLimiter::hit($this->throttleKey());
            $failedAttempts = (int) $this->session()->get('login_failed_attempts', 0) + 1;
            $this->session()->put('login_failed_attempts', $failedAttempts);

            if ($failedAttempts >= 2) {
                $this->session()->put('login_security_challenge', random_int(1, 9));
            }

            throw ValidationException::withMessages([
                'email' => trans('auth.failed'),
            ]);
        }

        $remember = $user->role !== 'vendor' && ! $user->isAdmin() && $this->boolean('remember');

        Auth::guard('web')->login($user, $remember);

        RateLimiter::clear($this->throttleKey());
        $this->session()->forget(['login_failed_attempts', 'login_security_challenge']);
    }

    /**
     * Ensure the login request is not rate limited.
     *
     * @throws ValidationException
     */
    public function ensureIsNotRateLimited(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), 5)) {
            return;
        }

        event(new Lockout($this));

        $seconds = RateLimiter::availableIn($this->throttleKey());

        throw ValidationException::withMessages([
            'email' => trans('auth.throttle', [
                'seconds' => $seconds,
                'minutes' => ceil($seconds / 60),
            ]),
        ]);
    }

    /**
     * Get the rate limiting throttle key for the request.
     */
    public function throttleKey(): string
    {
        return Str::transliterate(Str::lower($this->string('email')).'|'.$this->ip());
    }
}
