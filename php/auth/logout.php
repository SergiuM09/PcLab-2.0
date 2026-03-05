<?php
/**
 * USER LOGOUT ENDPOINT
 * 
 * PURPOSE:
 * This endpoint terminates the user's authenticated session, effectively logging
 * them out of the application. It destroys all server-side session data.
 * 
 * API CONTRACT:
 * Method: POST (preferred) or GET
 * Endpoint: /php/auth/logout.php
 * Authentication: None required (can logout even if session is invalid)
 * 
 * Success Response (200 OK):
 * {
 *   "success": true,
 *   "message": "Logged out"
 * }
 * 
 * SECURITY MEASURES:
 * 1. Session Destruction: Completely removes session data from server
 * 2. No Authentication Required: User can always logout (fail-safe design)
 * 3. Idempotent: Safe to call multiple times (no side effects)
 * 
 * WORKFLOW:
 * 1. Destroy the current session
 * 2. Return success message
 * 
 * CLIENT-SIDE RESPONSIBILITIES:
 * After receiving logout response, the client should:
 * 1. Clear localStorage (userLoggedIn, userRole, userEmail, userData)
 * 2. Clear sessionStorage (same keys)
 * 3. Redirect to login page or home page
 * 4. Remove any cached user data from memory
 * 
 * HOW session_destroy() WORKS:
 * - Deletes session data file from server
 * - Clears $_SESSION array
 * - Session cookie remains until browser closes (harmless - contains no data)
 * - Next request will start a fresh session
 */
require_once __DIR__ . '/../bootstrap.php';

// ============================================================================
// DESTROY SESSION AND LOGOUT USER
// ============================================================================
// session_destroy() removes all session data for current user
// Note: This doesn't invalidate the session cookie itself, but the session
// data is completely removed from the server, making the cookie useless
session_destroy();

// Return success response
// Always returns 200 OK even if no session existed (idempotent operation)
jsonResponse(['success' => true, 'message' => 'Logged out']);
