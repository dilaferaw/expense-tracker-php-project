<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

final class HelpersTest extends TestCase
{
    private string $savedBase = '';
    private bool $savedRewrite = true;

    protected function setUp(): void
    {
        $this->savedBase = (string)($GLOBALS['bt_base'] ?? '');
        $this->savedRewrite = (bool)($GLOBALS['bt_rewrite'] ?? true);
    }

    protected function tearDown(): void
    {
        $GLOBALS['bt_base'] = $this->savedBase;
        $GLOBALS['bt_rewrite'] = $this->savedRewrite;
    }

    public function testEscaping(): void
    {
        $this->assertSame('&lt;script&gt;&quot;x&quot; &amp; &#039;y&#039;', e('<script>"x" & \'y\''));
        $this->assertSame('', e(null));
        $this->assertSame('Demo User', e('Demo User'));
    }

    public function testMoneyFormat(): void
    {
        $this->assertSame('ETB 1,234.50', money(1234.5));
        $this->assertSame('ETB 0.00', money(0));
        $this->assertSame('ETB -50.00', money(-50));
        $this->assertSame('ETB 65,060.00', money('65060.00'));
    }

    public function testDateFormatting(): void
    {
        $this->assertSame('Dec 9, 2026', fmt_date('2026-12-09 14:30:00'));
        $this->assertSame('—', fmt_date(null));
        $this->assertSame('—', fmt_date('not a date'));
        $this->assertSame('Dec 9, 2026 · 2:30 PM', fmt_datetime('2026-12-09 14:30:00'));
    }

    public function testHoldingTypeLabels(): void
    {
        $this->assertSame('Bank', holding_type_label('bank'));
        $this->assertSame('Mobile money', holding_type_label('mobile_money'));
        $this->assertSame('Cash', holding_type_label('cash'));
        $this->assertSame('Other', holding_type_label('unknown'));
    }

    public function testUrlWithBaseAndRewrite(): void
    {
        $GLOBALS['bt_base'] = '/expense-tracker-php-project';
        $GLOBALS['bt_rewrite'] = true;
        $this->assertSame('/expense-tracker-php-project/login', url('/login'));
        $this->assertSame('/expense-tracker-php-project/', url('/'));
        $this->assertSame('/expense-tracker-php-project/dashboard', url('dashboard'));
        $this->assertSame('/expense-tracker-php-project/assets/app.css', asset('/assets/app.css'));

        $GLOBALS['bt_rewrite'] = false;
        $this->assertSame('/expense-tracker-php-project/index.php/login', url('/login'));
        $this->assertSame('/expense-tracker-php-project/index.php/', url('/'));
        $this->assertSame('/expense-tracker-php-project/assets/app.css', asset('assets/app.css'));

        $GLOBALS['bt_base'] = '';
        $GLOBALS['bt_rewrite'] = true;
        $this->assertSame('/login', url('/login'));
        $this->assertSame('/assets/app.css', asset('/assets/app.css'));
    }

    public function testConfigValues(): void
    {
        $this->assertSame('BirrTrack', config('app_name'));
        $this->assertSame('expense_tracker', config('db.name'));
        $this->assertSame(587, config('mail.port'));
        $this->assertSame('fallback', config('missing.key', 'fallback'));
    }

    public function testCsrfFieldUsesSessionToken(): void
    {
        $_SESSION['_csrf'] = 'abc123';
        try {
            $this->assertSame('abc123', csrf_token());
            $html = csrf_field();
            $this->assertStringContainsString('name="_token"', $html);
            $this->assertStringContainsString('value="abc123"', $html);
        } finally {
            unset($_SESSION['_csrf']);
        }
    }
}
