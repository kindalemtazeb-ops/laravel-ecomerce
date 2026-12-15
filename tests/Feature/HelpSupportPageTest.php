<?php

namespace Tests\Feature;

use App\Mail\SupportInquiryMail;
use App\Mail\SupportReplyMail;
use App\Models\SupportMessage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use RuntimeException;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class HelpSupportPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_help_page_renders_admin_profile_card_with_fallback_avatar_and_channels(): void
    {
        $admin = User::factory()->create([
            'name' => 'Kindalem Admin',
            'email' => 'admin-support@example.com',
            'role' => 'admin',
            'avatar' => null,
        ]);
        $admin->forceFill(['is_admin' => true])->save();

        Config::set('support.admin_name', null);
        Config::set('support.admin_email', null);
        Config::set('support.admin_avatar', null);
        Config::set('support.phone', '+251911223344');
        Config::set('support.telegram', '@habeshacart_support');
        Config::set('support.whatsapp', '+251911223344');

        $this->get(route('help.index'))
            ->assertOk()
            ->assertSee('Kindalem Admin')
            ->assertSee('admin-support@example.com')
            ->assertSee('mailto:admin-support@example.com', false)
            ->assertSee('rounded-full', false)
            ->assertSee('KA')
            ->assertSee('tel:+251911223344', false)
            ->assertSee('https://t.me/habeshacart_support', false)
            ->assertSee('https://wa.me/251911223344', false)
            ->assertSee(route('help.index', absolute: false), false);
    }

    public function test_help_page_prefers_env_configured_admin_profile_and_avatar(): void
    {
        Config::set('support.admin_name', 'Support Lead');
        Config::set('support.admin_title', 'Head of Seller Support');
        Config::set('support.admin_email', 'lead@habeshacart.test');
        Config::set('support.admin_avatar', 'https://example.com/admin-avatar.jpg');

        $this->get(route('help.index'))
            ->assertOk()
            ->assertSee('Support Lead')
            ->assertSee('Head of Seller Support')
            ->assertSee('mailto:lead@habeshacart.test', false)
            ->assertSee('https://example.com/admin-avatar.jpg', false);
    }

    public function test_submitting_help_form_persists_support_message_and_sends_email(): void
    {
        Mail::fake();
        Config::set('support.admin_email', 'support-inbox@habeshacart.test');

        $response = $this->from(route('help.index'))
            ->post(route('help.send'), [
                'name' => 'Abebe Kebede',
                'email' => 'abebe@example.com',
                'account_type' => 'vendor',
                'subject' => 'Need help with seller onboarding',
                'message' => 'Hello, I could not upload my business license PDF on the setup page.',
            ]);

        $response->assertRedirect(route('help.index', absolute: false))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('support_messages', [
            'name' => 'Abebe Kebede',
            'email' => 'abebe@example.com',
            'account_type' => 'vendor',
            'subject' => 'Need help with seller onboarding',
            'is_read' => false,
        ]);

        Mail::assertSent(SupportInquiryMail::class, function (SupportInquiryMail $mail): bool {
            return $mail->hasTo('support-inbox@habeshacart.test')
                && $mail->hasReplyTo('abebe@example.com')
                && $mail->inquirySubject === 'Need help with seller onboarding'
                && $mail->accountType === 'vendor';
        });
    }

    public function test_admin_dashboard_displays_support_messages_and_marks_messages_as_read(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'email' => 'admin@habeshacart.test',
        ]);
        $admin->forceFill(['is_admin' => true])->save();

        $unreadMessage = SupportMessage::create([
            'name' => 'Selam Tesfaye',
            'email' => 'selam@example.com',
            'account_type' => 'customer',
            'subject' => 'Order delivery question',
            'message' => 'When will my package arrive in Bole?',
            'is_read' => false,
        ]);

        $readMessage = SupportMessage::create([
            'name' => 'Dawit Vendor',
            'email' => 'dawit@example.com',
            'account_type' => 'vendor',
            'subject' => 'Store approval inquiry',
            'message' => 'Checking my vendor subscription approval status.',
            'is_read' => true,
        ]);
        $readMessage->forceFill(['created_at' => now()->subMinute()])->save();

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Admin/Dashboard')
                ->where('stats.unreadSupportMessages', 1)
                ->where('links.supportMessages', route('admin.support-messages.index'))
                ->where('dashboard.links', function ($links): bool {
                    $supportLink = collect($links)->firstWhere('url', route('admin.support-messages.index'));

                    return $supportLink !== null
                        && $supportLink['label'] === 'Support messages'
                        && $supportLink['badge'] === 1;
                })
                ->has('supportMessages.data', 2)
                ->where('supportMessages.data.0.id', $unreadMessage->id)
                ->where('supportMessages.data.1.id', $readMessage->id)
                ->etc());

        $this->actingAs($admin)
            ->from(route('admin.dashboard'))
            ->patch(route('admin.support-messages.read', $unreadMessage))
            ->assertRedirect(route('admin.dashboard', absolute: false))
            ->assertSessionHas('success');

        $this->assertTrue($unreadMessage->fresh()->is_read);
    }

    public function test_admin_support_messages_page_lists_and_filters_messages(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'email' => 'admin-inbox@habeshacart.test',
        ]);
        $admin->forceFill(['is_admin' => true])->save();

        $unreadMessage = SupportMessage::create([
            'name' => 'Hanna Vendor',
            'email' => 'hanna@example.com',
            'account_type' => 'vendor',
            'subject' => 'Payout question',
            'message' => 'How do Telebirr payouts work?',
            'is_read' => false,
        ]);

        $readMessage = SupportMessage::create([
            'name' => 'Biniyam Buyer',
            'email' => 'biniyam@example.com',
            'account_type' => 'customer',
            'subject' => 'Coupon inquiry',
            'message' => 'Resolved my coupon question already.',
            'is_read' => true,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.support-messages.index'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Admin/SupportMessages')
                ->where('counts.all', 2)
                ->where('counts.unread', 1)
                ->where('counts.read', 1)
                ->has('messages.data', 2)
                ->etc());

        $this->actingAs($admin)
            ->get(route('admin.support-messages.index', ['status' => 'unread']))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Admin/SupportMessages')
                ->where('filters.status', 'unread')
                ->has('messages.data', 1)
                ->where('messages.data.0.id', $unreadMessage->id)
                ->etc());

        $this->actingAs($admin)
            ->get(route('admin.support-messages.index', ['status' => 'read', 'search' => 'Coupon']))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Admin/SupportMessages')
                ->where('filters.status', 'read')
                ->has('messages.data', 1)
                ->where('messages.data.0.id', $readMessage->id)
                ->etc());
    }

    public function test_admin_can_reply_to_support_message_and_save_reply_details(): void
    {
        Mail::fake();

        $admin = User::factory()->create([
            'name' => 'Support Admin',
            'role' => 'admin',
            'email' => 'admin-reply@habeshacart.test',
        ]);
        $admin->forceFill(['is_admin' => true])->save();

        $supportMessage = SupportMessage::create([
            'name' => 'Aster Bekele',
            'email' => 'aster@example.com',
            'account_type' => 'vendor',
            'subject' => 'Verification help',
            'message' => 'Please help me finish my seller verification.',
            'is_read' => false,
        ]);

        $this->actingAs($admin)
            ->from(route('admin.support-messages.index'))
            ->post(route('admin.support-messages.reply', $supportMessage), [
                'reply_message' => 'Hi Aster, we reviewed your account and enabled the verification step.',
            ])
            ->assertRedirect(route('admin.support-messages.index', absolute: false))
            ->assertSessionHas('success', 'Reply sent to aster@example.com.');

        $supportMessage->refresh();

        $this->assertTrue($supportMessage->is_read);
        $this->assertSame('Hi Aster, we reviewed your account and enabled the verification step.', $supportMessage->reply_message);
        $this->assertNotNull($supportMessage->replied_at);
        $this->assertSame($admin->id, $supportMessage->replied_by_admin_id);

        Mail::assertSent(SupportReplyMail::class, function (SupportReplyMail $mail) use ($supportMessage): bool {
            return $mail->hasTo('aster@example.com')
                && $mail->supportMessage->is($supportMessage)
                && $mail->replyBody === 'Hi Aster, we reviewed your account and enabled the verification step.';
        });

        $this->actingAs($admin)
            ->get(route('admin.support-messages.index'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Admin/SupportMessages')
                ->where('messages.data.0.replyMessage', 'Hi Aster, we reviewed your account and enabled the verification step.')
                ->where('messages.data.0.repliedBy', 'Support Admin')
                ->etc());
    }

    public function test_admin_reply_handles_smtp_failure_gracefully_and_blocks_non_admin(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'email' => 'admin-fail@habeshacart.test',
        ]);
        $admin->forceFill(['is_admin' => true])->save();

        $customer = User::factory()->create(['role' => 'customer']);

        $supportMessage = SupportMessage::create([
            'name' => 'Sender User',
            'email' => 'sender@example.com',
            'account_type' => 'customer',
            'subject' => 'Payment issue',
            'message' => 'Having trouble paying via Telebirr.',
            'is_read' => false,
        ]);

        $this->actingAs($customer)
            ->post(route('admin.support-messages.reply', $supportMessage), [
                'reply_message' => 'Unauthorized reply attempt',
            ])
            ->assertRedirect(route('login', absolute: false));

        Log::spy();
        Mail::shouldReceive('to')->once()->with('sender@example.com')->andThrow(new RuntimeException('SMTP unreachable'));

        $this->actingAs($admin)
            ->from(route('admin.support-messages.index'))
            ->post(route('admin.support-messages.reply', $supportMessage), [
                'reply_message' => 'We are checking your payment.',
            ])
            ->assertRedirect(route('admin.support-messages.index', absolute: false))
            ->assertSessionHas('error');

        Log::shouldHaveReceived('error')->once();
        $this->assertNull($supportMessage->fresh()->replied_at);
        $this->assertFalse($supportMessage->fresh()->is_read);
    }

    public function test_non_admin_cannot_mark_support_messages_as_read(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $message = SupportMessage::create([
            'name' => 'Visitor',
            'email' => 'visitor@example.com',
            'account_type' => 'visitor',
            'subject' => 'Question',
            'message' => 'Hello, I have a question about shopping.',
            'is_read' => false,
        ]);

        $this->actingAs($customer)
            ->patch(route('admin.support-messages.read', $message))
            ->assertRedirect(route('login', absolute: false));

        $this->assertGuest();
        $this->assertFalse($message->fresh()->is_read);
    }
}
