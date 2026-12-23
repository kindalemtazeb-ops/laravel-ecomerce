<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\SupportReplyMail;
use App\Models\SupportMessage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;
use Throwable;

class SupportMessageController extends Controller
{
    public function index(Request $request): InertiaResponse
    {
        $status = $request->query('status', 'all');
        $activeStatus = in_array($status, ['all', 'unread', 'read'], true) ? $status : 'all';
        $search = trim((string) $request->query('search', ''));

        $query = SupportMessage::query()->with('repliedByAdmin:id,name')->latest();

        if ($activeStatus === 'unread') {
            $query->where('is_read', false);
        } elseif ($activeStatus === 'read') {
            $query->where('is_read', true);
        }

        if ($search !== '') {
            $query->where(function ($subQuery) use ($search): void {
                $like = '%'.$search.'%';
                $subQuery->where('name', 'like', $like)
                    ->orWhere('email', 'like', $like)
                    ->orWhere('subject', 'like', $like)
                    ->orWhere('message', 'like', $like);
            });
        }

        $messages = $query
            ->paginate(15)
            ->withQueryString()
            ->through(static fn (SupportMessage $supportMessage): array => [
                'id' => $supportMessage->id,
                'name' => $supportMessage->name,
                'email' => $supportMessage->email,
                'accountType' => ucfirst($supportMessage->account_type),
                'subject' => $supportMessage->subject,
                'message' => $supportMessage->message,
                'isRead' => $supportMessage->is_read,
                'replyMessage' => $supportMessage->reply_message,
                'repliedAt' => $supportMessage->replied_at?->format('M d, Y H:i'),
                'repliedBy' => $supportMessage->repliedByAdmin?->name,
                'createdAt' => $supportMessage->created_at?->format('M d, Y H:i') ?? '',
                'markReadUrl' => route('admin.support-messages.read', $supportMessage),
                'replyUrl' => route('admin.support-messages.reply', $supportMessage),
                'updateUrl' => route('admin.support-messages.update', $supportMessage),
                'deleteUrl' => route('admin.support-messages.destroy', $supportMessage),
            ]);

        return Inertia::render('Admin/SupportMessages', [
            'messages' => $messages,
            'filters' => [
                'status' => $activeStatus,
                'search' => $search,
            ],
            'counts' => [
                'all' => SupportMessage::query()->count(),
                'unread' => SupportMessage::query()->where('is_read', false)->count(),
                'read' => SupportMessage::query()->where('is_read', true)->count(),
            ],
            'urls' => [
                'index' => route('admin.support-messages.index'),
                'dashboard' => route('admin.dashboard'),
            ],
            'labels' => [
                'pageTitle' => __('Support messages'),
                'subtitle' => __('Review inquiries submitted from the Help page and mark resolved messages as read.'),
                'adminDashboard' => __('Admin dashboard'),
                'all' => __('All'),
                'unread' => __('Unread'),
                'read' => __('Read'),
                'replied' => __('Replied'),
                'searchPlaceholder' => __('Search by sender, email, or subject...'),
                'searchAction' => __('Search'),
                'clear' => __('Clear'),
                'sender' => __('Sender'),
                'accountType' => __('Account'),
                'subject' => __('Subject & message'),
                'status' => __('Status'),
                'received' => __('Received'),
                'action' => __('Action'),
                'viewDetails' => __('Read message'),
                'reply' => __('Reply'),
                'edit' => __('Edit'),
                'delete' => __('Delete'),
                'deleteConfirm' => __('Are you sure you want to delete this support message?'),
                'saveChanges' => __('Save changes'),
                'cancel' => __('Cancel'),
                'markAsReadLabel' => __('Mark as read'),
                'close' => __('Close'),
                'markAsRead' => __('Mark as read'),
                'replyViaEmail' => __('Open in mail app'),
                'replyLabel' => __('Reply to :name', ['name' => ':name']),
                'replyHeading' => __('Send email reply'),
                'replyPlaceholder' => __('Write your reply to the sender...'),
                'sendReply' => __('Send reply'),
                'sendingReply' => __('Sending...'),
                'savedReplyTitle' => __('Previous reply sent'),
                'repliedOn' => __('Replied on'),
                'empty' => __('No support messages match this filter.'),
                'previous' => __('Previous'),
                'next' => __('Next'),
            ],
        ]);
    }

    public function markAsRead(SupportMessage $supportMessage): RedirectResponse
    {
        if (! $supportMessage->is_read) {
            $supportMessage->forceFill(['is_read' => true])->save();
        }

        return back()->with('success', __('Support message marked as read.'));
    }

    public function reply(Request $request, SupportMessage $supportMessage): RedirectResponse
    {
        $validated = $request->validate([
            'reply_message' => ['required', 'string', 'min:3', 'max:5000'],
        ]);

        $replyMessage = trim($validated['reply_message']);
        $admin = $request->user();

        try {
            Mail::to($supportMessage->email)->send(new SupportReplyMail(
                supportMessage: $supportMessage,
                replyBody: $replyMessage,
                adminName: $admin?->name,
            ));
        } catch (Throwable $exception) {
            Log::error('Failed to send admin support reply email.', [
                'support_message_id' => $supportMessage->id,
                'recipient' => $supportMessage->email,
                'error' => $exception->getMessage(),
            ]);

            return back()
                ->withInput()
                ->with('error', __('We could not send the email right now. Please verify your mail settings and try again.'));
        }

        $supportMessage->forceFill([
            'is_read' => true,
            'reply_message' => $replyMessage,
            'replied_at' => now(),
            'replied_by_admin_id' => $admin?->id,
        ])->save();

        return back()->with('success', __('Reply sent to :email.', ['email' => $supportMessage->email]));
    }

    public function update(Request $request, SupportMessage $supportMessage): RedirectResponse
    {
        $validated = $request->validate([
            'subject' => ['required', 'string', 'max:160'],
            'reply_message' => ['nullable', 'string', 'max:5000'],
            'is_read' => ['required', 'boolean'],
        ]);

        $reply = isset($validated['reply_message']) ? trim((string) $validated['reply_message']) : null;

        $supportMessage->forceFill([
            'subject' => trim($validated['subject']),
            'reply_message' => $reply !== '' ? $reply : null,
            'is_read' => (bool) $validated['is_read'],
            'replied_at' => ($reply !== null && $reply !== '') ? ($supportMessage->replied_at ?? now()) : null,
            'replied_by_admin_id' => ($reply !== null && $reply !== '') ? ($supportMessage->replied_by_admin_id ?? $request->user()?->id) : null,
        ])->save();

        return back()->with('success', __('Support message updated.'));
    }

    public function destroy(SupportMessage $supportMessage): RedirectResponse
    {
        $supportMessage->delete();

        return back()->with('success', __('Support message deleted.'));
    }
}
