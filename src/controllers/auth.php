<?php
declare(strict_types=1);

if (!defined('APP_BOOTSTRAPPED')) {
    http_response_code(403);
    exit('Forbidden');
}

function auth_login(string $method): void
{
    if (current_user()) {
        redirect('/dashboard');
    }
    $errors = [];
    $email = '';

    if ($method === 'POST') {
        require_csrf();
        $email = strtolower(trim((string)($_POST['email'] ?? '')));
        $password = (string)($_POST['password'] ?? '');

        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
            $errors['form'] = 'Enter a valid email and your password.';
        } else {
            $pdo = db();
            $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
            $stmt->execute([$email]);
            $user = $stmt->fetch();
            $now = date('Y-m-d H:i:s');

            if (!$user) {
                $errors['form'] = 'Invalid email or password.';
            } elseif ($user['locked_until'] !== null && $user['locked_until'] > $now) {
                $mins = max(1, (int)ceil((strtotime((string)$user['locked_until']) - time()) / 60));
                $errors['form'] = 'Too many failed attempts. Try again in ' . $mins . ' minute(s).';
            } elseif (!password_verify($password, (string)$user['password_hash'])) {
                auth_record_failure($user);
                $errors['form'] = 'Invalid email or password.';
            } else {
                $pdo->prepare('UPDATE users SET failed_attempts = 0, first_failed_at = NULL, locked_until = NULL WHERE id = ?')->execute([(int)$user['id']]);
                session_regenerate_id(true);
                $_SESSION['user_id'] = (int)$user['id'];
                flash('success', 'Welcome back, ' . $user['name'] . '!');
                redirect('/dashboard');
            }
        }
    }

    view('login', ['title' => 'Sign in', 'errors' => $errors, 'email' => $email]);
}

function auth_forgot(string $method): void
{
    if (current_user()) {
        redirect('/dashboard');
    }
    $errors = [];
    $email = '';

    if ($method === 'POST') {
        require_csrf();
        $email = strtolower(trim((string)($_POST['email'] ?? '')));

        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['form'] = 'Enter a valid email.';
        } else {
            $pdo = db();
            $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if (!$user) {
                $errors['form'] = 'No account found with that email.';
            } else {
                create_and_send_otp($user);
                $_SESSION['otp_flow'] = 'forgot';
                unset($_SESSION['user_id']);
                redirect('/verify');
            }
        }
    }

    view('forgot', ['title' => 'Reset password', 'errors' => $errors, 'email' => $email]);
}

function auth_record_failure(array $user): void
{
    $pdo = db();
    $now = time();
    $attempts = (int)$user['failed_attempts'];
    $firstStr = $user['first_failed_at'] !== null ? (string)$user['first_failed_at'] : null;
    $first = $firstStr !== null ? strtotime($firstStr) : false;

    if ($first === false || ($now - $first) > 900) {
        $attempts = 1;
        $firstStr = date('Y-m-d H:i:s', $now);
    } else {
        $attempts = $attempts + 1;
    }

    $locked = null;
    if ($attempts >= 5) {
        $locked = date('Y-m-d H:i:s', $now + 900);
        $attempts = 0;
        $firstStr = null;
    }

    $pdo->prepare('UPDATE users SET failed_attempts = ?, first_failed_at = ?, locked_until = ? WHERE id = ?')
        ->execute([$attempts, $firstStr, $locked, (int)$user['id']]);
}

function auth_register(string $method): void
{
    if (current_user()) {
        redirect('/dashboard');
    }
    $errors = [];
    $name = '';
    $email = '';

    if ($method === 'POST') {
        require_csrf();
        $name = trim((string)($_POST['name'] ?? ''));
        $email = strtolower(trim((string)($_POST['email'] ?? '')));
        $password = (string)($_POST['password'] ?? '');
        $confirm = (string)($_POST['password_confirm'] ?? '');

        if ($name === '' || strlen($name) > 80) {
            $errors['name'] = 'Enter your name (max 80 characters).';
        }
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) {
            $errors['email'] = 'Enter a valid email.';
        }
        if (strlen($password) < 8) {
            $errors['password'] = 'Password must be at least 8 characters.';
        }
        if ($password !== $confirm) {
            $errors['password_confirm'] = 'Passwords do not match.';
        }

        if (!$errors) {
            $pdo = db();
            $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                $errors['email'] = 'This email is already registered.';
            } else {
                $stmt = $pdo->prepare('INSERT INTO users (name, email, password_hash, failed_attempts, created_at) VALUES (?, ?, ?, 0, NOW())');
                $stmt->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT)]);
                $newId = (int)$pdo->lastInsertId();
                seed_user_defaults($newId);
                $user = ['id' => $newId, 'name' => $name, 'email' => $email];
                create_and_send_otp($user);
                redirect('/verify');
            }
        }
    }

    view('register', ['title' => 'Create account', 'errors' => $errors, 'name' => $name, 'email' => $email]);
}

