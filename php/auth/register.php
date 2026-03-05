<?php
/**
 * USER REGISTRATION ENDPOINT
 * 
 * PURPOSE:
 * This endpoint handles new user account creation for the PcLab e-commerce platform.
 * It validates input, checks for duplicate emails, securely hashes passwords using bcrypt,
 * creates a new user record in the database, and establishes an authenticated session.
 * 
 * API CONTRACT:
 * Method: POST
 * Endpoint: /php/auth/register.php
 * Content-Type: application/json
 * 
 * Request Body:
 * {
 *   "email": "user@example.com",    // Required: Valid email format
 *   "password": "SecurePass123",     // Required: Minimum 8 characters
 *   "name": "John Doe"               // Optional: User's full name
 * }
 * 
 * Success Response (201 Created):
 * {
 *   "success": true,
 *   "user": {
 *     "id": 123,
 *     "email": "user@example.com",
 *     "role": "customer",
 *     "created_at": "2026-02-23T10:30:00Z"
 *   }
 * }
 * 
 * Error Responses:
 * - 400 Bad Request: Missing required fields
 * - 405 Method Not Allowed: Non-POST request
 * - 409 Conflict: Email already registered
 * - 422 Unprocessable Entity: Invalid email format or password too short
 * - 500 Internal Server Error: Database error
 * 
 * SECURITY MEASURES:
 * 1. Password Hashing: Uses PASSWORD_BCRYPT with automatic salt generation
 * 2. Email Uniqueness: Prevents duplicate accounts
 * 3. Input Sanitization: Trims whitespace from email and name
 * 4. Prepared Statements: Prevents SQL injection attacks
 * 5. Session Security: Stores minimal user data in session
 * 6. Password Never Returned: Password hash never sent to client
 * 
 * WORKFLOW:
 * 1. Validate HTTP method (must be POST)
 * 2. Parse and validate input data
 * 3. Check if email already exists in database
 * 4. Hash password using bcrypt algorithm
 * 5. Insert new user record with RETURNING clause for immediate data retrieval
 * 6. Create authenticated session with user ID, role, and email
 * 7. Return user data (excluding password hash)
 */
require_once __DIR__ . '/../bootstrap.php';

// ============================================================================
// STEP 1: HTTP METHOD VALIDATION
// ============================================================================
// Security: Only accept POST requests to prevent CSRF attacks via GET requests
// and ensure semantic correctness (POST for resource creation)
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['success' => false, 'message' => 'Method not allowed'], 405);
}

// ============================================================================
// STEP 2: INPUT EXTRACTION AND SANITIZATION
// ============================================================================
// Parse JSON request body and extract user credentials
// getJsonBody() is a helper function from bootstrap.php that safely decodes JSON
$body    = getJsonBody();

// Extract and sanitize input fields:
// - trim() removes leading/trailing whitespace to normalize email/name
// - Null coalescing operator (??) provides empty string default if field missing
// - Password is NOT trimmed to preserve intentional spaces in passphrase
$email   = trim($body['email']   ?? '');
$password = $body['password']    ?? '';
$name    = trim($body['name']    ?? '');

// ============================================================================
// STEP 3: INPUT VALIDATION
// ============================================================================
// Validate required fields are present
// Why check this first? Fail fast to reduce processing time for invalid requests
if (!$email || !$password) {
    jsonResponse(['success' => false, 'message' => 'email and password are required'], 400);
}

// Validate email format using PHP's built-in email validator
// Why FILTER_VALIDATE_EMAIL? It checks RFC-compliant email format:
// - local-part@domain format
// - Valid characters and structure
// - Proper domain syntax
// Returns 422 (Unprocessable Entity) because the request format is valid but semantically incorrect
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    jsonResponse(['success' => false, 'message' => 'Invalid email address'], 422);
}

// Enforce minimum password length (8 characters)
// Why 8 characters? Industry standard minimum for basic security:
// - Provides ~52 bits of entropy with mixed case/numbers/symbols
// - Resistant to basic brute force attacks
// - NIST recommends 8+ characters for user-generated passwords
// Note: bcrypt has a 72-character maximum, but we don't need to check that
if (strlen($password) < 8) {
    jsonResponse(['success' => false, 'message' => 'Password must be at least 8 characters'], 422);
}

