<?php
session_start();
require_once 'config/database.php';

// Get search parameters
$query = isset($_GET['query']) ? trim($_GET['query']) : '';
$category_id = isset($_GET['category']) ? (int)$_GET['category'] : null;
$brand_id = isset($_GET['brand']) ? (int)$_GET['brand'] : null;
$sort = isset($_GET['sort']) ? $_GET['sort'] : 'newest';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$per_page = 12;

// Build base query
$base_query = "SELECT p.id, p.name, p.description, p.price, p.image, p.stock, p.created_at, 
                      b.name as brand_name, c.name as category_name 
               FROM (SELECT DISTINCT id FROM products) unique_products
               JOIN products p ON unique_products.id = p.id
               JOIN brands b ON p.brand_id = b.id 
               JOIN categories c ON p.category_id = c.id 
               WHERE 1=1";
$params = [];

// Add search conditions
if (!empty($query)) {
    $base_query .= " AND (p.name LIKE ? OR p.description LIKE ? OR b.name LIKE ?)";
    $search_term = "%{$query}%";
    $params = array_merge($params, [$search_term, $search_term, $search_term]);
}

// Add category filter
if ($category_id) {
    $base_query .= " AND p.category_id = ?";
    $params[] = $category_id;
}

// Add brand filter
if ($brand_id) {
    $base_query .= " AND p.brand_id = ?";
    $params[] = $brand_id;
}

// Add sorting
switch ($sort) {
    case 'price_low':
        $base_query .= " ORDER BY p.price ASC";
        break;
    case 'price_high':
        $base_query .= " ORDER BY p.price DESC";
        break;
    case 'name':
        $base_query .= " ORDER BY p.name ASC";
        break;
    default:
        $base_query .= " ORDER BY p.created_at DESC";
}

// Get total count for pagination
$count_query = "SELECT COUNT(DISTINCT p.id) FROM products p 
                JOIN brands b ON p.brand_id = b.id 
                JOIN categories c ON p.category_id = c.id 
                WHERE 1=1";
$count_params = [];

if (!empty($query)) {
    $count_query .= " AND (p.name LIKE ? OR p.description LIKE ? OR b.name LIKE ?)";
    $count_params = array_merge($count_params, [$search_term, $search_term, $search_term]);
}

if ($category_id) {
    $count_query .= " AND p.category_id = ?";
    $count_params[] = $category_id;
}

if ($brand_id) {
    $count_query .= " AND p.brand_id = ?";
    $count_params[] = $brand_id;
}

$stmt = $pdo->prepare($count_query);
$stmt->execute($count_params);
$total_products = $stmt->fetchColumn();
$total_pages = ceil($total_products / $per_page);

// Ensure page number is valid
if ($page < 1) $page = 1;
if ($page > $total_pages && $total_pages > 0) $page = $total_pages;

// Add pagination
$offset = ($page - 1) * $per_page;
$base_query .= " LIMIT $per_page OFFSET $offset";

// Get products
$stmt = $pdo->prepare($base_query);
$stmt->execute($params);
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get brands for filter
$stmt = $pdo->query("SELECT * FROM brands ORDER BY name");
$brands = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get categories for filter
$stmt = $pdo->query("SELECT * FROM categories ORDER BY name");
$categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Search Results - TechStore</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
    <style>
        .search-section {
            padding-top: 100px;
        }
        .product-card {
            height: 100%;
            display: flex;
            flex-direction: column;
        }
        .product-card .card-img-top {
            height: 200px;
            object-fit: cover;
        }
        .product-card .card-body {
            flex-grow: 1;
            display: flex;
            flex-direction: column;
        }
        .product-card .card-text {
            flex-grow: 1;
        }
    </style>
