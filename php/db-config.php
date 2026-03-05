<?php
/**
 * ============================================================================
 * Database Configuration & Connection Helper Functions
 * ============================================================================
 * 
 * PURPOSE:
 * This file provides database connectivity and common helper functions used
 * throughout the application. It includes:
 * 1. PostgreSQL connection via PDO (PHP Data Objects)
 * 2. Authentication/authorization helpers (requireAuth)
 * 3. JSON response utilities (jsonResponse, getJsonBody)
 * 
 * WHY PDO?
 * PDO is PHP's modern database abstraction layer that provides:
 * - Prepared statements (prevents SQL injection attacks)
 * - Support for multiple database types (PostgreSQL, MySQL, SQLite, etc.)
 * - Consistent error handling
 * - Better performance than older mysql_* functions
 * 
 * USAGE:
 * This file is included by bootstrap.php, which is loaded by all endpoints
 * 
 * SECURITY NOTE:
 * The database password is currently hardcoded (NOT SECURE for production!)
 * For production deployment:
 * 1. Move credentials to environment variables
 * 2. Use .env file with a library like vlucas/phpdotenv
 * 3. Never commit real credentials to version control
 */

// ============================================================================
// DATABASE CONNECTION CONSTANTS
// ============================================================================
// Database connection parameters for PostgreSQL running on XAMPP
// These define HOW to connect to the database server

define('DB_HOST',     'localhost');   // Database server address (localhost = same machine)
define('DB_PORT',     '5432');        // PostgreSQL default port (5432)
define('DB_NAME',     'postgres');    // Database name (the default PostgreSQL database)
define('DB_USER',     'postgres');    // Database username (default superuser)
define('DB_PASS',     'Sergiu9512'); // Database password (⚠️ SECURITY RISK: hardcoded password!)
define('DB_CHARSET',  'utf8');        // Character encoding for text (utf8 supports all languages)

/**
 * ============================================================================
 * Get Database Connection (PDO Instance)
 * ============================================================================
 * 
 * Returns a PDO connection to the PostgreSQL database. This connection is
 * reused across the entire request (singleton pattern) for efficiency.
 * 
 * HOW IT WORKS:
 * 1. First call: Creates new PDO connection and stores it in static variable
 * 2. Subsequent calls: Returns the same connection (no need to reconnect)
 * 
 * PDO CONNECTION OPTIONS:
 * - ATTR_ERRMODE = EXCEPTION: Throw exceptions on database errors (easier debugging)
 * - ATTR_DEFAULT_FETCH_MODE = ASSOC: Return rows as associative arrays (easier to use)
 * - ATTR_EMULATE_PREPARES = false: Use real prepared statements (more secure)
 * 
 * PREPARED STATEMENTS EXAMPLE:
 * $stmt = $pdo->prepare('SELECT * FROM users WHERE email = :email');
 * $stmt->execute(['email' => $email]);
 * This prevents SQL injection because :email is safely escaped
 * 
 * @return PDO  The database connection object
 * @throws PDOException  If connection fails (wrong password, server down, etc.)
 */
function getDBConnection(): PDO
{
    // Static variable persists across function calls (singleton pattern)
    // First call: $pdo is null, so we create connection
    // Later calls: $pdo already exists, so we return it immediately
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }

    // Build DSN (Data Source Name) - the connection string for PostgreSQL
    // Format: pgsql:host=localhost;port=5432;dbname=postgres;options=--client_encoding=utf8
    $dsn = sprintf(
        'pgsql:host=%s;port=%s;dbname=%s;options=--client_encoding=%s',
        DB_HOST, DB_PORT, DB_NAME, DB_CHARSET
    );

    // Create PDO connection with security options
    $pdo = new PDO($dsn, DB_USER, DB_PASS, [
        // Throw exceptions on errors instead of silent failures
        // Makes debugging easier: if query fails, you get clear error message
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        
        // Return database rows as associative arrays by default
        // Example: ['id' => 1, 'name' => 'John'] instead of numeric indices
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        
        // Use real prepared statements (don't emulate them in PHP)
        // More secure: database handles parameter escaping, not PHP
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);

    return $pdo;
}

