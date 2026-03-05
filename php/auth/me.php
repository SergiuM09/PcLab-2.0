<?php
/**
 * CURRENT USER ENDPOINT (Session Validation)
 * 
 * PURPOSE:
 * This endpoint validates the current user's session and returns their profile data.
 * It enables client-side "state hydration" - restoring authentication state after
 * page refresh or when user returns to the site. Acts as a "who am I?" endpoint.
 * 
 * API CONTRACT:
 * Method: GET
 * Endpoint: /php/auth/me.php
 * Authentication: Requires active session (user must be logged in)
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
 * - 401 Unauthorized: No active session or invalid session
 * - 404 Not Found: User in session no longer exists in database
 * - 500 Internal Server Error: Database error
 * 
 * USE CASES:
 * 1. Page Load: Check if user is logged in and get their data
 * 2. Session Validation: Verify session is still valid before API calls
 * 3. Role-Based Routing: Determine which pages user can access
 * 4. State Restoration: Restore user state after page refresh
 * 
 * SECURITY MEASURES:
 * 1. Session Validation: Checks $_SESSION['user_id'] before database query
 * 2. Database Verification: Confirms user still exists (not deleted)
 * 3. Session Cleanup: Destroys session if user not found in database
 * 4. No Password Exposure: Password hash never returned to client
 * 
 * WORKFLOW:
 * 1. Check if session contains user_id
 * 2. Query database for current user data
 * 3. Handle case where user was deleted
 * 4. Return fresh user data from database
 */
require_once __DIR__ . '/../bootstrap.php';

// ============================================================================
// STEP 1: SESSION VALIDATION
// ============================================================================
// Check if user_id exists in session
// 
// Why check user_id specifically?
// - user_id is set during login/registration (see login.php and register.php)
// - If user_id is missing, session is either:
//   a) New/unauthenticated (user never logged in)
//   b) Expired (session timeout or server restart)
//   c) Destroyed (user logged out)
// 
// empty() checks for:
// - Variable not set
// - null value
// - empty string
// - 0 or "0" (user_id should never be 0, so this is safe)
if (empty($_SESSION['user_id'])) {
    jsonResponse(['success' => false, 'message' => 'Not authenticated'], 401);
}

// ============================================================================
// STEP 2: RETRIEVE CURRENT USER DATA FROM DATABASE
// ============================================================================
// Why query the database instead of using session data?
// 1. Session data may be stale (user data could have changed)
// 2. User account may have been deleted or disabled
// 3. User role may have been updated by admin
// 4. Database is the source of truth for user data
try {
    $pdo  = getDBConnection();
    
    // Query user by the ID stored in session
    // Include password_hash so UserDTO::fromRow() can process it
    // (DTO will exclude it from output automatically)
    $stmt = $pdo->prepare(
        'SELECT id, email, password_hash, role, created_at
           FROM accounts.users
          WHERE id = :id
          LIMIT 1'
    );
    $stmt->execute([':id' => $_SESSION['user_id']]);
    $row = $stmt->fetch();

    // -------------------------------------------------------------------------
    // Handle case: User exists in session but not in database
    // -------------------------------------------------------------------------
    // This can happen if:
    // - Admin deleted the user account
    // - Database was restored from backup
    // - Data corruption
    // 
    // Security: Destroy the session immediately to prevent unauthorized access
    // with an orphaned session. Return 404 Not Found since the resource (user)
    // no longer exists.
    if (!$row) {
        session_destroy();
        jsonResponse(['success' => false, 'message' => 'User not found'], 404);
    }

    // -------------------------------------------------------------------------
    // Convert to DTO and return
    // -------------------------------------------------------------------------
    // UserDTO::fromRow() automatically excludes password_hash from output
    $user = UserDTO::fromRow($row);
    jsonResponse(['success' => true, 'user' => $user->toArray()]);
    
// ============================================================================
// STEP 3: ERROR HANDLING
// ============================================================================
// Catch database connection or query errors
} catch (PDOException $e) {
    jsonResponse(['success' => false, 'message' => 'Database error', 'detail' => $e->getMessage()], 500);
}
