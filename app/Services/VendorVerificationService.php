<?php

namespace App\Services;

use App\Mail\VendorEmailVerificationCode;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class VendorVerificationService
{
    private const CODE_LIFETIME_MINUTES = 10;

    private const MAX_CODE_ATTEMPTS = 5;

    public function __construct(private readonly SmsService $smsService) {}

    public function issueEmailCode(User $user): string
    {
        $code = $this->issueCode(
            $user,
            'vendor_email_otp_hash',
            'vendor_email_otp_expires_at',
            'vendor_email_otp_attempts',
        );

        try {
            Mail::to($user->email)->send(new VendorEmailVerificationCode($code));
        } catch (Throwable $exception) {
            Log::warning('Vendor email verification dispatch failed.', [
                'user_id' => $user->id,
                'error' => $exception->getMessage(),
            ]);
        }

        return $code;
    }

    public function issuePhoneCode(User $user, string $channel = 'both'): ?string
    {
        $code = $this->issueCode(
            $user,
            'vendor_phone_otp_hash',
            'vendor_phone_otp_expires_at',
            'vendor_phone_otp_attempts',
        );

        $cacheKey = $this->phoneOtpCacheKey($user);
        Cache::put($cacheKey, [
            'hash' => $user->vendor_phone_otp_hash,
            'expires_at' => now()->addMinutes(self::CODE_LIFETIME_MINUTES)->timestamp,
            'attempts' => 0,
        ], now()->addMinutes(self::CODE_LIFETIME_MINUTES));

        $smsSent = false;
        $emailSent = false;

        if (in_array($channel, ['both', 'sms'], true)) {
            $smsSent = $this->sendSmsVerificationCode($user, $code);
        }

        if (in_array($channel, ['both', 'email'], true) && filled($user->email)) {
            try {
                Mail::to($user->email)->send(new VendorEmailVerificationCode($code));
                $emailSent = true;
            } catch (Throwable $exception) {
                Log::warning('Vendor unified OTP email dispatch failed.', [
                    'user_id' => $user->id,
                    'error' => $exception->getMessage(),
                ]);
            }
        }

        if (! $smsSent && ! $emailSent && app()->environment('production')) {
            $this->clearCode(
                $user,
                'vendor_phone_otp_hash',
                'vendor_phone_otp_expires_at',
                'vendor_phone_otp_attempts',
            );
            Cache::forget($cacheKey);

            return null;
        }

        return $code;
    }

    public function issueTwoFactorCode(User $user): ?string
    {
        $code = $this->issueCode(
            $user,
            'two_factor_otp_hash',
            'two_factor_otp_expires_at',
            'two_factor_otp_attempts',
        );

        $smsSent = $this->sendSmsVerificationCode($user, $code, isTwoFactor: true);
        $emailSent = false;

        if (filled($user->email)) {
            try {
                try {
            Mail::to($user->email)->send(new VendorEmailVerificationCode($code));
        } catch (Throwable $exception) {
            Log::warning('Vendor email verification dispatch failed.', [
                'user_id' => $user->id,
                'error' => $exception->getMessage(),
            ]);
        }
                $emailSent = true;
            } catch (Throwable $exception) {
                Log::warning('Vendor 2FA dual-channel email dispatch failed.', [
                    'user_id' => $user->id,
                    'error' => $exception->getMessage(),
                ]);
            }
        }

        if (! $smsSent && ! $emailSent && app()->environment('production')) {
            $this->clearCode(
                $user,
                'two_factor_otp_hash',
                'two_factor_otp_expires_at',
                'two_factor_otp_attempts',
            );

            return null;
        }

        return $code;
    }

    private function sendSmsVerificationCode(User $user, string $code, bool $isTwoFactor = false): bool
    {
        $phone = (string) ($user->vendor_phone_number ?? '');

        if ($phone === '') {
            return false;
        }

        $message = $isTwoFactor
            ? "Your HabeshaCart 2-Step Verification code is: {$code}. It expires in 10 minutes."
            : "Your HabeshaCart verification code is: {$code}. It expires in 10 minutes.";

        return $this->smsService->send(
            $phone,
            $message,
            $user->vendor_phone_country_code,
        );
    }

    public function verifyEmailCode(User $user, string $code): bool
    {
        return $this->verifyCode(
            $user,
            $code,
            'vendor_email_otp_hash',
            'vendor_email_otp_expires_at',
            'vendor_email_otp_attempts',
        );
    }

    public function verifyPhoneCode(User $user, string $code): bool
    {
        return $this->verifyPhoneCodeWithReason($user, $code)['verified'];
    }

    /**
     * @return array{verified: bool, reason: string|null}
     */
    public function verifyPhoneCodeWithReason(User $user, string $code): array
    {
        $user->refresh();
        $cleanCode = preg_replace('/\D+/', '', $code) ?? '';
        $cacheKey = $this->phoneOtpCacheKey($user);

        if ($cleanCode === '' || strlen($cleanCode) !== 6) {
            return ['verified' => false, 'reason' => 'mismatch'];
        }

        $hash = $user->vendor_phone_otp_hash;
        $expiresAt = $user->vendor_phone_otp_expires_at;
        $attempts = (int) $user->vendor_phone_otp_attempts;

        if (! is_string($hash) || $hash === '' || ! $expiresAt) {
            $cached = Cache::get($cacheKey);
            if (is_array($cached) && is_string($cached['hash'] ?? null) && isset($cached['expires_at'])) {
                $hash = $cached['hash'];
                $expiresAt = now()->setTimestamp((int) $cached['expires_at']);
                $attempts = (int) ($cached['attempts'] ?? 0);
            }
        }

        if (! is_string($hash) || $hash === '' || ! $expiresAt) {
            $this->clearCode($user, 'vendor_phone_otp_hash', 'vendor_phone_otp_expires_at', 'vendor_phone_otp_attempts');
            Cache::forget($cacheKey);

            return ['verified' => false, 'reason' => 'missing_otp'];
        }

        if ($expiresAt->isPast()) {
            $this->clearCode($user, 'vendor_phone_otp_hash', 'vendor_phone_otp_expires_at', 'vendor_phone_otp_attempts');
            Cache::forget($cacheKey);

            return ['verified' => false, 'reason' => 'expired'];
        }

        if ($attempts >= self::MAX_CODE_ATTEMPTS) {
            $this->clearCode($user, 'vendor_phone_otp_hash', 'vendor_phone_otp_expires_at', 'vendor_phone_otp_attempts');
            Cache::forget($cacheKey);

            return ['verified' => false, 'reason' => 'too_many_attempts'];
        }

        if (! Hash::check($cleanCode, $hash)) {
            $attempts++;

            if ($attempts >= self::MAX_CODE_ATTEMPTS) {
                $this->clearCode($user, 'vendor_phone_otp_hash', 'vendor_phone_otp_expires_at', 'vendor_phone_otp_attempts');
                Cache::forget($cacheKey);

                return ['verified' => false, 'reason' => 'too_many_attempts'];
            }

            $user->forceFill(['vendor_phone_otp_attempts' => $attempts])->save();
            if (is_array($cached = Cache::get($cacheKey))) {
                $cached['attempts'] = $attempts;
                Cache::put($cacheKey, $cached, $expiresAt);
            }

            return ['verified' => false, 'reason' => 'mismatch'];
        }

        $this->clearCode($user, 'vendor_phone_otp_hash', 'vendor_phone_otp_expires_at', 'vendor_phone_otp_attempts');
        Cache::forget($cacheKey);

        return ['verified' => true, 'reason' => null];
    }

    private function phoneOtpCacheKey(User $user): string
    {
        $e164 = $this->smsService->normalizePhoneNumber(
            (string) ($user->vendor_phone_number ?? ''),
            $user->vendor_phone_country_code,
        ) ?: (string) ($user->vendor_phone_number ?? '');

        return 'vendor-phone-otp:'.$user->id.':'.$e164;
    }

    public function verifyTwoFactorCode(User $user, string $code): bool
    {
        return $this->verifyCode(
            $user,
            $code,
            'two_factor_otp_hash',
            'two_factor_otp_expires_at',
            'two_factor_otp_attempts',
        );
    }

    public function createAuthenticatorSecret(): string
    {
        $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
        $randomBytes = random_bytes(20);
        $buffer = 0;
        $bitsAvailable = 0;
        $secret = '';

        foreach (unpack('C*', $randomBytes) as $byte) {
            $buffer = ($buffer << 8) | $byte;
            $bitsAvailable += 8;

            while ($bitsAvailable >= 5) {
                $bitsAvailable -= 5;
                $secret .= $alphabet[($buffer >> $bitsAvailable) & 31];
            }

            $buffer &= (1 << $bitsAvailable) - 1;
        }

        return $secret;
    }

    public function authenticatorUri(User $user, string $secret): string
    {
        $label = rawurlencode('HabeshaCart:'.$user->email);

        return "otpauth://totp/{$label}?secret={$secret}&issuer=HabeshaCart&algorithm=SHA1&digits=6&period=30";
    }

    public function verifyAuthenticatorCode(User $user, string $code): bool
    {
        $attempts = (int) $user->two_factor_otp_attempts;

        if ($attempts >= self::MAX_CODE_ATTEMPTS || ! is_string($user->two_factor_secret)) {
            return false;
        }

        $secretBytes = $this->decodeBase32($user->two_factor_secret);

        if ($secretBytes === '') {
            return false;
        }

        $currentCounter = intdiv(now()->timestamp, 30);

        // Accept adjacent TOTP windows to account for small device clock differences.
        for ($offset = -1; $offset <= 1; $offset++) {
            $counter = $currentCounter + $offset;
            $counterBytes = pack('N2', ($counter >> 32) & 0xFFFFFFFF, $counter & 0xFFFFFFFF);
            $hash = hash_hmac('sha1', $counterBytes, $secretBytes, true);
            $truncatedOffset = ord($hash[strlen($hash) - 1]) & 0x0F;
            $binaryCode = unpack('N', substr($hash, $truncatedOffset, 4))[1] & 0x7FFFFFFF;
            $expectedCode = str_pad((string) ($binaryCode % 1000000), 6, '0', STR_PAD_LEFT);

            if (hash_equals($expectedCode, $code)) {
                $user->forceFill(['two_factor_otp_attempts' => 0])->save();

                return true;
            }
        }

        $user->forceFill(['two_factor_otp_attempts' => $attempts + 1])->save();

        return false;
    }

    private function issueCode(User $user, string $hashColumn, string $expiresColumn, string $attemptsColumn): string
    {
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        $user->forceFill([
            $hashColumn => Hash::make($code),
            $expiresColumn => now()->addMinutes(self::CODE_LIFETIME_MINUTES),
            $attemptsColumn => 0,
        ])->save();

        return $code;
    }

    private function verifyCode(
        User $user,
        string $code,
        string $hashColumn,
        string $expiresColumn,
        string $attemptsColumn,
    ): bool {
        $hash = $user->getAttribute($hashColumn);
        $expiresAt = $user->getAttribute($expiresColumn);
        $attempts = (int) $user->getAttribute($attemptsColumn);

        if (! is_string($hash) || ! $expiresAt || $expiresAt->isPast() || $attempts >= self::MAX_CODE_ATTEMPTS) {
            $this->clearCode($user, $hashColumn, $expiresColumn, $attemptsColumn);

            return false;
        }

        if (! Hash::check($code, $hash)) {
            $attempts++;

            if ($attempts >= self::MAX_CODE_ATTEMPTS) {
                $this->clearCode($user, $hashColumn, $expiresColumn, $attemptsColumn);
            } else {
                $user->forceFill([$attemptsColumn => $attempts])->save();
            }

            return false;
        }

        $this->clearCode($user, $hashColumn, $expiresColumn, $attemptsColumn);

        return true;
    }

    private function clearCode(User $user, string $hashColumn, string $expiresColumn, string $attemptsColumn): void
    {
        $user->forceFill([
            $hashColumn => null,
            $expiresColumn => null,
            $attemptsColumn => 0,
        ])->save();
    }

    private function decodeBase32(string $secret): string
    {
        $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
        $buffer = 0;
        $bitsAvailable = 0;
        $decoded = '';

        foreach (str_split(strtoupper(rtrim($secret, '='))) as $character) {
            $value = strpos($alphabet, $character);

            if ($value === false) {
                return '';
            }

            $buffer = ($buffer << 5) | $value;
            $bitsAvailable += 5;

            if ($bitsAvailable >= 8) {
                $bitsAvailable -= 8;
                $decoded .= chr(($buffer >> $bitsAvailable) & 0xFF);
            }

            $buffer &= (1 << $bitsAvailable) - 1;
        }

        return $decoded;
    }
}
