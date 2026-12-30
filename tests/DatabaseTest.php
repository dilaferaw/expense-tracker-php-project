<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

final class DatabaseTest extends TestCase
{
    private function demoUser(): array
    {
        $stmt = db()->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
        $stmt->execute(['demo@example.com']);
        $user = $stmt->fetch();
        if (!$user) {
            $this->markTestSkipped('Demo data not found. Run php scripts/setup.php first.');
        }
        return $user;
    }

    public function testSchemaTablesExist(): void
    {
        $tables = db()->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
        foreach (['users', 'holdings', 'categories', 'transactions', 'otp_codes'] as $table) {
            $this->assertContains($table, $tables, 'Missing table: ' . $table);
        }
    }

    public function testDemoUserPassword(): void
    {
        $user = $this->demoUser();
        $this->assertTrue(password_verify('demo1234', (string)$user['password_hash']));
        $this->assertFalse(password_verify('wrong-password', (string)$user['password_hash']));
    }

    public function testSeededBalances(): void
    {
        $user = $this->demoUser();
        $balances = [];
        foreach (holdings_with_balances((int)$user['id']) as $h) {
            $balances[$h['name']] = (float)$h['balance'];
        }

        $this->assertArrayHasKey('CBE', $balances);
        $this->assertArrayHasKey('Telebirr', $balances);
        $this->assertArrayHasKey('Cash', $balances);
        $this->assertEqualsWithDelta(65060.00, $balances['CBE'], 0.001);
        $this->assertEqualsWithDelta(8430.00, $balances['Telebirr'], 0.001);
        $this->assertEqualsWithDelta(1775.00, $balances['Cash'], 0.001);
        $this->assertEqualsWithDelta(75265.00, array_sum($balances), 0.001);
    }

    public function testSeededCounts(): void
    {
        $user = $this->demoUser();
        $uid = (int)$user['id'];

        $stmt = db()->prepare('SELECT COUNT(*) FROM transactions WHERE user_id = ?');
        $stmt->execute([$uid]);
        $this->assertSame(43, (int)$stmt->fetchColumn());

        $stmt = db()->prepare('SELECT COUNT(*) FROM holdings WHERE user_id = ?');
        $stmt->execute([$uid]);
        $this->assertSame(3, (int)$stmt->fetchColumn());

        $stmt = db()->prepare('SELECT COUNT(*) FROM categories WHERE user_id = ?');
        $stmt->execute([$uid]);
        $this->assertSame(11, (int)$stmt->fetchColumn());
    }

    public function testPreparedStatementsBlockInjection(): void
    {
        $stmt = db()->prepare('SELECT COUNT(*) FROM users WHERE email = ?');
        $stmt->execute(["demo@example.com' OR '1'='1"]);
        $this->assertSame(0, (int)$stmt->fetchColumn());
    }
}
