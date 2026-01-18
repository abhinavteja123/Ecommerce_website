<?php
session_start();
require_once '../config/database.php';

// Check if user is admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: /login.php');
    exit();
}

// Handle message actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action']) && isset($_POST['message_id'])) {
        $message_id = filter_var($_POST['message_id'], FILTER_VALIDATE_INT);
        
        if ($message_id) {
            try {
                if ($_POST['action'] === 'mark_read') {
                    $stmt = $pdo->prepare("UPDATE messages SET is_read = 1 WHERE id = ?");
                    if ($stmt->execute([$message_id])) {
                        $_SESSION['success'] = "Message marked as read";
                    }
                } elseif ($_POST['action'] === 'delete') {
                    $stmt = $pdo->prepare("DELETE FROM messages WHERE id = ?");
                    if ($stmt->execute([$message_id])) {
                        $_SESSION['success'] = "Message deleted successfully";
                    }
                }
            } catch (PDOException $e) {
                $_SESSION['error'] = "Error processing request: " . $e->getMessage();
            }
        }
        header('Location: ' . $_SERVER['PHP_SELF']);
        exit();
    }
}

// Get all messages with user information
$stmt = $pdo->query("
    SELECT m.*, u.username, u.email 
    FROM messages m 
    JOIN users u ON m.user_id = u.id 
    ORDER BY m.created_at DESC
");
$messages = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Clear session messages
$success = $_SESSION['success'] ?? null;
$error = $_SESSION['error'] ?? null;
unset($_SESSION['success'], $_SESSION['error']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Messages - Admin Panel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="/assets/css/style.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .message-card {
            transition: transform .2s;
            margin-bottom: 1rem;
        }
        .message-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }
        .message-header {
            background-color: rgba(0,0,0,.03);
            padding: 1rem;
            border-bottom: 1px solid rgba(0,0,0,.125);
        }
        .message-body {
            padding: 1.25rem;
        }
        .unread {
            border-left: 4px solid #0d6efd;
        }
        .message-meta {
            font-size: 0.875rem;
            color: #6c757d;
        }
    </style>
</head>
<body>
    <?php include '../includes/navbar.php'; ?>

    <div class="container mt-5 pt-5">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2>Messages Management</h2>
            <a href="/admin/index.php" class="btn btn-primary">
                <i class="fas fa-arrow-left me-2"></i>Back to Dashboard
            </a>
        </div>

        <?php if ($success): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>

        <div class="row">
            <?php foreach ($messages as $message): ?>
                <div class="col-12">
                    <div class="card message-card <?php echo !$message['is_read'] ? 'unread' : ''; ?>">
                        <div class="message-header d-flex justify-content-between align-items-center">
                            <div>
                                <h5 class="mb-0"><?php echo htmlspecialchars($message['subject']); ?></h5>
                                <div class="message-meta">
                                    From: <?php echo htmlspecialchars($message['username']); ?> 
                                    (<?php echo htmlspecialchars($message['email']); ?>)
                                </div>
                            </div>
                            <div class="message-meta">
                                <?php echo date('M d, Y H:i', strtotime($message['created_at'])); ?>
                            </div>
                        </div>
                        <div class="message-body">
                            <p class="mb-4"><?php echo nl2br(htmlspecialchars($message['message'])); ?></p>
                            <div class="d-flex justify-content-end">
                                <?php if (!$message['is_read']): ?>
                                    <form method="POST" class="me-2">
                                        <input type="hidden" name="message_id" value="<?php echo $message['id']; ?>">
                                        <input type="hidden" name="action" value="mark_read">
                                        <button type="submit" class="btn btn-success btn-sm">
                                            <i class="fas fa-check me-1"></i>Mark as Read
                                        </button>
                                    </form>
                                <?php endif; ?>
                                <form method="POST" onsubmit="return confirm('Are you sure you want to delete this message?');">
                                    <input type="hidden" name="message_id" value="<?php echo $message['id']; ?>">
                                    <input type="hidden" name="action" value="delete">
                                    <button type="submit" class="btn btn-danger btn-sm">
                                        <i class="fas fa-trash me-1"></i>Delete
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
            
            <?php if (empty($messages)): ?>
                <div class="col-12">
                    <div class="alert alert-info">
                        No messages found.
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html> 