<?php
session_start();
require_once '../config/database.php';

// Check if user is admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: /login.php');
    exit();
}

// Handle user actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action']) && isset($_POST['user_id'])) {
        $user_id = filter_var($_POST['user_id'], FILTER_VALIDATE_INT);
        
        if ($user_id) {
            try {
                if ($_POST['action'] === 'change_role') {
                    $new_role = $_POST['role'] === 'admin' ? 'user' : 'admin';
                    $stmt = $pdo->prepare("UPDATE users SET role = ? WHERE id = ?");
                    $stmt->execute([$new_role, $user_id]);
                    header('Content-Type: application/json');
                    echo json_encode(['success' => true]);
                    exit();
                } elseif ($_POST['action'] === 'delete') {
                    // Check if user has any orders
                    $stmt = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE user_id = ?");
                    $stmt->execute([$user_id]);
                    if ($stmt->fetchColumn() > 0) {
                        header('Content-Type: application/json');
                        echo json_encode(['success' => false, 'message' => 'Cannot delete user with existing orders']);
                        exit();
                    }
                    
                    // Delete user's cart items
                    $stmt = $pdo->prepare("DELETE FROM cart WHERE user_id = ?");
                    $stmt->execute([$user_id]);
                    
                    // Delete user's messages
                    $stmt = $pdo->prepare("DELETE FROM messages WHERE user_id = ?");
                    $stmt->execute([$user_id]);
                    
                    // Delete user
                    $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
                    $stmt->execute([$user_id]);
                    
                    header('Content-Type: application/json');
                    echo json_encode(['success' => true]);
                    exit();
                }
            } catch (PDOException $e) {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => 'Database error']);
                exit();
            }
        }
    }
}

// Get all users with their statistics
$stmt = $pdo->query("
    SELECT 
        u.id,
        u.username,
        u.email,
        u.role,
        u.created_at,
        COUNT(DISTINCT o.id) as total_orders,
        COALESCE(SUM(CASE WHEN o.status = 'completed' THEN oi.quantity * oi.price ELSE 0 END), 0) as total_spent,
        MAX(o.created_at) as last_order_date
    FROM users u
    LEFT JOIN orders o ON u.id = o.user_id
    LEFT JOIN order_items oi ON o.id = oi.order_id
    GROUP BY 
        u.id,
        u.username,
        u.email,
        u.role,
        u.created_at
    ORDER BY u.created_at DESC
");
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Debug output
foreach ($users as $user) {
    error_log("User ID: " . $user['id'] . ", Role: " . ($user['role'] ?? 'undefined'));
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Users - Admin Panel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .user-card {
            transition: transform .2s;
            border: 1px solid rgba(0,0,0,.125);
            border-radius: .25rem;
            margin-bottom: 1rem;
        }
        .user-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0,0,0,.1);
        }
        .user-header {
            background-color: rgba(0,0,0,.03);
            padding: .75rem 1.25rem;
            border-bottom: 1px solid rgba(0,0,0,.125);
        }
        .user-body {
            padding: 1.25rem;
        }
        .stat-box {
            background-color: #f8f9fa;
            padding: 1rem;
            border-radius: .25rem;
            text-align: center;
        }
        .btn-action {
            padding: .25rem .5rem;
            font-size: .875rem;
            line-height: 1.5;
            border-radius: .2rem;
        }
    </style>
</head>
<body>
    <?php include '../includes/navbar.php'; ?>

    <div class="container mt-5 pt-5">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2>Users Management</h2>
            <a href="/admin/index.php" class="btn btn-primary">
                <i class="fas fa-arrow-left me-2"></i>Back to Dashboard
            </a>
        </div>

        <div class="row">
            <?php foreach ($users as $user): ?>
            <div class="col-12">
                <div class="user-card">
                    <div class="user-header d-flex justify-content-between align-items-center">
                        <div>
                            <h5 class="mb-0">
                                <?php echo htmlspecialchars($user['username']); ?>
                                <?php if (isset($user['role'])): ?>
                                <span class="badge bg-<?php echo $user['role'] === 'admin' ? 'danger' : 'info'; ?>">
                                    <?php echo ucfirst($user['role']); ?>
                                </span>
                                <?php else: ?>
                                <span class="badge bg-secondary">User</span>
                                <?php endif; ?>
                            </h5>
                            <small class="text-muted">
                                <?php echo htmlspecialchars($user['email']); ?>
                            </small>
                        </div>
                        <small class="text-muted">
                            Joined: <?php echo date('M d, Y', strtotime($user['created_at'])); ?>
                        </small>
                    </div>
                    <div class="user-body">
                        <div class="row mb-3">
                            <div class="col-md-4">
                                <div class="stat-box">
                                    <h6 class="mb-2">Orders</h6>
                                    <h4 class="mb-0"><?php echo $user['total_orders']; ?></h4>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="stat-box">
                                    <h6 class="mb-2">Total Spent</h6>
                                    <h4 class="mb-0">$<?php echo number_format($user['total_spent'] ?? 0, 2); ?></h4>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="stat-box">
                                    <h6 class="mb-2">Last Order</h6>
                                    <h4 class="mb-0"><?php echo $user['last_order_date'] ? date('M d, Y', strtotime($user['last_order_date'])) : 'N/A'; ?></h4>
                                </div>
                            </div>
                        </div>
                        <div class="d-flex justify-content-end">
                            <?php if ($user['id'] !== $_SESSION['user_id']): ?>
                            <button type="button" class="btn btn-warning btn-action me-2" 
                                    onclick="handleUser('change_role', <?php echo $user['id']; ?>, '<?php echo $user['role'] ?? 'user'; ?>')">
                                <i class="fas fa-exchange-alt me-1"></i>
                                Change Role
                            </button>
                            <button type="button" class="btn btn-danger btn-action" 
                                    onclick="handleUser('delete', <?php echo $user['id']; ?>)">
                                <i class="fas fa-trash me-1"></i>Delete
                            </button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function handleUser(action, userId, currentRole) {
            if (action === 'delete') {
                if (!confirm('Are you sure you want to delete this user? This action cannot be undone.')) {
                    return;
                }
            } else if (action === 'change_role') {
                if (!confirm(`Are you sure you want to change this user's role from ${currentRole} to ${currentRole === 'admin' ? 'user' : 'admin'}?`)) {
                    return;
                }
            }

            fetch('users.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `action=${action}&user_id=${userId}&role=${currentRole}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    location.reload();
                } else {
                    alert(data.message || 'Error processing request');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Error processing request');
            });
        }
    </script>
</body>
</html> 