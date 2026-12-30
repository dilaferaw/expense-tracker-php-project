<?php
declare(strict_types=1);

if (!defined('APP_BOOTSTRAPPED')) {
    http_response_code(403);
    exit('Forbidden');
}

define('BT_ROOT', dirname(__DIR__));
define('BT_SRC', __DIR__);

const OTP_TTL = 600;
const OTP_MAX_ATTEMPTS = 5;
const OTP_RESEND_SECONDS = 60;

$config = require __DIR__ . '/config.php';
if (is_file(__DIR__ . '/config.local.php')) {
    $local = require __DIR__ . '/config.local.php';
    if (is_array($local)) {
        $config = array_replace_recursive($config, $local);
    }
}
$GLOBALS['bt_config'] = $config;

date_default_timezone_set('Africa/Addis_Ababa');
error_reporting(E_ALL);
ini_set('log_errors', '1');
ini_set('display_errors', ((string)($config['app_env'] ?? 'local') === 'local') ? '1' : '0');

if (PHP_SAPI !== 'cli' && session_status() !== PHP_SESSION_ACTIVE) {
    session_name('birrtrack_session');
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'httponly' => true,
        'secure' => $https,
        'samesite' => 'Lax',
    ]);
    session_start();
}

$scriptName = str_replace('\\', '/', (string)($_SERVER['SCRIPT_NAME'] ?? '/index.php'));
$base = rtrim(dirname($scriptName), '/');
if ($base === '.' || $base === '/') {
    $base = '';
}
$GLOBALS['bt_base'] = $base;

$rewrite = true;
if (function_exists('apache_get_modules')) {
    $modules = apache_get_modules();
    if (is_array($modules)) {
        $rewrite = in_array('mod_rewrite', $modules, true);
    }
}
$GLOBALS['bt_rewrite'] = $rewrite;

function config(?string $key = null, $default = null)
{
    $c = $GLOBALS['bt_config'] ?? [];
    if ($key === null) {
        return $c;
    }
    foreach (explode('.', $key) as $part) {
        if (!is_array($c) || !array_key_exists($part, $c)) {
            return $default;
        }
        $c = $c[$part];
    }
    return $c;
}

function e($value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $path = '/'): string
{
    $base = (string)($GLOBALS['bt_base'] ?? '');
    $prefix = !empty($GLOBALS['bt_rewrite']) ? '' : '/index.php';
    if ($path === '' || $path === '/') {
        return $base . $prefix . '/';
    }
    return $base . $prefix . '/' . ltrim($path, '/');
}

function asset(string $path): string
{
    return (string)($GLOBALS['bt_base'] ?? '') . '/' . ltrim($path, '/');
}

function redirect(string $path): void
{
    header('Location: ' . url($path));
    exit;
}

