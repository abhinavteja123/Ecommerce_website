<?php
session_start();
require_once 'config/database.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php?redirect=checkout.php');
    exit();
}

// Check if cart is empty
if (empty($_SESSION['cart'])) {
    header('Location: cart.php');
    exit();
}

// Get user details
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

// Get cart items
$cart_items = [];
$subtotal = 0;

if (!empty($_SESSION['cart'])) {
    $placeholders = str_repeat('?,', count($_SESSION['cart']) - 1) . '?';
    $stmt = $pdo->prepare("SELECT p.*, b.name as brand_name, c.name as category_name 
                          FROM products p 
                          LEFT JOIN brands b ON p.brand_id = b.id 
                          LEFT JOIN categories c ON p.category_id = c.id 
                          WHERE p.id IN ($placeholders)");
    $stmt->execute(array_keys($_SESSION['cart']));
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($products as $product) {
        $quantity = $_SESSION['cart'][$product['id']];
        if ($quantity > $product['stock']) {
            $quantity = $product['stock'];
            $_SESSION['cart'][$product['id']] = $quantity;
        }
        $cart_items[] = [
            'id' => $product['id'],
            'name' => $product['name'],
            'price' => $product['price'],
            'quantity' => $quantity,
            'brand_name' => $product['brand_name'],
            'category_name' => $product['category_name']
        ];
        $subtotal += $product['price'] * $quantity;
    }
}

$tax = $subtotal * 0.10;
$total_amount = $subtotal + $tax;

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Start transaction
        $pdo->beginTransaction();

        // Create shipping address array
        $shipping_address = [
            'first_name' => $_POST['first_name'],
            'last_name' => $_POST['last_name'],
            'address_line1' => $_POST['address_line1'],
            'address_line2' => $_POST['address_line2'] ?? '',
            'city' => $_POST['city'],
            'state' => $_POST['state'],
            'postal_code' => $_POST['postal_code'],
            'country' => $_POST['country']
        ];

        // Create order
        $stmt = $pdo->prepare("INSERT INTO orders (user_id, total_amount, shipping_address, payment_method, status, created_at) VALUES (?, ?, ?, ?, ?, NOW())");
        $stmt->execute([
            $_SESSION['user_id'],
            $total_amount,
            json_encode($shipping_address),
            $_POST['payment_method'],
            'pending'
        ]);
        
        $order_id = $pdo->lastInsertId();

        // Create order items and update stock
        foreach ($_SESSION['cart'] as $product_id => $quantity) {
            // Get product details and check stock
            $stmt = $pdo->prepare("SELECT price, stock FROM products WHERE id = ? FOR UPDATE");
            $stmt->execute([$product_id]);
            $product = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$product) {
                throw new Exception("Product not found");
            }
            
            if ($product['stock'] < $quantity) {
                throw new Exception("Insufficient stock for product ID: " . $product_id);
            }
            
            // Create order item
            $stmt = $pdo->prepare("INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)");
            $stmt->execute([$order_id, $product_id, $quantity, $product['price']]);
            
            // Update stock
            $stmt = $pdo->prepare("UPDATE products SET stock = stock - ? WHERE id = ?");
            $stmt->execute([$quantity, $product_id]);
        }

        // After creating the order and order items, but before committing the transaction
        require_once 'includes/generate_invoice_pdf.php';

        // Generate invoice number (YYYY-ORDERID format)
        $invoice_number = date('Y') . '-' . str_pad($order_id, 6, '0', STR_PAD_LEFT);

        // Create PDF filename
        $pdf_filename = 'invoices/' . $invoice_number . '.pdf';
        $pdf_path = __DIR__ . '/' . $pdf_filename;

        // Calculate totals
        $subtotal = $total_amount;
        $tax_rate = 0.13; // 13% tax
        $tax = $subtotal * $tax_rate;
        $total_with_tax = $subtotal + $tax;

        // Insert invoice record
        $stmt = $pdo->prepare("INSERT INTO invoices (order_id, user_id, invoice_number, subtotal, tax, total_amount, pdf_path, invoice_date) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())");
        $stmt->execute([$order_id, $_SESSION['user_id'], $invoice_number, $subtotal, $tax, $total_with_tax, $pdf_filename]);

        // Prepare invoice data
        $invoice_data = [
            'invoice_number' => $invoice_number,
            'order_id' => $order_id,
            'order_date' => date('Y-m-d'),
            'shipping_address' => $shipping_address,
            'items' => [],
            'subtotal' => $subtotal,
            'tax' => $tax,
            'total_amount' => $total_with_tax
        ];

        // Get order items with product details
        $stmt = $pdo->prepare("SELECT oi.quantity, oi.price, p.name FROM order_items oi 
                              JOIN products p ON oi.product_id = p.id 
                              WHERE oi.order_id = ?");
        $stmt->execute([$order_id]);
        $invoice_data['items'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Generate PDF
        generateInvoicePDF($invoice_data, $pdf_path);

        // Commit the transaction
        $pdo->commit();
        
        // Clear cart and redirect to success page
        unset($_SESSION['cart']);
        header("Location: order_success.php?order_id=" . $order_id);
        exit();
        
    } catch (Exception $e) {
        // Rollback transaction on error
        $pdo->rollBack();
        $error = "Error processing order: " . $e->getMessage();
    }
}
?>
<html>
<head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout - TechStore</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            padding-top: 76px;
            background-color: #f8f9fa;
        }
        .checkout-section {
            background-color: white;
            border-radius: 10px;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }
        .section-title {
            font-size: 1.25rem;
            margin-bottom: 1.5rem;
            color: #212529;
        }
        .cart-item {
            padding: 1rem 0;
            border-bottom: 1px solid #dee2e6;
        }
        .cart-item:last-child {
            border-bottom: none;
        }
        .product-image {
            width: 80px;
            height: 80px;
            object-fit: cover;
            border-radius: 8px;
        }
        .form-control:focus {
            box-shadow: none;
            border-color: #80bdff;
        }
        .payment-method {
            padding: 1rem;
            border: 1px solid #dee2e6;
            border-radius: 8px;
            margin-bottom: 1rem;
            cursor: pointer;
            transition: all 0.2s;
        }
        .payment-method:hover {
            background-color: #f8f9fa;
        }
        .payment-method.selected {
            border-color: #0d6efd;
            background-color: #f8f9fa;
        }
    </style>
