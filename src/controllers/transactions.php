<?php
declare(strict_types=1);

if (!defined('APP_BOOTSTRAPPED')) {
    http_response_code(403);
    exit('Forbidden');
}

function transaction_input(array $post, int $userId): array
{
    $errors = [];
    $pdo = db();

    $type = (string)($post['type'] ?? 'expense');
    if (!in_array($type, ['income', 'expense', 'transfer'], true)) {
        $errors[] = 'Choose a valid transaction type.';
        $type = 'expense';
    }

    $amountRaw = trim((string)($post['amount'] ?? ''));
    if (!preg_match('/^\d+(\.\d{1,2})?$/', $amountRaw) || (float)$amountRaw <= 0 || (float)$amountRaw > 999999999.99) {
        $errors[] = 'Enter an amount greater than 0 with up to 2 decimal places.';
        $amount = 0.0;
    } else {
        $amount = round((float)$amountRaw, 2);
    }

    $holdingId = (int)($post['holding_id'] ?? 0);
    $toHoldingId = (int)($post['to_holding_id'] ?? 0);
    $categoryId = (int)($post['category_id'] ?? 0);

    $dateRaw = trim((string)($post['occurred_at'] ?? ''));
    $ts = $dateRaw !== '' ? strtotime(str_replace('T', ' ', $dateRaw)) : false;
    if ($ts === false) {
        $errors[] = 'Enter a valid date and time.';
        $occurredAt = '';
    } else {
        $occurredAt = date('Y-m-d H:i:s', $ts);
    }

    $note = trim((string)($post['note'] ?? ''));
    if (strlen($note) > 255) {
        $errors[] = 'Keep the note under 255 characters.';
    }

    $stmt = $pdo->prepare('SELECT id FROM holdings WHERE id = ? AND user_id = ? LIMIT 1');
    $stmt->execute([$holdingId, $userId]);
    $holdingOk = (bool)$stmt->fetch();

    if ($type === 'transfer') {
        if (!$holdingOk) {
            $errors[] = 'Choose a valid "from" holding.';
        }
        $stmt->execute([$toHoldingId, $userId]);
        if (!$stmt->fetch()) {
            $errors[] = 'Choose a valid "to" holding.';
        }
        if ($holdingOk && $toHoldingId === $holdingId) {
            $errors[] = 'The "from" and "to" holdings must be different.';
        }
        $categoryId = 0;
    } else {
        if (!$holdingOk) {
            $errors[] = 'Choose a valid holding.';
        }
        if ($categoryId > 0) {
            $stmt2 = $pdo->prepare('SELECT id FROM categories WHERE id = ? AND user_id = ? AND kind = ? LIMIT 1');
            $stmt2->execute([$categoryId, $userId, $type]);
            if (!$stmt2->fetch()) {
                $errors[] = 'Choose a valid category for this type.';
            }
        } else {
            $errors[] = 'Choose a category.';
        }
        $toHoldingId = 0;
    }

    if ($errors) {
        return [[], $errors];
    }

    return [[
        'type' => $type,
        'amount' => $amount,
        'holding_id' => $holdingId,
        'to_holding_id' => $toHoldingId > 0 ? $toHoldingId : null,
        'category_id' => $categoryId > 0 ? $categoryId : null,
        'occurred_at' => $occurredAt,
        'note' => $note,
    ], []];
}

function transactions_find(int $id, int $userId): ?array
{
    $stmt = db()->prepare('SELECT * FROM transactions WHERE id = ? AND user_id = ? LIMIT 1');
    $stmt->execute([$id, $userId]);
    $tx = $stmt->fetch();
    return $tx ?: null;
}

function transactions_index(): void
{
    $user = require_auth();
    $userId = (int)$user['id'];
    $pdo = db();

    $type = (string)($_GET['type'] ?? 'all');
    if (!in_array($type, ['income', 'expense', 'transfer', 'all'], true)) {
        $type = 'all';
    }
    $holdingId = (int)($_GET['holding_id'] ?? 0);
    $categoryId = (int)($_GET['category_id'] ?? 0);
    $from = (string)($_GET['from'] ?? '');
    $to = (string)($_GET['to'] ?? '');
    if ($from !== '' && (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $from) || strtotime($from) === false)) {
        $from = '';
    }
    if ($to !== '' && (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $to) || strtotime($to) === false)) {
        $to = '';
    }

    $sql = "SELECT t.*, c.name AS category_name, h.name AS holding_name, h2.name AS to_holding_name
            FROM transactions t
            LEFT JOIN categories c ON c.id = t.category_id
            LEFT JOIN holdings h ON h.id = t.holding_id
            LEFT JOIN holdings h2 ON h2.id = t.to_holding_id
            WHERE t.user_id = ?";
    $params = [$userId];
    if (in_array($type, ['income', 'expense', 'transfer'], true)) {
        $sql .= ' AND t.type = ?';
        $params[] = $type;
    }
    if ($holdingId > 0) {
        $sql .= ' AND t.holding_id = ?';
        $params[] = $holdingId;
    }
    if ($categoryId > 0) {
        $sql .= ' AND t.category_id = ?';
        $params[] = $categoryId;
    }
    if ($from !== '') {
        $sql .= ' AND t.occurred_at >= ?';
        $params[] = $from . ' 00:00:00';
    }
    if ($to !== '') {
        $sql .= ' AND t.occurred_at <= ?';
        $params[] = $to . ' 23:59:59';
    }
    $sql .= ' ORDER BY t.occurred_at DESC, t.id DESC LIMIT 300';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    $holdings = user_holdings($userId);
    $categories = user_categories($userId);
    view('transactions', [
        'title' => 'Transactions',
        'transactions' => $stmt->fetchAll(),
        'type' => $type,
        'holdingId' => $holdingId,
        'categoryId' => $categoryId,
        'from' => $from,
        'to' => $to,
        'holdings' => $holdings,
        'categories' => $categories,
    ]);
}

