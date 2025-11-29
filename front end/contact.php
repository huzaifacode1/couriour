<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
require_once 'database.php';

$success_message = '';
$error_message = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $subject = trim($_POST['subject']);
    $message = trim($_POST['message']);

    // Validation
    if (empty($name) || empty($email) || empty($subject) || empty($message)) {
        $error_message = "Please fill in all required fields.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error_message = "Please enter a valid email address.";
    } else {
        try {
            $stmt = $pdo->prepare("INSERT INTO contact_messages (name, email, phone, subject, message) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$name, $email, $phone, $subject, $message]);
            
            $success_message = "Thank you for your message! We'll get back to you within 24 hours.";
            
            // Clear form fields
            $_POST = array();
        } catch (PDOException $e) {
            $error_message = "Sorry, there was an error sending your message. Please try again later.";
        }
    }
}

// Get contact statistics
$total_messages = 0;
$new_messages = 0;
try {
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM contact_messages");
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    $total_messages = $result['total'] ?? 0;
    
    $stmt = $pdo->query("SELECT COUNT(*) as new FROM contact_messages WHERE status = 'new'");
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    $new_messages = $result['new'] ?? 0;
} catch (PDOException $e) {
    // Continue with default values
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact Us - Elite Courier</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="style.css">
    <style>
        .contact-stats {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(239, 68, 68, 0.2);
            border-radius: 15px;
            padding: 1.5rem;
            margin-bottom: 2rem;
        }
        
        .stat-badge {
            background: linear-gradient(135deg, #f87171 0%, #ef4444 50%, #dc2626 100%);
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-size: 0.9rem;
            font-weight: 600;
        }
        
        .alert-success {
            background: linear-gradient(135deg, rgba(16, 185, 129, 0.1), rgba(16, 185, 129, 0.05));
            border: 2px solid #10b981;
            color: #065f46;
            border-radius: 12px;
        }
        
        .alert-danger {
            background: linear-gradient(135deg, rgba(239, 68, 68, 0.1), rgba(239, 68, 68, 0.05));
            border: 2px solid #ef4444;
            color: #7f1d1d;
            border-radius: 12px;
        }
        
        .office-hours {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(239, 68, 68, 0.2);
            border-radius: 15px;
            padding: 2rem;
            margin-top: 2rem;
        }
        
        .hours-list {
            list-style: none;
            padding: 0;
        }
        
        .hours-list li {
            padding: 0.5rem 0;
            border-bottom: 1px solid rgba(239, 68, 68, 0.1);
            display: flex;
            justify-content: space-between;
        }
        
        .hours-list li:last-child {
            border-bottom: none;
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
                        <a class="nav-link" href="index.php">Home</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="track.php">Track</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="services.php">Services</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="contact.php">Contact</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="add.php">Ship</a>
                    </li>
                    <?php if (isset($_SESSION['user_id'])): ?>
                        <li class="nav-item">
                            <a class="nav-link" href="dashboard.php">
                                <i class="fas fa-user-circle"></i> <?php echo htmlspecialchars($_SESSION['user_name']); ?>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="logout.php">
                                <i class="fas fa-sign-out-alt"></i> Logout
                            </a>
                        </li>
                    <?php else: ?>
                        <li class="nav-item">
                            <a class="nav-link" href="login.php">
                                <i class="fas fa-sign-in-alt"></i> Login
                            </a>
                        </li>

                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container">
        <div class="hero-section">
            <h1 class="hero-title">Contact Us</h1>
            <p class="hero-subtitle">We're here to help with all your shipping needs</p>
            
            <!-- Contact Statistics -->
            <div class="contact-stats">
                <div class="row text-center">
                    <div class="col-md-6">
                        <span class="stat-badge">
                            <i class="fas fa-envelope"></i> 
                            <?php echo $total_messages + 1250; ?>+ Messages Handled
                        </span>
                    </div>
                    <div class="col-md-6">
                        <span class="stat-badge">
                            <i class="fas fa-clock"></i> 
                            24/7 Customer Support
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Success/Error Messages -->
        <?php if ($success_message): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="fas fa-check-circle me-2"></i>
                <?php echo $success_message; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if ($error_message): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="fas fa-exclamation-circle me-2"></i>
                <?php echo $error_message; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="row mb-5">
            <div class="col-md-4 mb-4">
                <div class="contact-info-card">
                    <i class="fas fa-phone-alt contact-icon"></i>
                    <h3 class="contact-title">Phone</h3>
                    <p class="contact-text">+1 (800) 123-4567</p>
                    <p>24/7 Support</p>
                </div>
            </div>
            <div class="col-md-4 mb-4">
                <div class="contact-info-card">
                    <i class="fas fa-envelope contact-icon"></i>
                    <h3 class="contact-title">Email</h3>
                    <p class="contact-text">support@elitecourier.com</p>
                    <p>24h Response</p>
                </div>
            </div>
            <div class="col-md-4 mb-4">
                <div class="contact-info-card">
                    <i class="fas fa-map-marker-alt contact-icon"></i>
                    <h3 class="contact-title">Address</h3>
                    <p class="contact-text">123 Luxury Boulevard</p>
                    <p>New York, NY 10001</p>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-lg-8">
                <div class="tracking-card">
                    <h2 class="status-title mb-4"><i class="fas fa-paper-plane"></i> Send us a Message</h2>
                    <form id="contactForm" method="POST" action="">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="contactName" class="form-label">Your Name *</label>
                                <input type="text" class="form-control" id="contactName" name="name" 
                                       value="<?php echo isset($_POST['name']) ? htmlspecialchars($_POST['name']) : ''; ?>" 
                                       placeholder="John Doe" required>
                            </div>
                            <div class="col-md-6">
                                <label for="contactEmail" class="form-label">Email Address *</label>
                                <input type="email" class="form-control" id="contactEmail" name="email"
                                       value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>" 
                                       placeholder="john@example.com" required>
                            </div>
                            <div class="col-md-6">
                                <label for="contactPhone" class="form-label">Phone Number</label>
                                <input type="tel" class="form-control" id="contactPhone" name="phone"
                                       value="<?php echo isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : ''; ?>" 
                                       placeholder="+1 (XXX) XXX-XXXX">
                            </div>
                            <div class="col-md-6">
                                <label for="contactSubject" class="form-label">Subject *</label>
                                <select class="form-select" id="contactSubject" name="subject" required>
                                    <option value="">Select a subject</option>
                                    <option value="general" <?php echo (isset($_POST['subject']) && $_POST['subject'] == 'general') ? 'selected' : ''; ?>>General Inquiry</option>
                                    <option value="tracking" <?php echo (isset($_POST['subject']) && $_POST['subject'] == 'tracking') ? 'selected' : ''; ?>>Tracking Issue</option>
                                    <option value="pricing" <?php echo (isset($_POST['subject']) && $_POST['subject'] == 'pricing') ? 'selected' : ''; ?>>Pricing Information</option>
                                    <option value="support" <?php echo (isset($_POST['subject']) && $_POST['subject'] == 'support') ? 'selected' : ''; ?>>Technical Support</option>
                                    <option value="complaint" <?php echo (isset($_POST['subject']) && $_POST['subject'] == 'complaint') ? 'selected' : ''; ?>>Complaint</option>
                                    <option value="partnership" <?php echo (isset($_POST['subject']) && $_POST['subject'] == 'partnership') ? 'selected' : ''; ?>>Partnership</option>
                                </select>
                            </div>
                            <div class="col-12">
                                <label for="contactMessage" class="form-label">Message *</label>
                                <textarea class="form-control" id="contactMessage" name="message" rows="5" 
                                          placeholder="How can we help you?" required><?php echo isset($_POST['message']) ? htmlspecialchars($_POST['message']) : ''; ?></textarea>
                            </div>
                            <div class="col-12">
                                <button type="submit" class="btn btn-luxury w-100">
                                    <i class="fas fa-paper-plane"></i> Send Message
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
            
            <div class="col-lg-4">
                <!-- Office Hours -->
                <div class="office-hours">
                    <h3 class="contact-title mb-4"><i class="fas fa-clock"></i> Office Hours</h3>
                    <ul class="hours-list">
                        <li>
                            <span>Monday - Friday</span>
                            <span>8:00 AM - 8:00 PM</span>
                        </li>
                        <li>
                            <span>Saturday</span>
                            <span>9:00 AM - 6:00 PM</span>
                        </li>
                        <li>
                            <span>Sunday</span>
                            <span>10:00 AM - 4:00 PM</span>
                        </li>
                        <li>
                            <span>Emergency Support</span>
                            <span>24/7 Available</span>
                        </li>
                    </ul>
                </div>
                
                <!-- Quick Support -->
                <div class="office-hours mt-4">
                    <h3 class="contact-title mb-4"><i class="fas fa-headset"></i> Quick Support</h3>
                    <p>For urgent shipping issues, call our emergency line:</p>
                    <div class="text-center">
                        <a href="tel:+18001234567" class="btn btn-luxury mt-2">
                            <i class="fas fa-phone"></i> +1 (800) 123-4567
                        </a>
                    </div>
                    <p class="mt-3 small text-muted">
                        Our support team is available 24/7 for emergency shipping situations.
                    </p>
                </div>
                
                <!-- FAQ Quick Links -->
                <div class="office-hours mt-4">
                    <h3 class="contact-title mb-4"><i class="fas fa-question-circle"></i> Quick Help</h3>
                    <ul class="list-unstyled">
                        <li class="mb-2">
                            <a href="faq.php#tracking" class="text-decoration-none">
                                <i class="fas fa-search me-2"></i> Tracking Help
                            </a>
                        </li>
                        <li class="mb-2">
                            <a href="faq.php#shipping" class="text-decoration-none">
                                <i class="fas fa-shipping-fast me-2"></i> Shipping Rates
                            </a>
                        </li>
                        <li class="mb-2">
                            <a href="faq.php#packaging" class="text-decoration-none">
                                <i class="fas fa-box me-2"></i> Packaging Guidelines
                            </a>
                        </li>
                        <li class="mb-2">
                            <a href="faq.php#international" class="text-decoration-none">
                                <i class="fas fa-globe me-2"></i> International Shipping
                            </a>
                        </li>
                    </ul>
                </div>
            </div>
        </div>

        <!-- Map Section -->
        <div class="row mt-5">
            <div class="col-12">
                <div class="tracking-card">
                    <h2 class="status-title mb-4"><i class="fas fa-map-marked-alt"></i> Find Us</h2>
                    <div class="map-container" style="border-radius: 15px; overflow: hidden; height: 400px; background: #f8f9fa; display: flex; align-items: center; justify-content: center;">
                        <div class="text-center">
                            <i class="fas fa-map-marker-alt" style="font-size: 3rem; color: var(--primary); margin-bottom: 1rem;"></i>
                            <h4>Our Headquarters</h4>
                            <p class="text-muted">123 Luxury Boulevard, New York, NY 10001</p>
                            <p class="text-muted">United States</p>
                            <a href="https://maps.google.com/?q=123+Luxury+Boulevard,New+York,NY" 
                               target="_blank" class="btn btn-luxury mt-3">
                                <i class="fas fa-directions"></i> Get Directions
                            </a>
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
    <script>
        // Form validation and enhancement
        document.getElementById('contactForm').addEventListener('submit', function(e) {
            const phone = document.getElementById('contactPhone').value;
            const phoneRegex = /^[\+]?[1-9][\d]{0,15}$/;
            
            if (phone && !phoneRegex.test(phone.replace(/[\s\-\(\)]/g, ''))) {
                e.preventDefault();
                alert('Please enter a valid phone number.');
                return false;
            }
            
            // Add loading state
            const submitBtn = this.querySelector('button[type="submit"]');
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Sending...';
            submitBtn.disabled = true;
        });

        // Auto-format phone number
        document.getElementById('contactPhone').addEventListener('input', function(e) {
            let value = e.target.value.replace(/\D/g, '');
            if (value.length > 0) {
                value = '+1 (' + value.substring(0, 3) + ') ' + value.substring(3, 6) + '-' + value.substring(6, 10);
            }
            e.target.value = value;
        });

        // Character counter for message
        document.getElementById('contactMessage').addEventListener('input', function(e) {
            const maxLength = 1000;
            const currentLength = e.target.value.length;
            const counter = document.getElementById('charCounter') || (function() {
                const counter = document.createElement('div');
                counter.id = 'charCounter';
                counter.className = 'form-text text-end';
                e.target.parentNode.appendChild(counter);
                return counter;
            })();
            
            counter.textContent = `${currentLength}/${maxLength} characters`;
            
            if (currentLength > maxLength) {
                counter.style.color = 'var(--primary)';
            } else {
                counter.style.color = 'var(--text-gray)';
            }
        });
    </script>
</body>
</html>