/**
 * ============================================================================
 * Close Database Connection (NO-OP)
 * ============================================================================
 * 
 * This function exists for backward compatibility but does nothing.
 * 
 * WHY IT'S EMPTY:
 * PDO automatically closes the connection when the script ends or when the
 * $pdo variable goes out of scope. Manual closing is rarely needed.
 * 
 * WHEN PDO CLOSES:
 * - End of script execution
 * - Last reference to PDO object is removed ($pdo = null)
 * - PHP garbage collector runs
 */
function closeDBConnection(): void {}

// ============================================================================
// SESSION & AUTHENTICATION HELPERS
// ============================================================================

/**
 * ============================================================================
 * Require Authentication (Authorization Guard)
 * ============================================================================
 * 
 * This function enforces authentication and authorization for protected endpoints.
 * It checks if a user is logged in and optionally verifies their role.
 * 
 * AUTHENTICATION: "Who are you?"
 * - Checks if $_SESSION['user_id'] exists (user is logged in)
 * 
 * AUTHORIZATION: "What are you allowed to do?"
 * - Checks if $_SESSION['role'] matches one of the allowed roles
 * 
 * HOW SESSIONS WORK:
 * When user logs in (php/auth/login.php):
 * - $_SESSION['user_id'] = 123
 * - $_SESSION['role'] = 'customer'  (or 'admin' or 'technician')
 * - $_SESSION['email'] = 'user@example.com'
 * 
 * PHP stores this data server-side and sends a cookie to the browser
 * On subsequent requests, browser sends cookie back, PHP loads session data
 * 
 * USAGE EXAMPLES:
 * 
 * 1. Any logged-in user:
 *    requireAuth();
 *    // Allows customer, admin, technician
 * 
 * 2. Admin only:
 *    requireAuth(['admin']);
 *    // Only users with role='admin' can proceed
 * 
 * 3. Admin or technician:
 *    requireAuth(['admin', 'technician']);
 *    // Allows either role
 * 
 * RESPONSE CODES:
 * - 401 Unauthorized: Not logged in (no session)
 * - 403 Forbidden: Logged in but wrong role
 * 
 * @param string[] $roles  Array of allowed role names (empty = any authenticated user)
 * @return void  Exits script if authentication/authorization fails
 */
function requireAuth(array $roles = []): void
{
    // Start session if not already started (usually bootstrap.php starts it)
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    // Check if user is logged in (has user_id in session)
    // This is set during login (php/auth/login.php) and register (php/auth/register.php)
    if (empty($_SESSION['user_id'])) {
        // User is not logged in - return 401 Unauthorized
        http_response_code(401);
        echo json_encode([
            'success' => false,
            'message' => 'Unauthenticated'  // Frontend should redirect to login page
        ]);
        exit;  // Stop script execution - no further code runs
    }

    // If specific roles are required, check if user's role matches
    // Example: requireAuth(['admin']) checks if $_SESSION['role'] === 'admin'
    if (!empty($roles) && !in_array($_SESSION['role'] ?? '', $roles, true)) {
        // User is logged in but doesn't have required role - return 403 Forbidden
        http_response_code(403);
        echo json_encode([
            'success' => false,
            'message' => 'Forbidden'  // User doesn't have permission for this action
        ]);
        exit;  // Stop script execution
    }
    
    // If we reach here, user is authenticated and authorized
    // Script continues with the actual endpoint logic
}

// ============================================================================
// JSON RESPONSE UTILITIES
// ============================================================================

