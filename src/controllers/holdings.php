<?php
declare(strict_types=1);

if (!defined('APP_BOOTSTRAPPED')) {
    http_response_code(403);
    exit('Forbidden');
}

function holdings_index(): void
{
    $user = require_auth();
    view('holdings', [
        'title' => 'Holdings',
        'holdings' => holdings_with_balances((int)$user['id']),
        'types' => holding_types(),
        'errors' => [],
        'old' => ['name' => '', 'type' => 'cash', 'opening_balance' => '0.00'],
    ]);
}

function holdings_store(): void
{
    $user = require_auth();
    require_csrf();
    $userId = (int)$user['id'];
    $name = trim((string)($_POST['name'] ?? ''));
    $type = (string)($_POST['type'] ?? '');
    $openingRaw = trim((string)($_POST['opening_balance'] ?? '0'));
    if ($openingRaw === '') {
        $openingRaw = '0';
    }
    $errors = [];
    $types = holding_types();

    if ($name === '' || strlen($name) > 80) {
        $errors[] = 'Enter a holding name (max 80 characters).';
    }
    if (!array_key_exists($type, $types)) {
        $errors[] = 'Choose a valid type.';
    }
    if (!preg_match('/^-?\d+(\.\d{1,2})?$/', $openingRaw) || abs((float)$openingRaw) > 999999999.99) {
        $errors[] = 'Enter a valid opening balance (up to 2 decimal places).';
    }

    if ($errors) {
        view('holdings', [
            'title' => 'Holdings',
            'holdings' => holdings_with_balances($userId),
            'types' => $types,
            'errors' => $errors,
            'old' => ['name' => $name, 'type' => $type, 'opening_balance' => $openingRaw],
        ]);
        return;
    }

    $stmt = db()->prepare('INSERT INTO holdings (user_id, name, type, opening_balance, created_at) VALUES (?, ?, ?, ?, NOW())');
    $stmt->execute([$userId, $name, $type, round((float)$openingRaw, 2)]);
    flash('success', 'Holding added.');
    redirect('/holdings');
}

function holdings_update(int $id): void
{
    $user = require_auth();
    require_csrf();
    $userId = (int)$user['id'];
    $pdo = db();
    $stmt = $pdo->prepare('SELECT id FROM holdings WHERE id = ? AND user_id = ? LIMIT 1');
    $stmt->execute([$id, $userId]);
    if (!$stmt->fetch()) {
        http_response_code(404);
        view('error', ['title' => 'Not found', 'message' => 'Holding not found.']);
        return;
    }

    $name = trim((string)($_POST['name'] ?? ''));
    $type = (string)($_POST['type'] ?? '');
    $openingRaw = trim((string)($_POST['opening_balance'] ?? '0'));
    if ($openingRaw === '') {
        $openingRaw = '0';
    }

    if ($name === '' || strlen($name) > 80) {
        flash('error', 'Enter a holding name (max 80 characters).');
        redirect('/holdings');
    }
    if (!array_key_exists($type, holding_types())) {
        flash('error', 'Choose a valid type.');
        redirect('/holdings');
    }
    if (!preg_match('/^-?\d+(\.\d{1,2})?$/', $openingRaw) || abs((float)$openingRaw) > 999999999.99) {
        flash('error', 'Enter a valid opening balance (up to 2 decimal places).');
        redirect('/holdings');
    }

    $stmt = $pdo->prepare('UPDATE holdings SET name = ?, type = ?, opening_balance = ? WHERE id = ? AND user_id = ?');
    $stmt->execute([$name, $type, round((float)$openingRaw, 2), $id, $userId]);
    flash('success', 'Holding updated.');
    redirect('/holdings');
}

function holdings_delete(int $id): void
{
    $user = require_auth();
    require_csrf();
    $userId = (int)$user['id'];
    $pdo = db();
    $stmt = $pdo->prepare('SELECT id FROM holdings WHERE id = ? AND user_id = ? LIMIT 1');
    $stmt->execute([$id, $userId]);
    if (!$stmt->fetch()) {
        flash('error', 'Holding not found.');
        redirect('/holdings');
    }
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM transactions WHERE holding_id = ? OR to_holding_id = ?');
    $stmt->execute([$id, $id]);
    if ((int)$stmt->fetchColumn() > 0) {
        flash('error', 'Cannot delete a holding that has transactions.');
        redirect('/holdings');
    }
    $stmt = $pdo->prepare('DELETE FROM holdings WHERE id = ? AND user_id = ?');
    $stmt->execute([$id, $userId]);
    flash('success', 'Holding deleted.');
    redirect('/holdings');
}
