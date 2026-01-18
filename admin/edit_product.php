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
    // Debug: Log POST and FILES data
    error_log('POST data: ' . print_r($_POST, true));
    error_log('FILES data: ' . print_r($_FILES, true));

    // Validate input
    $product_id = (int)$_POST['product_id'];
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
        try {
            // Get current product image
            $stmt = $pdo->prepare("SELECT image FROM products WHERE id = ?");
            $stmt->execute([$product_id]);
            $current_image = $stmt->fetchColumn();
            
            // Handle image upload
            $image = $current_image;
            if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
                $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
                $max_size = 5 * 1024 * 1024; // 5MB
                
                // Debug: Log file details
                error_log('File type: ' . $_FILES['image']['type']);
                error_log('File size: ' . $_FILES['image']['size']);
                error_log('File error: ' . $_FILES['image']['error']);
                
                if (!in_array($_FILES['image']['type'], $allowed_types)) {
                    $error = 'Invalid image type. Only JPEG, PNG, and GIF are allowed. Received: ' . $_FILES['image']['type'];
                } elseif ($_FILES['image']['size'] > $max_size) {
                    $error = 'Image size exceeds 5MB limit';
                } else {
                    $upload_dir = '../uploads/products/';
                    if (!file_exists($upload_dir)) {
                        if (!mkdir($upload_dir, 0777, true)) {
                            $error = 'Failed to create upload directory';
                            error_log('Failed to create directory: ' . $upload_dir);
                        }
                    }
                    
                    // Check if directory is writable
                    if (!is_writable($upload_dir)) {
                        $error = 'Upload directory is not writable';
                        error_log('Directory not writable: ' . $upload_dir);
                    } else {
                        $extension = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
                        $filename = uniqid() . '.' . $extension;
                        $target_path = $upload_dir . $filename;
                        
                        // Debug: Log upload attempt
                        error_log('Attempting to move file to: ' . $target_path);
                        
                        if (move_uploaded_file($_FILES['image']['tmp_name'], $target_path)) {
                            // Delete old image if exists
                            if ($current_image && file_exists('../' . $current_image)) {
                                unlink('../' . $current_image);
                            }
                            $image = 'uploads/products/' . $filename;
                            error_log('File uploaded successfully: ' . $image);
                        } else {
                            $error = 'Failed to upload image. Error: ' . error_get_last()['message'];
                            error_log('Upload failed: ' . print_r(error_get_last(), true));
                        }
                    }
                }
            }
            
            if (empty($error)) {
                // Update product in database
                $stmt = $pdo->prepare("UPDATE products SET name = ?, description = ?, brand_id = ?, 
                                     category_id = ?, price = ?, stock = ?, image = ? WHERE id = ?");
                $stmt->execute([$name, $description, $brand_id, $category_id, $price, $stock, $image, $product_id]);
                
                $success = 'Product updated successfully';
                header('Location: products.php?success=' . urlencode($success));
                exit();
            }
        } catch (PDOException $e) {
            $error = 'Error updating product: ' . $e->getMessage();
            error_log('Database error: ' . $e->getMessage());
        }
    }
}

// If there's an error, redirect back to products page with error message
if (!empty($error)) {
    error_log('Final error: ' . $error);
    header('Location: products.php?error=' . urlencode($error));
    exit();
}