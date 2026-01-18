<?php
require_once 'config/database.php';

echo "Adding more products to the database...\n\n";

// Check current product count
$stmt = $pdo->query("SELECT COUNT(*) FROM products");
$currentCount = $stmt->fetchColumn();
echo "Current products: $currentCount\n";

// Add more products across all categories and brands
$newProducts = [
    // Laptops (Category 1)
    ['MacBook Air M2', 'Lightweight laptop with M2 chip, 13.6" display', 1299.99, 20, 'https://images.unsplash.com/photo-1517336714731-489689fd1ca8?w=400', 1, 1],
    ['MacBook Pro 14', 'Professional laptop with M2 Pro chip', 1999.99, 15, 'https://images.unsplash.com/photo-1611186871348-b1ce696e52c9?w=400', 1, 1],
    ['Dell XPS 13', 'Compact powerful laptop with Intel i7', 1299.99, 18, 'https://images.unsplash.com/photo-1593642632823-8f785ba67e45?w=400', 2, 1],
    ['Dell Inspiron 15', 'Budget-friendly laptop for everyday use', 699.99, 25, 'https://images.unsplash.com/photo-1588872657578-7efd1f1555ed?w=400', 2, 1],
    ['HP Pavilion 15', 'Versatile laptop for work and entertainment', 849.99, 20, 'https://images.unsplash.com/photo-1496181133206-80ce9b88a853?w=400', 3, 1],
    ['HP Envy x360', 'Convertible laptop with touchscreen', 1099.99, 12, 'https://images.unsplash.com/photo-1603302576837-37561b2e2302?w=400', 3, 1],
    ['Lenovo ThinkPad X1', 'Business-class laptop with durability', 1599.99, 10, 'https://images.unsplash.com/photo-1588872657578-7efd1f1555ed?w=400', 4, 1],
    ['Lenovo IdeaPad 5', 'Mid-range laptop with great performance', 799.99, 22, 'https://images.unsplash.com/photo-1603302576837-37561b2e2302?w=400', 4, 1],
    
    // Smartphones (Category 2)
    ['iPhone 14 Pro Max', 'Large display iPhone with advanced camera', 1399.99, 30, 'https://images.unsplash.com/photo-1592286927505-38dc1eb1a5ff?w=400', 1, 2],
    ['iPhone 13', 'Previous generation iPhone, still powerful', 799.99, 35, 'https://images.unsplash.com/photo-1592286927505-38dc1eb1a5ff?w=400', 1, 2],
    ['iPhone SE', 'Affordable iPhone with classic design', 429.99, 40, 'https://images.unsplash.com/photo-1592286927505-38dc1eb1a5ff?w=400', 1, 2],
    ['Samsung Galaxy S23 Ultra', 'Premium Android with S Pen', 1199.99, 25, 'https://images.unsplash.com/photo-1610945415295-d9bbf067e59c?w=400', 5, 2],
    ['Samsung Galaxy A54', 'Mid-range Samsung with great camera', 449.99, 35, 'https://images.unsplash.com/photo-1610945415295-d9bbf067e59c?w=400', 5, 2],
    ['Samsung Galaxy Z Flip 5', 'Foldable smartphone with compact design', 999.99, 15, 'https://images.unsplash.com/photo-1610945415295-d9bbf067e59c?w=400', 5, 2],
    ['Samsung Galaxy Z Fold 5', 'Large foldable tablet-phone hybrid', 1799.99, 10, 'https://images.unsplash.com/photo-1610945415295-d9bbf067e59c?w=400', 5, 2],
    
    // Tablets (Category 3)
    ['iPad Pro 12.9"', 'Professional tablet with M2 chip', 1099.99, 15, 'https://images.unsplash.com/photo-1544244015-0df4b3ffc6b0?w=400', 1, 3],
    ['iPad Air', 'Lightweight tablet with great performance', 599.99, 25, 'https://images.unsplash.com/photo-1544244015-0df4b3ffc6b0?w=400', 1, 3],
    ['iPad Mini', 'Compact tablet perfect for reading', 499.99, 20, 'https://images.unsplash.com/photo-1544244015-0df4b3ffc6b0?w=400', 1, 3],
    ['Samsung Galaxy Tab S9', 'Premium Android tablet with S Pen', 799.99, 18, 'https://images.unsplash.com/photo-1561154464-82e9adf32764?w=400', 5, 3],
    ['Samsung Galaxy Tab A8', 'Budget-friendly tablet for entertainment', 229.99, 30, 'https://images.unsplash.com/photo-1561154464-82e9adf32764?w=400', 5, 3],
    ['Lenovo Tab P11 Pro', 'Android tablet with OLED display', 499.99, 15, 'https://images.unsplash.com/photo-1561154464-82e9adf32764?w=400', 4, 3],
    
    // Accessories (Category 4)
    ['Apple AirPods Pro', 'Wireless earbuds with noise cancellation', 249.99, 50, 'https://images.unsplash.com/photo-1606841837239-c5a1a4a07af7?w=400', 1, 4],
    ['Apple Magic Keyboard', 'Wireless keyboard for Mac', 99.99, 40, 'https://images.unsplash.com/photo-1587829741301-dc798b83add3?w=400', 1, 4],
    ['Apple Magic Mouse', 'Wireless mouse with touch surface', 79.99, 45, 'https://images.unsplash.com/photo-1527864550417-7fd91fc51a46?w=400', 1, 4],
    ['Dell USB-C Hub', 'Multi-port adapter for laptops', 89.99, 35, 'https://images.unsplash.com/photo-1625948515291-69613efd103f?w=400', 2, 4],
    ['Dell Wireless Mouse', 'Ergonomic wireless mouse', 29.99, 60, 'https://images.unsplash.com/photo-1527864550417-7fd91fc51a46?w=400', 2, 4],
    ['HP Laptop Backpack', 'Durable backpack for 15.6" laptops', 49.99, 40, 'https://images.unsplash.com/photo-1553062407-98eeb64c6a62?w=400', 3, 4],
    ['HP Wireless Keyboard & Mouse Combo', 'Complete wireless setup', 59.99, 35, 'https://images.unsplash.com/photo-1587829741301-dc798b83add3?w=400', 3, 4],
    ['Lenovo USB-C Dock', 'Professional docking station', 149.99, 20, 'https://images.unsplash.com/photo-1625948515291-69613efd103f?w=400', 4, 4],
    ['Samsung Galaxy Buds Pro', 'Premium wireless earbuds', 199.99, 45, 'https://images.unsplash.com/photo-1606841837239-c5a1a4a07af7?w=400', 5, 4],
    ['Samsung Wireless Charger', 'Fast wireless charging pad', 39.99, 55, 'https://images.unsplash.com/photo-1591290619762-c588e05ce474?w=400', 5, 4],
    ['Samsung Smart Monitor', '27" 4K monitor with smart features', 399.99, 15, 'https://images.unsplash.com/photo-1527443224154-c4a3942d3acf?w=400', 5, 4],
];

