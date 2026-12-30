<?php
declare(strict_types=1);

if (!defined('APP_BOOTSTRAPPED')) {
    http_response_code(403);
    exit('Forbidden');
}

function profile_index(): void
{
    $user = require_auth();
    view('profile', ['title' => 'Profile', 'errors' => [], 'user' => $user]);
}

function profile_update(): void
{
    $user = require_auth();
    require_csrf();
    $userId = (int)$user['id'];
    $pdo = db();

    $name = trim((string)($_POST['name'] ?? ''));
    $current = (string)($_POST['current_password'] ?? '');
    $new = (string)($_POST['new_password'] ?? '');
    $confirm = (string)($_POST['new_password_confirm'] ?? '');
    $errors = [];

    if ($name === '' || strlen($name) > 80) {
        $errors[] = 'Enter your name (max 80 characters).';
    }
    $changePassword = ($new !== '' || $confirm !== '' || $current !== '');
    if ($changePassword) {
        if (!password_verify($current, (string)$user['password_hash'])) {
            $errors[] = 'Your current password is not correct.';
        }
        if (strlen($new) < 8) {
            $errors[] = 'New password must be at least 8 characters.';
        }
        if ($new !== $confirm) {
            $errors[] = 'New passwords do not match.';
        }
    }

    if ($errors) {
        $fresh = current_user();
        view('profile', ['title' => 'Profile', 'errors' => $errors, 'user' => $fresh]);
        return;
    }

    if ($changePassword) {
        $stmt = $pdo->prepare('UPDATE users SET name = ?, password_hash = ? WHERE id = ?');
        $stmt->execute([$name, password_hash($new, PASSWORD_DEFAULT), $userId]);
        flash('success', 'Profile and password updated.');
    } else {
        $stmt = $pdo->prepare('UPDATE users SET name = ? WHERE id = ?');
        $stmt->execute([$name, $userId]);
        flash('success', 'Profile updated.');
    }
    redirect('/profile');
}
