<?php
session_start();
require_once 'config/database.php';

header('Content-Type: application/json');

// Get search query and brand ID
$query = isset($_GET['q']) ? trim($_GET['q']) : '';
$brand_id = isset($_GET['brand_id']) ? (int)$_GET['brand_id'] : null;

if (strlen($query) < 2) {
    echo json_encode([]);
    exit();
}

try {
    $sql = "SELECT p.id, p.name, p.price, p.image, b.name as brand_name 
            FROM products p 
            LEFT JOIN brands b ON p.brand_id = b.id 
            WHERE (p.name LIKE ? OR p.description LIKE ?)";
    
    $params = ["%$query%", "%$query%"];
    
    // Add brand filter if specified
    if ($brand_id) {
        $sql .= " AND p.brand_id = ?";
        $params[] = $brand_id;
    }
    
    $sql .= " ORDER BY p.name LIMIT 5";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Format results for dropdown
    $results = [];
    foreach ($products as $product) {
        $results[] = [
            'id' => $product['id'],
            'name' => $product['name'],
            'price' => number_format($product['price'], 2),
            'image' => $product['image'],
            'brand' => $product['brand_name']
        ];
    }
    
    echo json_encode($results);
} catch (PDOException $e) {
    echo json_encode([]);
}