<?php
/**
 * ============================================================================
 * Bootstrap File - Global Initialization for All API Endpoints
 * ============================================================================
 * 
 * PURPOSE:
 * This file must be included at the top of EVERY API endpoint (PHP file that
 * handles HTTP requests from the frontend). It ensures consistent behavior
 * across the entire application by setting up:
 * - Error handling (prevents HTML errors from breaking JSON responses)
 * - Database connection
 * - Data Transfer Objects (DTOs)
 * - Session management
 * - CORS headers (for cross-origin requests during development)
 * - JSON response headers
 * 
 * WHY THIS IS NEEDED:
 * Without this bootstrap, each endpoint would need to manually:
 * 1. Configure error reporting
 * 2. Include database config
 * 3. Load all DTO classes
 * 4. Start sessions
 * 5. Set CORS headers
 * This centralizes all that setup in ONE place for consistency and maintainability.
 * 
 * USAGE:
 * Include this as the FIRST line in any API endpoint:
 * require_once __DIR__ . '/../bootstrap.php';  // Adjust path as needed
 * 
 * FILES THAT USE THIS:
 * - php/auth/*.php (login, register, logout, me)
 * - php/cart/index.php
 * - php/orders/*.php
 * - php/builds/index.php
 * - php/admin/*.php
 * - php/assembly/*.php
 * - php/careers/*.php
 * - etc. (all API endpoints)
 */

// ============================================================================
// ERROR HANDLING CONFIGURATION
// ============================================================================
// Suppress HTML error output to prevent corrupting JSON responses
// In production APIs, errors should be logged to files, not displayed to users
// If PHP throws a warning/error and display_errors is ON, it outputs HTML
// which breaks the JSON format expected by the frontend
ini_set('display_errors', '0');             // Don't show errors in browser
ini_set('display_startup_errors', '0');     // Don't show startup errors
error_reporting(E_ALL);                     // Report all errors (to log files)

// ============================================================================
// DATABASE CONNECTION
// ============================================================================
// Load the database configuration and connection helper functions
// This provides: getDBConnection(), requireAuth(), jsonResponse(), getJsonBody()
require_once __DIR__ . '/db-config.php';

// ============================================================================
// DATA TRANSFER OBJECTS (DTOs) - AUTO-LOAD
// ============================================================================
// DTOs are classes that represent database entities (User, Product, Order, etc.)
// They provide:
// - Type-safe data structures (PHP 8 readonly properties)
// - Consistent serialization (toArray() method for JSON output)
// - Security (hide sensitive fields like password_hash)
// 
// Instead of manually including each DTO, we auto-load all files from dto/
// This ensures all endpoints have access to all DTOs without explicit requires
$dtoDir = __DIR__ . '/dto/';
foreach (glob($dtoDir . '*.php') as $file) {
    require_once $file;
}
// After this loop, classes like UserDTO, ProductDTO, OrderDTO, etc. are available

// ============================================================================
// SESSION MANAGEMENT
// ============================================================================
// Start PHP session if not already started
// Sessions store user login state across requests:
// - $_SESSION['user_id']: The logged-in user's database ID
// - $_SESSION['role']: User's role (customer, technician, admin)
// - $_SESSION['email']: User's email address
// 
// Sessions are used by requireAuth() to verify if user is logged in
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ============================================================================
// JSON RESPONSE HEADERS
// ============================================================================
// All our API endpoints return JSON (never HTML)
// Set the Content-Type header so browsers parse responses correctly
header('Content-Type: application/json; charset=utf-8');

// ============================================================================
// CORS (Cross-Origin Resource Sharing) HEADERS
// ============================================================================
// During development, frontend files are often served from different ports
// (e.g., frontend on localhost:3000, backend on localhost:80)
// CORS headers tell the browser: "It's OK to accept responses from this origin"
// 
// WHY NEEDED:
// Browsers block cross-origin requests by default for security
// We allow localhost/127.0.0.1 to make requests during XAMPP development
// 
// IMPORTANT: In production, replace this with your actual domain
// Example: if (in_array($origin, ['https://yourdomain.com'], true))
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
if (in_array($origin, ['http://localhost', 'http://127.0.0.1'], true)) {
    header("Access-Control-Allow-Origin: $origin");           // Allow requests from this origin
    header('Access-Control-Allow-Credentials: true');         // Allow cookies/sessions
    header('Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS'); // Allowed HTTP methods
    header('Access-Control-Allow-Headers: Content-Type, X-Requested-With');         // Allowed headers
}

// ============================================================================
// PREFLIGHT REQUEST HANDLING
// ============================================================================
// Before making cross-origin POST/PUT/DELETE requests, browsers send an
// OPTIONS request (called a "preflight") to check if the request is allowed
// We respond with 204 NO CONTENT to approve the preflight, then exit
// The browser then sends the actual POST/PUT/DELETE request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);  // 204 = No Content (success but no body)
    exit;
}

// ============================================================================
// BOOTSTRAP COMPLETE
// ============================================================================
// At this point, the endpoint has:
// ✓ Error handling configured
// ✓ Database connection available (getDBConnection())
// ✓ All DTOs loaded
// ✓ Session started
// ✓ JSON headers set
// ✓ CORS configured
// 
// The endpoint can now proceed with its specific logic
// ============================================================================
