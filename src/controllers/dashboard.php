<?php
declare(strict_types=1);

if (!defined('APP_BOOTSTRAPPED')) {
    http_response_code(403);
    exit('Forbidden');
}

function dashboard_index(): void
{
    $user = require_auth();
    $userId = (int)$user['id'];
    $pdo = db();

    $holdings = holdings_with_balances($userId);
    $total = 0.0;
    foreach ($holdings as $h) {
        $total += (float)$h['balance'];
    }

    $monthStart = date('Y-m-01 00:00:00');
    $monthEnd = date('Y-m-t 23:59:59');
    $stmt = $pdo->prepare("SELECT type, COALESCE(SUM(amount), 0) AS total FROM transactions WHERE user_id = ? AND type IN ('income', 'expense') AND occurred_at BETWEEN ? AND ? GROUP BY type");
    $stmt->execute([$userId, $monthStart, $monthEnd]);
    $month = ['income' => 0.0, 'expense' => 0.0];
    foreach ($stmt->fetchAll() as $row) {
        if (isset($month[$row['type']])) {
            $month[$row['type']] = (float)$row['total'];
        }
    }

    $stmt = $pdo->prepare("SELECT t.*, c.name AS category_name, h.name AS holding_name, h2.name AS to_holding_name
        FROM transactions t
        LEFT JOIN categories c ON c.id = t.category_id
        LEFT JOIN holdings h ON h.id = t.holding_id
        LEFT JOIN holdings h2 ON h2.id = t.to_holding_id
        WHERE t.user_id = ?
        ORDER BY t.occurred_at DESC, t.id DESC
        LIMIT 6");
    $stmt->execute([$userId]);
    $recent = $stmt->fetchAll();

    view('dashboard', [
        'title' => 'Dashboard',
        'user' => $user,
        'holdings' => $holdings,
        'total' => $total,
        'month' => $month,
        'recent' => $recent,
    ]);
}
