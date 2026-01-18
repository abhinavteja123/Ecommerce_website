<?php
session_start();
require_once 'config/database.php';

// Redirect if no order ID or not logged in
if (!isset($_GET['order_id']) || !isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit();
}

try {
    // Get order details
    $stmt = $pdo->prepare("
        SELECT o.*, oi.quantity, oi.price as item_price, p.name as product_name, p.image, o.pdf_path
        FROM orders o
        JOIN order_items oi ON o.id = oi.order_id
        JOIN products p ON oi.product_id = p.id
        WHERE o.id = ? AND o.user_id = ?
    ");
    $stmt->execute([$_GET['order_id'], $_SESSION['user_id']]);
    $order_items = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (empty($order_items)) {
        header('Location: index.php');
        exit();
    }

    // Get order details from first row
    $order = [
        'id' => $order_items[0]['id'],
        'total_amount' => $order_items[0]['total_amount'],
        'status' => $order_items[0]['status'],
        'created_at' => $order_items[0]['created_at'],
        'shipping_address' => json_decode($order_items[0]['shipping_address'], true),
        'pdf_path' => $order_items[0]['pdf_path']
    ];
} catch (Exception $e) {
    header('Location: index.php');
    exit();
}
?>

<html>
<head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Confirmation - TechStore</title>
    <?php include 'includes/head.php'; ?>
    <style>
        .success-icon {
            color: #28a745;
            font-size: 4rem;
            margin-bottom: 1rem;
        }
        .order-summary {
            background: white;
            border-radius: 10px;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }
        .product-image {
            width: 80px;
            height: 80px;
            object-fit: cover;
            border-radius: 8px;
        }
        .order-items {
            max-height: 400px;
            overflow-y: auto;
            padding-right: 1rem;
        }
        .order-items::-webkit-scrollbar {
            width: 6px;
        }
        .order-items::-webkit-scrollbar-track {
            background: #f1f1f1;
            border-radius: 3px;
        }
        .order-items::-webkit-scrollbar-thumb {
            background: #888;
            border-radius: 3px;
        }
        .order-items::-webkit-scrollbar-thumb:hover {
            background: #555;
        }
    </style>
</head>
<body>
    <?php include 'includes/navbar.php'; ?>

    <div class="container my-5">
        <div class="text-center mb-5">
            <i class="fas fa-check-circle success-icon"></i>
            <h1 class="display-4">Thank You for Your Order!</h1>
            <p class="lead">Order #<?php echo $order['id']; ?> has been successfully placed.</p>
        </div>

        <div class="row">
            <div class="col-md-8 mx-auto">
                <div class="order-summary">
                    <h3 class="mb-4">Order Summary</h3>
                    <div class="order-items">
                        <?php foreach ($order_items as $item): ?>
                        <div class="d-flex align-items-center mb-3">
                            <img src="<?php echo htmlspecialchars($item['image']); ?>" 
                                 alt="<?php echo htmlspecialchars($item['product_name']); ?>" 
                                 class="product-image me-3">
                            <div class="flex-grow-1">
                                <h5 class="mb-1"><?php echo htmlspecialchars($item['product_name']); ?></h5>
                                <p class="mb-0">
                                    Quantity: <?php echo $item['quantity']; ?> × 
                                    $<?php echo number_format($item['item_price'], 2); ?>
                                </p>
                            </div>
                            <div class="text-end">
                                <strong>$<?php echo number_format($item['quantity'] * $item['item_price'], 2); ?></strong>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>

                    <hr class="my-4">

                    <div class="row">
                        <div class="col-md-6">
                            <h4 class="mb-3">Shipping Address</h4>
                            <?php 
                            $address = $order['shipping_address'];
                            if (is_array($address)) {
                                echo '<div class="shipping-details">';
                                // Name
                                if (!empty($address['first_name']) || !empty($address['last_name'])) {
                                    echo '<p class="mb-1 fw-bold">' . 
                                         htmlspecialchars(trim($address['first_name'] . ' ' . $address['last_name'])) . 
                                         '</p>';
                                }
                                
                                // Address Lines
                                echo '<p class="mb-2">';
                                if (!empty($address['address_line1'])) {
                                    echo htmlspecialchars($address['address_line1']) . '<br>';
                                }
                                if (!empty($address['address_line2'])) {
                                    echo htmlspecialchars($address['address_line2']) . '<br>';
                                }
                                
                                // City, State, Postal Code
                                $location = [];
                                if (!empty($address['city'])) {
                                    $location[] = htmlspecialchars($address['city']);
                                }
                                if (!empty($address['state'])) {
                                    $location[] = htmlspecialchars($address['state']);
                                }
                                if (!empty($address['postal_code'])) {
                                    $location[] = htmlspecialchars($address['postal_code']);
                                }
                                if (!empty($location)) {
                                    echo implode(', ', $location) . '<br>';
                                }
                                
                                // Country
                                if (!empty($address['country'])) {
                                    echo htmlspecialchars($address['country']);
                                }
                                echo '</p>';
                                
                                // Phone number if available
                                if (!empty($address['phone'])) {
                                    echo '<p class="mb-0 text-muted">';
                                    echo '<i class="fas fa-phone-alt me-1"></i> ';
                                    echo htmlspecialchars($address['phone']);
                                    echo '</p>';
                                }
                                echo '</div>';
                            } else {
                                echo '<p class="text-muted">Shipping information not available</p>';
                            }
                            ?>
                        </div>
                        <div class="col-md-6 text-end">
                            <h4>Order Total</h4>
                            <h2 class="text-primary">$<?php echo number_format($order['total_amount'], 2); ?></h2>
                            <p class="text-muted">
                                Order Date: <?php echo date('F j, Y', strtotime($order['created_at'])); ?><br>
                                Status: <span class="badge bg-success"><?php echo ucfirst($order['status']); ?></span>
                            </p>
                        </div>
                    </div>
                </div>

                <div class="text-center">
                    <a href="index.php" class="btn btn-primary btn-lg me-3">Continue Shopping</a>
                    <?php if (!empty($order['pdf_path'])): ?>
                    <a href="<?php echo htmlspecialchars($order['pdf_path']); ?>" class="btn btn-outline-primary btn-lg" download>
                        <i class="fas fa-file-pdf me-2"></i>Download Invoice
                    </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <?php include 'includes/footer.php'; ?>
    <?php include 'includes/scripts.php'; ?>
</body>
</html>