<?php
declare(strict_types=1);

if (!defined('APP_BOOTSTRAPPED')) {
    http_response_code(403);
    exit('Forbidden');
}

final class Mailer
{
    /**
     * Sends a login code by email. Returns true when SMTP sent it.
     * Returns false when no SMTP host is configured (the code is logged to storage/dev-otp.log).
     */
    public static function sendOtp(string $toEmail, string $toName, string $code): bool
    {
        $host = (string)config('mail.host', '');
        if ($host === '') {
            self::logOtp($toEmail, $code);
            return false;
        }

        $autoload = BT_ROOT . '/vendor/autoload.php';
        if (is_file($autoload)) {
            require_once $autoload;
        }

        try {
            if (!class_exists('PHPMailer\\PHPMailer\\PHPMailer')) {
                throw new RuntimeException('PHPMailer is not installed. Run composer install.');
            }
            $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
            $mail->isSMTP();
            $mail->Host = $host;
            $mail->Port = (int)config('mail.port', 587);
            $mail->SMTPAuth = ((string)config('mail.user', '') !== '');
            $mail->Username = (string)config('mail.user', '');
            $mail->Password = (string)config('mail.pass', '');
            $secure = (string)config('mail.secure', 'tls');
            if ($secure !== '') {
                $mail->SMTPSecure = $secure;
            }
            $mail->CharSet = 'UTF-8';
            $mail->Timeout = 15;
            // Trust the CA bundle configured for PHP (php.ini openssl.cafile),
            // so SMTP TLS verification works on machines that use an SSL scanner.
            $cafile = ini_get('openssl.cafile');
            if (is_string($cafile) && $cafile !== '' && is_file($cafile)) {
                $mail->SMTPOptions = [
                    'ssl' => [
                        'verify_peer' => true,
                        'verify_peer_name' => true,
                        'cafile' => $cafile,
                    ],
                ];
            }
            $mail->setFrom((string)config('mail.from', 'no-reply@birrtrack.local'), (string)config('mail.from_name', 'BirrTrack'));
            $mail->addAddress($toEmail, $toName);
            $mail->isHTML(true);
            $mail->Subject = 'Your BirrTrack verification code';
            $mail->Body = self::otpHtml($code);
            $mail->AltBody = self::otpText($code);
            $mail->send();
            return true;
        } catch (Throwable $ex) {
            error_log('BirrTrack mail error: ' . $ex->getMessage());
            if ((string)config('app_env', 'local') === 'local') {
                self::logOtp($toEmail, $code);
                return false;
            }
            throw new RuntimeException('Could not send the verification email.');
        }
    }

    private static function logOtp(string $toEmail, string $code): void
    {
        $dir = BT_ROOT . '/storage';
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        $line = '[' . date('Y-m-d H:i:s') . '] OTP for ' . $toEmail . ': ' . $code . PHP_EOL;
        @file_put_contents($dir . '/dev-otp.log', $line, FILE_APPEND | LOCK_EX);
    }

    private static function otpHtml(string $code): string
    {
        $safe = htmlspecialchars($code, ENT_QUOTES, 'UTF-8');
        $html = '<!doctype html><html><body style="margin:0;padding:0;background:#f1f5f9;font-family:Arial,Helvetica,sans-serif;color:#0f172a;">';
        $html .= '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f1f5f9;padding:24px 12px;"><tr><td align="center">';
        $html .= '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:520px;background:#ffffff;border-radius:16px;overflow:hidden;border:1px solid #e2e8f0;">';
        $html .= '<tr><td style="background:#059669;padding:22px 28px;"><span style="display:inline-block;width:34px;height:34px;line-height:34px;border-radius:10px;background:#ffffff;color:#059669;font-weight:bold;font-size:18px;text-align:center;vertical-align:middle;">B</span><span style="color:#ffffff;font-size:20px;font-weight:bold;vertical-align:middle;margin-left:10px;">BirrTrack</span></td></tr>';
        $html .= '<tr><td style="padding:28px;">';
        $html .= '<h1 style="margin:0 0 8px;font-size:20px;color:#0f172a;">Your verification code</h1>';
        $html .= '<p style="margin:0 0 20px;font-size:14px;line-height:1.6;color:#475569;">Use this code to sign in to BirrTrack. It is valid for 10 minutes.</p>';
        $html .= '<div style="background:#ecfdf5;border:1px solid #a7f3d0;border-radius:12px;padding:18px;text-align:center;"><span style="font-size:30px;font-weight:bold;letter-spacing:8px;color:#047857;">' . $safe . '</span></div>';
        $html .= '<p style="margin:20px 0 0;font-size:13px;line-height:1.6;color:#64748b;">If you did not try to sign in, ignore this email. Your account stays safe.</p>';
        $html .= '</td></tr>';
        $html .= '<tr><td style="padding:16px 28px;background:#f8fafc;border-top:1px solid #e2e8f0;font-size:12px;color:#94a3b8;">BirrTrack · Personal expense tracker in Ethiopian Birr (ETB)</td></tr>';
        $html .= '</table></td></tr></table></body></html>';
        return $html;
    }

    private static function otpText(string $code): string
    {
        return "Your BirrTrack verification code is: " . $code . "\n\n"
            . "Use this code to sign in. It is valid for 10 minutes.\n"
            . "If you did not try to sign in, ignore this email.\n";
    }
}
