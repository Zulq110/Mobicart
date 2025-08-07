<?php
session_start();
header('Content-Type: application/json');

// Read JSON from fetch
$input = json_decode(file_get_contents('php://input'), true);

// Required fields
$required = ['orderNumber', 'orderDate', 'customerName', 'email', 'location', 'cart', 'totalAmount', 'netAmount'];

foreach ($required as $field) {
    if (empty($input[$field])) {
        echo json_encode(['success' => false, 'error' => "Missing field: $field"]);
        exit;
    }
}

// Connect to Redis (via Upstash)
require 'vendor/autoload.php';

use Predis\Client;

$redis = new Client('rediss://default:ASSuAAIjcDFmOWM3OGZkYWEzYTU0ZmY4YjAwYTM4YmQxY2ZkY2JiNHAxMA@relaxed-toad-9390.upstash.io:6379');

// Create order array
$order = [
    'orderNumber' => $input['orderNumber'],
    'orderDate' => $input['orderDate'],
    'customerName' => $input['customerName'],
    'email' => $input['email'],
    'location' => $input['location'],
    'cart' => $input['cart'],
    'totalAmount' => $input['totalAmount'],
    'netAmount' => $input['netAmount'],
    'voucher' => $input['voucher'] ?? '',
    'discount' => $input['discount'] ?? 0,
];

// Store order in Redis list
$userKey = 'orders:' . $_SESSION['user']['email']; // One list per user

try {
    $redis->lpush($userKey, json_encode($order));
    echo json_encode(['success' => true]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
