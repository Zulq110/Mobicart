<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Include DB connection
require_once __DIR__ . '/db.php';  //  absolute path to avoid issues

header('Content-Type: application/json');

$code = strtoupper(trim($_GET['code'] ?? ''));
$today = date('Y-m-d');

try {
    //  Now $pdo is already defined from db.php
    $stmt = $pdo->prepare("SELECT discount, expires_at FROM vouchers WHERE code = :code LIMIT 1");
    $stmt->execute(['code' => $code]);
    $voucher = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($voucher) {
        if ($voucher['expires_at'] >= $today) {
            echo json_encode([
                'valid' => true,
                'discount' => (int)$voucher['discount'],
                'message' => "{$voucher['discount']}% discount applied"
            ]);
        } else {
            echo json_encode([
                'valid' => false,
                'message' => 'Voucher is expired'
            ]);
        }
    } else {
        echo json_encode([
            'valid' => false,
            'message' => 'Invalid voucher code'
        ]);
    }

} catch (PDOException $e) {
    echo json_encode([
        'valid' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
