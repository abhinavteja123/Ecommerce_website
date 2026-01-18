<?php
session_start();
require_once 'config/database.php';

// Get brand ID from URL
$brand_id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);

if (!$brand_id) {
    header('Location: brands.php');
    exit();
}

// Get brand details
$stmt = $pdo->prepare("SELECT * FROM brands WHERE id = ?");
$stmt->execute([$brand_id]);
$brand = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$brand) {
    header('Location: brands.php');
    exit();
}

// Get featured product (most expensive or first product)
$stmt = $pdo->prepare("
    SELECT * FROM products 
    WHERE brand_id = ? 
    ORDER BY price DESC 
    LIMIT 1
");
$stmt->execute([$brand_id]);
$featured_product = $stmt->fetch(PDO::FETCH_ASSOC);

// Get other products from this brand
$stmt = $pdo->prepare("
    SELECT * FROM products 
    WHERE brand_id = ? 
    AND id != ? 
    ORDER BY created_at DESC
");
$stmt->execute([$brand_id, $featured_product['id'] ?? 0]);
$other_products = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<html>
<head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($brand['name']); ?> - TechStore</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
            color: #1d1d1f;
            background-color: #f5f5f7;
            padding-top: 80px;
        }

        .hero-section {
            position: relative;
            min-height: 70vh;
            background: linear-gradient(135deg, #000 0%, #333 100%);
            color: white;
            overflow: hidden;
            margin-bottom: 4rem;
        }

        .hero-background {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-size: cover;
            background-position: center;
            opacity: 0.3;
            filter: blur(5px);
        }

        .hero-content {
            position: relative;
            z-index: 2;
            padding: 4rem 0;
        }

        .featured-product-image {
            max-width: 100%;
            height: auto;
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.3);
            transition: transform 0.3s ease;
        }

        .featured-product-image:hover {
            transform: scale(1.02);
        }

        .product-card {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            height: 100%;
            border: none;
        }

        .product-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.1);
        }

        .product-image {
            height: 250px;
            object-fit: cover;
            width: 100%;
        }

        .product-details {
            padding: 1.5rem;
        }

        .price {
            font-size: 1.25rem;
            font-weight: 600;
            color: #0071e3;
        }

        .btn-primary {
            background-color: #0071e3;
            border: none;
            padding: 0.8rem 2rem;
            font-size: 1rem;
            border-radius: 30px;
            transition: all 0.3s ease;
        }

        .btn-primary:hover {
            background-color: #0077ed;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,113,227,0.3);
        }

        .brand-title {
            font-size: 3.5rem;
            font-weight: 700;
            margin-bottom: 2rem;
        }

        .section-title {
            font-size: 2.5rem;
            font-weight: 600;
            margin-bottom: 3rem;
            color: #1d1d1f;
        }

        .product-title {
            font-size: 1.25rem;
            font-weight: 600;
            margin-bottom: 1rem;
            color: #1d1d1f;
        }

        .product-description {
            color: #86868b;
            margin-bottom: 1.5rem;
            line-height: 1.5;
        }
    </style>
</head>
<body>
    <?php include 'includes/navbar.php'; ?>

    <!-- Hero Section with Featured Product -->
    <section class="hero-section">
        <?php if ($featured_product && $featured_product['image']): ?>
        <div class="hero-background" style="background-image: url('<?php echo htmlspecialchars($featured_product['image']); ?>')"></div>
        <?php endif; ?>
        
        <div class="hero-content">
            <div class="container">
                <div class="row align-items-center">
                    <div class="col-lg-6">
                        <h1 class="brand-title"><?php echo htmlspecialchars($brand['name']); ?></h1>
                        <?php if ($featured_product): ?>
                            <h2 class="h3 mb-4">Featured: <?php echo htmlspecialchars($featured_product['name']); ?></h2>
                            <p class="lead mb-4"><?php echo htmlspecialchars($featured_product['description']); ?></p>
                            <div class="mb-4">
                                <span class="price h2">$<?php echo number_format($featured_product['price'], 2); ?></span>
                            </div>
                            <a href="product.php?id=<?php echo $featured_product['id']; ?>" class="btn btn-primary btn-lg">
                                View Details
                            </a>
                        <?php endif; ?>
                    </div>
                    <?php if ($featured_product && $featured_product['image']): ?>
                    <div class="col-lg-6">
                        <img src="<?php echo htmlspecialchars($featured_product['image']); ?>" 
                             alt="<?php echo htmlspecialchars($featured_product['name']); ?>"
                             class="featured-product-image">
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>

    <!-- Other Products Section -->
    <section class="container mb-5">
        <h2 class="section-title">More from <?php echo htmlspecialchars($brand['name']); ?></h2>
        
        <div class="row g-4">
            <?php foreach ($other_products as $product): ?>
            <div class="col-md-6 col-lg-4">
                <div class="product-card">
                    <?php if ($product['image']): ?>
                    <img src="<?php echo htmlspecialchars($product['image']); ?>" 
                         class="product-image" 
                         alt="<?php echo htmlspecialchars($product['name']); ?>">
                    <?php endif; ?>
                    <div class="product-details">
                        <h3 class="product-title"><?php echo htmlspecialchars($product['name']); ?></h3>
                        <p class="product-description">
                            <?php 
                            $desc = htmlspecialchars($product['description']);
                            echo strlen($desc) > 100 ? substr($desc, 0, 100) . '...' : $desc;
                            ?>
                        </p>
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="price">$<?php echo number_format($product['price'], 2); ?></span>
                            <a href="product.php?id=<?php echo $product['id']; ?>" class="btn btn-primary">
                                View Details
                            </a>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>

            <?php if (empty($other_products)): ?>
            <div class="col-12">
                <div class="alert alert-info">
                    No other products available from this brand at the moment.
                </div>
            </div>
            <?php endif; ?>
        </div>
    </section>

    <?php include 'includes/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>