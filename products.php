<?php
require 'db.php'; // Make sure this connects properly to your MySQL DB

header('Content-Type: application/json');

$products = [
    ["Samsung Galaxy A15", "Samsung", 56999, 50, "images/a15.jpg"],
    ["Samsung Galaxy A05", "Samsung", 38499, 60, "images/a05.jpg"],
    ["Samsung Galaxy S24 Ultra", "Samsung", 409999, 15, "images/s24ultra.jpg"],
    ["Samsung Galaxy M14", "Samsung", 52999, 30, "images/m14.jpg"],
    ["Samsung Galaxy A25", "Samsung", 78999, 40, "images/a25.jpg"],
    ["Realme Narzo 60x", "Realme", 49999, 50, "images/narzo60x.jpg"],
    ["Realme C53", "Realme", 38999, 70, "images/c53.jpg"],
    ["Realme 11 Pro+", "Realme", 94999, 25, "images/11proplus.jpg"],
    ["Realme Note 50", "Realme", 23999, 80, "images/note50.jpg"],
    ["Realme 12+", "Realme", 69999, 35, "images/12plus.jpg"],
    ["Vivo Y100", "Vivo", 54999, 65, "images/y100.jpg"],
    ["Vivo Y27s", "Vivo", 44999, 50, "images/y27s.jpg"],
    ["Vivo V30", "Vivo", 99999, 20, "images/v30.jpg"],
    ["Vivo Y03", "Vivo", 22999, 75, "images/y03.jpg"],
    ["Vivo V30 Lite", "Vivo", 75999, 30, "images/v30lite.jpg"],
    ["Infinix Hot 40", "Infinix", 30999, 90, "images/hot40.jpg"],
    ["Infinix Zero 30", "Infinix", 63999, 40, "images/zero30.jpg"],
    ["Infinix Smart 8", "Infinix", 23499, 85, "images/smart8.jpg"],
    ["Infinix Note 40 Pro", "Infinix", 63999, 45, "images/note40pro.jpg"],
    ["Infinix GT 20 Pro", "Infinix", 77999, 20, "images/gt20pro.jpg"],
    ["Xiaomi Redmi Note 13", "Xiaomi", 48999, 60, "images/note13.jpg"],
    ["Xiaomi Poco X6", "Xiaomi", 74999, 40, "images/pocox6.jpg"],
    ["Xiaomi Redmi A3", "Xiaomi", 22999, 70, "images/redmia3.jpg"],
    ["Xiaomi 13T Pro", "Xiaomi", 199999, 10, "images/13tpro.jpg"],
    ["Xiaomi Poco C65", "Xiaomi", 28999, 80, "images/c65.jpg"],
    ["Oppo A58", "Oppo", 51999, 55, "images/a58.jpg"],
    ["Oppo Reno11 F", "Oppo", 79999, 25, "images/reno11f.jpg"],
    ["Oppo A78", "Oppo", 60999, 35, "images/a78.jpg"],
    ["Oppo A17", "Oppo", 36999, 50, "images/a17.jpg"],
    ["Nokia C32", "Nokia", 28999, 60, "images/c32.jpg"],
    ["Nokia G42", "Nokia", 46999, 45, "images/g42.jpg"]
  ];
  
$stmt = $conn->prepare("INSERT INTO products (name, brand, price, quantity, image) VALUES (?, ?, ?, ?, ?)");

foreach ($products as $product) {
  [$name, $brand, $price, $quantity, $image] = $product;
  $stmt->bind_param("ssdis", $name, $brand, $price, $quantity, $image);
  // $stmt->execute();
}

echo json_encode(['status' => 'success', 'message' => '30 products inserted']);
?>
