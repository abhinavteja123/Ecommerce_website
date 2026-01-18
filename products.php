<?php
session_start();
require_once 'config/database.php';

// Get filters
$brand_id = isset($_GET['brand']) ? (int)$_GET['brand'] : null;
$category_id = isset($_GET['category']) ? (int)$_GET['category'] : null;
$sort = isset($_GET['sort']) ? $_GET['sort'] : 'newest';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$per_page = 12;

// Build base query
$query = "SELECT p.id, p.name, p.description, p.price, p.image, p.stock, p.created_at, 
                 b.name as brand_name, c.name as category_name 
          FROM (SELECT DISTINCT id FROM products) unique_products
          JOIN products p ON unique_products.id = p.id
          JOIN brands b ON p.brand_id = b.id 
          JOIN categories c ON p.category_id = c.id 
          WHERE 1=1";
$params = [];

// Add filters
if ($brand_id) {
    $query .= " AND p.brand_id = ?";
    $params[] = $brand_id;
}

if ($category_id) {
    $query .= " AND p.category_id = ?";
    $params[] = $category_id;
}

// Add sorting
switch ($sort) {
    case 'price_low':
        $query .= " ORDER BY p.price ASC";
        break;
    case 'price_high':
        $query .= " ORDER BY p.price DESC";
        break;
    case 'name':
        $query .= " ORDER BY p.name ASC";
        break;
    default:
        $query .= " ORDER BY p.created_at DESC";
}

// Get total count for pagination
$count_query = "SELECT COUNT(DISTINCT p.id) FROM products p 
                JOIN brands b ON p.brand_id = b.id 
                JOIN categories c ON p.category_id = c.id 
                WHERE 1=1";
$count_params = [];

if ($brand_id) {
    $count_query .= " AND p.brand_id = ?";
    $count_params[] = $brand_id;
}

if ($category_id) {
    $count_query .= " AND p.category_id = ?";
    $count_params[] = $category_id;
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
$query .= " LIMIT $per_page OFFSET $offset";

// Get products
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Debug information (you can remove this after testing)
error_log("Total Products: " . $total_products);
error_log("Total Pages: " . $total_pages);
error_log("Current Page: " . $page);
error_log("Products Count: " . count($products));

// Get brands for filter
$stmt = $pdo->query("SELECT * FROM brands ORDER BY name");
$brands = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get categories for filter
$stmt = $pdo->query("SELECT * FROM categories ORDER BY name");
$categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<html>
<head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Products - TechStore</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            padding-top: 76px;
            background-color: #f8f9fa;
        }
        .filter-section {
            background-color: #ffffff;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 30px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .product-card {
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            border: none;
            border-radius: 15px;
            overflow: hidden;
            background-color: #ffffff;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            height: 100%;
        }
        .product-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.1);
        }
        .product-image {
            height: 200px;
            object-fit: contain;
            background-color: #f8f9fa;
            border-radius: 10px;
            padding: 1rem;
            width: 100%;
        }
        .card-body {
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            height: calc(100% - 200px);
        }
        .card-title {
            font-size: 1.1rem;
            margin-bottom: 0.5rem;
        }
        .card-text {
            margin-bottom: 0.5rem;
        }
        .price {
            font-weight: 600;
            color: #000;
            margin-top: auto;
        }
        .pagination .page-link {
            border-radius: 20px;
            margin: 0 5px;
            border: none;
            color: #007bff;
        }
        .pagination .page-item.active .page-link {
            background-color: #007bff;
            border-color: #007bff;
        }
        .btn-outline-primary {
            border-radius: 20px;
            padding: 0.5rem 1.5rem;
            transition: all 0.3s ease;
        }
        .btn-outline-primary:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 8px rgba(0, 123, 255, 0.2);
        }
        .list-group-item {
            border: none;
            padding: 0.75rem 1.25rem;
            transition: all 0.3s ease;
        }
        .list-group-item:hover {
            background-color: #f8f9fa;
        }
        .list-group-item.active {
            background-color: #007bff;
            border-color: #007bff;
        }
    </style>