$inserted = 0;
foreach ($newProducts as $product) {
    try {
        $stmt = $pdo->prepare("INSERT INTO products (name, description, price, stock, image, brand_id, category_id) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute($product);
        $inserted++;
        echo "✓ Added: {$product[0]}\n";
    } catch (PDOException $e) {
        echo "✗ Error adding {$product[0]}: " . $e->getMessage() . "\n";
    }
}

// Check final count
$stmt = $pdo->query("SELECT COUNT(*) FROM products");
$finalCount = $stmt->fetchColumn();

echo "\n=== Summary ===\n";
echo "Products before: $currentCount\n";
echo "Products added: $inserted\n";
echo "Total products: $finalCount\n";

// Show breakdown by category
echo "\n=== Products by Category ===\n";
$stmt = $pdo->query("
    SELECT c.name, COUNT(p.id) as count 
    FROM categories c 
    LEFT JOIN products p ON c.id = p.category_id 
    GROUP BY c.id, c.name
");
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    echo "{$row['name']}: {$row['count']} products\n";
}

// Show breakdown by brand
echo "\n=== Products by Brand ===\n";
$stmt = $pdo->query("
    SELECT b.name, COUNT(p.id) as count 
    FROM brands b 
    LEFT JOIN products p ON b.id = p.brand_id 
    GROUP BY b.id, b.name
");
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    echo "{$row['name']}: {$row['count']} products\n";
}

echo "\n✓ Database updated successfully!\n";
?>