function transactions_new(): void
{
    $user = require_auth();
    $userId = (int)$user['id'];
    $holdings = user_holdings($userId);
    if (!$holdings) {
        flash('error', 'Add a holding first.');
        redirect('/holdings');
    }
    $preset = (string)($_GET['type'] ?? 'expense');
    if (!in_array($preset, ['income', 'expense', 'transfer'], true)) {
        $preset = 'expense';
    }
    $old = [
        'type' => $preset,
        'amount' => '',
        'holding_id' => '',
        'to_holding_id' => '',
        'category_id' => '',
        'occurred_at' => date('Y-m-d\TH:i'),
        'note' => '',
    ];
    view('transaction_form', [
        'title' => 'New transaction',
        'mode' => 'create',
        'transaction' => null,
        'old' => $old,
        'errors' => [],
        'holdings' => $holdings,
        'categories' => user_categories($userId),
    ]);
}

function transactions_store(): void
{
    $user = require_auth();
    require_csrf();
    $userId = (int)$user['id'];
    [$data, $errors] = transaction_input($_POST, $userId);

    if ($errors) {
        view('transaction_form', [
            'title' => 'New transaction',
            'mode' => 'create',
            'transaction' => null,
            'old' => $_POST,
            'errors' => $errors,
            'holdings' => user_holdings($userId),
            'categories' => user_categories($userId),
        ]);
        return;
    }

    $stmt = db()->prepare('INSERT INTO transactions (user_id, holding_id, to_holding_id, category_id, type, amount, note, occurred_at, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())');
    $stmt->execute([$userId, $data['holding_id'], $data['to_holding_id'], $data['category_id'], $data['type'], $data['amount'], $data['note'], $data['occurred_at']]);
    flash('success', 'Transaction saved.');
    redirect('/transactions');
}

function transactions_edit(int $id): void
{
    $user = require_auth();
    $userId = (int)$user['id'];
    $tx = transactions_find($id, $userId);
    if (!$tx) {
        http_response_code(404);
        view('error', ['title' => 'Not found', 'message' => 'Transaction not found.']);
        return;
    }
    $old = $tx;
    $ts = strtotime((string)$tx['occurred_at']);
    $old['occurred_at'] = $ts !== false ? date('Y-m-d\TH:i', $ts) : date('Y-m-d\TH:i');
    view('transaction_form', [
        'title' => 'Edit transaction',
        'mode' => 'edit',
        'transaction' => $tx,
        'old' => $old,
        'errors' => [],
        'holdings' => user_holdings($userId),
        'categories' => user_categories($userId),
    ]);
}

function transactions_update(int $id): void
{
    $user = require_auth();
    require_csrf();
    $userId = (int)$user['id'];
    $tx = transactions_find($id, $userId);
    if (!$tx) {
        http_response_code(404);
        view('error', ['title' => 'Not found', 'message' => 'Transaction not found.']);
        return;
    }
    [$data, $errors] = transaction_input($_POST, $userId);

    if ($errors) {
        view('transaction_form', [
            'title' => 'Edit transaction',
            'mode' => 'edit',
            'transaction' => $tx,
            'old' => $_POST,
            'errors' => $errors,
            'holdings' => user_holdings($userId),
            'categories' => user_categories($userId),
        ]);
        return;
    }

    $stmt = db()->prepare('UPDATE transactions SET holding_id = ?, to_holding_id = ?, category_id = ?, type = ?, amount = ?, note = ?, occurred_at = ? WHERE id = ? AND user_id = ?');
    $stmt->execute([$data['holding_id'], $data['to_holding_id'], $data['category_id'], $data['type'], $data['amount'], $data['note'], $data['occurred_at'], $id, $userId]);
    flash('success', 'Transaction updated.');
    redirect('/transactions');
}

function transactions_delete(int $id): void
{
    $user = require_auth();
    require_csrf();
    $userId = (int)$user['id'];
    $tx = transactions_find($id, $userId);
    if (!$tx) {
        flash('error', 'Transaction not found.');
        redirect('/transactions');
    }
    $stmt = db()->prepare('DELETE FROM transactions WHERE id = ? AND user_id = ?');
    $stmt->execute([$id, $userId]);
    if ($tx['type'] === 'transfer') {
        flash('success', 'Transfer deleted.');
        redirect('/transfers');
    }
    flash('success', 'Transaction deleted.');
    redirect('/transactions');
}
