<?php
session_start();
require_once 'config/database.php';
?>
<html>
<head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TechStore - Premium Tech Products</title>
    <link rel="icon" type="image/svg+xml" href="favicon.svg">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            padding-top: 76px;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            background-color: #f8f9fa;
        }

        .hero-section {
            position: relative;
            height: 100vh;
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
            text-align: center;
            color: #fff;
        }

        .hero-video {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            object-fit: cover;
            z-index: -1;
        }

        .hero-overlay {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            z-index: 0;
        }

        .hero-content {
            position: relative;
            z-index: 1;
            max-width: 800px;
            padding: 0 20px;
        }

        .hero-title {
            font-size: 4rem;
            font-weight: 600;
            margin-bottom: 1.5rem;
            opacity: 0;
            transform: translateY(20px);
            animation: fadeInUp 1s ease forwards;
        }

        .hero-subtitle {
            font-size: 1.5rem;
            margin-bottom: 2rem;
            opacity: 0;
            transform: translateY(20px);
            animation: fadeInUp 1s ease 0.3s forwards;
        }

        .btn-hero {
            padding: 1rem 2rem;
            font-size: 1.2rem;
            border-radius: 30px;
            transition: all 0.3s ease;
            opacity: 0;
            transform: translateY(20px);
            animation: fadeInUp 1s ease 0.6s forwards;
        }

        .btn-hero:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.2);
        }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .feature-section {
            padding: 5rem 0;
        }

        .feature-card {
            background: #fff;
            border-radius: 20px;
            padding: 2rem;
            text-align: center;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            height: 100%;
        }

        .feature-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
        }

        .feature-icon {
            font-size: 3rem;
            color: #007bff;
            margin-bottom: 1.5rem;
        }

        .section-title {
            font-size: 2.5rem;
            font-weight: 600;
            margin-bottom: 3rem;
            text-align: center;
        }

        .product-card {
            height: 100%;
            display: flex;
            flex-direction: column;
            background: #ffffff;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
            transition: transform 0.3s ease;
        }

        .product-card:hover {
            transform: translateY(-5px);
        }

        .card-img-top {
            width: 100%;
            height: 250px;
            object-fit: contain;
            background-color: #f8f9fa;
            padding: 1rem;
        }

        .card-body {
            padding: 1.5rem;
            display: flex;
            flex-direction: column;
            flex-grow: 1;
        }

        .card-title {
            padding: 0.5rem 0;
            margin-bottom: 0.5rem;
            font-size: 1.1rem;
            line-height: 1.4;
        }

        .card-text {
            padding: 0.5rem 0;
            color: #6c757d;
        }

        .price {
            color: #0071e3;
            font-weight: 600;
            padding: 0.5rem 0;
        }

        .btn-primary {
            padding: 0.75rem 1.5rem;
            margin-top: auto;
            width: auto;
            min-width: 120px;
            border-radius: 20px;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0, 123, 255, 0.2);
        }

        .card-body .d-flex {
            margin-top: auto;
            padding-top: 1rem;
        }

        .row {
            display: flex;
            flex-wrap: wrap;
        }

        .row > [class*='col-'] {
            display: flex;
            flex-direction: column;
        }
    </style>
</head>
<body>
    <?php include 'includes/navbar.php'; ?>

    <section class="hero-section">
        <video class="hero-video" autoplay muted loop>
            <source src="assets/videos/hero.mp4" type="video/mp4">
        </video>
        <div class="hero-overlay"></div>
        <div class="hero-content">
            <h1 class="hero-title">Welcome to TechStore</h1>
            <p class="hero-subtitle">Discover the latest in technology with our premium selection of products</p>
            <a href="products.php" class="btn btn-light btn-hero">Explore Products</a>
        </div>
    </section>

    <!-- Featured Products Section -->
    <section class="py-5">
        <div class="container">
            <h2 class="text-center mb-5">Featured Products</h2>
            <div class="row">
                <?php
                // Get featured products
                $stmt = $pdo->query("SELECT p.*, b.name as brand_name, c.name as category_name 
                                   FROM products p 
                                   JOIN brands b ON p.brand_id = b.id 
                                   JOIN categories c ON p.category_id = c.id 
                                   ORDER BY p.created_at DESC LIMIT 6");
                $featured_products = $stmt->fetchAll(PDO::FETCH_ASSOC);

                foreach ($featured_products as $product): ?>
                    <div class="col-md-4 mb-4">
                        <a href="product.php?id=<?php echo $product['id']; ?>" class="text-decoration-none">
                            <div class="card h-100">
                                <img src="<?php echo htmlspecialchars($product['image']); ?>" class="card-img-top" alt="<?php echo htmlspecialchars($product['name']); ?>">
                                <div class="card-body">
                                    <h5 class="card-title"><?php echo htmlspecialchars($product['name']); ?></h5>
                                    <p class="card-text"><?php echo htmlspecialchars($product['description']); ?></p>
                                    <p class="card-text"><strong>$<?php echo number_format($product['price'], 2); ?></strong></p>
                                </div>
                            </div>
                        </a>
                    </div>
                <?php endforeach; ?>
            </div>
            <div class="text-center mt-4">
                <a href="products.php" class="btn btn-outline-primary">View All Products</a>
            </div>
        </div>
    </section>

    <!-- Brands Section -->
    <section class="py-5 bg-light">
        <div class="container">
            <h2 class="text-center mb-5">Our Brands</h2>
            <div class="row">
                <?php
                // Get all brands
                $stmt = $pdo->query("SELECT * FROM brands ORDER BY name");
                $brands = $stmt->fetchAll(PDO::FETCH_ASSOC);

                foreach ($brands as $brand): ?>
                    <div class="col-md-3 col-6 mb-4">
                        <div class="brand-card">
                            <a href="brand.php?id=<?php echo $brand['id']; ?>" class="text-decoration-none">
                                <div class="card h-100">
                                    <div class="card-body text-center">
                                        <h5 class="card-title"><?php echo htmlspecialchars($brand['name']); ?></h5>
                                        <?php if (!empty($brand['logo'])): ?>
                                            <img src="<?php echo htmlspecialchars($brand['logo']); ?>" 
                                                 alt="<?php echo htmlspecialchars($brand['name']); ?>" 
                                                 class="img-fluid mb-3">
                                        <?php endif; ?>
                                        <p class="card-text small text-muted"><?php echo htmlspecialchars($brand['description'] ?? ''); ?></p>
                                    </div>
                                </div>
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html> 