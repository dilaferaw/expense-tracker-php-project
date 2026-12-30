<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

final class MailerTest extends TestCase
{
    public function testOtpIsLoggedWhenSmtpIsNotConfigured(): void
    {
        if ((string)config('mail.host', '') !== '') {
            $this->markTestSkipped('SMTP is configured locally, so the dev log fallback is not used.');
        }

        $log = BT_ROOT . '/storage/dev-otp.log';
        $before = is_file($log) ? (string)file_get_contents($log) : null;

        try {
            $sent = Mailer::sendOtp('ci@example.com', 'CI Test', '654321');
            $this->assertFalse($sent);
            $this->assertFileExists($log);
            $this->assertStringContainsString('OTP for ci@example.com: 654321', (string)file_get_contents($log));
        } finally {
            if ($before === null) {
                @unlink($log);
            } else {
                @file_put_contents($log, $before);
            }
        }
    }
}
