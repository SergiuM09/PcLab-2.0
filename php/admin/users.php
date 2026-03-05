<?php
/**
 * USER MANAGEMENT API ENDPOINT
 * ============================
 * 
 * PURPOSE:
 * --------
 * Provides administrators with the ability to view all registered users
 * and modify user roles (customer, technician, admin). This is a critical
 * security endpoint that controls access levels throughout the application.
 * 
 * AUTHENTICATION & AUTHORIZATION:
 * -------------------------------
 * ✓ REQUIRES: Admin role (enforced via requireAuth(['admin']))
 * ✓ SECURITY: Only administrators can view user list or change roles
 * ✓ WHY: Prevents privilege escalation attacks where users could
 *         grant themselves admin access
 * 
 * API CONTRACT:
 * -------------
 * METHOD | ENDPOINT                 | BODY                        | RESPONSE
 * -------|--------------------------|-----------------------------|-----------------
 * GET    | /php/admin/users.php     | (none)                      | Array of users
 * PATCH  | /php/admin/users.php     | {userId, role}              | Updated user
 * 
 * ROLE SYSTEM:
 * ------------
 * - customer:   Regular users who can shop and place orders
 * - technician: Can view bookings and perform PC assembly tasks
 * - admin:      Full system access including user management
 * 
 * SECURITY FEATURES:
 * ------------------
 * 1. Role-based access control (admin only can call this endpoint)
 * 2. Role whitelist validation (only allowed roles can be assigned)
 * 3. Password hash exclusion from responses (never expose hashes)
 * 4. Prepared statements for SQL injection prevention
 * 5. Input validation for userId and role parameters
 */

// Bootstrap application environment
require_once __DIR__ . '/../bootstrap.php';

// AUTHORIZATION CHECKPOINT:
// Verify that the requesting user has admin privileges
// WHY: This is a privileged operation that controls the entire access system
requireAuth(['admin']);

// Determine which HTTP method was used for this request
$method = $_SERVER['REQUEST_METHOD'];

// ==========================================
// GET REQUEST - LIST ALL USERS
// ==========================================
// PURPOSE: Retrieve complete user directory for admin dashboard
// USE CASE: Admin needs to see all registered accounts to manage roles
// RESPONSE: Array of user objects (WITHOUT password hashes)
if ($method === 'GET') {
    try {
        $pdo  = getDBConnection();
        
        // SECURITY - PASSWORD FIELD EXCLUSION:
        // SELECT only safe fields; never include password_hash in query results
        // WHY: Even though we clear it below, it's best practice to not SELECT it
        //      ORDER BY created_at DESC shows newest accounts first
        $stmt = $pdo->query(
            'SELECT id, email, role, created_at FROM accounts.users ORDER BY created_at DESC'
        );
        
        // SECURITY - DOUBLE PROTECTION:
        // Even though password_hash isn't in SELECT, explicitly clear it
        // WHY: Defense in depth - if SELECT changes, this ensures no hash leak
        //      Convert each row to UserDTO for consistent structure
        $users = array_map(function ($row) {
            $row['password_hash'] = '';  // Ensure password never sent to client
            return UserDTO::fromRow($row)->toArray();
        }, $stmt->fetchAll());

        // Return standardized success response
        jsonResponse(['success' => true, 'data' => $users]);
    } catch (PDOException $e) {
        // Handle database errors gracefully
        // WHY: Connection failures or query errors should not crash the endpoint
        jsonResponse(['success' => false, 'message' => 'Database error', 'detail' => $e->getMessage()], 500);
    }
}

// ==========================================
// PATCH REQUEST - UPDATE USER ROLE
// ==========================================
// PURPOSE: Change a user's role to grant or restrict access
// USE CASES:
//   - Promote customer to technician when hired
//   - Promote trusted technician to admin
//   - Demote admin to customer if access revoked
// SECURITY CRITICAL: This controls the entire authorization system
elsif ($method === 'PATCH') {
    // SECURITY - ROLE WHITELIST:
    // Only these three roles are valid in the system
    // WHY: Prevents injection of arbitrary roles like 'superadmin', 'root', etc.
    //      Using array ensures typos/case differences are rejected
    $allowed = ['customer', 'technician', 'admin'];
    
    // Parse JSON request body
    $body    = getJsonBody();
    
    // Extract and sanitize parameters
    // Cast userId to int for type safety (prevents SQL injection)
    // Trim and cast role to string to remove whitespace
    $userId  = isset($body['userId'])  ? (int) $body['userId']          : null;
    $role    = isset($body['role'])    ? trim((string) $body['role'])    : null;

    // VALIDATION: Both parameters are required
    // WHY: Cannot update a user without knowing which user and what role
    if (!$userId || !$role) {
        jsonResponse(['success' => false, 'message' => 'userId and role are required'], 400);
    }
    
    // SECURITY - ROLE VALIDATION:
    // Verify requested role is in whitelist (strict comparison)
    // WHY: Prevents privilege escalation through invalid roles
    //      Return clear error message listing valid options
    if (!in_array($role, $allowed, true)) {
        jsonResponse(['success' => false, 'message' => 'Invalid role. Allowed: ' . implode(', ', $allowed)], 400);
    }

    try {
        $pdo  = getDBConnection();
        
        // SECURITY - PREPARED STATEMENT:
        // Use parameterized query to prevent SQL injection
        // RETURNING clause gives us the updated row for confirmation
        // WHY: We want to show admin the result of their action immediately
        //      Also confirms the update actually happened
        $stmt = $pdo->prepare(
            'UPDATE accounts.users
                SET role = :role
              WHERE id   = :id
          RETURNING id, email, role, created_at'
        );
        
        // Execute with bound parameters
        // WHY: PDO handles proper escaping and type safety
        $stmt->execute([':role' => $role, ':id' => $userId]);
        $row = $stmt->fetch();

        // Check if user was found
        // WHY: UPDATE on non-existent ID returns no rows
        //      Return appropriate 404 error
        if (!$row) {
            jsonResponse(['success' => false, 'message' => 'User not found'], 404);
        }

        // SECURITY: Clear password hash before sending response
        // WHY: Never expose password hashes, even though they're bcrypt
        $row['password_hash'] = '';
        
        // Return success with updated user data
        jsonResponse(['success' => true, 'data' => UserDTO::fromRow($row)->toArray()]);
    } catch (PDOException $e) {
        // Handle database errors (connection failures, constraint violations, etc.)
        jsonResponse(['success' => false, 'message' => 'Database error', 'detail' => $e->getMessage()], 500);
    }
}

// ==========================================
// UNSUPPORTED METHOD HANDLER
// ==========================================
// Return 405 for POST, PUT, DELETE, etc.
// WHY: Only GET (list) and PATCH (update role) are supported
else {
    jsonResponse(['success' => false, 'message' => 'Method not allowed'], 405);
}
