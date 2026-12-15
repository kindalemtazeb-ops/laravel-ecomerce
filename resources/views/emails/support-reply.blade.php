<p>Hello {{ $supportMessage->name }},</p>

<p style="white-space: pre-line;">{{ $replyBody }}</p>

@if ($adminName)
    <p>Best regards,<br>{{ $adminName }}<br>HabeshaCart Support</p>
@else
    <p>Best regards,<br>HabeshaCart Support</p>
@endif

<hr>

<p style="color: #64748b; font-size: 13px;">
    <strong>Original subject:</strong> {{ $supportMessage->subject }}<br>
    <strong>Your original message:</strong>
</p>
<blockquote style="border-left: 3px solid #cbd5e1; margin: 8px 0; padding-left: 12px; color: #475569; white-space: pre-line;">{{ $supportMessage->message }}</blockquote>
