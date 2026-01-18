<?php
// Comprehensive system check
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "=== E-Commerce Website System Check ===\n\n";

// 1. Database Connection Check
echo "1. Database Connection:\n";
try {
    require_once __DIR__ . '/config/database.php';
    echo "   ✓ Database connected successfully\n";
    
    // Check tables
    $tables = ['users', 'brands', 'categories', 'products', 'cart', 'orders', 'order_items', 'contact_messages'];
    echo "   Tables:\n";
    foreach ($tables as $table) {
        $stmt = $pdo->query("SELECT COUNT(*) FROM $table");
        $count = $stmt->fetchColumn();
        echo "   ✓ $table: $count records\n";
    }
} catch (Exception $e) {
    echo "   ✗ Database Error: " . $e->getMessage() . "\n";
}

// 2. Check key files exist
echo "\n2. Essential Files:\n";
$files = [
    'index.php' => 'Homepage',
    'products.php' => 'Products Page',
    'product.php' => 'Product Details',
    'cart.php' => 'Shopping Cart',
    'login.php' => 'Login Page',
    'register.php' => 'Registration',
    'admin/index.php' => 'Admin Dashboard',
    'includes/navbar.php' => 'Navigation',
    'includes/footer.php' => 'Footer',
    'config/database.php' => 'Database Config'
];

foreach ($files as $file => $name) {
    if (file_exists(__DIR__ . '/' . $file)) {
        echo "   ✓ $name ($file)\n";
    } else {
        echo "   ✗ $name ($file) - MISSING\n";
    }
}

// 3. Check assets
echo "\n3. Assets:\n";
$assetDirs = ['assets/css', 'assets/js', 'assets/images'];
foreach ($assetDirs as $dir) {
    if (is_dir(__DIR__ . '/' . $dir)) {
        echo "   ✓ $dir exists\n";
    } else {
        echo "   ✗ $dir missing\n";
    }
}

// 4. Test database queries
echo "\n4. Sample Data Check:\n";
try {
    $stmt = $pdo->query("SELECT COUNT(*) FROM products");
    $productCount = $stmt->fetchColumn();
    echo "   ✓ Products: $productCount\n";
    
    $stmt = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin'");
    $adminCount = $stmt->fetchColumn();
    echo "   ✓ Admin users: $adminCount\n";
    
    if ($productCount > 0) {
        $stmt = $pdo->query("SELECT name, price FROM products LIMIT 1");
        $product = $stmt->fetch(PDO::FETCH_ASSOC);
        echo "   ✓ Sample product: {$product['name']} - \${$product['price']}\n";
    }
} catch (Exception $e) {
    echo "   ✗ Query Error: " . $e->getMessage() . "\n";
}

// 5. Check writable directories
echo "\n5. Permissions:\n";
$writableDirs = ['uploads', 'invoices'];
foreach ($writableDirs as $dir) {
    if (is_dir(__DIR__ . '/' . $dir)) {
        if (is_writable(__DIR__ . '/' . $dir)) {
            echo "   ✓ $dir is writable\n";
        } else {
            echo "   ⚠ $dir exists but not writable\n";
        }
    } else {
        echo "   ⚠ $dir doesn't exist\n";
    }
}

echo "\n=== System Check Complete ===\n";
echo "Server URL: http://localhost:8000\n";
?>