function auth_verify(string $method): void
{
    if (current_user()) {
        redirect('/dashboard');
    }
    $uid = (int)($_SESSION['otp_user_id'] ?? 0);
    if ($uid <= 0) {
        redirect('/login');
    }
    $errors = [];

    if ($method === 'POST') {
        require_csrf();
        $code = (string)preg_replace('/\D/', '', (string)($_POST['code'] ?? ''));
        if (strlen($code) !== 6) {
            $errors['code'] = 'Enter the 6-digit code.';
        } else {
            $pdo = db();
            $stmt = $pdo->prepare('SELECT * FROM otp_codes WHERE user_id = ? AND used = 0 ORDER BY id DESC LIMIT 1');
            $stmt->execute([$uid]);
            $otp = $stmt->fetch();
            $now = date('Y-m-d H:i:s');

            if (!$otp) {
                $errors['form'] = 'No active code. Please sign in again.';
            } elseif ((string)$otp['expires_at'] < $now) {
                $pdo->prepare('UPDATE otp_codes SET used = 1 WHERE id = ?')->execute([(int)$otp['id']]);
                $errors['form'] = 'This code has expired. Request a new code.';
            } elseif ((int)$otp['attempts'] >= OTP_MAX_ATTEMPTS) {
                $errors['form'] = 'Too many attempts. Request a new code.';
            } elseif (!password_verify($code, (string)$otp['code_hash'])) {
                $newAttempts = (int)$otp['attempts'] + 1;
                $pdo->prepare('UPDATE otp_codes SET attempts = ? WHERE id = ?')->execute([$newAttempts, (int)$otp['id']]);
                $left = OTP_MAX_ATTEMPTS - $newAttempts;
                $errors['code'] = $left > 0 ? 'Incorrect code. ' . $left . ' attempt(s) left.' : 'Too many attempts. Request a new code.';
            } else {
                $pdo->prepare('UPDATE otp_codes SET used = 1 WHERE id = ?')->execute([(int)$otp['id']]);
                $stmt = $pdo->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
                $stmt->execute([$uid]);
                $user = $stmt->fetch();
                if (!$user) {
                    $errors['form'] = 'Account not found.';
                } else {
                    $pdo->prepare('UPDATE users SET failed_attempts = 0, first_failed_at = NULL, locked_until = NULL WHERE id = ?')->execute([$uid]);
                    unset($_SESSION['otp_user_id'], $_SESSION['otp_email'], $_SESSION['otp_dev_code']);
                    session_regenerate_id(true);
                    $_SESSION['user_id'] = (int)$user['id'];
                    $flow = (string)($_SESSION['otp_flow'] ?? '');
                    unset($_SESSION['otp_flow']);
                    if ($flow === 'forgot') {
                        flash('success', 'Please reset your password in your profile settings.');
                        redirect('/profile');
                    }
                    flash('success', 'Welcome back, ' . $user['name'] . '!');
                    redirect('/dashboard');
                }
            }
        }
    }

    view('verify', [
        'title' => 'Verify code',
        'errors' => $errors,
        'email' => (string)($_SESSION['otp_email'] ?? ''),
        'devCode' => $_SESSION['otp_dev_code'] ?? null,
    ]);
}

function auth_resend(): void
{
    if (current_user()) {
        redirect('/dashboard');
    }
    require_csrf();
    $uid = (int)($_SESSION['otp_user_id'] ?? 0);
    if ($uid <= 0) {
        redirect('/login');
    }
    $pdo = db();
    $stmt = $pdo->prepare('SELECT created_at FROM otp_codes WHERE user_id = ? ORDER BY id DESC LIMIT 1');
    $stmt->execute([$uid]);
    $last = $stmt->fetchColumn();
    if ($last) {
        $wait = OTP_RESEND_SECONDS - (time() - (int)strtotime((string)$last));
        if ($wait > 0) {
            flash('error', 'Please wait ' . $wait . ' second(s) before requesting a new code.');
            redirect('/verify');
        }
    }
    $stmt = $pdo->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
    $stmt->execute([$uid]);
    $user = $stmt->fetch();
    if (!$user) {
        unset($_SESSION['otp_user_id'], $_SESSION['otp_email'], $_SESSION['otp_dev_code']);
        redirect('/login');
    }
    create_and_send_otp($user);
    flash('success', 'A new code was sent to your email.');
    redirect('/verify');
}

function auth_logout(): void
{
    require_csrf();
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], (bool)$p['secure'], (bool)$p['httponly']);
    }
    session_destroy();
    redirect('/login');
}
