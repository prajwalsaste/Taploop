<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Your TapLoop Verification Code</title>
</head>
<body style="margin:0;padding:0;background-color:#F5F4F0;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;color:#171717;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color:#F5F4F0;padding:32px 16px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:480px;background-color:#FFFFFF;border-radius:18px;border:1px solid #E4E9E5;overflow:hidden;">
                    <tr>
                        <td style="background-color:#123C32;padding:24px 28px;color:#FFFFFF;">
                            <p style="margin:0;font-size:11px;font-weight:700;letter-spacing:0.12em;text-transform:uppercase;color:#C58A43;">
                                {{ $venueName ? $venueName . ' · ' : '' }}TapLoop Loyalty
                            </p>
                            <h1 style="margin:6px 0 0;font-size:20px;font-weight:700;line-height:1.3;color:#FFFFFF;">
                                Verify your email address
                            </h1>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:28px;">
                            <p style="margin:0 0 16px;font-size:14px;line-height:1.6;color:#44403C;">
                                Use this one-time verification code to access your digital loyalty pass{{ $venueName ? ' at ' . $venueName : '' }}.
                            </p>

                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="margin:20px 0;">
                                <tr>
                                    <td align="center" style="background-color:#F7F8F6;border:1px solid #DCE5DF;border-radius:14px;padding:18px 16px;">
                                        <span style="font-family:ui-monospace,SFMono-Regular,Menlo,Monaco,Consolas,monospace;font-size:32px;font-weight:800;letter-spacing:0.28em;color:#123C32;">
                                            {{ $code }}
                                        </span>
                                    </td>
                                </tr>
                            </table>

                            <p style="margin:0 0 10px;font-size:13px;line-height:1.5;color:#57534E;">
                                This code expires in <strong>{{ $ttlMinutes }} minutes</strong> and can only be used once.
                            </p>
                            <p style="margin:0;font-size:12px;line-height:1.5;color:#78716C;">
                                Never share this code with anyone. If you did not request this email, you can safely ignore it.
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <td style="border-top:1px solid #ECEAE4;background-color:#FAFAF9;padding:16px 28px;text-align:center;font-size:11px;color:#78716C;">
                            Sent securely by TapLoop
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
