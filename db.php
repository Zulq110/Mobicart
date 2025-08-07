<?php
$host = 'localhost';
$user = 'root';
$pass = '';
$dbname = 'mobicart';

// MySQLi Connection (keep as-is)
$conn = new mysqli($host, $user, $pass, $dbname);
if ($conn->connect_error) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Database connection failed (MySQLi)']);
    exit;
}

// PDO Connection (for use where needed)
try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Database connection failed (PDO)']);
    exit;
}
?>
