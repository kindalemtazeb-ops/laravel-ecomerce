<?php

namespace App\Models;

use App\Notifications\EmailVerificationCode;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;

#[Fillable(['name', 'email', 'password', 'role', 'status'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    public function wishlists()
    {
        return $this->hasMany(Wishlist::class);
    }

    public function isAdmin(): bool
    {
        return strtolower((string) $this->role) === 'admin' || (bool) $this->is_admin;
    }

    public function sendEmailVerificationNotification(): void
    {
        $code = (string) random_int(100000, 999999);
        $expiresAt = now()->addMinutes(10);

        Cache::put($this->verificationCodeCacheKey(), Hash::make($code), $expiresAt);
        Cache::put($this->verificationAttemptsCacheKey(), 0, $expiresAt);

        $this->notify(new EmailVerificationCode($code));
    }

    public function verifyEmailVerificationCode(string $code): bool
    {
        $verificationCodeKey = $this->verificationCodeCacheKey();
        $hashedCode = Cache::get($verificationCodeKey);

        if (! is_string($hashedCode)) {
            return false;
        }

        $attemptsKey = $this->verificationAttemptsCacheKey();
        $attempts = (int) Cache::get($attemptsKey, 0);

        if ($attempts >= 5) {
            Cache::forget($verificationCodeKey);
            Cache::forget($attemptsKey);

            return false;
        }

        Cache::increment($attemptsKey);

        if (! Hash::check($code, $hashedCode)) {
            if ($attempts + 1 >= 5) {
                Cache::forget($verificationCodeKey);
                Cache::forget($attemptsKey);
            }

            return false;
        }

        Cache::forget($verificationCodeKey);
        Cache::forget($attemptsKey);

        return true;
    }

    private function verificationCodeCacheKey(): string
    {
        return 'email-verification-code:'.$this->getKey();
    }

    private function verificationAttemptsCacheKey(): string
    {
        return 'email-verification-attempts:'.$this->getKey();
    }

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_admin' => 'boolean',
        ];
    }
}
