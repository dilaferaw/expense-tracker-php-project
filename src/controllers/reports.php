<?php
declare(strict_types=1);

if (!defined('APP_BOOTSTRAPPED')) {
    http_response_code(403);
    exit('Forbidden');
}

function reports_index(): void
{
    $user = require_auth();
    $userId = (int)$user['id'];
    $pdo = db();

    $from = (string)($_GET['from'] ?? date('Y-m-01'));
    $to = (string)($_GET['to'] ?? date('Y-m-d'));
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $from) || strtotime($from) === false) {
        $from = date('Y-m-01');
    }
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $to) || strtotime($to) === false) {
        $to = date('Y-m-d');
    }
    if ($from > $to) {
        $tmp = $from;
        $from = $to;
        $to = $tmp;
    }

    $holdingId = (int)($_GET['holding_id'] ?? 0);
    $categoryId = (int)($_GET['category_id'] ?? 0);

    $holdings = user_holdings($userId);
    $categories = user_categories($userId);

    $validHolding = false;
    foreach ($holdings as $h) {
        if ((int)$h['id'] === $holdingId) {
            $validHolding = true;
            break;
        }
    }
    if (!$validHolding) {
        $holdingId = 0;
    }

    $validCategory = false;
    foreach ($categories as $c) {
        if ((int)$c['id'] === $categoryId) {
            $validCategory = true;
            break;
        }
    }
    if (!$validCategory) {
        $categoryId = 0;
    }

    $sql = "SELECT t.*, c.name AS category_name, c.kind AS category_kind, h.name AS holding_name
            FROM transactions t
            LEFT JOIN categories c ON c.id = t.category_id
            LEFT JOIN holdings h ON h.id = t.holding_id
            WHERE t.user_id = ? AND t.type IN ('income', 'expense') AND t.occurred_at >= ? AND t.occurred_at <= ?";
    $params = [$userId, $from . ' 00:00:00', $to . ' 23:59:59'];
    if ($holdingId > 0) {
        $sql .= ' AND t.holding_id = ?';
        $params[] = $holdingId;
    }
    if ($categoryId > 0) {
        $sql .= ' AND t.category_id = ?';
        $params[] = $categoryId;
    }
    $sql .= ' ORDER BY t.occurred_at DESC, t.id DESC';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll();

    $income = 0.0;
    $expense = 0.0;
    $byCategory = [];
    foreach ($rows as $r) {
        $amt = (float)$r['amount'];
        if ($r['type'] === 'income') {
            $income += $amt;
        } else {
            $expense += $amt;
        }
        $name = (string)($r['category_name'] ?? 'Uncategorized');
        $key = $name . '|' . $r['type'];
        if (!isset($byCategory[$key])) {
            $byCategory[$key] = ['name' => $name, 'type' => (string)$r['type'], 'total' => 0.0, 'count' => 0];
        }
        $byCategory[$key]['total'] += $amt;
        $byCategory[$key]['count']++;
    }
    usort($byCategory, static function (array $a, array $b): int {
        return $b['total'] <=> $a['total'];
    });

    $holdingOptions = [['value' => '0', 'label' => 'All holdings']];
    foreach ($holdings as $h) {
        $holdingOptions[] = ['value' => (string)$h['id'], 'label' => (string)$h['name']];
    }
    $categoryOptions = [['value' => '0', 'label' => 'All categories']];
    foreach ($categories as $c) {
        $categoryOptions[] = ['value' => (string)$c['id'], 'label' => $c['name'] . ' · ' . ucfirst((string)$c['kind'])];
    }

    view('reports', [
        'title' => 'Reports',
        'from' => $from,
        'to' => $to,
        'holdingId' => $holdingId,
        'categoryId' => $categoryId,
        'rows' => $rows,
        'income' => $income,
        'expense' => $expense,
        'net' => $income - $expense,
        'byCategory' => $byCategory,
        'holdingOptions' => $holdingOptions,
        'categoryOptions' => $categoryOptions,
    ]);
}
