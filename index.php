<?php
declare(strict_types=1);

define('APP_BOOTSTRAPPED', true);
require __DIR__ . '/src/bootstrap.php';
require_once BT_SRC . '/Mailer.php';

$method = strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET'));

$rawUri = (string)($_SERVER['REQUEST_URI'] ?? '/');
$qpos = strpos($rawUri, '?');
if ($qpos !== false) {
    $rawUri = substr($rawUri, 0, $qpos);
}
$uriPath = rawurldecode($rawUri);
if ($uriPath === '') {
    $uriPath = '/';
}
$base = (string)($GLOBALS['bt_base'] ?? '');
if ($base !== '' && strpos($uriPath, $base) === 0) {
    $uriPath = substr($uriPath, strlen($base));
}
if (strpos($uriPath, '/index.php') === 0) {
    $uriPath = substr($uriPath, strlen('/index.php'));
}
if ($uriPath === '') {
    $uriPath = '/';
}
if ($uriPath !== '/' && substr($uriPath, -1) === '/') {
    $uriPath = rtrim($uriPath, '/');
    if ($uriPath === '') {
        $uriPath = '/';
    }
}
$path = $uriPath;
$GLOBALS['bt_path'] = $path;

$c = BT_SRC . '/controllers/';

switch (true) {
    case $path === '/' && $method === 'GET':
        redirect(current_user() ? '/dashboard' : '/login');
        break;

    case $path === '/login':
        require_once $c . 'auth.php';
        auth_login($method);
        break;

    case $path === '/register':
        require_once $c . 'auth.php';
        auth_register($method);
        break;

    case $path === '/forgot':
        require_once $c . 'auth.php';
        auth_forgot($method);
        break;

    case $path === '/verify':
        require_once $c . 'auth.php';
        auth_verify($method);
        break;

    case $path === '/verify/resend' && $method === 'POST':
        require_once $c . 'auth.php';
        auth_resend();
        break;

    case $path === '/logout' && $method === 'POST':
        require_once $c . 'auth.php';
        auth_logout();
        break;

    case $path === '/dashboard' && $method === 'GET':
        require_once $c . 'dashboard.php';
        dashboard_index();
        break;

    case $path === '/holdings' && $method === 'GET':
        require_once $c . 'holdings.php';
        holdings_index();
        break;

    case $path === '/holdings' && $method === 'POST':
        require_once $c . 'holdings.php';
        holdings_store();
        break;

    case preg_match('#^/holdings/(\d+)/update$#', $path, $m) === 1 && $method === 'POST':
        require_once $c . 'holdings.php';
        holdings_update((int)$m[1]);
        break;

    case preg_match('#^/holdings/(\d+)/delete$#', $path, $m) === 1 && $method === 'POST':
        require_once $c . 'holdings.php';
        holdings_delete((int)$m[1]);
        break;

    case $path === '/categories' && $method === 'GET':
        require_once $c . 'categories.php';
        categories_index();
        break;

    case $path === '/categories' && $method === 'POST':
        require_once $c . 'categories.php';
        categories_store();
        break;

    case preg_match('#^/categories/(\d+)/delete$#', $path, $m) === 1 && $method === 'POST':
        require_once $c . 'categories.php';
        categories_delete((int)$m[1]);
        break;

    case $path === '/transactions' && $method === 'GET':
        require_once $c . 'transactions.php';
        transactions_index();
        break;

    case $path === '/transactions/new' && $method === 'GET':
        require_once $c . 'transactions.php';
        transactions_new();
        break;

    case $path === '/transactions' && $method === 'POST':
        require_once $c . 'transactions.php';
        transactions_store();
        break;

    case preg_match('#^/transactions/(\d+)/edit$#', $path, $m) === 1 && $method === 'GET':
        require_once $c . 'transactions.php';
        transactions_edit((int)$m[1]);
        break;

    case preg_match('#^/transactions/(\d+)/update$#', $path, $m) === 1 && $method === 'POST':
        require_once $c . 'transactions.php';
        transactions_update((int)$m[1]);
        break;

    case preg_match('#^/transactions/(\d+)/delete$#', $path, $m) === 1 && $method === 'POST':
        require_once $c . 'transactions.php';
        transactions_delete((int)$m[1]);
        break;

    case $path === '/transfers' && $method === 'GET':
        require_once $c . 'transfers.php';
        transfers_index();
        break;

    case $path === '/transfers' && $method === 'POST':
        require_once $c . 'transfers.php';
        transfers_store();
        break;

    case $path === '/reports' && $method === 'GET':
        require_once $c . 'reports.php';
        reports_index();
        break;

    case $path === '/profile' && $method === 'GET':
        require_once $c . 'profile.php';
        profile_index();
        break;

    case $path === '/profile' && $method === 'POST':
        require_once $c . 'profile.php';
        profile_update();
        break;

    default:
        http_response_code(404);
        view('error', ['title' => 'Page not found', 'message' => 'The page you are looking for does not exist.']);
}