</head>
<body>
    <?php include 'includes/navbar.php'; ?>

    <div class="container py-5">
        <div class="row">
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
                    <div>
                        <h6>Sort By</h6>
                        <div class="list-group">
                            <a href="?<?php echo http_build_query(array_merge($_GET, ['sort' => 'newest', 'page' => 1])); ?>" 
                               class="list-group-item list-group-item-action <?php echo $sort == 'newest' ? 'active' : ''; ?>">
                                Newest First
                            </a>
                            <a href="?<?php echo http_build_query(array_merge($_GET, ['sort' => 'price_low', 'page' => 1])); ?>" 
                               class="list-group-item list-group-item-action <?php echo $sort == 'price_low' ? 'active' : ''; ?>">
                                Price: Low to High
                            </a>
                            <a href="?<?php echo http_build_query(array_merge($_GET, ['sort' => 'price_high', 'page' => 1])); ?>" 
                               class="list-group-item list-group-item-action <?php echo $sort == 'price_high' ? 'active' : ''; ?>">
                                Price: High to Low
                            </a>
                            <a href="?<?php echo http_build_query(array_merge($_GET, ['sort' => 'name', 'page' => 1])); ?>" 
                               class="list-group-item list-group-item-action <?php echo $sort == 'name' ? 'active' : ''; ?>">
                                Name: A to Z
                            </a>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Products -->
            <div class="col-md-9">
                <div class="row">
                    <?php if (empty($products)): ?>
                        <div class="col-12 text-center py-5">
                            <h4>No products found</h4>
                            <p>Try adjusting your filters</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($products as $product): ?>
                        <div class="col-md-3 mb-4">
                            <a href="product.php?id=<?php echo $product['id']; ?>" class="text-decoration-none">
                                <div class="card product-card h-100">
                                    <img src="<?php echo htmlspecialchars($product['image']); ?>" 
                                         class="card-img-top product-image" 
                                         alt="<?php echo htmlspecialchars($product['name']); ?>">
                                    <div class="card-body">
                                        <h5 class="card-title"><?php echo htmlspecialchars($product['name']); ?></h5>
                                        <p class="card-text text-muted"><?php echo htmlspecialchars($product['brand_name']); ?></p>
                                        <p class="card-text price">$<?php echo number_format($product['price'], 2); ?></p>
                                    </div>
                                </div>
                            </a>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
                
                <!-- Pagination -->
                <?php if ($total_pages > 1): ?>
                <nav aria-label="Page navigation" class="mt-4">
                    <ul class="pagination justify-content-center">
                        <li class="page-item <?php echo $page <= 1 ? 'disabled' : ''; ?>">
                            <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page - 1])); ?>">Previous</a>
                        </li>
                        
                        <?php 
                        $start_page = max(1, $page - 2);
                        $end_page = min($total_pages, $page + 2);
                        
                        if ($start_page > 1) {
                            echo '<li class="page-item"><a class="page-link" href="?' . http_build_query(array_merge($_GET, ['page' => 1])) . '">1</a></li>';
                            if ($start_page > 2) {
                                echo '<li class="page-item disabled"><span class="page-link">...</span></li>';
                            }
                        }
                        
                        for ($i = $start_page; $i <= $end_page; $i++): 
                        ?>
                        <li class="page-item <?php echo $page == $i ? 'active' : ''; ?>">
                            <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $i])); ?>"><?php echo $i; ?></a>
                        </li>
                        <?php endfor; 
                        
                        if ($end_page < $total_pages) {
                            if ($end_page < $total_pages - 1) {
                                echo '<li class="page-item disabled"><span class="page-link">...</span></li>';
                            }
                            echo '<li class="page-item"><a class="page-link" href="?' . http_build_query(array_merge($_GET, ['page' => $total_pages])) . '">' . $total_pages . '</a></li>';
                        }
                        ?>
                        
                        <li class="page-item <?php echo $page >= $total_pages ? 'disabled' : ''; ?>">
                            <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page + 1])); ?>">Next</a>
                        </li>
                    </ul>
                </nav>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <?php include 'includes/footer.php'; ?>

    <!-- jQuery (needed for some Bootstrap features) -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <!-- Bootstrap Bundle with Popper -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- Custom JavaScript -->
    <script src="assets/js/main.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html> 