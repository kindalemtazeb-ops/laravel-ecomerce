<?php

namespace Tests\Feature;

use App\Mail\VendorOnboardingReminder;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class VendorOnboardingReminderCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_command_sends_reminders_only_to_eligible_incomplete_vendors(): void
    {
        Mail::fake();

        // Eligible: started onboarding (<100%) more than 2 hours ago
        $incompleteOnboardingVendor = User::factory()->create([
            'role' => 'vendor',
            'email' => 'incomplete-onboarding@example.com',
            'vendor_onboarding_step' => 2,
            'vendor_onboarding_completed_at' => null,
            'created_at' => now()->subHours(3),
        ]);

        // Eligible: finished onboarding wizard, but left setup incomplete more than 2 hours ago
        $incompleteSetupVendor = User::factory()->create([
            'role' => 'vendor',
            'email' => 'incomplete-setup@example.com',
            'vendor_onboarding_step' => 5,
            'vendor_onboarding_completed_at' => now()->subHours(2),
            'vendor_business_information_completed_at' => now()->subHours(2),
            'vendor_primary_contact_completed_at' => null,
            'created_at' => now()->subHours(3),
        ]);

        // Ineligible: created less than 2 hours ago
        $tooRecentVendor = User::factory()->create([
            'role' => 'vendor',
            'email' => 'recent-vendor@example.com',
            'vendor_onboarding_completed_at' => null,
            'created_at' => now()->subHour(),
        ]);

        // Ineligible: already reminded
        $alreadyRemindedVendor = User::factory()->create([
            'role' => 'vendor',
            'email' => 'already-reminded@example.com',
            'vendor_onboarding_completed_at' => null,
            'onboarding_reminder_sent_at' => now()->subHour(),
            'created_at' => now()->subHours(5),
        ]);

        // Ineligible: fully completed onboarding and setup
        $completedVendor = User::factory()->create([
            'role' => 'vendor',
            'email' => 'completed@example.com',
            'vendor_onboarding_step' => 5,
            'vendor_onboarding_completed_at' => now()->subHours(3),
            'vendor_business_information_completed_at' => now()->subHours(3),
            'vendor_primary_contact_completed_at' => now()->subHours(3),
            'created_at' => now()->subHours(4),
        ]);

        // Ineligible: legacy/submitted vendor with Vendor profile row
        $submittedVendorUser = User::factory()->create([
            'role' => 'vendor',
            'email' => 'submitted-vendor@example.com',
            'vendor_onboarding_completed_at' => null,
            'created_at' => now()->subHours(4),
        ]);
        Vendor::create([
            'user_id' => $submittedVendorUser->id,
            'shop_name' => 'Submitted Shop',
            'transaction_id' => 'TXN-999',
            'status' => 'pending',
        ]);

        // Ineligible: customer account
        $customer = User::factory()->create([
            'role' => 'customer',
            'email' => 'customer@example.com',
            'created_at' => now()->subHours(5),
        ]);

        $this->artisan('vendors:remind-incomplete')
            ->expectsOutput('Sent 2 vendor onboarding reminder(s).')
            ->assertExitCode(0);

        Mail::assertSent(VendorOnboardingReminder::class, 2);

        Mail::assertSent(
            VendorOnboardingReminder::class,
            fn (VendorOnboardingReminder $mail): bool => $mail->hasTo($incompleteOnboardingVendor->email)
                && str_ends_with($mail->onboardingUrl, '/vendor/onboarding'),
        );

        Mail::assertSent(
            VendorOnboardingReminder::class,
            fn (VendorOnboardingReminder $mail): bool => $mail->hasTo($incompleteSetupVendor->email),
        );

        Mail::assertNotSent(
            VendorOnboardingReminder::class,
            fn (VendorOnboardingReminder $mail): bool => $mail->hasTo($tooRecentVendor->email)
                || $mail->hasTo($alreadyRemindedVendor->email)
                || $mail->hasTo($completedVendor->email)
                || $mail->hasTo($submittedVendorUser->email)
                || $mail->hasTo($customer->email),
        );

        $this->assertNotNull($incompleteOnboardingVendor->fresh()->onboarding_reminder_sent_at);
        $this->assertNotNull($incompleteSetupVendor->fresh()->onboarding_reminder_sent_at);
        $this->assertNull($tooRecentVendor->fresh()->onboarding_reminder_sent_at);

        // Running again should not resend to already-reminded vendors
        $this->artisan('vendors:remind-incomplete')
            ->expectsOutput('Sent 0 vendor onboarding reminder(s).')
            ->assertExitCode(0);

        Mail::assertSent(VendorOnboardingReminder::class, 2);
    }

    public function test_reminder_mailable_renders_onboarding_link(): void
    {
        $vendor = User::factory()->make([
            'name' => 'Abebe Seller',
            'email' => 'abebe@example.com',
        ]);

        $mailable = new VendorOnboardingReminder($vendor);

        $mailable->assertSeeInHtml('Abebe Seller')
            ->assertSeeInHtml(route('vendor.onboarding.welcome'))
            ->assertSeeInHtml('Continue Seller Onboarding');
    }

    public function test_command_is_scheduled_hourly(): void
    {
        $events = collect(app(Schedule::class)->events())
            ->filter(fn ($event): bool => str_contains((string) $event->command, 'vendors:remind-incomplete'));

        $this->assertCount(1, $events);
        $this->assertSame('0 * * * *', $events->first()->expression);
    }
}
