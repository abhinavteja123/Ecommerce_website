<?php
require_once 'config/database.php';

// Update products with placeholder images from a reliable CDN
$pdo->exec("UPDATE products SET image = 'https://images.unsplash.com/photo-1517336714731-489689fd1ca8?w=400&h=300&fit=crop' WHERE id = 1"); // MacBook
$pdo->exec("UPDATE products SET image = 'https://images.unsplash.com/photo-1593642632823-8f785ba67e45?w=400&h=300&fit=crop' WHERE id = 2"); // Dell XPS
$pdo->exec("UPDATE products SET image = 'https://images.unsplash.com/photo-1496181133206-80ce9b88a853?w=400&h=300&fit=crop' WHERE id = 3"); // HP Spectre
$pdo->exec("UPDATE products SET image = 'https://images.unsplash.com/photo-1592286927505-38dc1eb1a5ff?w=400&h=300&fit=crop' WHERE id = 4"); // iPhone
$pdo->exec("UPDATE products SET image = 'https://images.unsplash.com/photo-1610945415295-d9bbf067e59c?w=400&h=300&fit=crop' WHERE id = 5"); // Samsung Galaxy

echo "✓ Product images updated with working placeholder images!\n";
?>
