<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Run this script from the command line:\n  php scripts/setup.php\n");
}

$root = dirname(__DIR__);
define('APP_BOOTSTRAPPED', true);
$config = require $root . '/src/config.php';
if (is_file($root . '/src/config.local.php')) {
    $local = require $root . '/src/config.local.php';
    if (is_array($local)) {
        $config = array_replace_recursive($config, $local);
    }
}

$db = $config['db'];
$host = (string)$db['host'];
$port = (int)($db['port'] ?? 3306);
$name = (string)$db['name'];
$user = (string)$db['user'];
$pass = (string)$db['pass'];

if (!preg_match('/^[A-Za-z0-9_]+$/', $name)) {
    fwrite(STDERR, "Invalid database name in src/config.php.\n");
    exit(1);
}

try {
    $pdo = new PDO('mysql:host=' . $host . ';port=' . $port . ';charset=utf8mb4', $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch (Throwable $ex) {
    fwrite(STDERR, "Cannot connect to MySQL at $host:$port as '$user'.\n" . $ex->getMessage() . "\n");
    fwrite(STDERR, "Check that MySQL is running. If your MySQL user or password is not root / empty, edit DB_USER and DB_PASS in the .env file.\n");
    exit(1);
}

$pdo->exec("CREATE DATABASE IF NOT EXISTS `$name` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
$pdo->exec("USE `$name`");

$schemaFile = $root . '/database/schema.sql';
$sql = file_get_contents($schemaFile);
if ($sql === false) {
    fwrite(STDERR, "Missing database/schema.sql.\n");
    exit(1);
}
$lines = preg_split('/\r?\n/', $sql) ?: [];
$kept = [];
foreach ($lines as $line) {
    if (preg_match('/^\s*--/', $line)) {
        continue;
    }
    $kept[] = $line;
}
$statements = preg_split('/;\s*(?:\r?\n|$)/', implode("\n", $kept)) ?: [];
foreach ($statements as $statement) {
    $statement = trim($statement);
    if ($statement === '') {
        continue;
    }
    $pdo->exec($statement);
}

echo "Database '$name' is ready.\n";

$demoEmail = 'demo@example.com';
$stmt = $pdo->prepare('SELECT id FROM users WHERE email = ?');
$stmt->execute([$demoEmail]);
if ($stmt->fetchColumn()) {
    echo "Demo user already exists. Setup already done.\n";
    echo "Open: http://localhost/expense-tracker-php-project/\n";
    exit(0);
}

$pdo->beginTransaction();
try {
    $stmt = $pdo->prepare('INSERT INTO users (name, email, password_hash, failed_attempts, created_at) VALUES (?, ?, ?, 0, NOW())');
    $stmt->execute(['Demo User', $demoEmail, password_hash('demo1234', PASSWORD_DEFAULT)]);
    $userId = (int)$pdo->lastInsertId();

    $holdings = [];
    $stmt = $pdo->prepare('INSERT INTO holdings (user_id, name, type, opening_balance, created_at) VALUES (?, ?, ?, ?, NOW())');
    foreach ([['CBE', 'bank', 5000.00], ['Telebirr', 'mobile_money', 15000.00], ['Cash', 'cash', 800.00]] as $h) {
        $stmt->execute([$userId, $h[0], $h[1], $h[2]]);
        $holdings[$h[0]] = (int)$pdo->lastInsertId();
    }

    $categories = [];
    $stmt = $pdo->prepare('INSERT INTO categories (user_id, name, kind, created_at) VALUES (?, ?, ?, NOW())');
    $cats = [
        ['Salary', 'income'],
        ['Freelance', 'income'],
        ['Other income', 'income'],
        ['Food & Drinks', 'expense'],
        ['Transport', 'expense'],
        ['Rent', 'expense'],
        ['Bills', 'expense'],
        ['Shopping', 'expense'],
        ['Health', 'expense'],
        ['Entertainment', 'expense'],
        ['Other', 'expense'],
    ];
    foreach ($cats as $cat) {
        $stmt->execute([$userId, $cat[0], $cat[1]]);
        $categories[$cat[0]] = (int)$pdo->lastInsertId();
    }

    // [days ago, time, type, amount, holding, to holding, category, note]
    $txs = [
        [40, '09:00', 'income', 25000.00, 'CBE', null, 'Salary', 'Monthly salary'],
        [39, '12:30', 'expense', 380.00, 'CBE', null, 'Food & Drinks', 'Lunch at Habesha'],
        [38, '08:15', 'expense', 60.00, 'Cash', null, 'Transport', 'Minibus ride'],
        [37, '19:40', 'expense', 950.00, 'Telebirr', null, 'Shopping', 'New shoes'],
        [36, '10:00', 'expense', 4500.00, 'CBE', null, 'Rent', 'House rent'],
        [35, '17:25', 'transfer', 3000.00, 'CBE', 'Telebirr', null, 'Top up Telebirr'],
        [34, '13:10', 'expense', 420.00, 'Telebirr', null, 'Food & Drinks', 'Coffee with friends'],
        [33, '21:00', 'expense', 600.00, 'CBE', null, 'Entertainment', 'Cinema night'],
        [32, '09:30', 'expense', 250.00, 'CBE', null, 'Health', 'Pharmacy'],
        [31, '11:45', 'income', 3500.00, 'CBE', null, 'Freelance', 'Logo design job'],
        [30, '18:20', 'transfer', 1000.00, 'Telebirr', 'Cash', null, 'Cash withdrawal'],
        [29, '08:05', 'expense', 80.00, 'Cash', null, 'Food & Drinks', 'Breakfast'],
        [28, '14:40', 'expense', 1800.00, 'Telebirr', null, 'Bills', 'Internet bill'],
        [27, '16:15', 'expense', 300.00, 'Telebirr', null, 'Transport', 'Ride to Bole'],
        [26, '12:00', 'expense', 540.00, 'CBE', null, 'Food & Drinks', 'Team lunch'],
        [25, '20:30', 'expense', 1250.00, 'Telebirr', null, 'Shopping', 'Groceries'],
        [24, '09:10', 'income', 25000.00, 'CBE', null, 'Salary', 'Monthly salary'],
        [23, '10:25', 'expense', 4500.00, 'CBE', null, 'Rent', 'House rent'],
        [22, '13:50', 'expense', 260.00, 'Cash', null, 'Food & Drinks', 'Injera and wat'],
        [21, '19:15', 'expense', 700.00, 'Telebirr', null, 'Entertainment', 'Music streaming'],
        [20, '08:40', 'expense', 45.00, 'Cash', null, 'Transport', 'Taxi fare'],
        [19, '15:30', 'transfer', 2500.00, 'CBE', 'Telebirr', null, 'Top up Telebirr'],
        [18, '12:20', 'expense', 620.00, 'Telebirr', null, 'Food & Drinks', 'Lunch at Kaldis'],
        [17, '18:45', 'expense', 900.00, 'CBE', null, 'Shopping', 'Household items'],
        [16, '11:00', 'expense', 1450.00, 'Telebirr', null, 'Bills', 'Electricity bill'],
        [15, '09:30', 'income', 5200.00, 'CBE', null, 'Freelance', 'Website fix'],
        [14, '14:00', 'transfer', 800.00, 'Telebirr', 'Cash', null, 'ATM withdrawal'],
        [13, '12:15', 'expense', 350.00, 'CBE', null, 'Food & Drinks', 'Lunch'],
        [12, '07:50', 'expense', 80.00, 'Cash', null, 'Food & Drinks', 'Breakfast'],
        [11, '19:30', 'expense', 1100.00, 'CBE', null, 'Shopping', 'Jacket'],
        [10, '10:10', 'expense', 400.00, 'Telebirr', null, 'Health', 'Lab test'],
        [9, '20:00', 'expense', 450.00, 'Telebirr', null, 'Entertainment', 'Bowling'],
        [8, '13:25', 'expense', 520.00, 'CBE', null, 'Food & Drinks', 'Lunch with family'],
        [7, '16:40', 'transfer', 1500.00, 'CBE', 'Telebirr', null, 'Top up Telebirr'],
        [6, '12:00', 'expense', 700.00, 'Telebirr', null, 'Food & Drinks', 'Pizza'],
        [5, '08:30', 'expense', 60.00, 'Cash', null, 'Transport', 'Bus fare'],
        [4, '15:20', 'expense', 950.00, 'Telebirr', null, 'Shopping', 'Home supplies'],
        [3, '09:00', 'income', 25000.00, 'CBE', null, 'Salary', 'Monthly salary'],
        [2, '10:30', 'expense', 4500.00, 'CBE', null, 'Rent', 'House rent'],
        [2, '13:15', 'expense', 240.00, 'Cash', null, 'Food & Drinks', 'Lunch'],
        [1, '18:50', 'expense', 1600.00, 'Telebirr', null, 'Bills', 'Phone and internet'],
        [0, '09:20', 'expense', 180.00, 'Telebirr', null, 'Food & Drinks', 'Breakfast'],
        [0, '12:40', 'income', 1500.00, 'CBE', null, 'Other income', 'Gift from friend'],
    ];

    $stmt = $pdo->prepare('INSERT INTO transactions (user_id, holding_id, to_holding_id, category_id, type, amount, note, occurred_at, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())');
    foreach ($txs as $t) {
        $date = date('Y-m-d', strtotime('-' . $t[0] . ' days')) . ' ' . $t[1] . ':00';
        $stmt->execute([
            $userId,
            $holdings[$t[4]],
            $t[5] !== null ? $holdings[$t[5]] : null,
            $t[6] !== null ? $categories[$t[6]] : null,
            $t[2],
            $t[3],
            $t[7],
            $date,
        ]);
    }
    $pdo->commit();
} catch (Throwable $ex) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    fwrite(STDERR, "Seeding failed: " . $ex->getMessage() . "\n");
    exit(1);
}

echo "Demo data created.\n";
echo "Demo login: demo@example.com / demo1234\n";
echo "Open: http://localhost/expense-tracker-php-project/\n";
