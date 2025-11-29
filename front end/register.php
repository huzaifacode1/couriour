<?php
session_start();
require_once 'database.php';

$error_message = '';
$success_message = '';
$errors = [];
$formData = [];

// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit();
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName = trim($_POST['fullName']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $password = $_POST['password'];
    $confirmPassword = $_POST['confirmPassword'];
    
    // Validation
    if (empty($fullName)) {
        $errors['fullName'] = 'Full name is required';
    }
    
    if (empty($email)) {
        $errors['email'] = 'Email is required';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Invalid email format';
    } else {
        // Check if email already exists
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->rowCount() > 0) {
            $errors['email'] = 'Email already registered';
        }
    }
    
    if (empty($phone)) {
        $errors['phone'] = 'Phone number is required';
    }
    
    if (empty($password)) {
        $errors['password'] = 'Password is required';
    } elseif (strlen($password) < 8) {
        $errors['password'] = 'Password must be at least 8 characters';
    }
    
    if (empty($confirmPassword)) {
        $errors['confirmPassword'] = 'Please confirm your password';
    } elseif ($password !== $confirmPassword) {
        $errors['confirmPassword'] = 'Passwords do not match';
    }
    
    if (!isset($_POST['agreeTerms'])) {
        $errors['agreeTerms'] = 'You must agree to terms and conditions';
    }
    
    // If no errors, insert into database
    if (empty($errors)) {
        try {
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            
            $stmt = $pdo->prepare("INSERT INTO users (name, email, phone, password, created_at) VALUES (?, ?, ?, ?, NOW())");
            $stmt->execute([$fullName, $email, $phone, $hashedPassword]);
            
            $success_message = 'Account created successfully! Redirecting to login...';
            header("Refresh: 2; URL=login.php");
        } catch(PDOException $e) {
            $error_message = 'Registration failed. Please try again.';
        }
    } else {
        $formData = $_POST;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - Elite Courier</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="style.css">
    <style>
        .login-stats {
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
        
        .password-toggle {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: var(--text-gray);
            cursor: pointer;
        }
        
        .password-input-group {
            position: relative;
        }
        
        .feature-icons {
            display: flex;
            justify-content: center;
            gap: 3rem;
            margin: 3rem 0;
            flex-wrap: wrap;
        }

        .feature-icon {
            text-align: center;
            transition: transform 0.3s ease;
        }

        .feature-icon:hover {
            transform: translateY(-10px);
        }

        .feature-icon i {
            font-size: 3rem;
            color: #ffffff;
            margin-bottom: 1rem;
        }

        .feature-icon p {
            color: rgba(255, 255, 255, 0.95);
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        
        .login-container {
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 60vh;
            padding: 2rem 0;
        }

        .login-card {
            background: rgba(255, 255, 255, 0.98);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(239, 68, 68, 0.2);
            border-radius: 20px;
            padding: 3rem;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.08);
            max-width: 500px;
            width: 100%;
            position: relative;
            overflow: hidden;
            z-index: 2;
        }

        .login-header {
            text-align: center;
            margin-bottom: 2rem;
        }

        .login-icon {
            font-size: 3rem;
            color: var(--primary);
            margin-bottom: 1rem;
        }

        .login-title {
            font-family: 'Playfair Display', serif;
            font-size: 2rem;
            color: var(--text-dark);
            margin-bottom: 0.5rem;
        }

        .login-subtitle {
            color: var(--text-gray);
            font-size: 1rem;
        }
        
        .form-options {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin: 1.5rem 0;
        }

        .form-check-label {
            color: var(--text-gray);
            font-size: 0.9rem;
        }

        .divider {
            text-align: center;
            margin: 2rem 0;
            position: relative;
            color: var(--text-gray);
            font-size: 0.9rem;
        }

        .divider::before {
            content: '';
            position: absolute;
            top: 50%;
            left: 0;
            right: 0;
            height: 1px;
            background: rgba(239, 68, 68, 0.2);
        }

        .divider span {
            background: #ffffff;
            padding: 0 1rem;
            position: relative;
            z-index: 1;
        }

        .register-prompt {
            text-align: center;
            margin-top: 2rem;
            color: var(--text-gray);
        }

        .register-link {
            color: var(--primary);
            text-decoration: none;
            font-weight: 600;
            margin-left: 0.5rem;
            transition: color 0.3s ease;
        }

        .register-link:hover {
            color: var(--secondary);
        }
        
        @media (max-width: 768px) {
            .hero-title {
                font-size: 2.5rem;
            }
            
            .login-card {
                padding: 2rem 1.5rem;
                margin: 0 1rem;
            }
            
            .feature-icons {
                gap: 2rem;
            }
            
            .feature-icon i {
                font-size: 2.5rem;
            }
            
            .form-options {
                flex-direction: column;
                gap: 1rem;
                align-items: flex-start;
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
                        <a class="nav-link" href="index.php">Home</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="track.php">Track</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="services.php">Services</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="add.php">Ship</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="contact.php">Contact</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="register.php">Register</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container">
        <div class="hero-section">
            <h1 class="hero-title">Create Account</h1>
            <p class="hero-subtitle">Join Elite Courier for fast and reliable shipping</p>
            
            <!-- Registration Statistics -->
            <div class="login-stats">
                <div class="row text-center">
                    <div class="col-md-4">
                        <span class="stat-badge">
                            <i class="fas fa-users"></i> 
                            10,000+ Users
                        </span>
                    </div>
                    <div class="col-md-4">
                        <span class="stat-badge">
                            <i class="fas fa-shield-alt"></i> 
                            Secure Registration
                        </span>
                    </div>
                    <div class="col-md-4">
                        <span class="stat-badge">
                            <i class="fas fa-clock"></i> 
                            24/7 Access
                        </span>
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
                <i class="fas fa-history"></i>
                <p>Real-time Tracking</p>
            </div>
            <div class="feature-icon">
                <i class="fas fa-bolt"></i>
                <p>Express Service</p>
            </div>
            <div class="feature-icon">
                <i class="fas fa-headset"></i>
                <p>24/7 Support</p>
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

        <div class="login-container">
            <div class="login-card">
                <div class="login-header">
                    <i class="fas fa-user-plus login-icon"></i>
                    <h2 class="login-title">User Registration</h2>
                    <p class="login-subtitle">Create your shipping dashboard account</p>
                </div>

                <form id="registerForm" method="POST" action="">
                    <!-- Full Name -->
                    <div class="mb-3">
                        <label for="fullName" class="form-label">Full Name *</label>
                        <input type="text" class="form-control <?php echo isset($errors['fullName']) ? 'is-invalid' : ''; ?>" 
                               id="fullName" name="fullName" 
                               value="<?php echo isset($formData['fullName']) ? htmlspecialchars($formData['fullName']) : ''; ?>" 
                               placeholder="Enter your full name" required>
                        <?php if (isset($errors['fullName'])): ?>
                            <div class="invalid-feedback"><?php echo $errors['fullName']; ?></div>
                        <?php endif; ?>
                    </div>

                    <!-- Email -->
                    <div class="mb-3">
                        <label for="email" class="form-label">Email Address *</label>
                        <input type="email" class="form-control <?php echo isset($errors['email']) ? 'is-invalid' : ''; ?>" 
                               id="email" name="email" 
                               value="<?php echo isset($formData['email']) ? htmlspecialchars($formData['email']) : ''; ?>" 
                               placeholder="Enter your email" required>
                        <?php if (isset($errors['email'])): ?>
                            <div class="invalid-feedback"><?php echo $errors['email']; ?></div>
                        <?php endif; ?>
                    </div>

                    <!-- Phone -->
                    <div class="mb-3">
                        <label for="phone" class="form-label">Phone Number *</label>
                        <input type="tel" class="form-control <?php echo isset($errors['phone']) ? 'is-invalid' : ''; ?>" 
                               id="phone" name="phone" 
                               value="<?php echo isset($formData['phone']) ? htmlspecialchars($formData['phone']) : ''; ?>" 
                               placeholder="Enter your phone number" required>
                        <?php if (isset($errors['phone'])): ?>
                            <div class="invalid-feedback"><?php echo $errors['phone']; ?></div>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Password -->
                    <div class="mb-3 password-input-group">
                        <label for="password" class="form-label">Password *</label>
                        <input type="password" class="form-control <?php echo isset($errors['password']) ? 'is-invalid' : ''; ?>" 
                               id="password" name="password" 
                               placeholder="Enter your password (min 8 characters)" required>
                        <button type="button" class="password-toggle" onclick="togglePassword('password')">
                            <i class="fas fa-eye"></i>
                        </button>
                        <?php if (isset($errors['password'])): ?>
                            <div class="invalid-feedback"><?php echo $errors['password']; ?></div>
                        <?php endif; ?>
                    </div>

                    <!-- Confirm Password -->
                    <div class="mb-3 password-input-group">
                        <label for="confirmPassword" class="form-label">Confirm Password *</label>
                        <input type="password" class="form-control <?php echo isset($errors['confirmPassword']) ? 'is-invalid' : ''; ?>" 
                               id="confirmPassword" name="confirmPassword" 
                               placeholder="Confirm your password" required>
                        <button type="button" class="password-toggle" onclick="togglePassword('confirmPassword')">
                            <i class="fas fa-eye"></i>
                        </button>
                        <?php if (isset($errors['confirmPassword'])): ?>
                            <div class="invalid-feedback"><?php echo $errors['confirmPassword']; ?></div>
                        <?php endif; ?>
                    </div>

                    <!-- Terms Checkbox -->
                    <div class="mb-3">
                        <div class="form-check">
                            <input class="form-check-input <?php echo isset($errors['agreeTerms']) ? 'is-invalid' : ''; ?>" 
                                   type="checkbox" id="agreeTerms" name="agreeTerms" required>
                            <label class="form-check-label" for="agreeTerms">
                                I agree to the <a href="#" class="register-link">Terms and Conditions</a> and 
                                <a href="#" class="register-link">Privacy Policy</a>
                            </label>
                            <?php if (isset($errors['agreeTerms'])): ?>
                                <div class="invalid-feedback"><?php echo $errors['agreeTerms']; ?></div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-luxury w-100">
                        <i class="fas fa-user-plus"></i> Create Account
                    </button>

                    <div class="divider">
                        <span>or continue with</span>
                    </div>

                    <div class="row g-2">
                        <div class="col-6">
                            <button type="button" class="btn btn-outline-secondary w-100" style="border-color: rgba(239, 68, 68, 0.2); color: var(--text-gray);" onclick="showSocialLoginMessage('Google')">
                                <i class="fab fa-google"></i> Google
                            </button>
                        </div>
                        <div class="col-6">
                            <button type="button" class="btn btn-outline-secondary w-100" style="border-color: rgba(239, 68, 68, 0.2); color: var(--text-gray);" onclick="showSocialLoginMessage('Facebook')">
                                <i class="fab fa-facebook-f"></i> Facebook
                            </button>
                        </div>
                    </div>

                    <div class="register-prompt">
                        Already have an account?
                        <a href="login.php" class="register-link">Login here</a>
                    </div>
                </form>
            </div>
        </div>

        <!-- Security Features -->
        <div class="row mt-5">
            <div class="col-12">
                <div class="tracking-card">
                    <h2 class="status-title text-center mb-4"><i class="fas fa-shield-alt"></i> Secure Registration</h2>
                    <div class="row">
                        <div class="col-md-4 text-center">
                            <i class="fas fa-lock" style="font-size: 2rem; color: var(--primary); margin-bottom: 1rem;"></i>
                            <h5>Encrypted Connection</h5>
                            <p class="text-muted">All data is encrypted using SSL technology</p>
                        </div>
                        <div class="col-md-4 text-center">
                            <i class="fas fa-user-shield" style="font-size: 2rem; color: var(--primary); margin-bottom: 1rem;"></i>
                            <h5>Account Protection</h5>
                            <p class="text-muted">Advanced security measures to protect your account</p>
                        </div>
                        <div class="col-md-4 text-center">
                            <i class="fas fa-history" style="font-size: 2rem; color: var(--primary); margin-bottom: 1rem;"></i>
                            <h5>Activity Monitoring</h5>
                            <p class="text-muted">Monitor your account activity and get alerts</p>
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
                    <p style="color: var(--text-gray); line-height: 1.8;">
                        Premium courier service with over 20 years of experience in worldwide delivery solutions.
                    </p>
                </div>
                <div class="col-lg-2">
                    <h4 class="footer-section">Quick Links</h4>
                    <ul>
                        <li><a href="index.php">Home</a></li>
                        <li><a href="track.php">Track</a></li>
                        <li><a href="services.php">Services</a></li>
                        <li><a href="add.php">Ship</a></li>
                        <li><a href="contact.php">Contact</a></li>
                    </ul>
                </div>
                <div class="col-lg-3">
                    <h4 class="footer-section">Services</h4>
                    <ul>
                        <li><a href="services.php">Express Delivery</a></li>
                        <li><a href="services.php">International Shipping</a></li>
                        <li><a href="services.php">Warehousing</a></li>
                    </ul>
                </div>
                <div class="col-lg-3">
                    <h4 class="footer-section">Connect</h4>
                    <div style="display: flex; gap: 1rem;">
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
            <div style="text-align: center; padding-top: 2rem; margin-top: 2rem; border-top: 1px solid rgba(239, 68, 68, 0.2); color: var(--text-gray);">
                <p>&copy; 2024 Elite Courier Services. All rights reserved.</p>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Password toggle functionality
        function togglePassword(fieldId) {
            const passwordInput = document.getElementById(fieldId);
            const icon = passwordInput.parentElement.querySelector('.password-toggle i');
            
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                passwordInput.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        }

        // Form submission handling
        document.getElementById('registerForm').addEventListener('submit', function(e) {
            const password = document.getElementById('password').value;
            const confirmPassword = document.getElementById('confirmPassword').value;
            
            if (password !== confirmPassword) {
                e.preventDefault();
                alert('Passwords do not match!');
                return false;
            }
            
            if (password.length < 8) {
                e.preventDefault();
                alert('Password must be at least 8 characters long!');
                return false;
            }
            
            // Add loading state
            const submitBtn = this.querySelector('button[type="submit"]');
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Creating Account...';
            submitBtn.disabled = true;
        });

        // Social login buttons
        function showSocialLoginMessage(provider) {
            alert(provider + ' registration functionality would be implemented here.');
        }

        // Auto-focus on first input
        document.addEventListener('DOMContentLoaded', function() {
            document.getElementById('fullName').focus();
        });

        // Real-time password match validation
        document.getElementById('confirmPassword').addEventListener('input', function() {
            const password = document.getElementById('password').value;
            const confirmPassword = this.value;
            
            if (confirmPassword && password !== confirmPassword) {
                this.style.borderColor = 'var(--primary)';
            } else {
                this.style.borderColor = '';
            }
        });

        // Email validation
        document.getElementById('email').addEventListener('blur', function() {
            const email = this.value;
            if (email && !validateEmail(email)) {
                this.style.borderColor = 'var(--primary)';
            } else {
                this.style.borderColor = '';
            }
        });

        function validateEmail(email) {
            const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            return re.test(email);
        }
    </script>
</body>
</html>