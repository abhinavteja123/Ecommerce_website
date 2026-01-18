<?php
// Database configuration using SQLite (no server needed!)
try {
    // Use SQLite database file in the same directory
    $db_file = __DIR__ . '/../techstore.db';
    $pdo = new PDO("sqlite:$db_file");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    
    // Create tables if they don't exist (SQLite compatible)
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS users (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            username TEXT NOT NULL UNIQUE,
            email TEXT NOT NULL UNIQUE,
            password TEXT NOT NULL,
            role TEXT DEFAULT 'user',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )
    ");
    
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS brands (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )
    ");
    
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS categories (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )
    ");
    
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS products (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL,
            description TEXT,
            price REAL NOT NULL,
            stock INTEGER NOT NULL DEFAULT 0,
            image TEXT,
            brand_id INTEGER,
            category_id INTEGER,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (brand_id) REFERENCES brands(id) ON DELETE SET NULL,
            FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
        )
    ");
    
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS cart (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id INTEGER NOT NULL,
            product_id INTEGER NOT NULL,
            quantity INTEGER NOT NULL DEFAULT 1,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
        )
    ");
    
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS orders (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id INTEGER NOT NULL,
            total_amount REAL NOT NULL,
            status TEXT DEFAULT 'pending',
            payment_status TEXT DEFAULT 'pending',
            invoice_date DATETIME DEFAULT CURRENT_TIMESTAMP,
            pdf_path TEXT,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        )
    ");
    
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS order_items (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            order_id INTEGER NOT NULL,
            product_id INTEGER NOT NULL,
            quantity INTEGER NOT NULL,
            price REAL NOT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
            FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
        )
    ");
    
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS contact_messages (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL,
            email TEXT NOT NULL,
            subject TEXT NOT NULL,
            message TEXT NOT NULL,
            is_read INTEGER DEFAULT 0,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )
    ");
    
    // Insert sample data if tables are empty
    $count = $pdo->query("SELECT COUNT(*) FROM brands")->fetchColumn();
    if ($count == 0) {
        // Insert brands
        $pdo->exec("INSERT INTO brands (name) VALUES ('Apple'), ('Dell'), ('HP'), ('Lenovo'), ('Samsung')");
        
        // Insert categories
        $pdo->exec("INSERT INTO categories (name) VALUES ('Laptops'), ('Smartphones'), ('Tablets'), ('Accessories')");
        
        // Insert sample products
        $pdo->exec("
            INSERT INTO products (name, description, price, stock, image, brand_id, category_id) VALUES
            ('MacBook Pro 16', 'Powerful laptop with M2 Pro chip', 2499.99, 10, 'uploads/products/macbook.jpg', 1, 1),
            ('Dell XPS 15', 'Premium Windows laptop', 1899.99, 15, 'uploads/products/dell-xps.jpg', 2, 1),
            ('HP Spectre x360', '2-in-1 convertible laptop', 1599.99, 8, 'uploads/products/hp-spectre.jpg', 3, 1),
            ('iPhone 15 Pro', 'Latest iPhone with A17 Pro chip', 1199.99, 25, 'uploads/products/iphone15.jpg', 1, 2),
            ('Samsung Galaxy S24', 'Flagship Android phone', 999.99, 20, 'uploads/products/galaxy-s24.jpg', 5, 2)
        ");
        
        // Insert admin user (password: admin123)
        $adminPassword = password_hash('admin123', PASSWORD_DEFAULT);
        $pdo->exec("INSERT INTO users (username, email, password, role) VALUES ('admin', 'admin@techstore.com', '$adminPassword', 'admin')");
    }
    
} catch(PDOException $e) {
    die("DATABASE ERROR: " . $e->getMessage());
}
?>
