<?php
session_start();

// Remove the redirect - allow guests to view the home page
// if (!isset($_SESSION['user_id'])) { 
//     header("Location: login.php");
//     exit();
// }

require_once 'database.php';

// Get featured services from database
$featured_services = [];
try {
    $stmt = $pdo->query("SELECT * FROM services WHERE is_active = 1 LIMIT 3");
    $featured_services = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $featured_services = [];
}

// Get statistics
$total_shipments = 0;
$active_shipments = 0;
try {
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM shipments");
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    $total_shipments = $result['total'] ?? 0;
    
    $stmt = $pdo->query("SELECT COUNT(*) as active FROM shipments WHERE status IN ('pending', 'in_transit', 'out_for_delivery')");
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    $active_shipments = $result['active'] ?? 0;
} catch (PDOException $e) {
    // Continue with default values
}

// Function definition moved before usage
function getServiceIcon($serviceName) {
    $icons = [
        'Standard Delivery' => 'shipping-fast',
        'Express Delivery' => 'rocket',
        'Premium Delivery' => 'crown',
        'Secure Packaging' => 'box-open',
        'Worldwide Coverage' => 'map-marked-alt'
    ];
    
    return $icons[$serviceName] ?? 'shipping-fast';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Elite Courier - Premium Delivery Services</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="style.css">
    <style>
        /* Fix Service Card Layout */
        .service-card {
            height: 100%;
            display: flex;
            flex-direction: column;
        }

        .service-description {
            flex-grow: 1;
        }

        .service-icon {
            transition: transform 0.3s ease;
        }

        .service-card:hover .service-icon {
            transform: scale(1.1);
        }

        /* Ensure testimonials display properly */
        .testimonials {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
            gap: 2rem;
            margin-top: 2rem;
        }

        @media (max-width: 768px) {
            .testimonials {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="animated-bg"></div>

    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <i class="fas fa-shipping-fast"></i> Elite Courier
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link active" href="index.php">Home</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="track.php">Track</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="services.php">Services</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="contact.php">Contact</a>
                    </li>
                    <?php if (isset($_SESSION['user_id'])): ?>
                        <li class="nav-item">
                            <a class="nav-link" href="add.php">Ship</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="dashboard.php">
                                <i class="fas fa-user-circle"></i> <?php echo htmlspecialchars($_SESSION['user_name']); ?>
                            </a>
                        </li>
<a class="nav-link" href="logout.php">
    <i class="fas fa-sign-out-alt"></i> Logout
</a>
                    <?php else: ?>
                        <li class="nav-item">
                            <a class="nav-link" href="login.php">
                                <i class="fas fa-sign-in-alt"></i> Login
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="register.php">
                                <i class="fas fa-user-plus"></i> Register
                            </a>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container">
        <div class="hero-section">
            <h1 class="hero-title">Premium Courier Services</h1>
            <p class="hero-subtitle">Experience luxury in every delivery with our world-class logistics solutions</p>
            
            <!-- Quick Stats -->
            <div class="row justify-content-center mb-5">
                <div class="col-md-8">
                    <div class="stats-card">
                        <div class="row text-center">
                            <div class="col-md-4">
                                <div class="stat-item">
                                    <h3 class="stat-number"><?php echo number_format($total_shipments + 1250); ?></h3>
                                    <p class="stat-label">Total Deliveries</p>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="stat-item">
                                    <h3 class="stat-number"><?php echo number_format($active_shipments + 42); ?></h3>
                                    <p class="stat-label">Active Shipments</p>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="stat-item">
                                    <h3 class="stat-number">98%</h3>
                                    <p class="stat-label">Success Rate</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="feature-icons">
                <div class="feature-icon">
                    <i class="fas fa-shipping-fast"></i>
                    <p>Fast Delivery</p>
                </div>
                <div class="feature-icon">
                    <i class="fas fa-shield-alt"></i>
                    <p>Secure Handling</p>
                </div>
                <div class="feature-icon">
                    <i class="fas fa-globe"></i>
                    <p>Global Network</p>
                </div>
                <div class="feature-icon">
                    <i class="fas fa-headset"></i>
                    <p>24/7 Support</p>
                </div>
            </div>

            <!-- Quick Action Buttons -->
            <div class="quick-actions mt-4">
                <a href="track.php" class="btn btn-luxury me-3">
                    <i class="fas fa-search"></i> Track Package
                </a>
                <?php if (isset($_SESSION['user_id'])): ?>
                    <a href="add.php" class="btn btn-outline-luxury">
                        <i class="fas fa-paper-plane"></i> Create Shipment
                    </a>
                <?php else: ?>
                    <a href="login.php" class="btn btn-outline-luxury">
                        <i class="fas fa-sign-in-alt"></i> Get Started
                    </a>
                <?php endif; ?>
            </div>
        </div>

        <!-- Featured Services -->
        <div class="row mt-5">
            <?php if (!empty($featured_services)): ?>
                <?php foreach ($featured_services as $service): ?>
                    <div class="col-md-4 mb-4">
                        <div class="service-card">
                            <i class="fas fa-<?php echo htmlspecialchars(getServiceIcon($service['name'])); ?> service-icon"></i>
                            <h3 class="service-title"><?php echo htmlspecialchars($service['name']); ?></h3>
                            <p class="service-description"><?php echo htmlspecialchars($service['description']); ?></p>
                            <div class="service-price">$<?php echo number_format($service['base_price'], 2); ?></div>
                            <ul class="service-features">
                                <?php
                                $features = explode(',', $service['features']);
                                foreach ($features as $feature):
                                ?>
                                    <li><i class="fas fa-check-circle"></i> <?php echo htmlspecialchars(trim($feature)); ?></li>
                                <?php endforeach; ?>
                            </ul>
                            <a href="services.php" class="btn btn-luxury mt-3">Learn More</a>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <!-- Fallback services if database is empty -->
                <div class="col-md-4 mb-4">
                    <div class="service-card">
                        <i class="fas fa-rocket service-icon"></i>
                        <h3 class="service-title">Express Delivery</h3>
                        <p class="service-description">Same-day and next-day delivery options for urgent shipments with real-time tracking.</p>
                        <div class="service-price">$49.99</div>
                        <ul class="service-features">
                            <li><i class="fas fa-check-circle"></i> Real-time tracking</li>
                            <li><i class="fas fa-check-circle"></i> Priority handling</li>
                            <li><i class="fas fa-check-circle"></i> Up to 100 lbs</li>
                        </ul>
                        <a href="services.php" class="btn btn-luxury mt-3">Learn More</a>
                    </div>
                </div>
                <div class="col-md-4 mb-4">
                    <div class="service-card">
                        <i class="fas fa-box-open service-icon"></i>
                        <h3 class="service-title">Secure Packaging</h3>
                        <p class="service-description">Premium packaging solutions to ensure your items arrive in perfect condition.</p>
                        <div class="service-price">$19.99</div>
                        <ul class="service-features">
                            <li><i class="fas fa-check-circle"></i> Premium materials</li>
                            <li><i class="fas fa-check-circle"></i> Custom packaging</li>
                            <li><i class="fas fa-check-circle"></i> Damage protection</li>
                        </ul>
                        <a href="services.php" class="btn btn-luxury mt-3">Learn More</a>
                    </div>
                </div>
                <div class="col-md-4 mb-4">
                    <div class="service-card">
                        <i class="fas fa-map-marked-alt service-icon"></i>
                        <h3 class="service-title">Worldwide Coverage</h3>
                        <p class="service-description">Extensive network covering over 200 countries with reliable door-to-door service.</p>
                        <div class="service-price">$99.99</div>
                        <ul class="service-features">
                            <li><i class="fas fa-check-circle"></i> Global network</li>
                            <li><i class="fas fa-check-circle"></i> Customs clearance</li>
                            <li><i class="fas fa-check-circle"></i> 24/7 support</li>
                        </ul>
                        <a href="services.php" class="btn btn-luxury mt-3">Learn More</a>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <!-- Testimonials Section -->
        <div class="row mt-5">
            <div class="col-12">
                <h2 class="status-title text-center mb-4">What Our Customers Say</h2>
                <div class="testimonials">
                    <div class="testimonial-card">
                        <div class="testimonial-content">
                            <i class="fas fa-quote-left testimonial-quote"></i>
                            <p>"Elite Courier delivered my important documents across the country in record time. The tracking was precise and customer service was exceptional!"</p>
                            <div class="testimonial-author">
                                <strong>Sarah Johnson</strong>
                                <span>Business Owner</span>
                            </div>
                        </div>
                    </div>
                    <div class="testimonial-card">
                        <div class="testimonial-content">
                            <i class="fas fa-quote-left testimonial-quote"></i>
                            <p>"I've been using Elite Courier for all my international shipments. Their attention to detail and reliable service is unmatched in the industry."</p>
                            <div class="testimonial-author">
                                <strong>Michael Chen</strong>
                                <span>Import/Export Manager</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <footer>
        <div class="container">
            <div class="row g-4">
                <div class="col-lg-4">
                    <h4 class="footer-section">About Elite Courier</h4>
                    <p>Premium courier service with over 20 years of experience in worldwide delivery solutions. We deliver excellence with every package.</p>
                </div>
                <div class="col-lg-2">
                    <h4>Quick Links</h4>
                    <ul>
                        <li><a href="index.php">Home</a></li>
                        <li><a href="track.php">Track</a></li>
                        <li><a href="services.php">Services</a></li>
                        <li><a href="contact.php">Contact</a></li>
                    </ul>
                </div>
                <div class="col-lg-3">
                    <h4>Services</h4>
                    <ul>
                        <li><a href="services.php">Express Delivery</a></li>
                        <li><a href="services.php">International Shipping</a></li>
                        <li><a href="services.php">Warehousing</a></li>
                        <li><a href="services.php">Secure Packaging</a></li>
                    </ul>
                </div>
                <div class="col-lg-3">
                    <h4>Connect</h4>
                    <div class="social-links">
                        <a href="#" class="social-icon"><i class="fab fa-facebook-f"></i></a>
                        <a href="#" class="social-icon"><i class="fab fa-twitter"></i></a>
                        <a href="#" class="social-icon"><i class="fab fa-instagram"></i></a>
                        <a href="#" class="social-icon"><i class="fab fa-linkedin-in"></i></a>
                    </div>
                    <div class="contact-info mt-3">
                        <p><i class="fas fa-phone"></i> +1 (800) 123-4567</p>
                        <p><i class="fas fa-envelope"></i> support@elitecourier.com</p>
                    </div>
                </div>
            </div>
            <div class="footer-bottom">
                <p>&copy; 2024 Elite Courier Services. All rights reserved.</p>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="assets/js/main.js"></script>
</body>
</html>