{{--
FILE MAP — where this file lives and which classes it connects to
Location : resources/views/emails/staff_portal_alert.blade.php
Blade view name in PHP: view('emails.staff_portal_alert')
Layout this view extends (@extends): emails.layout
--}}
@extends('emails.layout', [
    'heading' => $notificationTitle,
])

@section('content')
    <div style="margin-bottom:20px;padding:14px 16px;border-radius:12px;background:#eff6ff;border:1px solid #bfdbfe;">
        <p style="margin:0;font-size:14px;font-weight:700;color:#1e3a8a;">
            New {{ $roleLabel }} portal notification
        </p>
    </div>

    <p style="margin:0 0 16px;font-size:15px;line-height:1.6;color:#374151;">
        Hello <strong>{{ $recipientName }}</strong>,
    </p>

    <p style="margin:0 0 20px;font-size:15px;line-height:1.6;color:#374151;">
        You have a new alert in the Smart Campus Vehicle Management System that matches
        what appears in your in-app notifications.
    </p>

    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="margin-bottom:24px;border:1px solid #e5e7eb;border-radius:12px;background:#f9fafb;">
        <tr>
            <td style="padding:16px 18px;border-bottom:1px solid #e5e7eb;">
                <p style="margin:0;font-size:11px;font-weight:700;letter-spacing:0.06em;text-transform:uppercase;color:#6b7280;">Title</p>
                <p style="margin:6px 0 0;font-size:18px;font-weight:600;color:#111827;">{{ $notificationTitle }}</p>
            </td>
        </tr>
        <tr>
            <td style="padding:16px 18px;border-bottom:1px solid #e5e7eb;">
                <p style="margin:0;font-size:11px;font-weight:700;letter-spacing:0.06em;text-transform:uppercase;color:#6b7280;">Type</p>
                <p style="margin:6px 0 0;font-size:15px;color:#111827;">{{ $notificationType }}</p>
            </td>
        </tr>
        <tr>
            <td style="padding:16px 18px;">
                <p style="margin:0;font-size:11px;font-weight:700;letter-spacing:0.06em;text-transform:uppercase;color:#6b7280;">Message</p>
                <p style="margin:6px 0 0;font-size:15px;line-height:1.6;color:#111827;white-space:pre-wrap;">{{ $notificationMessage }}</p>
            </td>
        </tr>
    </table>

    <table role="presentation" cellspacing="0" cellpadding="0" style="margin:0 0 8px;">
        <tr>
            <td style="border-radius:10px;background:#1e3a8a;">
                <a href="{{ $portalUrl }}" style="display:inline-block;padding:12px 20px;font-size:14px;font-weight:700;color:#ffffff;text-decoration:none;">
                    Open notifications
                </a>
            </td>
        </tr>
    </table>

    <p style="margin:16px 0 0;font-size:13px;line-height:1.6;color:#6b7280;">
        This email was sent only to your {{ $roleLabel }} account. Other roles do not receive this alert.
    </p>
@endsection
