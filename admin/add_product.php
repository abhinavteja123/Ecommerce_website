<?php
session_start();
require_once '../config/database.php';

// Check if user is logged in and is an admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit();
}

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate input
    $name = trim($_POST['name']);
    $description = trim($_POST['description']);
    $brand_id = (int)$_POST['brand_id'];
    $category_id = (int)$_POST['category_id'];
    $price = (float)$_POST['price'];
    $stock = (int)$_POST['stock'];
    
    // Validate required fields
    if (empty($name) || empty($description) || $brand_id <= 0 || $category_id <= 0 || $price <= 0 || $stock < 0) {
        $error = 'Please fill in all required fields with valid values';
    } else {
        // Handle image upload
        $image = '';
        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
            $max_size = 5 * 1024 * 1024; // 5MB
            
            if (!in_array($_FILES['image']['type'], $allowed_types)) {
                $error = 'Invalid image type. Only JPEG, PNG, and GIF are allowed';
            } elseif ($_FILES['image']['size'] > $max_size) {
                $error = 'Image size exceeds 5MB limit';
            } else {
                $upload_dir = '../uploads/products/';
                if (!file_exists($upload_dir)) {
                    mkdir($upload_dir, 0777, true);
                }
                
                $extension = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
                $filename = uniqid() . '.' . $extension;
                $target_path = $upload_dir . $filename;
                
                if (move_uploaded_file($_FILES['image']['tmp_name'], $target_path)) {
                    $image = 'uploads/products/' . $filename;
                } else {
                    $error = 'Failed to upload image';
                }
            }
        } else {
            $error = 'Please select an image';
        }
        
        if (empty($error)) {
            try {
                // Insert product into database
                $stmt = $pdo->prepare("INSERT INTO products (name, description, brand_id, category_id, price, stock, image) 
                                     VALUES (?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([$name, $description, $brand_id, $category_id, $price, $stock, $image]);
                
                $success = 'Product added successfully';
                header('Location: products.php?success=' . urlencode($success));
                exit();
            } catch (PDOException $e) {
                $error = 'Error adding product: ' . $e->getMessage();
            }
        }
    }
}

// If there's an error, redirect back to products page with error message
if (!empty($error)) {
    header('Location: products.php?error=' . urlencode($error));
    exit();
}