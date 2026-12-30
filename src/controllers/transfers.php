<?php
declare(strict_types=1);

if (!defined('APP_BOOTSTRAPPED')) {
    http_response_code(403);
    exit('Forbidden');
}

require_once BT_SRC . '/controllers/transactions.php';

function transfers_index(): void
{
    $user = require_auth();
    $userId = (int)$user['id'];
    $pdo = db();

    $holdingId = (int)($_GET['holding_id'] ?? 0);
    $from = (string)($_GET['from'] ?? '');
    $to = (string)($_GET['to'] ?? '');
    if ($from !== '' && (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $from) || strtotime($from) === false)) {
        $from = '';
    }
    if ($to !== '' && (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $to) || strtotime($to) === false)) {
        $to = '';
    }

    $sql = "SELECT t.*, h.name AS holding_name, h2.name AS to_holding_name
        FROM transactions t
        JOIN holdings h ON h.id = t.holding_id
        JOIN holdings h2 ON h2.id = t.to_holding_id
        WHERE t.user_id = ? AND t.type = 'transfer'";
    $params = [$userId];
    if ($holdingId > 0) {
        $sql .= ' AND t.holding_id = ?';
        $params[] = $holdingId;
    }
    if ($from !== '') {
        $sql .= ' AND t.occurred_at >= ?';
        $params[] = $from . ' 00:00:00';
    }
    if ($to !== '') {
        $sql .= ' AND t.occurred_at <= ?';
        $params[] = $to . ' 23:59:59';
    }
    $sql .= ' ORDER BY t.occurred_at DESC, t.id DESC LIMIT 50';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    view('transfers', [
        'title' => 'Transfers',
        'transfers' => $stmt->fetchAll(),
        'holdings' => holdings_with_balances($userId),
        'holdingId' => $holdingId,
        'from' => $from,
        'to' => $to,
        'errors' => [],
        'old' => ['holding_id' => '', 'to_holding_id' => '', 'amount' => '', 'note' => '', 'occurred_at' => date('Y-m-d\TH:i')],
    ]);
}

function transfers_store(): void
{
    $user = require_auth();
    require_csrf();
    $userId = (int)$user['id'];
    $post = $_POST;
    $post['type'] = 'transfer';
    [$data, $errors] = transaction_input($post, $userId);

    if ($errors) {
        $pdo = db();
        $stmt = $pdo->prepare("SELECT t.*, h.name AS holding_name, h2.name AS to_holding_name
            FROM transactions t
            JOIN holdings h ON h.id = t.holding_id
            JOIN holdings h2 ON h2.id = t.to_holding_id
            WHERE t.user_id = ? AND t.type = 'transfer'
            ORDER BY t.occurred_at DESC, t.id DESC
            LIMIT 50");
        $stmt->execute([$userId]);
        view('transfers', [
            'title' => 'Transfers',
            'transfers' => $stmt->fetchAll(),
            'holdings' => holdings_with_balances($userId),
            'errors' => $errors,
            'old' => $_POST,
        ]);
        return;
    }

    $stmt = db()->prepare('INSERT INTO transactions (user_id, holding_id, to_holding_id, category_id, type, amount, note, occurred_at, created_at) VALUES (?, ?, ?, NULL, ?, ?, ?, ?, NOW())');
    $stmt->execute([$userId, $data['holding_id'], $data['to_holding_id'], 'transfer', $data['amount'], $data['note'], $data['occurred_at']]);
    flash('success', 'Transfer saved.');
    redirect('/transfers');
}
