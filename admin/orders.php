<?php
session_start();
require_once '../config/database.php';

// Check if user is admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: /login.php');
    exit();
}

// Handle order status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $order_id = filter_var($_POST['order_id'], FILTER_VALIDATE_INT);
    $status = $_POST['status'];
    
    if ($order_id && in_array($status, ['pending', 'processing', 'completed'])) {
        try {
            // First, verify the order exists
            $check_stmt = $pdo->prepare("SELECT id FROM orders WHERE id = ?");
            $check_stmt->execute([$order_id]);
            
            if ($check_stmt->fetch()) {
                $stmt = $pdo->prepare("UPDATE orders SET status = ? WHERE id = ?");
                if ($stmt->execute([$status, $order_id])) {
                    $_SESSION['success'] = "Order #$order_id status updated to " . ucfirst($status);
                } else {
                    $_SESSION['error'] = "Failed to update order status";
                }
            } else {
                $_SESSION['error'] = "Order not found";
            }
        } catch (PDOException $e) {
            $_SESSION['error'] = "Database error: " . $e->getMessage();
        }
    } else {
        $_SESSION['error'] = "Invalid order ID or status";
    }
    
    // Redirect to prevent form resubmission
    header("Location: " . $_SERVER['PHP_SELF']);
    exit();
}

// Clear session messages
$success = $_SESSION['success'] ?? null;
$error = $_SESSION['error'] ?? null;
unset($_SESSION['success'], $_SESSION['error']);

// Get all orders with user information and order items
$stmt = $pdo->query("
    SELECT 
        o.id,
        o.user_id,
        o.status,
        o.created_at,
        u.username,
        u.email,
        COUNT(DISTINCT oi.id) as item_count,
        SUM(oi.quantity * oi.price) as total_amount,
        GROUP_CONCAT(
            CONCAT(oi.quantity, 'x ', p.name, ' (', b.name, ')') 
            SEPARATOR ', '
        ) as items
    FROM orders o
    JOIN users u ON o.user_id = u.id
    LEFT JOIN order_items oi ON o.id = oi.order_id
    LEFT JOIN products p ON oi.product_id = p.id
    LEFT JOIN brands b ON p.brand_id = b.id
    GROUP BY 
        o.id,
        o.user_id,
        o.status,
        o.created_at,
        u.username,
        u.email
    ORDER BY o.created_at DESC
");

$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Debug the results
foreach ($orders as $order) {
    error_log("Order ID: " . $order['id'] . ", Status: " . $order['status']);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Orders - Admin Panel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="/assets/css/style.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .sidebar {
            min-height: 100vh;
            background: #343a40;
            color: white;
        }
        .sidebar .nav-link {
            color: rgba(255,255,255,.8);
        }
        .sidebar .nav-link:hover {
            color: white;
        }
        .sidebar .nav-link.active {
            background: rgba(255,255,255,.1);
        }
        .main-content {
            padding-top: 20px;
        }
        .order-card {
            transition: transform 0.2s;
            margin-bottom: 1rem;
        }
        .order-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }
        .status-badge {
            font-size: 0.9rem;
            padding: 0.5rem 1rem;
        }
        .order-details {
            background-color: #f8f9fa;
            border-radius: 0.5rem;
            padding: 1rem;
            margin-top: 1rem;
        }
    </style>