/**
 * ============================================================================
 * Send JSON Response and Exit
 * ============================================================================
 * 
 * Helper function to output JSON data with proper HTTP status code and headers.
 * After sending response, the script exits (no further code executes).
 * 
 * This ensures consistent response format across all endpoints and prevents
 * accidental additional output that would corrupt the JSON.
 * 
 * STANDARD RESPONSE FORMAT:
 * Success: { "success": true, "data": {...} }
 * Error:   { "success": false, "message": "Error description" }
 * 
 * USAGE EXAMPLES:
 * 
 * 1. Success with data:
 *    jsonResponse(['success' => true, 'data' => $products]);
 * 
 * 2. Error response:
 *    jsonResponse(['success' => false, 'message' => 'Not found'], 404);
 * 
 * 3. Created resource:
 *    jsonResponse(['success' => true, 'id' => $newId], 201);
 * 
 * COMMON HTTP STATUS CODES:
 * - 200 OK: Successful GET/PUT/DELETE
 * - 201 Created: Successful POST that created a resource
 * - 400 Bad Request: Invalid input data
 * - 401 Unauthorized: Not logged in
 * - 403 Forbidden: Logged in but insufficient permissions
 * - 404 Not Found: Resource doesn't exist
 * - 500 Server Error: Unexpected error (database down, etc.)
 * 
 * @param mixed $data    Data to encode as JSON (usually an array)
 * @param int   $status  HTTP status code (default 200 OK)
 * @return void  Never returns (exits after sending response)
 */
function jsonResponse(mixed $data, int $status = 200): void
{
    // Set HTTP status code (200, 404, 500, etc.)
    http_response_code($status);
    
    // Set Content-Type header (tells browser this is JSON, not HTML)
    // charset=utf-8 ensures special characters display correctly
    header('Content-Type: application/json; charset=utf-8');
    
    // Convert PHP array/object to JSON string and output it
    // json_encode handles escaping special characters, quotes, etc.
    echo json_encode($data);
    
    // Exit script - prevents any code after this from running
    // This is crucial for clean JSON output (no trailing whitespace, debug output, etc.)
    exit;
}

/**
 * ============================================================================
 * Get Request Body as JSON
 * ============================================================================
 * 
 * Reads the raw request body and decodes it as JSON into a PHP array.
 * Used for POST/PUT/PATCH requests that send JSON data.
 * 
 * HOW HTTP REQUESTS WORK:
 * - GET: Data in URL query string ($_GET)
 * - POST (form): Data in $_POST
 * - POST (JSON): Data in raw request body (not in $_POST!)
 * 
 * Modern JavaScript sends JSON like this:
 * fetch('/api/endpoint', {
 *   method: 'POST',
 *   headers: { 'Content-Type': 'application/json' },
 *   body: JSON.stringify({ name: 'John', age: 30 })
 * })
 * 
 * PHP doesn't automatically parse JSON bodies - we must read and decode manually
 * 
 * USAGE EXAMPLE:
 * $data = getJsonBody();
 * $name = $data['name'] ?? null;
 * $email = $data['email'] ?? null;
 * 
 * WHY ??:
 * The ?? operator provides a default value if key doesn't exist
 * Prevents "Undefined array key" errors
 * 
 * @return array  Parsed JSON data as associative array (empty array if no body)
 */
function getJsonBody(): array
{
    // Read raw request body from PHP input stream
    // This is the actual HTTP request body (the JSON string)
    $raw = file_get_contents('php://input');
    
    // If body is empty, return empty array
    // If body contains JSON, decode it to array (second param true = associative array)
    // If JSON is invalid, json_decode returns null, so we use ?? [] as fallback
    return $raw ? (json_decode($raw, true) ?? []) : [];
}

// ============================================================================
// DATABASE CONFIG COMPLETE
// ============================================================================
// Available functions:
// - getDBConnection(): Get PDO instance for database queries
// - requireAuth($roles): Enforce authentication and authorization
// - jsonResponse($data, $status): Send JSON response and exit
// - getJsonBody(): Parse JSON request body
// ============================================================================


