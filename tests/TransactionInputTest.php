<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

final class TransactionInputTest extends TestCase
{
    private int $userId;
    private int $holdingId;
    private int $categoryId;
    private int $secondHoldingId;

    protected function setUp(): void
    {
        $stmt = db()->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
        $stmt->execute(['demo@example.com']);
        $id = $stmt->fetchColumn();
        if (!$id) {
            $this->markTestSkipped('Demo data not found. Run php scripts/setup.php first.');
        }
        $this->userId = (int)$id;

        $stmt = db()->prepare('SELECT id FROM holdings WHERE user_id = ? ORDER BY id ASC LIMIT 1');
        $stmt->execute([$this->userId]);
        $this->holdingId = (int)$stmt->fetchColumn();

        $stmt = db()->prepare('SELECT id FROM holdings WHERE user_id = ? ORDER BY id ASC LIMIT 1 OFFSET 1');
        $stmt->execute([$this->userId]);
        $this->secondHoldingId = (int)$stmt->fetchColumn();

        $stmt = db()->prepare('SELECT id FROM categories WHERE user_id = ? AND kind = ? LIMIT 1');
        $stmt->execute([$this->userId, 'expense']);
        $this->categoryId = (int)$stmt->fetchColumn();

        require_once BT_SRC . '/controllers/transactions.php';
    }

    public function testInvalidAmountReturnsError(): void
    {
        [$data, $errors] = transaction_input([
            'type' => 'expense',
            'amount' => '0',
            'holding_id' => $this->holdingId,
            'category_id' => $this->categoryId,
            'occurred_at' => '2026-01-15T10:00',
        ], $this->userId);
        $this->assertSame([], $data);
        $this->assertNotEmpty($errors);
    }

    public function testMissingDateReturnsError(): void
    {
        [$data, $errors] = transaction_input([
            'type' => 'expense',
            'amount' => '10.00',
            'holding_id' => $this->holdingId,
            'category_id' => $this->categoryId,
            'occurred_at' => '',
        ], $this->userId);
        $this->assertSame([], $data);
        $this->assertNotEmpty($errors);
    }

    public function testValidExpenseReturnsData(): void
    {
        [$data, $errors] = transaction_input([
            'type' => 'expense',
            'amount' => '12.50',
            'holding_id' => $this->holdingId,
            'category_id' => $this->categoryId,
            'occurred_at' => '2026-01-15T10:00',
            'note' => 'unit test',
        ], $this->userId);
        $this->assertSame([], $errors);
        $this->assertSame('expense', $data['type']);
        $this->assertSame(12.5, $data['amount']);
        $this->assertSame($this->holdingId, $data['holding_id']);
        $this->assertSame($this->categoryId, $data['category_id']);
        $this->assertSame('2026-01-15 10:00:00', $data['occurred_at']);
    }

    public function testTransferRequiresDifferentHoldings(): void
    {
        [$data, $errors] = transaction_input([
            'type' => 'transfer',
            'amount' => '5.00',
            'holding_id' => $this->holdingId,
            'to_holding_id' => $this->holdingId,
            'occurred_at' => '2026-01-15T10:00',
        ], $this->userId);
        $this->assertSame([], $data);
        $this->assertNotEmpty($errors);
    }

    public function testValidTransferReturnsData(): void
    {
        [$data, $errors] = transaction_input([
            'type' => 'transfer',
            'amount' => '5.00',
            'holding_id' => $this->holdingId,
            'to_holding_id' => $this->secondHoldingId,
            'occurred_at' => '2026-01-15T10:00',
        ], $this->userId);
        $this->assertSame([], $errors);
        $this->assertSame('transfer', $data['type']);
        $this->assertNull($data['category_id']);
        $this->assertSame($this->secondHoldingId, $data['to_holding_id']);
    }

    public function testInvalidCategoryForTypeReturnsError(): void
    {
        $stmt = db()->prepare('SELECT id FROM categories WHERE user_id = ? AND kind = ? LIMIT 1');
        $stmt->execute([$this->userId, 'income']);
        $incomeCat = (int)$stmt->fetchColumn();

        [$data, $errors] = transaction_input([
            'type' => 'expense',
            'amount' => '5.00',
            'holding_id' => $this->holdingId,
            'category_id' => $incomeCat,
            'occurred_at' => '2026-01-15T10:00',
        ], $this->userId);
        $this->assertSame([], $data);
        $this->assertNotEmpty($errors);
    }
}