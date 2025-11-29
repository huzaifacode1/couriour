<?php
declare(strict_types=1);

header('Content-Type: application/json');

// Set DB environment variables for local XAMPP
putenv('DB_HOST=localhost');
putenv('DB_NAME=courier_db');
putenv('DB_USER=root');
putenv('DB_PASS=');

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/auth_functions.php';

// Allow public tracking from frontend. If you want to restrict tracking to logged-in users,
// uncomment the check below.
/*
if (!auth_is_logged_in() || (auth_user()['role'] ?? '') !== 'agent') {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}
*/

try {
    // Get JSON input
    $input = json_decode(file_get_contents('php://input'), true);
    $trackingNumber = trim($input['tracking_number'] ?? '');
    
    if (!$trackingNumber) {
        echo json_encode(['success' => false, 'error' => 'Tracking number is required']);
        exit;
    }
    
    $conn = \Config\Database::getConnection();
    
    // Step 1: Check internal database
    $stmt = $conn->prepare('
        SELECT 
            c.courier_id, 
            c.tracking_number, 
            c.customer_id, 
            c.courier_type, 
            c.origin, 
            c.destination, 
            c.status, 
            c.delivery_date, 
            cu.full_name as customer_name
        FROM courier c
        LEFT JOIN customer cu ON c.customer_id = cu.customer_id
        WHERE c.tracking_number = :tracking_number
        LIMIT 1
    ');
    $stmt->execute(['tracking_number' => $trackingNumber]);
    $shipment = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($shipment) {
        // Found in internal database
        echo json_encode([
            'success' => true,
            'data' => [
                'tracking_number' => $shipment['tracking_number'],
                'customer_name' => $shipment['customer_name'],
                'courier_type' => $shipment['courier_type'],
                'origin' => $shipment['origin'],
                'destination' => $shipment['destination'],
                'status' => $shipment['status'],
                'delivery_date' => $shipment['delivery_date'],
                'source' => 'Internal DB'
            ]
        ]);
        exit;
    }
    
    // Step 2: If not found, check external courier APIs
    // Placeholder for AfterShip/EasyPost integration
    // For now, return "not found"
    
    // Future: Uncomment and configure with your API key
    /*
    $externalData = trackViaAfterShip($trackingNumber);
    if ($externalData) {
        echo json_encode([
            'success' => true,
            'data' => $externalData
        ]);
        exit;
    }
    */
    
    echo json_encode(['success' => false, 'error' => 'Shipment not found in internal database. External tracking not configured.']);
    
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Server error: ' . $e->getMessage()]);
}

/**
 * Optional: Track via AfterShip API
 * Requires: AFTERSHIP_API_KEY environment variable or constant
 * 
 * @param string $trackingNumber
 * @return array|null Shipment data or null if not found
 */
/*
function trackViaAfterShip($trackingNumber) {
    $apiKey = getenv('AFTERSHIP_API_KEY') ?: 'YOUR_AFTERSHIP_API_KEY';
    
    if ($apiKey === 'YOUR_AFTERSHIP_API_KEY') {
        return null; // API key not configured
    }
    
    $url = 'https://api.aftership.com/v4/trackings?tracking_number=' . urlencode($trackingNumber);
    $headers = [
        'aftership-api-key: ' . $apiKey,
        'Content-Type: application/json'
    ];
    
    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL => $url,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 10
    ]);
    
    $response = curl_exec($ch);
    $statusCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($statusCode === 200) {
        $data = json_decode($response, true);
        if ($data['meta']['code'] === 200 && isset($data['data']['trackings']) && count($data['data']['trackings']) > 0) {
            $tracking = $data['data']['trackings'][0];
            return [
                'tracking_number' => $tracking['tracking_number'],
                'customer_name' => $tracking['title'] ?? 'N/A',
                'courier_type' => $tracking['slug'] ?? 'Unknown',
                'origin' => $tracking['origin_country_iso3'] ?? 'N/A',
                'destination' => $tracking['destination_country_iso3'] ?? 'N/A',
                'status' => $tracking['status'] ?? 'Unknown',
                'delivery_date' => $tracking['delivered_date'] ?? null,
                'source' => 'AfterShip API'
            ];
        }
    }
    
    return null;
}
*/
?>
