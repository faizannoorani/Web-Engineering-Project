<?php
// ---------------------------------------------------------
// Database connection settings
// If MySQL runs on another computer, put that computer's IP in DB_HOST.
// ---------------------------------------------------------
const DB_HOST = 'localhost';
const DB_NAME = 'oms_db';
const DB_USER = 'oms_user';
const DB_PASS = 'Oms@12345';

// Commission paid to employees on approved orders (5%)
const COMMISSION_RATE = 0.05;

try {
    $pdo = new PDO(
        'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $e) {
    http_response_code(500);
    exit('Database connection failed. Check config/db.php and make sure MySQL is running and database.sql has been imported.');
}