</head>
<body>
    <?php include 'includes/navbar.php'; ?>

    <div class="container py-5">
        <h1 class="mb-4">Checkout</h1>

        <?php if (isset($error)): ?>
            <div class="alert alert-danger" role="alert">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="checkout.php">
            <div class="row">
                <div class="col-lg-8">
                    <!-- Shipping Information -->
                    <div class="checkout-section">
                        <h2 class="section-title">Shipping Information</h2>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="first_name" class="form-label">First Name</label>
                                <input type="text" class="form-control" id="first_name" name="first_name" required>
                            </div>
                            <div class="col-md-6">
                                <label for="last_name" class="form-label">Last Name</label>
                                <input type="text" class="form-control" id="last_name" name="last_name" required>
                            </div>
                            <div class="col-12">
                                <label for="address_line1" class="form-label">Address Line 1</label>
                                <input type="text" class="form-control" id="address_line1" name="address_line1" required>
                            </div>
                            <div class="col-12">
                                <label for="address_line2" class="form-label">Address Line 2</label>
                                <input type="text" class="form-control" id="address_line2" name="address_line2">
                            </div>
                            <div class="col-md-6">
                                <label for="city" class="form-label">City</label>
                                <input type="text" class="form-control" id="city" name="city" required>
                            </div>
                            <div class="col-md-4">
                                <label for="state" class="form-label">State</label>
                                <input type="text" class="form-control" id="state" name="state" required>
                            </div>
                            <div class="col-md-2">
                                <label for="postal_code" class="form-label">Postal Code</label>
                                <input type="text" class="form-control" id="postal_code" name="postal_code" required>
                            </div>
                            <div class="col-md-6">
                                <label for="country" class="form-label">Country</label>
                                <input type="text" class="form-control" id="country" name="country" required>
                            </div>
                            <div class="col-md-6">
                                <label for="phone" class="form-label">Phone</label>
                                <input type="tel" class="form-control" id="phone" name="phone" required>
                            </div>
                        </div>
                    </div>

                    <!-- Payment Method -->
                    <div class="checkout-section">
                        <h2 class="section-title">Payment Method</h2>
                        <div class="payment-methods">
                            <div class="payment-method selected">
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="payment_method" id="cod" value="cod" checked>
                                    <label class="form-check-label" for="cod">
                                        <i class="fas fa-money-bill-wave me-2"></i>
                                        Cash on Delivery
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-4">
                    <!-- Order Summary -->
                    <div class="checkout-section">
                        <h2 class="section-title">Order Summary</h2>
                        <?php foreach ($cart_items as $item): ?>
                            <div class="cart-item">
                                <div class="d-flex align-items-center">
                                    <div class="flex-grow-1">
                                        <h6 class="mb-0"><?php echo htmlspecialchars($item['name']); ?></h6>
                                        <small class="text-muted">
                                            Quantity: <?php echo $item['quantity']; ?>
                                        </small>
                                    </div>
                                    <div class="ms-3">
                                        <span class="fw-bold">$<?php echo number_format($item['price'] * $item['quantity'], 2); ?></span>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                        <hr>
                        <div class="d-flex justify-content-between mb-2">
                            <span>Subtotal</span>
                            <span>$<?php echo number_format($subtotal, 2); ?></span>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span>Tax (10%)</span>
                            <span>$<?php echo number_format($tax, 2); ?></span>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span>Shipping</span>
                            <span>Free</span>
                        </div>
                        <hr>
                        <div class="d-flex justify-content-between mb-4">
                            <strong>Total</strong>
                            <strong>$<?php echo number_format($total_amount, 2); ?></strong>
                        </div>
                        <button type="submit" class="btn btn-primary w-100 btn-lg">Place Order</button>
                    </div>
                </div>
            </div>
        </form>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Handle payment method selection
        document.querySelectorAll('.payment-method').forEach(method => {
            method.addEventListener('click', () => {
                // Remove selected class from all methods
                document.querySelectorAll('.payment-method').forEach(m => {
                    m.classList.remove('selected');
                });
                // Add selected class to clicked method
                method.classList.add('selected');
                // Check the radio button
                method.querySelector('input[type="radio"]').checked = true;
            });
        });
    </script>
</body>
</html>