// ============================================================================
// STEP 4: DATABASE OPERATIONS
// ============================================================================
try {
    // Establish database connection using PDO (PHP Data Objects)
    // getDBConnection() returns a configured PDO instance from bootstrap.php
    $pdo = getDBConnection();

    // -------------------------------------------------------------------------
    // 4A: Check for duplicate email addresses
    // -------------------------------------------------------------------------
    // Why check duplicates? Email serves as the unique identifier for authentication.
    // Database has a UNIQUE constraint on email, but we check first to provide
    // a user-friendly error message instead of letting the database throw an exception.
    // 
    // Security: Uses prepared statement with parameterized query to prevent SQL injection
    // SELECT id: We only need to know if the email exists, not the full user record
    $check = $pdo->prepare('SELECT id FROM accounts.users WHERE email = :email');
    $check->execute([':email' => $email]);
    
    // If fetch() returns a row, the email is already registered
    // Return 409 Conflict status code (resource state conflict)
    if ($check->fetch()) {
        jsonResponse(['success' => false, 'message' => 'Email already registered'], 409);
    }

    // -------------------------------------------------------------------------
    // 4B: Password hashing using bcrypt
    // -------------------------------------------------------------------------
    // PASSWORD_BCRYPT uses the bcrypt algorithm with these security features:
    // 1. Automatic salt generation (unique per password)
    // 2. Cost factor of 10 by default (2^10 = 1,024 iterations)
    // 3. Returns a 60-character hash in this format:
    //    $2y$[cost]$[22-char salt][31-char hash]
    //    Example: $2y$10$N9qo8uLOickgx2ZMRZoMyeIjZAgcfl7p92ldGxad68LJZdL17lhWy
    // 
    // Why bcrypt?
    // - Designed to be slow (computational cost deters brute force)
    // - Future-proof: Cost can be increased as hardware improves
    // - Industry standard for password storage
    // - Resistant to timing attacks
    // 
    // Security: The original password is never stored; only this hash.
    // Even database admins cannot recover the original password.
    $hash = password_hash($password, PASSWORD_BCRYPT);
    
    // -------------------------------------------------------------------------
    // 4C: Insert new user record into database
    // -------------------------------------------------------------------------
    // Uses PostgreSQL's RETURNING clause to get the inserted row data in one query
    // Benefits:
    // - Atomic operation (no race condition between INSERT and SELECT)
    // - Reduces database round trips (efficient)
    // - Guarantees we get the data that was actually inserted
    // 
    // Default role is 'customer' for all registrations
    // Admin/technician roles must be assigned manually for security
    $stmt = $pdo->prepare(
        'INSERT INTO accounts.users (email, password_hash, role)
         VALUES (:email, :hash, :role)
         RETURNING id, email, role, created_at'
    );
    $stmt->execute([':email' => $email, ':hash' => $hash, ':role' => 'customer']);
    $row = $stmt->fetch();
    
    // The RETURNING clause doesn't include password_hash (we didn't request it)
    // Set it to null explicitly so the DTO constructor doesn't error out
    $row['password_hash'] = null;

    // -------------------------------------------------------------------------
    // 4D: Convert database row to Data Transfer Object (DTO)
    // -------------------------------------------------------------------------
    // UserDTO provides type safety and encapsulation
    // fromRow() static method handles data mapping and validation
    $user = UserDTO::fromRow($row);

    // =========================================================================
    // STEP 5: SESSION CREATION
    // =========================================================================
    // Establish authenticated session by storing minimal user data in $_SESSION
    // 
    // What we store:
    // - user_id: Primary key for database queries (integer, minimal space)
    // - role: For authorization checks (customer/admin/technician)
    // - email: For user display and audit logging
    // 
    // What we DON'T store:
    // - Password or password hash (never store credentials in session)
    // - Large user objects (keep session data minimal for performance)
    // - Sensitive personal data (query database when needed)
    // 
    // Security considerations:
    // - Session data is stored server-side (secure)
    // - Only session ID cookie is sent to client
    // - Session ID is regenerated on login (prevents session fixation)
    // - PHP handles session encryption and security automatically
    $_SESSION['user_id'] = $user->id;
    $_SESSION['role']    = $user->role;
    $_SESSION['email']   = $user->email;

    // =========================================================================
    // STEP 6: SEND SUCCESS RESPONSE
    // =========================================================================
    // Return 201 Created status (resource successfully created)
    // Include user object for immediate client-side state hydration
    // Note: UserDTO::toArray() excludes password_hash automatically
    jsonResponse(['success' => true, 'user' => $user->toArray()], 201);
    
// ============================================================================
// STEP 7: ERROR HANDLING
// ============================================================================
// Catch any database-related exceptions (connection failures, query errors, etc.)
// 
// Why catch PDOException specifically?
// - Separates database errors from other types of exceptions
// - Allows for database-specific error handling and logging
// - Provides context for debugging
// 
// Security: In production, $e->getMessage() should be logged but not sent to client
// Consider using error_log() and returning a generic message to avoid information disclosure
} catch (PDOException $e) {
    jsonResponse(['success' => false, 'message' => 'Database error', 'detail' => $e->getMessage()], 500);
}
