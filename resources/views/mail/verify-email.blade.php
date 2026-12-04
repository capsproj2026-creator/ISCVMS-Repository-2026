{{--
Gmail-safe verification email. Styles are inline because Gmail drops a stylesheet.
--}}
@php
    $safeName = $name !== '' ? $name : 'there';
    $logo = $logoUrl ?? '';
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Verify your email</title>
</head>
<body style="margin:0;padding:0;background-color:#e8eef6;font-family:Arial,Helvetica,sans-serif;color:#1e293b;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#e8eef6;padding:24px 12px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;background-color:#ffffff;border-radius:16px;overflow:hidden;border:1px solid #dbe3ee;">
                    <tr>
                        <td style="background-color:#1A365D;padding:28px 32px;text-align:center;">
                            @if ($logo !== '')
                                <img src="{{ $logo }}" alt="CSPC" width="56" height="56" style="display:block;margin:0 auto 12px;border-radius:28px;background-color:#ffffff;">
                            @endif
                            <p style="margin:0;font-size:18px;line-height:24px;font-weight:bold;color:#ffffff;">Smart Campus VMS</p>
                            <p style="margin:6px 0 0;font-size:12px;line-height:18px;color:#dbeafe;">Camarines Sur Polytechnic Colleges</p>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:32px;">
                            <p style="margin:0 0 8px;font-size:13px;letter-spacing:0.04em;text-transform:uppercase;color:#1d4ed8;font-weight:bold;">Email verification</p>
                            <h1 style="margin:0 0 16px;font-size:24px;line-height:30px;color:#0f172a;">Hello, {{ $safeName }}</h1>
                            <p style="margin:0 0 16px;font-size:15px;line-height:24px;color:#334155;">
                                Your Smart Campus VMS account is ready. Confirm this email address so you can sign in after an administrator approves your registration.
                            </p>
                            <table role="presentation" cellpadding="0" cellspacing="0" style="margin:24px 0;">
                                <tr>
                                    <td align="center" bgcolor="#1A365D" style="border-radius:8px;background-color:#1A365D;">
                                        <a href="{{ $url }}" style="display:inline-block;padding:14px 28px;font-size:15px;font-weight:bold;color:#ffffff;text-decoration:none;">Verify Email Address</a>
                                    </td>
                                </tr>
                            </table>
                            <p style="margin:0 0 8px;font-size:13px;line-height:20px;color:#64748b;">
                                If the button does not open, copy this link into your browser:
                            </p>
                            <p style="margin:0 0 20px;font-size:13px;line-height:20px;word-break:break-all;">
                                <a href="{{ $url }}" style="color:#1d4ed8;text-decoration:underline;">{{ $url }}</a>
                            </p>
                            <p style="margin:0;font-size:13px;line-height:20px;color:#64748b;">
                                If you did not create an account, you can ignore this email.
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:16px 32px 24px;background-color:#f8fafc;border-top:1px solid #e2e8f0;text-align:center;">
                            <p style="margin:0;font-size:12px;line-height:18px;color:#64748b;">Vehicle and Parking Management</p>
                            <p style="margin:4px 0 0;font-size:12px;line-height:18px;color:#94a3b8;">Camarines Sur Polytechnic Colleges</p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