</head>
<body>
    <?php include '../includes/navbar.php'; ?>

    <div class="container mt-5 pt-5">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1>Orders Management</h1>
        </div>

        <?php if ($success): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>

        <div class="row">
            <?php foreach ($orders as $order): ?>
                <div class="col-md-6 col-lg-4">
                    <div class="card order-card">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start mb-3">
                                <h5 class="card-title">Order #<?php echo $order['id']; ?></h5>
                                <?php
                                $status = $order['status'] ?? 'pending';
                                $statusClass = match($status) {
                                    'completed' => 'success',
                                    'pending' => 'warning',
                                    'processing' => 'info',
                                    default => 'secondary'
                                };
                                ?>
                                <span class="badge status-badge bg-<?php echo $statusClass; ?>">
                                    <?php echo ucfirst($status); ?>
                                </span>
                            </div>
                            
                            <p class="card-text">
                                <strong>Customer:</strong> <?php echo htmlspecialchars($order['username']); ?><br>
                                <strong>Email:</strong> <?php echo htmlspecialchars($order['email']); ?><br>
                                <strong>Date:</strong> <?php echo date('M d, Y', strtotime($order['created_at'])); ?><br>
                                <strong>Items:</strong> <?php echo $order['item_count']; ?><br>
                                <strong>Total:</strong> $<?php echo number_format($order['total_amount'], 2); ?>
                            </p>

                            <div class="d-flex justify-content-between">
                                <a href="/generate_invoice.php?order_id=<?php echo $order['id']; ?>" 
                                   class="btn btn-sm btn-primary" target="_blank">
                                    <i class="fas fa-file-invoice"></i> Invoice
                                </a>
                                
                                <button type="button" class="btn btn-sm btn-info" 
                                        data-bs-toggle="modal" 
                                        data-bs-target="#orderDetailsModal<?php echo $order['id']; ?>">
                                    <i class="fas fa-eye"></i> View Details
                                </button>

                                <div class="dropdown">
                                    <button class="btn btn-sm btn-secondary dropdown-toggle" type="button" 
                                            data-bs-toggle="dropdown">
                                        <i class="fas fa-cog"></i> Actions
                                    </button>
                                    <ul class="dropdown-menu">
                                        <li>
                                            <form method="POST">
                                                <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                                                <input type="hidden" name="status" value="pending">
                                                <button type="submit" name="update_status" value="1" class="dropdown-item">
                                                    Mark as Pending
                                                </button>
                                            </form>
                                        </li>
                                        <li>
                                            <form method="POST">
                                                <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                                                <input type="hidden" name="status" value="processing">
                                                <button type="submit" name="update_status" value="1" class="dropdown-item">
                                                    Mark as Processing
                                                </button>
                                            </form>
                                        </li>
                                        <li>
                                            <form method="POST">
                                                <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                                                <input type="hidden" name="status" value="completed">
                                                <button type="submit" name="update_status" value="1" class="dropdown-item">
                                                    Mark as Completed
                                                </button>
                                            </form>
                                        </li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Order Details Modal -->
                <div class="modal fade" id="orderDetailsModal<?php echo $order['id']; ?>" tabindex="-1">
                    <div class="modal-dialog modal-lg">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title">Order Details #<?php echo $order['id']; ?></h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body">
                                <div class="row">
                                    <div class="col-md-6">
                                        <h6>Customer Information</h6>
                                        <p>
                                            <strong>Name:</strong> <?php echo htmlspecialchars($order['username']); ?><br>
                                            <strong>Email:</strong> <?php echo htmlspecialchars($order['email']); ?><br>
                                            <strong>Order Date:</strong> <?php echo date('M d, Y H:i', strtotime($order['created_at'])); ?>
                                        </p>
                                    </div>
                                    <div class="col-md-6">
                                        <h6>Order Summary</h6>
                                        <p>
                                            <?php error_log("Modal - Order ID: " . $order['id'] . ", Status: " . $order['status']); ?>
                                            <strong>Status:</strong> <?php echo ucfirst($order['status'] ?? 'Unknown'); ?><br>
                                            <strong>Items:</strong> <?php echo $order['item_count']; ?><br>
                                            <strong>Total:</strong> $<?php echo number_format($order['total_amount'], 2); ?>
                                        </p>
                                    </div>
                                </div>
                                
                                <div class="mt-4">
                                    <h6>Order Items</h6>
                                    <div class="table-responsive">
                                        <table class="table">
                                            <thead>
                                                <tr>
                                                    <th>Product</th>
                                                    <th>Brand</th>
                                                    <th>Quantity</th>
                                                    <th>Price</th>
                                                    <th>Total</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php 
                                                $stmt = $pdo->prepare("
                                                    SELECT oi.*, p.name, p.price, b.name as brand_name
                                                    FROM order_items oi
                                                    JOIN products p ON oi.product_id = p.id
                                                    JOIN brands b ON p.brand_id = b.id
                                                    WHERE oi.order_id = ?
                                                ");
                                                $stmt->execute([$order['id']]);
                                                $items = $stmt->fetchAll();
                                                foreach ($items as $item): 
                                                ?>
                                                <tr>
                                                    <td><?php echo htmlspecialchars($item['name']); ?></td>
                                                    <td><?php echo htmlspecialchars($item['brand_name']); ?></td>
                                                    <td><?php echo $item['quantity']; ?></td>
                                                    <td>$<?php echo number_format($item['price'], 2); ?></td>
                                                    <td>$<?php echo number_format($item['price'] * $item['quantity'], 2); ?></td>
                                                </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html> 