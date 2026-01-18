<?php
session_start();
require_once 'config/database.php';

// Get all brands with their product counts
$stmt = $pdo->query("
    SELECT b.*, 
           COUNT(DISTINCT p.id) as product_count,
           MIN(p.image) as sample_image
    FROM brands b
    LEFT JOIN products p ON b.id = p.brand_id
    GROUP BY b.id
    ORDER BY b.name
");
$brands = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<html>
<head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Brands - TechStore</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
            color: #1d1d1f;
            background-color: #f5f5f7;
            padding-top: 80px;
        }

        .section {
            padding: 6rem 0;
        }

        .section-title {
            font-size: 2.5rem;
            font-weight: 600;
            margin-bottom: 3rem;
            text-align: center;
        }

        .brand-card {
            transition: transform .3s, box-shadow .3s;
            cursor: pointer;
            height: 100%;
            background: white;
            border: none;
            border-radius: 15px;
            overflow: hidden;
        }

        .brand-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.1);
        }

        .brand-image {
            height: 200px;
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
            position: relative;
        }

        .brand-overlay {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(rgba(0,0,0,0.3), rgba(0,0,0,0.7));
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            text-align: center;
            padding: 20px;
        }

        .brand-content {
            padding: 20px;
        }

        .product-count {
            color: #6c757d;
            font-size: 0.9rem;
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
        }
    </style>
</head>
<body>
    <?php include 'includes/navbar.php'; ?>

    <section class="section">
        <div class="container">
            <h2 class="section-title">Our Brands</h2>
            
            <div class="row g-4">
                <?php foreach ($brands as $brand): ?>
                    <div class="col-md-4">
                        <a href="brand.php?id=<?php echo $brand['id']; ?>" class="text-decoration-none">
                            <div class="brand-card">
                                <div class="brand-image" style="background-image: url('<?php echo $brand['sample_image'] ?? 'assets/images/placeholder.jpg'; ?>')">
                                    <div class="brand-overlay">
                                        <h3><?php echo htmlspecialchars($brand['name']); ?></h3>
                                    </div>
                                </div>
                                <div class="brand-content">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <span class="product-count">
                                            <?php echo $brand['product_count']; ?> Products
                                        </span>
                                        <button class="btn btn-outline-primary btn-sm">
                                            View Collection
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </a>
                    </div>
                <?php endforeach; ?>

                <?php if (empty($brands)): ?>
                    <div class="col-12">
                        <div class="alert alert-info">
                            No brands available at the moment.
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <?php include 'includes/footer.php'; ?>

    <!-- Bootstrap JS -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="assets/js/main.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>