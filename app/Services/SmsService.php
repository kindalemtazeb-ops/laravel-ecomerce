<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class SmsService
{
    /**
     * Normalize a phone number, converting Ethiopian local formats (09..., 9..., 07..., 7...) to +251...
     */
    public function normalizePhoneNumber(string $phone, ?string $countryCode = null): string
    {
        $cleaned = preg_replace('/[\s\-\(\)]+/', '', trim($phone)) ?? '';

        if ($cleaned === '') {
            return '';
        }

        if ($countryCode !== null && trim($countryCode) !== '') {
            $normalizedCode = '+'.ltrim(preg_replace('/[^0-9+]/', '', trim($countryCode)) ?? '', '+');
            $digits = preg_replace('/[^0-9]/', '', $cleaned) ?? '';
            $codeDigits = ltrim($normalizedCode, '+');

            if (str_starts_with($cleaned, '+')) {
                return '+'.$digits;
            }

            if ($codeDigits !== '' && str_starts_with($digits, $codeDigits) && strlen($digits) > strlen($codeDigits)) {
                return '+'.$digits;
            }

            if ($normalizedCode === '+251') {
                $digits = ltrim($digits, '0');
            }

            return $normalizedCode.$digits;
        }

        if (str_starts_with($cleaned, '00')) {
            $cleaned = '+'.substr($cleaned, 2);
        }

        if (str_starts_with($cleaned, '+')) {
            $digits = preg_replace('/[^0-9]/', '', $cleaned) ?? '';

            if (str_starts_with($digits, '2510') && strlen($digits) >= 13) {
                return '+251'.substr($digits, 4);
            }

            return '+'.$digits;
        }

        $digits = preg_replace('/[^0-9]/', '', $cleaned) ?? '';

        if (str_starts_with($digits, '251') && strlen($digits) >= 12) {
            return '+'.$digits;
        }

        if (str_starts_with($digits, '0')) {
            return '+251'.substr($digits, 1);
        }

        if (preg_match('/^[79]\d{8}$/', $digits) === 1 || str_starts_with($digits, '9')) {
            return '+251'.$digits;
        }

        return $digits;
    }

    /**
     * Send an SMS message via the AfroMessage API.
     */
    public function send(string $to, string $message, ?string $countryCode = null): bool
    {
        $recipient = $this->normalizePhoneNumber($to, $countryCode);

        if ($recipient === '') {
            Log::error('AfroMessage SMS skipped: recipient phone number is empty.');

            return false;
        }

        $token = trim((string) config('services.afromessage.token', ''));

        if ($token === '') {
            Log::error('AfroMessage SMS skipped: AFROMESSAGE_TOKEN is not configured.', [
                'to' => $recipient,
            ]);

            return false;
        }

        $endpoint = (string) config('services.afromessage.url', 'https://api.afromessage.com/api/send');
        $senderId = trim((string) config('services.afromessage.sender_id', ''));

        $payload = [
            'to' => $recipient,
            'message' => $message,
        ];

        if ($senderId !== '') {
            $payload['sender'] = $senderId;
        }

        try {
            $response = Http::withToken($token)
                ->acceptJson()
                ->timeout(10)
                ->post($endpoint, $payload);

            if (! $response->successful()) {
                Log::error('AfroMessage SMS API returned an error response.', [
                    'to' => $recipient,
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);

                return false;
            }

            $acknowledge = $response->json('acknowledge');

            if (is_string($acknowledge) && strtolower($acknowledge) !== 'success') {
                Log::error('AfroMessage SMS API rejected the message.', [
                    'to' => $recipient,
                    'response' => $response->json(),
                ]);

                return false;
            }

            return true;
        } catch (Throwable $exception) {
            Log::error('AfroMessage SMS delivery failed with an exception.', [
                'to' => $recipient,
                'error' => $exception->getMessage(),
            ]);

            return false;
        }
    }
}
