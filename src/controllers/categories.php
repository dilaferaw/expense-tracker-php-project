<?php
declare(strict_types=1);

if (!defined('APP_BOOTSTRAPPED')) {
    http_response_code(403);
    exit('Forbidden');
}

function categories_index(): void
{
    $user = require_auth();
    $stmt = db()->prepare('SELECT c.*, (SELECT COUNT(*) FROM transactions t WHERE t.category_id = c.id) AS used_count FROM categories c WHERE c.user_id = ? ORDER BY c.kind ASC, c.name ASC');
    $stmt->execute([(int)$user['id']]);
    view('categories', ['title' => 'Categories', 'categories' => $stmt->fetchAll()]);
}

function categories_store(): void
{
    $user = require_auth();
    require_csrf();
    $userId = (int)$user['id'];
    $name = trim((string)($_POST['name'] ?? ''));
    $kind = (string)($_POST['kind'] ?? '');

    if ($name === '' || strlen($name) > 60) {
        flash('error', 'Enter a category name (max 60 characters).');
        redirect('/categories');
    }
    if (!in_array($kind, ['income', 'expense'], true)) {
        flash('error', 'Choose a valid category type.');
        redirect('/categories');
    }

    $pdo = db();
    $stmt = $pdo->prepare('SELECT id FROM categories WHERE user_id = ? AND kind = ? AND LOWER(name) = LOWER(?) LIMIT 1');
    $stmt->execute([$userId, $kind, $name]);
    if ($stmt->fetch()) {
        flash('error', 'That category already exists.');
        redirect('/categories');
    }

    $stmt = $pdo->prepare('INSERT INTO categories (user_id, name, kind, created_at) VALUES (?, ?, ?, NOW())');
    $stmt->execute([$userId, $name, $kind]);
    flash('success', 'Category added.');
    redirect('/categories');
}

function categories_delete(int $id): void
{
    $user = require_auth();
    require_csrf();
    $userId = (int)$user['id'];
    $pdo = db();
    $stmt = $pdo->prepare('SELECT id FROM categories WHERE id = ? AND user_id = ? LIMIT 1');
    $stmt->execute([$id, $userId]);
    if (!$stmt->fetch()) {
        flash('error', 'Category not found.');
        redirect('/categories');
    }
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM transactions WHERE category_id = ?');
    $stmt->execute([$id]);
    if ((int)$stmt->fetchColumn() > 0) {
        flash('error', 'Cannot delete a category that is used by transactions.');
        redirect('/categories');
    }
    $stmt = $pdo->prepare('DELETE FROM categories WHERE id = ? AND user_id = ?');
    $stmt->execute([$id, $userId]);
    flash('success', 'Category deleted.');
    redirect('/categories');
}