</head>
<body>
    <?php include 'includes/navbar.php'; ?>

    <div class="container search-section">
        <div class="row">
            <!-- Search Info -->
            <div class="col-12 mb-4">
                <h1>Search Results</h1>
                <?php if (!empty($query)): ?>
                    <p class="lead">Showing results for "<?php echo htmlspecialchars($query); ?>"</p>
                <?php endif; ?>
                <?php if ($category_id): ?>
                    <?php 
                    $stmt = $pdo->prepare("SELECT name FROM categories WHERE id = ?");
                    $stmt->execute([$category_id]);
                    $category = $stmt->fetch(PDO::FETCH_ASSOC);
                    ?>
                    <p class="lead">Category: <?php echo htmlspecialchars($category['name']); ?></p>
                <?php endif; ?>
            </div>

            <!-- Filters -->
            <div class="col-md-3">
                <div class="filter-section">
                    <h5 class="mb-4">Filters</h5>
                    
                    <!-- Brand Filter -->
                    <div class="mb-4">
                        <h6>Brand</h6>
                        <div class="list-group">
                            <a href="?<?php echo http_build_query(array_merge($_GET, ['brand' => null, 'page' => 1])); ?>" 
                               class="list-group-item list-group-item-action <?php echo !$brand_id ? 'active' : ''; ?>">
                                All Brands
                            </a>
                            <?php foreach ($brands as $brand): ?>
                            <a href="?<?php echo http_build_query(array_merge($_GET, ['brand' => $brand['id'], 'page' => 1])); ?>" 
                               class="list-group-item list-group-item-action <?php echo $brand_id == $brand['id'] ? 'active' : ''; ?>">
                                <?php echo htmlspecialchars($brand['name']); ?>
                            </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    
                    <!-- Category Filter -->
                    <div class="mb-4">
                        <h6>Category</h6>
                        <div class="list-group">
                            <a href="?<?php echo http_build_query(array_merge($_GET, ['category' => null, 'page' => 1])); ?>" 
                               class="list-group-item list-group-item-action <?php echo !$category_id ? 'active' : ''; ?>">
                                All Categories
                            </a>
                            <?php foreach ($categories as $cat): ?>
                            <a href="?<?php echo http_build_query(array_merge($_GET, ['category' => $cat['id'], 'page' => 1])); ?>" 
                               class="list-group-item list-group-item-action <?php echo $category_id == $cat['id'] ? 'active' : ''; ?>">
                                <?php echo htmlspecialchars($cat['name']); ?>
                            </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    
                    <!-- Sort Options -->
                    <div class="mb-4">
                        <h6>Sort By</h6>
                        <div class="list-group">
                            <a href="?<?php echo http_build_query(array_merge($_GET, ['sort' => 'newest', 'page' => 1])); ?>" 
                               class="list-group-item list-group-item-action <?php echo $sort === 'newest' ? 'active' : ''; ?>">
                                Newest
                            </a>
                            <a href="?<?php echo http_build_query(array_merge($_GET, ['sort' => 'price_low', 'page' => 1])); ?>" 
                               class="list-group-item list-group-item-action <?php echo $sort === 'price_low' ? 'active' : ''; ?>">
                                Price: Low to High
                            </a>
                            <a href="?<?php echo http_build_query(array_merge($_GET, ['sort' => 'price_high', 'page' => 1])); ?>" 
                               class="list-group-item list-group-item-action <?php echo $sort === 'price_high' ? 'active' : ''; ?>">
                                Price: High to Low
                            </a>
                            <a href="?<?php echo http_build_query(array_merge($_GET, ['sort' => 'name', 'page' => 1])); ?>" 
                               class="list-group-item list-group-item-action <?php echo $sort === 'name' ? 'active' : ''; ?>">
                                Name
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Products -->
            <div class="col-md-9">
                <?php if (empty($products)): ?>
                    <div class="alert alert-info">
                        No products found matching your search criteria.
                    </div>
                <?php else: ?>
                    <div class="row">
                        <?php foreach ($products as $product): ?>
                            <div class="col-md-4 mb-4">
                                <div class="card product-card h-100">
                                    <img src="<?php echo htmlspecialchars($product['image']); ?>" 
                                         class="card-img-top" 
                                         alt="<?php echo htmlspecialchars($product['name']); ?>">
                                    <div class="card-body">
                                        <h5 class="card-title"><?php echo htmlspecialchars($product['name']); ?></h5>
                                        <p class="card-text text-muted">
                                            <?php echo htmlspecialchars($product['brand_name']); ?>
                                        </p>
                                        <p class="card-text">
                                            <?php echo htmlspecialchars(substr($product['description'], 0, 100)) . '...'; ?>
                                        </p>
                                        <div class="mt-auto">
                                            <p class="h5 mb-3">$<?php echo number_format($product['price'], 2); ?></p>
                                            <?php if ($product['stock'] > 0): ?>
                                                <span class="badge bg-success mb-2">In Stock</span>
                                            <?php else: ?>
                                                <span class="badge bg-danger mb-2">Out of Stock</span>
                                            <?php endif; ?>
                                            <a href="product.php?id=<?php echo $product['id']; ?>" 
                                               class="btn btn-primary w-100">
                                                View Details
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <!-- Pagination -->
                    <?php if ($total_pages > 1): ?>
                        <nav aria-label="Page navigation" class="mt-4">
                            <ul class="pagination justify-content-center">
                                <?php if ($page > 1): ?>
                                    <li class="page-item">
                                        <a class="page-link" 
                                           href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page - 1])); ?>">
                                            Previous
                                        </a>
                                    </li>
                                <?php endif; ?>
                                
                                <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                                    <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
                                        <a class="page-link" 
                                           href="?<?php echo http_build_query(array_merge($_GET, ['page' => $i])); ?>">
                                            <?php echo $i; ?>
                                        </a>
                                    </li>
                                <?php endfor; ?>
                                
                                <?php if ($page < $total_pages): ?>
                                    <li class="page-item">
                                        <a class="page-link" 
                                           href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page + 1])); ?>">
                                            Next
                                        </a>
                                    </li>
                                <?php endif; ?>
                            </ul>
                        </nav>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <?php include 'includes/footer.php'; ?>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="assets/js/main.js"></script>
</body>
</html>