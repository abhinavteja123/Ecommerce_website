<?php
$current_page = basename($_SERVER['PHP_SELF']);
$is_admin = isset($_SESSION['role']) && $_SESSION['role'] === 'admin';

// Initialize cart if not exists
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// Calculate total items in cart
$cart_count = array_sum($_SESSION['cart']);
?>
<nav class="navbar navbar-expand-lg navbar-light fixed-top">
    <div class="container">
        <a class="navbar-brand" href="<?php echo $is_admin ? '/admin/index.php' : '/index.php'; ?>">
            <i class="fas fa-laptop"></i> TechStore<?php echo $is_admin ? ' Admin' : ''; ?>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <?php if ($is_admin): ?>
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link <?php echo $current_page === 'index.php' ? 'active' : ''; ?>" href="/admin/index.php">Dashboard</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo $current_page === 'products.php' ? 'active' : ''; ?>" href="/admin/products.php">Products</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo $current_page === 'orders.php' ? 'active' : ''; ?>" href="/admin/orders.php">Orders</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo $current_page === 'users.php' ? 'active' : ''; ?>" href="/admin/users.php">Users</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo $current_page === 'messages.php' ? 'active' : ''; ?>" href="/admin/messages.php">Messages</a>
                    </li>
                </ul>
            <?php else: ?>
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link <?php echo $current_page === 'index.php' ? 'active' : ''; ?>" href="/index.php">Home</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo $current_page === 'products.php' ? 'active' : ''; ?>" href="/products.php">Products</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo $current_page === 'brands.php' ? 'active' : ''; ?>" href="/brands.php">Brands</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo $current_page === 'categories.php' ? 'active' : ''; ?>" href="/categories.php">Categories</a>
                    </li>
                </ul>
            <?php endif; ?>
            <?php if (!$is_admin): ?>
                <div class="search-container">
                    <input type="text" id="search-input" class="search-input" placeholder="Search products and brands...">
                    <div id="search-results" class="search-results"></div>
                </div>
            <?php endif; ?>
            <ul class="navbar-nav">
                <?php if (!$is_admin): ?>
                    <li class="nav-item">
                        <a class="nav-link <?php echo $current_page === 'cart.php' ? 'active' : ''; ?>" href="/cart.php">
                            <i class="fas fa-shopping-cart"></i> Cart
                            <?php if ($cart_count > 0): ?>
                                <span class="badge bg-primary rounded-pill cart-count"><?php echo $cart_count; ?></span>
                            <?php endif; ?>
                        </a>
                    </li>
                <?php endif; ?>
                <?php if (isset($_SESSION['user_id'])): ?>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="fas fa-user"></i> <?php echo htmlspecialchars($_SESSION['username']); ?>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <?php if (!$is_admin): ?>
                                <li><a class="dropdown-item <?php echo $current_page === 'profile.php' ? 'active' : ''; ?>" href="/profile.php">Profile</a></li>
                                <li><a class="dropdown-item <?php echo $current_page === 'orders.php' ? 'active' : ''; ?>" href="/orders.php">Orders</a></li>
                            <?php endif; ?>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="/logout.php">Logout</a></li>
                        </ul>
                    </li>
                <?php else: ?>
                    <li class="nav-item">
                        <a class="nav-link <?php echo $current_page === 'login.php' ? 'active' : ''; ?>" href="/login.php">Login</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo $current_page === 'register.php' ? 'active' : ''; ?>" href="/register.php">Register</a>
                    </li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>

<style>
.navbar {
    background-color: rgba(255, 255, 255, 0.8);
    backdrop-filter: blur(10px);
    -webkit-backdrop-filter: blur(10px);
    box-shadow: 0 1px 0 rgba(0, 0, 0, 0.1);
    transition: all 0.3s ease;
}

.navbar .search-container {
    max-width: 400px;
    margin: 0 1rem;
}

.navbar .search-input {
    width: 100%;
    padding: 0.5rem 1rem;
    border: 1px solid #dee2e6;
    border-radius: 20px;
    font-size: 0.875rem;
    transition: all 0.3s ease;
}

.navbar .search-input:focus {
    outline: none;
    border-color: #007bff;
    box-shadow: 0 0 0 0.2rem rgba(0, 123, 255, 0.25);
}

.navbar .search-results {
    position: absolute;
    top: 100%;
    left: 0;
    right: 0;
    margin-top: 0.5rem;
}

.navbar-brand {
    font-weight: 600;
    color: #1d1d1f;
}

.nav-link {
    color: #1d1d1f;
    font-weight: 500;
    padding: 0.5rem 1rem;
    transition: color 0.3s ease;
}

.nav-link.btn-link {
    border: none;
    background: none;
    text-decoration: none;
    padding: 0.5rem 1rem;
    margin: 0;
}

.nav-link.btn-link:focus {
    box-shadow: none;
}

.nav-link:hover {
    color: #007bff;
}

.nav-link.active {
    color: #007bff;
}

.dropdown-menu {
    border: none;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
    border-radius: 10px;
    padding: 0.5rem;
    margin-top: 0.5rem;
}

.dropdown-item {
    padding: 0.5rem 1rem;
    border-radius: 8px;
    transition: all 0.3s ease;
}

.dropdown-item:hover {
    background-color: #f8f9fa;
}

.dropdown-item.active {
    background-color: #007bff;
    color: white;
}

.badge {
    font-size: 0.7rem;
    padding: 0.25rem 0.5rem;
}

@media (max-width: 991.98px) {
    .navbar-collapse {
        background-color: rgba(255, 255, 255, 0.95);
        padding: 1rem;
        border-radius: 10px;
        margin-top: 1rem;
    }
}
</style>

<script>
// Function to update cart count in navbar
function updateCartCount(count) {
    const cartBadge = document.querySelector('.navbar .cart-count');
    const cartLink = document.querySelector('.navbar .nav-link[href="cart.php"]');
    
    if (count > 0) {
        if (cartBadge) {
            cartBadge.textContent = count;
        } else if (cartLink) {
            cartLink.innerHTML = `<i class="fas fa-shopping-cart"></i> Cart <span class="badge bg-primary rounded-pill cart-count">${count}</span>`;
        }
    } else {
        if (cartBadge) {
            cartBadge.remove();
        } else if (cartLink) {
            cartLink.innerHTML = '<i class="fas fa-shopping-cart"></i> Cart';
        }
    }
}

// Initialize dropdowns when the DOM is loaded
document.addEventListener('DOMContentLoaded', function() {
    var dropdownElementList = [].slice.call(document.querySelectorAll('.dropdown-toggle'));
    dropdownElementList.forEach(function(element) {
        new bootstrap.Dropdown(element);
    });
});
</script> 