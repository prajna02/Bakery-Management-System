<?php
require_once __DIR__.'/../config/database.php';

/**
 * Executes a database query with parameters
 */
function executeQuery($sql, $params = [], $types = '') {
    $conn = getDBConnection();
    
    if (!$conn) {
        error_log("[DB ERROR] Connection failed");
        return false;
    }

    // Prepare statement
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        error_log("[DB ERROR] Prepare failed: " . $conn->error);
        return false;
    }

    // Bind parameters if provided
    if (!empty($params)) {
        // If types not provided, determine them automatically
        if (empty($types)) {
            $types = '';
            foreach ($params as $param) {
                if (is_int($param)) $types .= 'i';
                elseif (is_float($param)) $types .= 'd';
                else $types .= 's';
            }
        }
        
        if (!$stmt->bind_param($types, ...$params)) {
            error_log("[DB ERROR] Bind failed: " . $stmt->error);
            return false;
        }
    }

    // Execute query
    if (!$stmt->execute()) {
        error_log("[DB ERROR] Execute failed: " . $stmt->error);
        return false;
    }

    // Return appropriate result
    $result = $stmt->get_result();
    return $result ? $result : true;
}

// ... (rest of the functions remain the same with added error handling)
/**
 * Geocodes an address using Google Maps API
 * @param string $address The address to geocode
 * @return array|null Returns ['lat', 'lng'] or null on failure
 */
function geocodeAddress($address) {
    $apiKey = 'AIzaSyCI51y5AoFPNgoBAyj_juCZV4p-_NS_TRg'; // Replace with your actual key
    
    // Validate input
    if (empty(trim($address))) {
        error_log("[GEOCODE] Empty address provided");
        return null;
    }

    // Build request URL
    $url = "https://maps.googleapis.com/maps/api/geocode/json?" . http_build_query([
        'address' => $address,
        'key' => $apiKey
    ]);

    // Make API request
    $response = @file_get_contents($url);
    if ($response === false) {
        error_log("[GEOCODE] API request failed");
        return null;
    }

    $data = json_decode($response, true);
    
    // Check API response status
    if ($data['status'] !== 'OK') {
        error_log("[GEOCODE] API error: " . $data['status']);
        return null;
    }

    return [
        'lat' => $data['results'][0]['geometry']['location']['lat'],
        'lng' => $data['results'][0]['geometry']['location']['lng']
    ];
}

/**
 * Calculates distance between two coordinates using Haversine formula
 * @param float $lat1 Latitude of point 1
 * @param float $lng1 Longitude of point 1
 * @param float $lat2 Latitude of point 2
 * @param float $lng2 Longitude of point 2
 * @return float Distance in kilometers
 */
function calculateDistance($lat1, $lng1, $lat2, $lng2) {
    $earthRadius = 6371; // Earth's radius in km
    
    // Convert degrees to radians
    $dLat = deg2rad($lat2 - $lat1);
    $dLng = deg2rad($lng2 - $lng1);

    // Haversine formula
    $a = sin($dLat/2) * sin($dLat/2) + 
         cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * 
         sin($dLng/2) * sin($dLng/2);
    
    $c = 2 * atan2(sqrt($a), sqrt(1-$a));
    
    return $earthRadius * $c;
}

/**
 * Validates if delivery is available to an address
 * @param string $address Delivery address
 * @param array $bakeryLocation ['lat' => x, 'lng' => y]
 * @param float $maxDistance Maximum allowed distance in km
 * @return array|string Returns coordinates if valid, error message if invalid
 */
function validateDelivery($address, $bakeryLocation, $maxDistance = 2) {
    $coords = geocodeAddress($address);
    if (!$coords) {
        return "Could not validate address";
    }

    $distance = calculateDistance(
        $bakeryLocation['lat'], 
        $bakeryLocation['lng'],
        $coords['lat'],
        $coords['lng']
    );

    if ($distance > $maxDistance) {
        return sprintf(
            "Delivery only available within %.1f km. Your address is %.1f km away.",
            $maxDistance,
            $distance
        );
    }

    return $coords;
}

/**
 * Gets the current user's cart total
 * @return float Total amount in cart
 */
function getCartTotal() {
    if (empty($_SESSION['cart'])) return 0.0;
    
    $total = 0.0;
    foreach ($_SESSION['cart'] as $item) {
        $total += $item['price'] * $item['quantity'];
    }
    return round($total, 2);
}

/**
 * Redirects to a URL with optional status code
 * @param string $url URL to redirect to
 * @param int $statusCode HTTP status code (default: 302)
 */
function redirect($url, $statusCode = 302) {
    header("Location: $url", true, $statusCode);
    exit;
}

/**
 * Sanitizes output to prevent XSS
 * @param string $data The data to sanitize
 * @return string Sanitized output
 */
function sanitizeOutput($data) {
    return htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
}
function getProductImage($imagePath) {
    // Default image if none provided
    if (empty($imagePath)) {
        return '/bakezone/assets/images/products/default.jpg';
    }
    // Return full path to image
    return '/bakezone/assets/images/products/' . $imagePath;
}
?>