<?php
/**
 * ============================================================================
 * GOOGLE GEMINI AI API PROXY
 * ============================================================================
 * 
 * PURPOSE:
 * This proxy securely forwards client requests to Google's Gemini AI API.
 * It acts as a middleware to hide the API key from client-side JavaScript.
 * 
 * WHY USE A PROXY?
 * ===========================
 * SECURITY CONCERNS:
 * - Exposing API keys in client-side JavaScript is a security risk
 * - Anyone can inspect browser code and steal the key
 * - Stolen keys can result in unauthorized usage and billing charges
 * 
 * PROXY BENEFITS:
 * - API key stored securely on server (config.php)
 * - Client only communicates with our server
 * - We control rate limiting if needed
 * - Can add logging, caching, or filtering
 * 
 * WORKFLOW:
 * ===========================
 * 1. Client JavaScript sends POST request to this proxy
 * 2. Proxy validates request and loads API key from config.php
 * 3. Proxy forwards request to Google Gemini API via cURL
 * 4. Proxy receives response from Google
 * 5. Proxy forwards response back to client
 * 
 * API ENDPOINT:
 * POST /php/ai-proxy.php
 * Body: { contents: [{ parts: [{ text: "..." }] }], generationConfig: {...} }
 * 
 * SECURITY RECOMMENDATIONS:
 * - Move config.php OUTSIDE webroot (e.g., one level up)
 * - Set restrictive file permissions (chmod 600 config.php)
 * - Add rate limiting to prevent abuse
 * - Consider IP whitelisting for production
 * - Log all requests for audit trail
 * 
 * ERROR HANDLING:
 * - 405: Method not allowed (only POST accepted)
 * - 400: Invalid or missing request body
 * - 500: Configuration error or API failure
 * 
 * @author PcLab Development Team
 * @version 1.0
 * @see https://ai.google.dev/docs
 */

// Set JSON response header for all responses
header('Content-Type: application/json');

// ============================================================================
// HTTP METHOD VALIDATION
// ============================================================================
// Only accept POST requests to prevent accidental GET parameter exposure
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405); // Method Not Allowed
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

// ============================================================================
// API KEY CONFIGURATION
// ============================================================================
// Load API key from config file (should NOT be in version control)
$configPath = __DIR__ . '/config.php';

if (!file_exists($configPath)) {
    http_response_code(500); // Internal Server Error
    echo json_encode([
        'error' => 'config.php not found. Create config.php with $GOOGLE_API_KEY'
    ]);
    exit;
}

// Include config file which should define: $GOOGLE_API_KEY = 'your-key-here';
require_once $configPath;

// ============================================================================
// REQUEST BODY EXTRACTION
// ============================================================================
// Read raw POST body (JSON payload from client)
// php://input stream allows us to read the raw request body
$input = file_get_contents('php://input');

if (!$input) {
    http_response_code(400); // Bad Request
    echo json_encode(['error' => 'No input provided']);
    exit;
}

// ============================================================================
// GOOGLE GEMINI API REQUEST
// ============================================================================
// Construct the full API URL with authentication key
// Model: gemini-2.0-flash (fast, efficient, cost-effective)
// Alternative models: gemini-pro, gemini-pro-vision
$googleUrl = 'https://generativelanguage.googleapis.com/v1beta/models/gemini-2.0-flash:generateContent?key=' 
             . urlencode($GOOGLE_API_KEY);

// Initialize cURL session for HTTP request
$ch = curl_init($googleUrl);

// Configure cURL options
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);           // Return response as string
curl_setopt($ch, CURLOPT_POST, true);                     // Use POST method
curl_setopt($ch, CURLOPT_POSTFIELDS, $input);             // Send client's JSON payload
curl_setopt($ch, CURLOPT_HTTPHEADER, array(
    'Content-Type: application/json'                       // Specify JSON content type
));

// Execute the request to Google's API
$response = curl_exec($ch);

// Capture HTTP status code from Google's response
$httpcode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

// Capture any cURL errors (network issues, timeouts, etc.)
$curlErr = curl_error($ch);

// Close cURL session to free resources
curl_close($ch);

// ============================================================================
// ERROR HANDLING
// ============================================================================
// Check if cURL request failed (network error, timeout, etc.)
if ($response === false) {
    http_response_code(500); // Internal Server Error
    echo json_encode(['error' => $curlErr]);
    exit;
}

// ============================================================================
// RESPONSE FORWARDING
// ============================================================================
// Pass through Google's HTTP status code to client
// This maintains proper HTTP semantics (200, 400, 429, 500, etc.)
http_response_code($httpcode);

// Forward Google's response body directly to client
// This preserves the exact JSON structure Google returns
echo $response;

?>
