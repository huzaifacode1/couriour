<?php
require_once 'database.php';

$tracking_number = trim($_GET['tracking_number'] ?? $_POST['tracking_number'] ?? '');
$shipment = null;
$events = [];

if ($tracking_number) {
    try {
        $stmt = $pdo->prepare("SELECT s.*, u.name as user_name FROM shipments s LEFT JOIN users u ON s.user_id = u.id WHERE s.tracking_number = ?");
        $stmt->execute([$tracking_number]);
        $shipment = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($shipment) {
            $stmt = $pdo->prepare("SELECT * FROM tracking_events WHERE shipment_id = ? ORDER BY event_date ASC");
            $stmt->execute([$shipment['id']]);
            $events = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }
    } catch (Exception $e) {
        $error = "Tracking error.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Track Shipment - Elite Courier</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="style.css">
    <style>
        .tracking-hero { padding: 4rem 0; background: linear-gradient(rgba(0,0,0,0.4), rgba(0,0,0,0.6)), url('https://images.unsplash.com/photo-1586528116311-ad8dd3c8310d'); background-size: cover; color: white; text-align: center; border-radius: 20px; margin: 2rem 0; }
        .timeline-item { display: flex; margin-bottom: 2rem; position: relative; }
        .timeline-dot { width: 20px; height: 20px; background: var(--primary); border-radius: 50%; flex-shrink: 0; margin-right: 1.5rem; position: relative; z-index: 2; }
        .timeline-dot::after { content: ''; position: absolute; width: 4px; background: #ddd; top: 30px; bottom: -50px; left: 8px; }
        .timeline-content { background: white; padding: 1.5rem; border-radius: 15px; box-shadow: 0 5px 15px rgba(0,0,0,0.1); flex: 1; }
        }
        .status-badge { font-size: 1.2rem; padding: 0.6rem 1.5rem; border-radius: 50px; }
    </style>
</head>
<body>
    <div class="animated-bg"></div>

    <!-- YOUR EXACT SAME NAVBAR FROM add.php -->
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container">
            <a class="navbar-brand" href="index.php"><i class="fas fa-shipping-fast"></i> Elite Courier</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item"><a class="nav-link" href="index.php">Home</a></li>
                    <li class="nav-item"><a class="nav-link active" href="track.php">Track</a></li>
                    <li class="nav-item"><a class="nav-link" href="services.php">Services</a></li>
                    <li class="nav-item"><a class="nav-link" href="contact.php">Contact</a></li>
                    <li class="nav-item"><a class="nav-link" href="add.php">Ship</a></li>
                    <?php if (isset($_SESSION['user_id'])): ?>
                        <li class="nav-item"><a class="nav-link" href="dashboard.php"><i class="fas fa-user-circle"></i> <?=htmlspecialchars($_SESSION['user_name'] ?? 'Account')?></a></li>
                        <li class="nav-item"><a class="nav-link" href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
                    <?php else: ?>
                        <li class="nav-item"><a class="nav-link" href="login.php"><i class="fas fa-sign-in-alt"></i> Login</a></li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container my-5">
        <div class="tracking-hero">
            <h1 class="display-4">Track Your Package</h1>
            <p class="lead">Enter your tracking number below to see real-time updates</p>
        </div>

        <!-- Tracking Form -->
        <form method="POST" class="row g-3 justify-content-center mb-5">
            <div class="col-md-6">
                <input type="text" name="tracking_number" class="form-control form-control-lg text-center" 
                       placeholder="Enter tracking number (e.g. EC123456789)" 
                       value="<?=htmlspecialchars($tracking_number)?>" required>
            </div>
            <div class="col-md-2">
                <button class="btn btn-luxury btn-lg w-100"><i class="fas fa-search"></i> Track</button>
            </div>
        </form>

        <?php if ($tracking_number && !$shipment): ?>
            <div class="alert alert-danger text-center">
                <i class="fas fa-times-circle"></i> Tracking number <strong><?=htmlspecialchars($tracking_number)?></strong> not found.
            </div>
        <?php endif; ?>

        <?php if ($shipment): ?>
            <div class="card shadow-lg border-0" style="border-radius:20px;overflow:hidden">
                <div class="card-header text-white text-center" style="background: linear-gradient(135deg, #ef4444, #dc2626)">
                    <h2>Tracking: <strong><?= $shipment['tracking_number'] ?></strong></h2>
                    <span class="status-badge badge bg-light text-dark"><?= ucwords(str_replace('_', ' ', $shipment['status'])) ?></span>
                </div>
                <div class="card-body p-5">
                    <div class="row text-center mb-5">
                        <div class="col-md-6">
                            <h5>From</h5>
                            <p><strong><?=htmlspecialchars($shipment['sender_name'])?></strong><br>
                            <?=htmlspecialchars($shipment['sender_city'].', '.$shipment['sender_country'])?></p>
                        </div>
                        <div class="col-md-6">
                            <h5>To</h5>
                            <p><strong><?=htmlspecialchars($shipment['receiver_name'])?></strong><br>
                            <?=htmlspecialchars($shipment['receiver_city'].', '.$shipment['receiver_country'])?></p>
                        </div>
                    </div>

                    <h4>Tracking Updates</h4>
                    <div class="timeline">
                        <?php foreach ($events as $index => $e): ?>
                            <div class="timeline-item">
                                <div class="timeline-dot"></div>
                                <div class="timeline-content">
                                    <div class="fw-bold"><?=htmlspecialchars($e['event_description'])?></div>
                                    <small class="text-muted">
                                        <i class="fas fa-map-marker-alt"></i> <?=htmlspecialchars($e['location'])?> 
                                        • <?=date('M j, Y - g:i A', strtotime($e['event_date']))?>
                                    </small>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <script>
        // Auto-focus input if tracking number exists
        <?php if ($tracking_number): ?>
            document.querySelector('input[name="tracking_number"]').select();
        <?php endif; ?>
    </script>
</body>
</html>