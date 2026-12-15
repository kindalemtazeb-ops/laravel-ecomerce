<p>Hello {{ $user->name }},</p>

<p>You recently started setting up your HabeshaCart seller account, and your progress has been saved so you can pick up right where you left off.</p>

<p>Finish your seller onboarding to unlock your store setup and start selling on HabeshaCart:</p>

<p style="margin: 24px 0;">
    <a href="{{ $onboardingUrl }}" style="display: inline-block; background-color: #f59e0b; color: #0f172a; font-weight: bold; text-decoration: none; padding: 12px 20px; border-radius: 9999px;">
        Continue Seller Onboarding
    </a>
</p>

<p>If the button does not work, copy and paste this link into your browser:</p>
<p><a href="{{ $onboardingUrl }}">{{ $onboardingUrl }}</a></p>

<p>Best regards,<br>The HabeshaCart Team</p>
