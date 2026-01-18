<?php
session_start();
require_once 'config/database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$user_id = $_SESSION['user_id'];

// Get user's orders with invoice information
$stmt = $pdo->prepare("
    SELECT o.*, i.invoice_number, i.subtotal, i.tax, i.shipping_fee, 
           i.total_amount as invoice_total, i.pdf_path
    FROM orders o 
    LEFT JOIN invoices i ON o.id = i.order_id 
    WHERE o.user_id = ? 
    ORDER BY o.created_at DESC
");
$stmt->execute([$user_id]);
$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Add debug output
echo "<!-- Debug Output: -->";
foreach ($orders as $order) {
    echo "<!-- Order #" . $order['id'] . " - PDF Path: " . ($order['pdf_path'] ?? 'null') . " -->\n";
}

// Function to get order items
function getOrderItems($pdo, $order_id) {
    $stmt = $pdo->prepare("
        SELECT oi.*, p.name, p.image, b.name as brand_name 
        FROM order_items oi 
        JOIN products p ON oi.product_id = p.id 
        JOIN brands b ON p.brand_id = b.id
        WHERE oi.order_id = ?
    ");
    $stmt->execute([$order_id]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>
<html>
<head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Orders - TechStore</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            color: #1d1d1f;
            background-color: #f8f9fa;
            padding-top: 76px;
        }

        .orders-section {
            padding: 4rem 0;
        }

        .orders-title {
            font-size: 2.5rem;
            font-weight: 600;
            margin-bottom: 2rem;
        }

        .accordion-item {
            background: #ffffff;
            border: none;
            border-radius: 18px;
            margin-bottom: 1rem;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
        }

        .accordion-button {
            background: #ffffff;
            border-radius: 18px 18px 0 0 !important;
            padding: 1.5rem;
            position: relative;
        }

        .accordion-button.collapsed {
            border-radius: 18px !important;
        }

        .accordion-button::after {
            margin-left: 1rem;
            content: '';
            width: 1rem;
            height: 1rem;
            background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 16' fill='%23212529'%3e%3cpath fill-rule='evenodd' d='M1.646 4.646a.5.5 0 0 1 .708 0L8 10.293l5.646-5.647a.5.5 0 0 1 .708.708l-6 6a.5.5 0 0 1-.708 0l-6-6a.5.5 0 0 1 0-.708z'/%3e%3c/svg%3e");
            background-repeat: no-repeat;
            background-size: 1rem;
            transition: transform .2s ease-in-out;
        }

        .accordion-button:not(.collapsed)::after {
            transform: rotate(-180deg);
        }

        .accordion-button:focus {
            box-shadow: none;
            border-color: rgba(0,0,0,.125);
        }

        .accordion-button:not(.collapsed) {
            color: #1d1d1f;
            background-color: #ffffff;
            box-shadow: none;
        }

        .order-badge {
            font-size: 0.9rem;
            padding: 0.5rem 1rem;
            border-radius: 30px;
        }

        .order-date {
            color: #86868b;
            font-size: 0.9rem;
        }

        .order-total {
            font-weight: 600;
            color: #0071e3;
        }

        .table {
            margin-bottom: 0;
        }

        .table th {
            font-weight: 500;
            color: #86868b;
            border-top: none;
        }

        .table td {
            vertical-align: middle;
        }

        .product-image {
            width: 60px;
            height: 60px;
            object-fit: cover;
            border-radius: 8px;
        }

        .product-name {
            font-weight: 500;
            margin-bottom: 0.25rem;
        }

        .product-brand {
            font-size: 0.9rem;
            color: #86868b;
        }

        .shipping-info {
            background: #f5f5f7;
            border-radius: 12px;
            padding: 1.5rem;
            margin-top: 1.5rem;
        }

        .shipping-title {
            font-size: 1.1rem;
            font-weight: 500;
            margin-bottom: 1rem;
        }

        .payment-info {
            background: #f5f5f7;
            border-radius: 12px;
            padding: 1.5rem;
            margin-top: 1.5rem;
        }

        .payment-title {
            font-size: 1.1rem;
            font-weight: 500;
            margin-bottom: 1rem;
        }

        .order-actions {
            background: #ffffff;
            border-radius: 18px;
            padding: 1.5rem;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
        }

        .btn-primary {
            background-color: #0071e3;
            border: none;
            padding: 0.8rem 2rem;
            font-size: 1.1rem;
            border-radius: 30px;
            transition: all 0.3s ease;
        }

        .btn-primary:hover {
            background-color: #0077ed;
            transform: translateY(-2px);
        }

        .btn-outline-primary {
            color: #0071e3;
            border-color: #0071e3;
            border-radius: 30px;
        }

        .btn-outline-primary:hover {
            background-color: #0071e3;
            color: #ffffff;
        }

        .empty-orders {
            text-align: center;
            padding: 4rem 0;
        }

        .empty-orders-icon {
            font-size: 4rem;
            color: #86868b;
            margin-bottom: 1.5rem;
        }

        .empty-orders-title {
            font-size: 2rem;
            font-weight: 600;
            margin-bottom: 1rem;
        }

        .empty-orders-text {
            font-size: 1.1rem;
            color: #86868b;
            margin-bottom: 2rem;
        }

        .order-header {
            cursor: pointer;
            transition: all 0.3s ease;
        }
        .order-header:hover {
            transform: translateY(-2px);
        }
        .toggle-icon {
            transition: transform 0.3s ease;
            color: #86868b;
        }
        .toggle-icon.rotate {
            transform: rotate(180deg);
        }
        .order-details {
            display: none;
            opacity: 0;
            transition: opacity 0.3s ease;
        }
        .order-details.show {
            display: block;
            opacity: 1;
        }

        .btn-invoice {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background-color: #0071e3;
            color: #ffffff;
            border: none;
            width: 32px;
            height: 32px;
            border-radius: 50%;
            margin-right: 1rem;
            transition: all 0.2s ease;
            text-decoration: none;
            position: relative;
        }

        .btn-invoice:hover {
            background-color: #0077ed;
            color: #ffffff;
            transform: translateY(-1px);
            box-shadow: 0 2px 4px rgba(0, 113, 227, 0.2);
        }

        .btn-invoice i {
            font-size: 0.9rem;
        }

        .btn-invoice::after {
            content: 'Download Invoice';
            position: absolute;
            bottom: -25px;
            left: 50%;
            transform: translateX(-50%);
            background: rgba(0, 0, 0, 0.8);
            color: white;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 0.75rem;
            opacity: 0;
            visibility: hidden;
            transition: all 0.2s ease;
            white-space: nowrap;
            pointer-events: none;
            z-index: 1000;
        }

        .btn-invoice:hover::after {
            opacity: 1;
            visibility: visible;
        }

        .order-item {
            position: relative;
            margin-bottom: 1rem;
        }

        .order-header {
            position: relative;
            background: #ffffff;
            border-radius: 18px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
            transition: all 0.3s ease;
            z-index: 1;
        }

        .order-details {
            position: relative;
            z-index: 1;
        }

        .header-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 1rem;
        }

        .order-info {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .order-actions {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-left: auto;
        }
    </style>
</head>
<body>
    <?php include 'includes/navbar.php'; ?>

    <section class="orders-section">
        <div class="container">
            <h1 class="orders-title">My Orders</h1>
            
            <?php if (empty($orders)): ?>
                <div class="empty-orders">
                    <i class="fas fa-shopping-bag empty-orders-icon"></i>
                    <h2 class="empty-orders-title">No Orders Yet</h2>
                    <p class="empty-orders-text">Start shopping to see your orders here</p>
                    <a href="products.php" class="btn btn-primary">Start Shopping</a>
                </div>
            <?php else: ?>
                <div class="order-items">
                    <?php foreach ($orders as $order): ?>
                        <?php $order_items = getOrderItems($pdo, $order['id']); ?>
                        <div class="order-item mb-4">
                            <div class="order-header bg-white rounded-4 shadow-sm p-4" onclick="toggleOrderDetails(<?php echo $order['id']; ?>)" style="cursor: pointer;">
                                <div class="header-content">
                                    <div class="order-info">
                                        <span class="order-badge bg-primary">Order #<?php echo $order['id']; ?></span>
                                        <span class="order-date"><?php echo date('F j, Y', strtotime($order['created_at'])); ?></span>
                                    </div>
                                    <div class="order-actions">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <div>
                                                <a href="generate_invoice.php?order_id=<?php echo $order['id']; ?>" class="btn btn-primary" target="_blank">
                                                    <i class="fas fa-file-invoice"></i> Generate Invoice
                                                </a>
                                            </div>
                                            <div>
                                                <span class="order-total">Total: $<?php echo number_format($order['total_amount'], 2); ?></span>
                                            </div>
                                        </div>
                                        <i class="fas fa-chevron-down toggle-icon" id="icon-<?php echo $order['id']; ?>"></i>
                                    </div>
                                </div>
                            </div>
                            <div class="order-details bg-white rounded-4 shadow-sm mt-1 p-4" id="details-<?php echo $order['id']; ?>" style="display: none;">
                                <div class="table-responsive mb-4">
                                    <table class="table">
                                        <thead>
                                            <tr>
                                                <th>Product</th>
                                                <th>Quantity</th>
                                                <th>Price</th>
                                                <th>Total</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($order_items as $item): ?>
                                                <tr>
                                                    <td>
                                                        <div class="d-flex align-items-center">
                                                            <img src="<?php echo htmlspecialchars($item['image']); ?>" 
                                                                 alt="<?php echo htmlspecialchars($item['name']); ?>" 
                                                                 class="product-image me-3">
                                                            <div>
                                                                <div class="product-name"><?php echo htmlspecialchars($item['name']); ?></div>
                                                                <div class="product-brand"><?php echo htmlspecialchars($item['brand_name']); ?></div>
                                                            </div>
                                                        </div>
                                                    </td>
                                                    <td><?php echo $item['quantity']; ?></td>
                                                    <td>$<?php echo number_format($item['price'], 2); ?></td>
                                                    <td>$<?php echo number_format($item['quantity'] * $item['price'], 2); ?></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>

                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="shipping-info">
                                            <h5 class="shipping-title mb-3">
                                                <i class="fas fa-shipping-fast me-2"></i>Shipping Information
                                            </h5>
                                            <?php 
                                            $address = json_decode($order['shipping_address'], true);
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
                                                echo '<p class="text-muted mb-0">Shipping information not available</p>';
                                            }
                                            ?>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="payment-info">
                                            <h5 class="payment-title">
                                                <i class="fas fa-credit-card me-2"></i>Payment Details
                                            </h5>
                                            <div class="row g-3">
                                                <div class="col-6">
                                                    <p class="text-muted mb-1">Subtotal</p>
                                                    <p class="fw-bold">$<?php echo number_format($order['total_amount'], 2); ?></p>
                                                </div>
                                                <div class="col-6">
                                                    <p class="text-muted mb-1">Status</p>
                                                    <p><span class="badge bg-<?php echo $order['status'] === 'completed' ? 'success' : 'warning'; ?>">
                                                        <?php echo ucfirst($order['status']); ?>
                                                    </span></p>
                                                </div>
                                                <div class="col-6">
                                                    <p class="text-muted mb-1">Payment Method</p>
                                                    <p class="fw-bold"><?php echo ucfirst($order['payment_method']); ?></p>
                                                </div>
                                                <div class="col-6">
                                                    <p class="text-muted mb-1">Order Date</p>
                                                    <p class="fw-bold"><?php echo date('M j, Y', strtotime($order['created_at'])); ?></p>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <?php include 'includes/footer.php'; ?>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.11.6/dist/umd/popper.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Initialize all dropdowns and tooltips
        document.addEventListener('DOMContentLoaded', function() {
            // Initialize dropdowns
            var dropdowns = document.querySelectorAll('.dropdown-toggle');
            dropdowns.forEach(function(dropdown) {
                new bootstrap.Dropdown(dropdown);
            });

            // Initialize tooltips
            var tooltips = document.querySelectorAll('[data-bs-toggle="tooltip"]');
            tooltips.forEach(function(tooltip) {
                new bootstrap.Tooltip(tooltip);
            });
        });

        function handleInvoiceClick(event) {
            event.preventDefault();
            event.stopPropagation();
            
            const link = event.currentTarget;
            const orderId = link.getAttribute('data-order-id');
            
            if (!link.classList.contains('disabled')) {
                // Show loading state
                const originalContent = link.innerHTML;
                link.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Generating...';
                link.classList.add('disabled');

                // Generate invoice
                fetch(`generate_invoice.php?order_id=${orderId}`)
                    .then(response => {
                        if (!response.ok) {
                            throw new Error(`HTTP error! status: ${response.status}`);
                        }
                        return response.json();
                    })
                    .then(data => {
                        if (data.success) {
                            // Open the HTML invoice in a new window/tab
                            const invoicePath = data.pdf_path.replace('.pdf', '.html');
                            window.open(invoicePath, '_blank');
                            
                            // Update button state
                            link.href = invoicePath;
                            link.classList.remove('disabled');
                        } else {
                            throw new Error(data.message || 'Failed to generate invoice');
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        alert(`Failed to generate invoice: ${error.message}`);
                    })
                    .finally(() => {
                        // Restore button state
                        link.innerHTML = originalContent;
                        link.classList.remove('disabled');
                    });
            }
        }

        function toggleOrderDetails(orderId) {
            const details = document.getElementById('details-' + orderId);
            const icon = document.getElementById('icon-' + orderId);
            
            // Close all other open details
            document.querySelectorAll('.order-details.show').forEach(el => {
                if (el.id !== 'details-' + orderId) {
                    el.classList.remove('show');
                    el.style.display = 'none';
                    const otherId = el.id.split('-')[1];
                    document.getElementById('icon-' + otherId).classList.remove('rotate');
                }
            });

            // Toggle the clicked details
            if (details.style.display === 'none') {
                details.style.display = 'block';
                setTimeout(() => details.classList.add('show'), 10);
                icon.classList.add('rotate');
            } else {
                details.classList.remove('show');
                setTimeout(() => details.style.display = 'none', 300);
                icon.classList.remove('rotate');
            }
        }

        function generateInvoice(orderId) {
            // Open invoice in a new tab/window instead of AJAX
            window.open('generate_invoice.php?order_id=' + orderId, '_blank');
        }
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>