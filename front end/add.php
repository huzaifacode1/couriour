<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
require_once 'database.php';

$success_message = '';
$error_message = '';
$tracking_number = '';

// Fetch services & additional services
$services = [];
$additional_services = [];
try {
    $stmt = $pdo->query("SELECT * FROM services WHERE is_active = 1 ORDER BY base_price ASC");
    $services = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $stmt = $pdo->query("SELECT * FROM additional_services WHERE is_active = 1 ORDER BY price ASC");
    $additional_services = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {}

// Pre-fill user data
$user_data = [];
if (isset($_SESSION['user_id'])) {
    try {
        $stmt = $pdo->prepare("SELECT name, email, phone, address, city, country, zip_code FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $user_data = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
    } catch (Exception $e) {}
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validation
    $required = ['sender_name','sender_email','sender_phone','sender_country','sender_city','sender_zip','sender_address',
                 'receiver_name','receiver_email','receiver_phone','receiver_country','receiver_city','receiver_zip','receiver_address',
                 'package_type','package_weight','package_length','package_width','package_height','package_description','service_type'];
    $valid = true;
    foreach ($required as $f) if (empty(trim($_POST[$f]))) $valid = false;

    $weight = floatval($_POST['package_weight']);
    $l = intval($_POST['package_length']); $w = intval($_POST['package_width']); $h = intval($_POST['package_height']);

    if (!$valid || $weight <= 0 || $l <= 0 || $w <= 0 || $h <= 0) {
        $error_message = "Please fill all required fields correctly.";
    } else {
        try {
            $tracking_number = 'EC' . str_pad(mt_rand(1, 999999999), 9, '0', STR_PAD_LEFT);

            // Calculate price
            $base_price = 0;
            foreach ($services as $s) if ($s['name'] === $_POST['service_type']) { $base_price = $s['base_price']; break; }

            $add_price = 0;
            foreach ($additional_services as $as) {
                if (isset($_POST['insurance']) && stripos($as['name'], 'Insurance') !== false) $add_price += $as['price'];
                if (isset($_POST['signature']) && stripos($as['name'], 'Signature') !== false) $add_price += $as['price'];
                if (isset($_POST['fragile']) && stripos($as['name'], 'Fragile') !== false) $add_price += $as['price'];
            }
            $total = $base_price + $add_price;

            // Insert shipment
            $stmt = $pdo->prepare("INSERT INTO shipments (
                tracking_number, user_id, sender_name, sender_email, sender_phone, sender_country, sender_city, sender_zip, sender_address,
                receiver_name, receiver_email, receiver_phone, receiver_country, receiver_city, receiver_zip, receiver_address,
                package_type, package_weight, package_length, package_width, package_height, package_description,
                service_type, insurance, signature_required, fragile_handling, base_price, additional_services_price, total_price, status
            ) VALUES (?,?,?, ?,?, ?,?, ?,?, ?,?, ?,?, ?,?, ?, ?,?, ?,?, ?,?, ?,?, ?,?, ?,?, ?, 'pending')");

            $stmt->execute([
                $tracking_number, $_SESSION['user_id'],
                $_POST['sender_name'], $_POST['sender_email'], $_POST['sender_phone'], $_POST['sender_country'], $_POST['sender_city'], $_POST['sender_zip'], $_POST['sender_address'],
                $_POST['receiver_name'], $_POST['receiver_email'], $_POST['receiver_phone'], $_POST['receiver_country'], $_POST['receiver_city'], $_POST['receiver_zip'], $_POST['receiver_address'],
                $_POST['package_type'], $weight, $l, $w, $h, $_POST['package_description'],
                $_POST['service_type'],
                isset($_POST['insurance'])?1:0, isset($_POST['signature'])?1:0, isset($_POST['fragile'])?1:0,
                $base_price, $add_price, $total
            ]);

            $shipment_id = $pdo->lastInsertId();
            $pdo->prepare("INSERT INTO tracking_events (shipment_id, event_description, location, status) VALUES (?, 'Package information received', ?, 'Package Received')")
                ->execute([$shipment_id, $_POST['sender_city'].', '.$_POST['sender_country']]);

            $success_message = "Shipment created! Your tracking number is:";
        } catch (Exception $e) {
            $error_message = "Error creating shipment.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ship Your Package - Elite Courier</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="style.css">
    <style>
        .shipping-stats{background:rgba(255,255,255,0.95);backdrop-filter:blur(20px);border:1px solid rgba(239,68,68,0.2);border-radius:15px;padding:1.5rem;margin-bottom:2rem}
        .stat-badge{background:linear-gradient(135deg,#f87171 0%,#ef4444 50%,#dc2626 100%);color:white;padding:.5rem 1rem;border-radius:20px;font-size:.9rem;font-weight:600}
        .service-option{background:#fff;border:2px solid rgba(239,68,68,0.2);border-radius:15px;padding:1.5rem;margin-bottom:1rem;cursor:pointer;transition:all .3s}
        .service-option:hover{border-color:var(--primary);box-shadow:0 5px 20px rgba(239,68,68,0.2);transform:translateY(-2px)}
        .service-option.selected{border-color:var(--primary);background:rgba(239,68,68,0.05);border-width:3px}
        .price-summary{background:rgba(239,68,68,0.05);border:2px solid rgba(239,68,68,0.2);border-radius:15px;padding:2rem;margin-top:2rem}
        .success-message{display:none;background:linear-gradient(135deg,rgba(16,185,129,0.1),rgba(16,185,129,0.05));border:2px solid #10b981;border-radius:15px;padding:2rem;text-align:center;margin-top:2rem}
        .success-message.show{display:block;animation:fadeInUp .6s}
        @keyframes fadeInUp{from{opacity:0;transform:translateY(30px)}to{opacity:1;transform:translateY(0)}}
        .copy-tracking{background:rgba(16,185,129,0.1);border:1px solid #10b981;border-radius:10px;padding:1rem;margin-top:1rem;cursor:pointer}
        .copy-tracking:hover{background:rgba(16,185,129,0.2)}
    </style>
</head>
<body>
<div class="animated-bg"></div>

<nav class="navbar navbar-expand-lg navbar-dark">
    <div class="container">
        <a class="navbar-brand" href="index.php"><i class="fas fa-shipping-fast"></i> Elite Courier</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav"><span class="navbar-toggler-icon"></span></button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav ms-auto">
                <li class="nav-item"><a class="nav-link" href="index.php">Home</a></li>
                <li class="nav-item"><a class="nav-link" href="track.php">Track</a></li>
                <li class="nav-item"><a class="nav-link" href="services.php">Services</a></li>
                <li class="nav-item"><a class="nav-link" href="contact.php">Contact</a></li>
                <li class="nav-item"><a class="nav-link active" href="add.php">Ship</a></li>
                <?php if (isset($_SESSION['user_id'])): ?>
                    <li class="nav-item"><a class="nav-link" href="dashboard.php"><i class="fas fa-user-circle"></i> <?=htmlspecialchars($_SESSION['user_name'])?></a></li>
                    <li class="nav-item"><a class="nav-link" href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
                <?php else: ?>
                    <li class="nav-item"><a class="nav-link" href="login.php"><i class="fas fa-sign-in-alt"></i> Login</a></li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>

<div class="container">
    <div class="hero-section text-center my-5">
        <h1 class="hero-title">Ship Your Package</h1>
        <p class="hero-subtitle">Fast, secure, and reliable delivery at your fingertips</p>
        <div class="shipping-stats">
            <div class="row text-center">
                <div class="col-md-4"><span class="stat-badge"><i class="fas fa-shield-alt"></i> Fully Insured</span></div>
                <div class="col-md-4"><span class="stat-badge"><i class="fas fa-clock"></i> Real-time Tracking</span></div>
                <div class="col-md-4"><span class="stat-badge"><i class="fas fa-globe"></i> Worldwide Delivery</span></div>
            </div>
        </div>
    </div>

    <?php if ($success_message): ?>
        <div class="success-message show">
            <i class="fas fa-check-circle" style="font-size:4rem;color:#10b981"></i>
            <h3 style="color:#10b981">Shipment Created Successfully!</h3>
            <p>Your tracking number is:</p>
            <h2 style="color:var(--primary);letter-spacing:3px"><?=$tracking_number?></h2>
            <div class="copy-tracking" onclick="navigator.clipboard.writeText('<?=$tracking_number?>'); this.innerHTML='<i class=\"fas fa-check\"></i> Copied!'; setTimeout(()=>this.innerHTML='<i class=\"fas fa-copy\"></i> Click to copy tracking number',2000)">
                <i class="fas fa-copy"></i> Click to copy tracking number
            </div>
            <div class="mt-4">
                <a href="track.php?tracking_number=<?=$tracking_number?>" class="btn btn-luxury btn-lg">Track Shipment Now</a>
                <a href="add.php" class="btn btn-outline-luxury btn-lg ms-3">Ship Another Package</a>
            </div>
        </div>
    <?php else: ?>
        <?php if ($error_message): ?><div class="alert alert-danger"><?=$error_message?></div><?php endif; ?>

        <div class="card shadow-lg border-0" style="border-radius:20px">
            <div class="card-body p-5">
                <form method="POST" id="shippingForm">
                    <!-- FULL FORM - YOUR ORIGINAL -->
                    <!-- Sender -->
                    <h4><i class="fas fa-user"></i> Sender Information</h4>
                    <div class="row g-3 mb-4">
                        <div class="col-md-6"><input type="text" name="sender_name" class="form-control" placeholder="Full Name" value="<?=htmlspecialchars($user_data['name']??'')?>" required></div>
                        <div class="col-md-6"><input type="email" name="sender_email" class="form-control" placeholder="Email" value="<?=htmlspecialchars($user_data['email']??'')?>" required></div>
                        <div class="col-md-6"><input type="text" name="sender_phone" class="form-control" placeholder="Phone" value="<?=htmlspecialchars($user_data['phone']??'')?>" required></div>
                        <div class="col-md-6"><input type="text" name="sender_country" class="form-control" placeholder="Country" value="<?=htmlspecialchars($user_data['country']??'USA')?>" required></div>
                        <div class="col-md-6"><input type="text" name="sender_city" class="form-control" placeholder="City" value="<?=htmlspecialchars($user_data['city']??'')?>" required></div>
                        <div class="col-md-6"><input type="text" name="sender_zip" class="form-control" placeholder="ZIP Code" value="<?=htmlspecialchars($user_data['zip_code']??'')?>" required></div>
                        <div class="col-12"><textarea name="sender_address" class="form-control" rows="2" placeholder="Full Address" required><?=htmlspecialchars($user_data['address']??'')?></textarea></div>
                    </div>

                    <!-- Receiver -->
                    <h4><i class="fas fa-user-check"></i> Receiver Information</h4>
                    <div class="row g-3 mb-4">
                        <div class="col-md-6"><input type="text" name="receiver_name" class="form-control" placeholder="Full Name" required></div>
                        <div class="col-md-6"><input type="email" name="receiver_email" class="form-control" placeholder="Email" required></div>
                        <div class="col-md-6"><input type="text" name="receiver_phone" class="form-control" placeholder="Phone" required></div>
                        <div class="col-md-6"><input type="text" name="receiver_country" class="form-control" placeholder="Country" value="USA" required></div>
                        <div class="col-md-6"><input type="text" name="receiver_city" class="form-control" placeholder="City" required></div>
                        <div class="col-md-6"><input type="text" name="receiver_zip" class="form-control" placeholder="ZIP Code" required></div>
                        <div class="col-12"><textarea name="receiver_address" class="form-control" rows="2" placeholder="Full Address" required></textarea></div>
                    </div>

                    <!-- Package -->
                    <h4><i class="fas fa-box"></i> Package Details</h4>
                    <div class="row g-3 mb-4">
                        <div class="col-md-4"><select name="package_type" class="form-select" required><option value="">Package Type</option><option>Document</option><option>Parcel</option><option>Electronics</option><option>Fragile</option></select></div>
                        <div class="col-md-2"><input type="number" name="package_weight" class="form-control" placeholder="Weight (kg)" step="0.1" min="0.1" required></div>
                        <div class="col-md-2"><input type="number" name="package_length" class="form-control" placeholder="L (cm)" required></div>
                        <div class="col-md-2"><input type="number" name="package_width" class="form-control" placeholder="W (cm)" required></div>
                        <div class="col-md-2"><input type="number" name="package_height" class="form-control" placeholder="H (cm)" required></div>
                        <div class="col-12"><textarea name="package_description" class="form-control" rows="2" placeholder="Description" required></textarea></div>
                    </div>

                    <!-- Service -->
                    <h4><i class="fas fa-truck"></i> Select Service</h4>
                    <div class="row g-3 mb-4">
                        <?php foreach ($services as $s): ?>
                            <div class="col-md-4">
                                <label class="service-option">
                                    <input type="radio" name="service_type" value="<?=htmlspecialchars($s['name'])?>" required>
                                    <strong><?=htmlspecialchars($s['name'])?></strong><br>
                                    <small><?=htmlspecialchars($s['description'])?></small><br>
                                    <strong style="color:var(--primary)">$<?=$s['base_price']?></strong>
                                </label>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <!-- Additional -->
                    <h4><i class="fas fa-plus-circle"></i> Additional Services</h4>
                    <div class="row g-3 mb-4">
                        <?php foreach ($additional_services as $as): ?>
                            <div class="col-md-4">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="<?=strtolower(str_replace(' ','_',$as['name']))?>" id="add<?=$as['id']?>">
                                    <label class="form-check-label" for="add<?=$as['id']?>">
                                        <?=htmlspecialchars($as['name'])?> (+$<?=$as['price']?>)
                                    </label>
                                </div>
                            </div>
                        <?php endforeach; ?>
                        <div class="col-md-4"><input type="checkbox" name="insurance" id="ins"> <label for="ins">Insurance</label></div>
                        <div class="col-md-4"><input type="checkbox" name="signature" id="sig"> <label for="sig">Signature Required</label></div>
                        <div class="col-md-4"><input type="checkbox" name="fragile" id="frag"> <label for="frag">Fragile Handling</label></div>
                    </div>

                    <div class="text-center">
                        <button type="submit" class="btn btn-luxury btn-lg px-5">
                            <i class="fas fa-paper-plane"></i> Create Shipment
                        </button>
                    </div>
                </form>
            </div>
        </div>
    <?php endif; ?>
</div>
</body>
</html>