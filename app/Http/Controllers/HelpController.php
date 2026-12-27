<?php

namespace App\Http\Controllers;

use App\Mail\SupportInquiryMail;
use App\Models\SupportMessage;
use App\Models\User;
use App\Rules\ValidPersonName;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\View\View;

class HelpController extends Controller
{
    public function show(Request $request): View
    {
        $supportProfile = $this->resolveAdminSupportProfile();
        $user = $request->user();

        return view('pages.help', [
            'adminName' => $supportProfile['name'],
            'adminTitle' => $supportProfile['title'],
            'adminEmail' => $supportProfile['email'],
            'adminAvatar' => $supportProfile['avatar'],
            'adminInitials' => $this->initials($supportProfile['name']),
            'supportPhone' => $this->normalizedPhone((string) config('support.phone', '')),
            'supportTelegramUrl' => $this->normalizedTelegramUrl((string) config('support.telegram', '')),
            'supportWhatsappUrl' => $this->normalizedWhatsappUrl((string) config('support.whatsapp', '')),
            'defaultName' => $user?->name ?? '',
            'defaultEmail' => $user?->email ?? '',
            'defaultAccountType' => match ($user?->role) {
                'vendor' => 'vendor',
                'customer' => 'customer',
                default => 'visitor',
            },
        ]);
    }

    public function send(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', new ValidPersonName],
            'email' => ['required', 'string', 'email', 'max:255'],
            'account_type' => ['nullable', 'string', 'in:customer,vendor,visitor'],
            'subject' => ['required', 'string', 'max:160'],
            'message' => ['required', 'string', 'min:10', 'max:3000'],
        ]);

        $supportProfile = $this->resolveAdminSupportProfile();
        $senderName = trim($validated['name']);
        $senderEmail = trim($validated['email']);
        $accountType = $validated['account_type'] ?? 'customer';
        $subject = trim($validated['subject']);
        $message = trim($validated['message']);

        $supportMessage = SupportMessage::create([
            'name' => $senderName,
            'email' => $senderEmail,
            'account_type' => $accountType,
            'subject' => $subject,
            'message' => $message,
            'is_read' => false,
        ]);

        Mail::to($supportProfile['email'])->send(new SupportInquiryMail(
            senderName: $senderName,
            senderEmail: $senderEmail,
            inquirySubject: $subject,
            inquiryMessage: $message,
            accountType: $accountType,
        ));

        return redirect()
            ->route('help.index')
            ->with('success', __('Your message has been sent to our support team. We will reply to you shortly.'))
            ->with('support_ticket_id', $supportMessage->id);
    }

    /**
     * @return array{name: string, title: string, email: string, avatar: ?string}
     */
    private function resolveAdminSupportProfile(): array
    {
        $admin = User::query()
            ->where(function ($query): void {
                $query->whereRaw('LOWER(role) = ?', ['admin'])
                    ->orWhere('is_admin', true);
            })
            ->orderBy('id')
            ->first(['id', 'name', 'email', 'avatar']);

        $configuredName = trim((string) config('support.admin_name', ''));
        $configuredTitle = trim((string) config('support.admin_title', ''));
        $configuredEmail = trim((string) config('support.admin_email', ''));
        $configuredAvatar = trim((string) config('support.admin_avatar', ''));

        $fallbackEmail = trim((string) config('mail.from.address', ''));

        if ($fallbackEmail === '' || $fallbackEmail === 'hello@example.com') {
            $fallbackEmail = 'support@habeshacart.com';
        }

        return [
            'name' => $configuredName !== '' ? $configuredName : ($admin?->name ?? 'HabeshaCart Support'),
            'title' => $configuredTitle !== '' ? $configuredTitle : __('Marketplace Administrator'),
            'email' => $configuredEmail !== '' ? $configuredEmail : ($admin?->email ?? $fallbackEmail),
            'avatar' => $configuredAvatar !== '' ? $configuredAvatar : ($admin?->avatar ?: null),
        ];
    }

    private function initials(string $name): string
    {
        $parts = preg_split('/\s+/', trim($name)) ?: [];
        $letters = collect($parts)
            ->filter()
            ->take(2)
            ->map(static fn (string $part): string => Str::upper(Str::substr($part, 0, 1)))
            ->implode('');

        return $letters !== '' ? $letters : 'HC';
    }

    private function normalizedPhone(string $phone): ?string
    {
        $trimmed = trim($phone);

        return $trimmed !== '' ? $trimmed : null;
    }

    private function normalizedTelegramUrl(string $telegram): ?string
    {
        $trimmed = trim($telegram);

        if ($trimmed === '') {
            return null;
        }

        if (Str::startsWith($trimmed, ['http://', 'https://'])) {
            return $trimmed;
        }

        return 'https://t.me/'.ltrim($trimmed, '@');
    }

    private function normalizedWhatsappUrl(string $whatsapp): ?string
    {
        $trimmed = trim($whatsapp);

        if ($trimmed === '') {
            return null;
        }

        if (Str::startsWith($trimmed, ['http://', 'https://'])) {
            return $trimmed;
        }

        $digits = preg_replace('/[^0-9]/', '', $trimmed) ?? '';

        return $digits !== '' ? 'https://wa.me/'.$digits : null;
    }
}
