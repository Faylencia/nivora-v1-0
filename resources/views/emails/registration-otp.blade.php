<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="x-apple-disable-message-reformatting">
    <title>Verifikasi Email Anda — NIVORA</title>
</head>
<body style="margin:0;padding:0;background-color:#F5FBFF;font-family:Arial,Helvetica,sans-serif;color:#2D3250;-webkit-text-size-adjust:100%;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background-color:#F5FBFF;width:100%;">
        <tr><td align="center" style="padding:36px 16px;">
            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="max-width:600px;background-color:#FFFFFF;border:1px solid #E5EAF7;border-radius:20px;overflow:hidden;">
                <tr><td align="center" style="padding:30px 24px 24px;border-bottom:1px solid #EEF1FA;">
                    <table role="presentation" cellspacing="0" cellpadding="0" border="0"><tr>
                        <td align="center" valign="middle" width="42" height="42" style="width:42px;height:42px;border-radius:13px;background-color:#687EFF;color:#FFFFFF;font-size:20px;font-weight:700;">N</td>
                        <td style="padding-left:12px;color:#2D3250;font-size:22px;font-weight:700;letter-spacing:1.2px;">NIVORA</td>
                    </tr></table>
                </td></tr>
                <tr><td align="center" style="padding:34px 28px 8px;">
                    <table role="presentation" cellspacing="0" cellpadding="0" border="0"><tr><td align="center" width="58" height="58" style="width:58px;height:58px;border-radius:18px;background-color:#EEF1FF;color:#687EFF;font-size:27px;line-height:58px;">&#9993;</td></tr></table>
                    <h1 style="margin:20px 0 10px;color:#2D3250;font-size:26px;line-height:1.25;font-weight:700;">Verifikasi Email Anda</h1>
                    <p style="margin:0;color:#65708A;font-size:15px;line-height:1.7;">Halo {{ $name }}, satu langkah lagi untuk mengaktifkan akun NIVORA Anda. Gunakan kode berikut untuk memverifikasi alamat email ini.</p>
                </td></tr>
                <tr><td align="center" style="padding:26px 28px 18px;">
                    <table role="presentation" cellspacing="0" cellpadding="0" border="0" style="width:100%;max-width:420px;background-color:#F5FBFF;border:1px solid #DCE5FF;border-radius:16px;">
                        <tr><td align="center" style="padding:22px 16px 8px;color:#65708A;font-size:12px;font-weight:700;letter-spacing:1.5px;text-transform:uppercase;">Kode verifikasi</td></tr>
                        <tr><td align="center" style="padding:0 12px 22px;color:#4F63E8;font-size:38px;line-height:1.25;font-weight:700;letter-spacing:10px;font-family:Arial,Helvetica,sans-serif;">{{ $otp }}</td></tr>
                    </table>
                    <p style="margin:16px 0 0;color:#65708A;font-size:13px;line-height:1.6;">Kode ini berlaku selama <strong style="color:#2D3250;">{{ $expiresInMinutes }} menit</strong>.</p>
                </td></tr>
                <tr><td style="padding:8px 28px 28px;">
                    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background-color:#F8F9FD;border-radius:12px;">
                        <tr><td style="padding:16px 18px;color:#65708A;font-size:13px;line-height:1.65;">
                            <strong style="color:#2D3250;">Jaga keamanan akun Anda.</strong> Jangan bagikan kode OTP ini kepada siapa pun, termasuk pihak yang mengaku dari NIVORA.<br><br>
                            Jika Anda tidak merasa melakukan pendaftaran, abaikan email ini. Akun tidak akan terverifikasi tanpa kode tersebut.
                        </td></tr>
                    </table>
                </td></tr>
                <tr><td align="center" style="padding:20px 24px 24px;border-top:1px solid #EEF1FA;">
                    <p style="margin:0;color:#687EFF;font-size:12px;font-weight:700;letter-spacing:1.4px;">NIVORA</p>
                    <p style="margin:7px 0 0;color:#8790A5;font-size:11px;line-height:1.6;">Platform untuk bisnis lokal dan komunitas.<br>&copy; {{ date('Y') }} NIVORA. Hak cipta dilindungi.</p>
                </td></tr>
            </table>
            <p style="max-width:560px;margin:16px 8px 0;color:#98A1B5;font-size:11px;line-height:1.6;text-align:center;">Email ini dikirim otomatis. Mohon jangan membalas pesan ini.</p>
        </td></tr>
    </table>
</body>
</html>
