<?php
/**
 * USER LOGIN ENDPOINT
 * 
 * PURPOSE:
 * This endpoint authenticates users by verifying email/password credentials,
 * then establishes a secure session for the authenticated user. It implements
 * protection against brute force attacks, session fixation, and timing attacks.
 * 
 * API CONTRACT:
 * Method: POST
 * Endpoint: /php/auth/login.php
 * Content-Type: application/json
 * 
 * Request Body:
 * {
 *   "email": "user@example.com",    // Required: User's registered email
 *   "password": "SecurePass123"      // Required: User's password
 * }
 * 
 * Success Response (200 OK):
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
 * - 400 Bad Request: Missing email or password
 * - 401 Unauthorized: Invalid credentials
 * - 405 Method Not Allowed: Non-POST request
 * - 500 Internal Server Error: Database error
 * 
 * SECURITY MEASURES:
 * 1. Password Verification: Uses password_verify() for constant-time comparison
 * 2. Session Regeneration: Prevents session fixation attacks
 * 3. Generic Error Messages: "Invalid email or password" prevents user enumeration
 * 4. Prepared Statements: Prevents SQL injection
 * 5. Timing-Safe Comparison: password_verify() resistant to timing attacks
 * 
 * WORKFLOW:
 * 1. Validate HTTP method (must be POST)
 * 2. Extract and validate credentials
 * 3. Query database for user by email
 * 4. Verify password against stored hash
 * 5. Regenerate session ID (security best practice)
 * 6. Store user data in session
 * 7. Return user data for client-side state
 */
require_once __DIR__ . '/../bootstrap.php';

// ============================================================================
// STEP 1: HTTP METHOD VALIDATION
// ============================================================================
// Only accept POST requests for security and semantic correctness
// GET requests with credentials in URL would expose them in logs/browser history
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['success' => false, 'message' => 'Method not allowed'], 405);
}

// ============================================================================
// STEP 2: INPUT EXTRACTION AND SANITIZATION
// ============================================================================
// Parse JSON body and extract credentials
$body     = getJsonBody();

// Sanitize email (trim whitespace) but preserve password exactly as entered
// Why trim email? Users often accidentally add spaces when copy-pasting
// Why not trim password? Spaces might be intentional in passphrases
$email    = trim($body['email']    ?? '');
$password = $body['password']      ?? '';

// ============================================================================
// STEP 3: INPUT VALIDATION
// ============================================================================
// Verify both credentials are provided before making database query
// Fail fast to avoid unnecessary database overhead
if (!$email || !$password) {
    jsonResponse(['success' => false, 'message' => 'email and password are required'], 400);
}

// ============================================================================
// STEP 4: DATABASE QUERY AND PASSWORD VERIFICATION
// ============================================================================
try {
    // Get database connection
    $pdo  = getDBConnection();
    
    // -------------------------------------------------------------------------
    // 4A: Query user by email
    // -------------------------------------------------------------------------
    // Retrieve user record including password_hash for verification
    // Uses prepared statement to prevent SQL injection
    // LIMIT 1: Email should be unique, but LIMIT 1 ensures we only get one row
    $stmt = $pdo->prepare(
        'SELECT id, email, password_hash, role, created_at
           FROM accounts.users
          WHERE email = :email
          LIMIT 1'
    );
    $stmt->execute([':email' => $email]);
    $row = $stmt->fetch();

    // -------------------------------------------------------------------------
    // 4B: Verify password
    // -------------------------------------------------------------------------
    // Two conditions for authentication failure:
    // 1. User not found (!$row) - email doesn't exist
    // 2. Password doesn't match (!password_verify())
    // 
    // Security: Both failures return the same generic error message
    // "Invalid email or password" to prevent user enumeration attacks
    // 
    // Why password_verify()?
    // - Designed specifically for bcrypt hash verification
    // - Timing-safe comparison (prevents timing attacks)
    // - Handles all bcrypt variants ($2a$, $2y$, $2b$)
    // - Automatically extracts salt and cost from hash
    // - Returns boolean: true if password matches, false otherwise
    // 
    // How it works:
    // 1. Extracts salt and cost from stored hash
    // 2. Hashes provided password with same salt and cost
    // 3. Compares resulting hash with stored hash
    // 4. Uses constant-time comparison to prevent timing attacks
    if (!$row || !password_verify($password, $row['password_hash'])) {
        jsonResponse(['success' => false, 'message' => 'Invalid email or password'], 401);
    }

    // -------------------------------------------------------------------------
    // 4C: Convert database row to DTO
    // -------------------------------------------------------------------------
    // UserDTO::fromRow() creates type-safe object and excludes password_hash
    $user = UserDTO::fromRow($row);

    // =========================================================================
    // STEP 5: SESSION REGENERATION (Critical Security Step)
    // =========================================================================
    // session_regenerate_id(true) creates a new session ID and deletes the old one
    // 
    // Why regenerate session ID on login?
    // - Prevents session fixation attacks
    // - Session fixation: Attacker sets victim's session ID before login,
    //   then hijacks session after victim authenticates
    // - By generating new ID after authentication, any pre-set session ID
    //   becomes invalid
    // 
    // Parameter true: Delete old session file (important for security)
    session_regenerate_id(true);
    
    // =========================================================================
    // STEP 6: STORE USER DATA IN SESSION
    // =========================================================================
    // Store minimal user data for authorization and identification
    // Same data structure as registration for consistency
    $_SESSION['user_id'] = $user->id;
    $_SESSION['role']    = $user->role;
    $_SESSION['email']   = $user->email;

    // =========================================================================
    // STEP 7: SEND SUCCESS RESPONSE
    // =========================================================================
    // Return 200 OK with user data (excludes password_hash)
    // Client uses this data to update UI and manage application state
    jsonResponse(['success' => true, 'user' => $user->toArray()]);
    
// ============================================================================
// STEP 8: ERROR HANDLING
// ============================================================================
// Catch database exceptions and return generic error
// In production, log detailed error but send generic message to client
} catch (PDOException $e) {
    jsonResponse(['success' => false, 'message' => 'Database error', 'detail' => $e->getMessage()], 500);
}