function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }
    $c = config('db');
    $dsn = 'mysql:host=' . $c['host'] . ';port=' . (int)($c['port'] ?? 3306) . ';dbname=' . $c['name'] . ';charset=' . ($c['charset'] ?? 'utf8mb4');
    try {
        $pdo = new PDO($dsn, (string)$c['user'], (string)$c['pass'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    } catch (PDOException $ex) {
        http_response_code(500);
        $msg = 'Cannot connect to the database. Run the setup script first: php scripts/setup.php';
        if ((string)config('app_env', 'local') === 'local') {
            $msg .= ' (' . $ex->getMessage() . ')';
        }
        echo '<!doctype html><html><body style="font-family:Arial,sans-serif;padding:40px;color:#0f172a">'
            . '<h1>BirrTrack setup needed</h1><p>' . e($msg) . '</p></body></html>';
        exit;
    }
    return $pdo;
}

function csrf_token(): string
{
    if (empty($_SESSION['_csrf']) || !is_string($_SESSION['_csrf'])) {
        $_SESSION['_csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['_csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_token" value="' . e(csrf_token()) . '">';
}

function require_csrf(): void
{
    $t = $_POST['_token'] ?? '';
    if (!is_string($t) || $t === '' || !hash_equals(csrf_token(), $t)) {
        http_response_code(400);
        view('error', ['title' => 'Session expired', 'message' => 'Your session expired. Go back and try again.']);
        exit;
    }
}

function flash(string $type, string $message): void
{
    $_SESSION['_flash'][] = ['type' => $type, 'message' => $message];
}

function take_flashes(): array
{
    $items = $_SESSION['_flash'] ?? [];
    unset($_SESSION['_flash']);
    return is_array($items) ? $items : [];
}

function view(string $template, array $data = []): void
{
    $file = BT_ROOT . '/templates/' . $template . '.php';
    if (!is_file($file)) {
        http_response_code(500);
        exit('Template not found.');
    }
    extract($data, EXTR_SKIP);
    ob_start();
    require $file;
    $content = (string)ob_get_clean();
    require BT_ROOT . '/templates/layout.php';
}

function money($amount): string
{
    return 'ETB ' . number_format((float)$amount, 2);
}

function fmt_date(?string $dt): string
{
    if (!$dt) {
        return '—';
    }
    $ts = strtotime($dt);
    return $ts === false ? '—' : date('M j, Y', $ts);
}

function fmt_datetime(?string $dt): string
{
    if (!$dt) {
        return '—';
    }
    $ts = strtotime($dt);
    return $ts === false ? '—' : date('M j, Y · g:i A', $ts);
}

function holding_types(): array
{
    return [
        'bank' => 'Bank',
        'mobile_money' => 'Mobile money',
        'cash' => 'Cash',
        'other' => 'Other',
    ];
}

function holding_type_label(string $type): string
{
    $types = holding_types();
    return $types[$type] ?? 'Other';
}

function current_user(): ?array
{
    if (empty($_SESSION['user_id'])) {
        return null;
    }
    $stmt = db()->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
    $stmt->execute([(int)$_SESSION['user_id']]);
    $u = $stmt->fetch();
    if ($u) {
        return $u;
    }
    unset($_SESSION['user_id']);
    return null;
}

function require_auth(): array
{
    $u = current_user();
    if (!$u) {
        redirect('/login');
    }
    return $u;
}

function holdings_with_balances(int $userId): array
{
    $sql = "SELECT h.*, h.opening_balance + COALESCE(SUM(CASE
                WHEN t.type = 'income' AND t.holding_id = h.id THEN t.amount
                WHEN t.type = 'expense' AND t.holding_id = h.id THEN -t.amount
                WHEN t.type = 'transfer' AND t.holding_id = h.id THEN -t.amount
                WHEN t.type = 'transfer' AND t.to_holding_id = h.id THEN t.amount
                ELSE 0 END), 0) AS balance
            FROM holdings h
            LEFT JOIN transactions t ON (t.holding_id = h.id OR t.to_holding_id = h.id)
            WHERE h.user_id = ?
            GROUP BY h.id
            ORDER BY h.id ASC";
    $stmt = db()->prepare($sql);
    $stmt->execute([$userId]);
    return $stmt->fetchAll();
}

function user_holdings(int $userId): array
{
    $stmt = db()->prepare('SELECT * FROM holdings WHERE user_id = ? ORDER BY id ASC');
    $stmt->execute([$userId]);
    return $stmt->fetchAll();
}

function user_categories(int $userId): array
{
    $stmt = db()->prepare('SELECT * FROM categories WHERE user_id = ? ORDER BY kind ASC, name ASC');
    $stmt->execute([$userId]);
    return $stmt->fetchAll();
}

function seed_user_defaults(int $userId): void
{
    $pdo = db();
    $stmt = $pdo->prepare('INSERT INTO holdings (user_id, name, type, opening_balance, created_at) VALUES (?, ?, ?, 0.00, NOW())');
    $stmt->execute([$userId, 'Cash', 'cash']);
    $cats = [
        ['Salary', 'income'],
        ['Other income', 'income'],
        ['Food & Drinks', 'expense'],
        ['Transport', 'expense'],
        ['Rent', 'expense'],
        ['Bills', 'expense'],
        ['Shopping', 'expense'],
        ['Health', 'expense'],
        ['Other', 'expense'],
    ];
    $stmt = $pdo->prepare('INSERT INTO categories (user_id, name, kind, created_at) VALUES (?, ?, ?, NOW())');
    foreach ($cats as $c) {
        $stmt->execute([$userId, $c[0], $c[1]]);
    }
}

function create_and_send_otp(array $user): void
{
    $pdo = db();
    $pdo->prepare('UPDATE otp_codes SET used = 1 WHERE user_id = ? AND used = 0')->execute([(int)$user['id']]);
    $code = (string)random_int(100000, 999999);
    $now = date('Y-m-d H:i:s');
    $stmt = $pdo->prepare('INSERT INTO otp_codes (user_id, code_hash, expires_at, attempts, used, created_at) VALUES (?, ?, ?, 0, 0, ?)');
    $stmt->execute([(int)$user['id'], password_hash($code, PASSWORD_DEFAULT), date('Y-m-d H:i:s', time() + OTP_TTL), $now]);
    $sent = Mailer::sendOtp((string)$user['email'], (string)($user['name'] ?? ''), $code);
    $_SESSION['otp_user_id'] = (int)$user['id'];
    $_SESSION['otp_email'] = (string)$user['email'];
    if ($sent) {
        unset($_SESSION['otp_dev_code']);
    } else {
        $_SESSION['otp_dev_code'] = $code;
    }
}
