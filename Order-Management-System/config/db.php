<?php
// ---------------------------------------------------------
// Database connection settings
//
// Defaults are below. Your real password goes in config/db.local.php,
// which is NOT uploaded to GitHub (see .gitignore).
// Copy config/db.local.example.php to config/db.local.php and edit it.
// ---------------------------------------------------------
$dbConfig = [
    'host' => 'localhost',        // IP of the MySQL computer if it is another machine
    'name' => 'web_engineering',  // database name
    'user' => 'root',             // MySQL user
    'pass' => '',                 // set in config/db.local.php
];

if (is_file(__DIR__ . '/db.local.php')) {
    $dbConfig = array_merge($dbConfig, require __DIR__ . '/db.local.php');
}

// Commission paid to employees on approved orders (5%)
const COMMISSION_RATE = 0.05;

try {
    $pdo = new PDO(
        'mysql:host=' . $dbConfig['host'] . ';dbname=' . $dbConfig['name'] . ';charset=utf8mb4',
        $dbConfig['user'],
        $dbConfig['pass'],
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $e) {
    http_response_code(500);
    exit('Database connection failed. Check config/db.local.php (user, password, database name), '
       . 'make sure MySQL is running and database.sql has been imported.');
}
unset($dbConfig);
