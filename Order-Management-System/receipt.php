<?php
// Shows a payment receipt only to the admin or to the employee who submitted the order.
require_once 'includes/auth.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$stmt = $pdo->prepare('SELECT employee_id, customer_id, receipt_path FROM orders WHERE id = ?');
$stmt->execute([(int) ($_GET['id'] ?? 0)]);
$order = $stmt->fetch();

$allowed = $order && ($_SESSION['role'] === 'admin'
    || (int) $order['employee_id'] === $_SESSION['user_id']
    || (int) $order['customer_id'] === $_SESSION['user_id']);
$file = $order ? __DIR__ . '/' . $order['receipt_path'] : '';

if (!$allowed || !$order['receipt_path'] || !is_file($file)) {
    http_response_code(404);
    exit('Receipt not found.');
}

$types = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'pdf' => 'application/pdf'];
$ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));

header('Content-Type: ' . ($types[$ext] ?? 'application/octet-stream'));
header('Content-Length: ' . filesize($file));
header('X-Content-Type-Options: nosniff');
readfile($file);
