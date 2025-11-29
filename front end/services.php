<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

require_once 'database.php';

// Get all active services from database
$services = [];
try {
    $stmt = $pdo->query("SELECT * FROM services WHERE is_active = 1 ORDER BY base_price ASC");
    $services = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $services = [];
}

// Get additional services
$additional_services = [];
try {
    $stmt = $pdo->query("SELECT * FROM additional_services WHERE is_active = 1 ORDER BY price ASC");
    $additional_services = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $additional_services = [];
}

// Function to get service icon
function getServiceIcon($serviceName) {
    $icons = [
        'Standard Delivery' => 'shipping-fast',
        'Express Delivery' => 'rocket',
        'Premium Delivery' => 'crown',
        'International Shipping' => 'plane',
        'Secure Packaging' => 'box-open',
        'Warehousing' => 'warehouse'
    ];
    return $icons[$serviceName] ?? 'shipping-fast';
}

// RED COLOR FOR ALL CARDS (same as Premium Delivery)
function getServiceColor($serviceName) {
    return '#ef4444'; // Fixed red – no more per-service colors
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Our Services - Elite Courier</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="style.css">
    <style>
        :root { --primary: #ef4444; }

        .service-stats, .comparison-table, .additional-services {
            background: rgba(255,255,255,0.95);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(239,68,68,0.2);
            border-radius: 15px;
            padding: 1.5rem 2rem;
            margin: 2rem 0;
        }

        .stat-badge {
            background: linear-gradient(135deg, #f87171 0%, #ef4444 50%, #dc2626 100%);
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-weight: 600;
        }

        .service-card {
            background: rgba(255,255,255,0.95);
            border-radius: 15px;
            padding: 2rem;
            height: 100%;
            border: 1px solid rgba(239,68,68,0.1);
            transition: all 0.3s ease;
            position: relative;
        }

        .service-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 15px 40px rgba(239,68,68,0.15);
        }

        .service-icon { font-size: 3rem; margin-bottom: 1rem; display: block; color: #ef4444; }
        .service-title { font-size: 1.5rem; font-weight: 700; margin-bottom: 1rem; color: #333; }
        .service-price { font-size: 2rem; font-weight: 700; margin-bottom: 1rem; color: #ef4444; }
        .service-description { color: #666; line-height: 1.6; margin-bottom: 1.5rem; }

        .service-features { list-style: none; padding: 0; margin-bottom: 1.5rem; }
        .service-features li {
            padding: 0.5rem 0;
            border-bottom: 1px solid rgba(0,0,0,0.05);
        }
        .service-features li:last-child { border-bottom: none; }
        .service-features i { color: #ef4444; }

        .service-cta {
            background: linear-gradient(135deg, rgba(239,68,68,0.1), rgba(239,68,68,0.05));
            border: 2px solid #ef4444;
            border-radius: 15px;
            padding: 3rem;
            text-align: center;
            margin: 3rem 0;
        }
    </style>
</head>
<body>
    <div class="animated-bg"></div>

    <!-- NAVIGATION (unchanged) -->
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container">
            <a class="navbar-brand" href="index.php">Elite Courier</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item"><a class="nav-link" href="index.php">Home</a></li>
                    <li class="nav-item"><a class="nav-link" href="track.php">Track</a></li>
                    <li class="nav-item"><a class="nav-link active" href="services.php">Services</a></li>
                    <li class="nav-item"><a class="nav-link" href="contact.php">Contact</a></li>
                    <li class="nav-item"><a class="nav-link" href="add.php">Ship</a></li>
                    <?php if (isset($_SESSION['user_id'])): ?>
                        <li class="nav-item"><a class="nav-link" href="dashboard.php"><?php echo htmlspecialchars($_SESSION['user_name']); ?></a></li>
                        <li class="nav-item"><a class="nav-link" href="logout.php">Logout</a></li>
                    <?php else: ?>
                        <li class="nav-item"><a class="nav-link" href="login.php">Login</a></li>
                        
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container">
        <div class="hero-section text-center py-5">
            <h1 class="hero-title">Our Services</h1>
            <p class="hero-subtitle">Comprehensive logistics solutions tailored to your needs</p>

            <div class="service-stats">
                <div class="row text-center">
                    <div class="col-md-3"><span class="stat-badge">200+ Countries</span></div>
                    <div class="col-md-3"><span class="stat-badge">24/7 Delivery</span></div>
                    <div class="col-md-3"><span class="stat-badge">Fully Insured</span></div>
                    <div class="col-md-3"><span class="stat-badge">Premium Support</span></div>
                </div>
            </div>
        </div>

        <!-- MAIN SERVICES - ALL RED NOW -->
        <h2 class="status-title text-center mt-5 mb-4">Our Shipping Services</h2>
        <div class="row">
            <?php if (!empty($services)): ?>
                <?php foreach ($services as $service): ?>
                    <div class="col-lg-4 mb-4">
                        <div class="service-card">
                            <i class="fas fa-<?php echo getServiceIcon($service['name']); ?> service-icon"></i>
                            <h3 class="service-title"><?php echo htmlspecialchars($service['name']); ?></h3>
                            <div class="service-price">
                                $<?php echo number_format($service['base_price'], 2); ?>
                                <small class="text-muted">/shipment</small>
                            </div>
                            <p class="service-description"><?php echo htmlspecialchars($service['description']); ?></p>

                            <ul class="service-features">
                                <?php foreach (explode(',', $service['features']) as $feature): ?>
                                    <li>
                                        <i class="fas fa-check-circle"></i>
                                        <?php echo htmlspecialchars(trim($feature)); ?>
                                    </li>
                                <?php endforeach; ?>
                            </ul>

                            <div class="text-center text-muted small mb-3">
                                <i class="fas fa-clock"></i> <?php echo htmlspecialchars($service['delivery_time']); ?> 
                                &nbsp;|&nbsp; 
                                <i class="fas fa-weight-hanging"></i> Up to <?php echo htmlspecialchars($service['max_weight']); ?> kg
                            </div>

                            <button class="btn btn-luxury w-100"
                                    onclick="selectService('<?php echo $service['name']; ?>', <?php echo $service['base_price']; ?>)"
                                    style="background: linear-gradient(135deg, #ef4444, #dc2626); color:white; border:none;">
                                Select Plan
                            </button>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <!-- fallback cards here if needed -->
            <?php endif; ?>
        </div>

        <div class="service-cta my-5">
            <h2 class="hero-title">Ready to Ship?</h2>
            <p class="hero-subtitle">Choose the perfect service for your needs and get started today</p>
            <div class="mt-4">
                <a href="add.php" class="btn btn-luxury me-3">Create Shipment</a>
                <a href="contact.php" class="btn btn-outline-luxury">Contact Sales</a>
            </div>
        </div>
    </div>

    <footer>
        <!-- your existing footer -->
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function selectService(name, price) {
            sessionStorage.setItem('selectedService', name);
            sessionStorage.setItem('selectedServicePrice', price);
            location.href = 'add.php';
        }
    </script>
</body>
</html>