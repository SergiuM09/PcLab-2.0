<?php
/**
 * ═══════════════════════════════════════════════════════════════════════════
 * WISHLIST API ENDPOINT
 * ═══════════════════════════════════════════════════════════════════════════
 * 
 * PURPOSE:
 * RESTful endpoint for managing user wishlist (saved products for later).
 * Simpler than cart - no quantities, just product references.
 * 
 * SUPPORTED HTTP METHODS:
 * - GET:    Retrieve current user's wishlist with product details
 * - POST:   Add product to wishlist
 * - DELETE: Remove product from wishlist
 * 
 * AUTHENTICATION:
 * ✓ Required - All operations require authenticated user session
 * ✓ User isolation - Each user has separate wishlist
 * 
 * REQUEST FORMAT:
 * - GET:    No body required, uses session user_id
 * - POST:   JSON body: { "product_id": int }
 * - DELETE: JSON body: { "product_id": int }
 * 
 * RESPONSE FORMAT:
 * Success: { "success": true, "data": [WishlistItem, ...] }
 * Error:   { "success": false, "message": string }
 * 
 * HTTP STATUS CODES:
 * - 200: Success
 * - 400: Bad request (missing product_id)
 * - 405: Method not allowed
 * - 500: Database error
 * 
 * WISHLIST VS CART DIFFERENCES:
 * - Wishlist: Simple product list, no quantities, persistent long-term
 * - Cart: Quantities matter, temporary, cleared after checkout
 * - Wishlist: User browses and slowly adds items
 * - Cart: User actively shopping, ready to purchase
 * 
 * DATABASE SCHEMA:
 * - accounts.wishlist_items: Direct user-product many-to-many relationship
 * - No separate "wishlist" table (simpler than cart structure)
 * - UNIQUE constraint on (user_id, product_id) prevents duplicates
 * 
 * COMMON USE CASES:
 * 1. Save expensive products for later consideration
 * 2. Share wishlist with others (gift ideas)
 * 3. Track price changes on desired products
 * 4. Quick add-to-cart from wishlist
 * ═══════════════════════════════════════════════════════════════════════════
 */

require_once __DIR__ . '/../bootstrap.php';

// Security: Authenticate user before any wishlist operations
requireAuth();

// Initialize database and user context
$pdo    = getDBConnection();
$userId = (int)$_SESSION['user_id']; // Authenticated user
$method = $_SERVER['REQUEST_METHOD']; // HTTP verb

/**
 * WISHLIST RETRIEVAL WITH PRODUCT DATA
 * ────────────────────────────────────────────────────────────────────────
 * Fetches user's wishlist with denormalized product information.
 * 
 * WHY JOIN WITH PRODUCTS?
 * - wishlist_items stores only (user_id, product_id) - minimal data
 * - Need product name, price, image for display
 * - JOIN more efficient than N separate queries
 * 
 * ORDERING:
 * - Most recent additions first (created_at DESC)
 * - Users typically care about recent saves
 * - Could add manual ordering in future (priority field)
 * 
 * @param PDO $pdo      Database connection
 * @param int $userId   Authenticated user ID
 * @return array        Array of WishlistItemDTO objects as arrays
 */
function getWishlist(PDO $pdo, int $userId): array
{
    // FETCH WISHLIST WITH PRODUCT DETAILS
    // JOIN necessary to get product information for display
    // Security: WHERE clause ensures user only sees their own wishlist
    $stmt = $pdo->prepare(
        'SELECT wi.user_id, wi.product_id, wi.created_at,
                p.name, p.price, p.image
           FROM accounts.wishlist_items wi
           JOIN store.products p ON p.id = wi.product_id
          WHERE wi.user_id = :uid
          ORDER BY wi.created_at DESC'
    );
    $stmt->execute([':uid' => $userId]);
    
    // Transform database rows into structured DTOs for JSON serialization
    return array_map(fn($r) => WishlistItemDTO::fromRow($r)->toArray(), $stmt->fetchAll());
}

/**
 * HTTP METHOD ROUTING
 * ────────────────────────────────────────────────────────────────────────
 * RESTful design: HTTP verb indicates operation type
 * - GET: Read wishlist
 * - POST: Add to wishlist
 * - DELETE: Remove from wishlist
 * - No PUT needed (wishlist items have no updateable fields)
 */
try {
    switch ($method) {

        /**
         * GET: RETRIEVE WISHLIST
         * ────────────────────────────────────────────────
         * Returns complete wishlist with product details.
         * 
         * SECURITY: User-scoped query (can only see own wishlist)
         */
        case 'GET':
            jsonResponse(['success' => true, 'data' => getWishlist($pdo, $userId)]);

        /**
         * POST: ADD TO WISHLIST
         * ────────────────────────────────────────────────
         * Adds product to user's wishlist (idempotent operation).
         * 
         * INPUT: { "product_id": int }
         * 
         * IDEMPOTENCY:
         * - ON CONFLICT DO NOTHING prevents duplicates
         * - Adding same product twice has no effect (safe to retry)
         * - No error if product already in wishlist (better UX)
         * 
         * WHY NO PRODUCT EXISTENCE CHECK?
         * - Foreign key constraint ensures product exists
         * - If invalid product_id, database will reject (constraint violation)
         * - Simpler code, database enforces data integrity
         * 
         * DATABASE CONSTRAINT:
         * UNIQUE(user_id, product_id) prevents duplicate wishlist entries
         */
        case 'POST': {
            // Parse and validate input
            $body      = getJsonBody();
            $productId = (int)($body['product_id'] ?? 0);
            if (!$productId) {
                jsonResponse(['success' => false, 'message' => 'product_id required'], 400);
            }
            
            // INSERT with conflict handling (idempotent)
            // If (user_id, product_id) already exists, do nothing (no error)
            $ins = $pdo->prepare(
                'INSERT INTO accounts.wishlist_items (user_id, product_id)
                 VALUES (:uid, :pid) ON CONFLICT DO NOTHING'
            );
            $ins->execute([':uid' => $userId, ':pid' => $productId]);
            
            // Return updated wishlist (includes newly added item)
            jsonResponse(['success' => true, 'data' => getWishlist($pdo, $userId)]);
        }

        /**
         * DELETE: REMOVE FROM WISHLIST
         * ────────────────────────────────────────────────
         * Removes specific product from user's wishlist.
         * 
         * INPUT: { "product_id": int }
         * 
         * IDEMPOTENCY:
         * - Deleting non-existent item is successful (no error)
         * - Same request multiple times has same result
         * - Safe to retry on network failure
         * 
         * SECURITY:
         * - WHERE clause includes user_id (user can't delete from others' wishlists)
         * - Even if attacker knows product_id, they can only affect own wishlist
         * 
         * NO CASCADE EFFECTS:
         * - Deletes single wishlist_items row
         * - Product itself unchanged
         * - No impact on other users
         */
        case 'DELETE': {
            // Parse and validate input
            $body      = getJsonBody();
            $productId = (int)($body['product_id'] ?? 0);
            if (!$productId) {
                jsonResponse(['success' => false, 'message' => 'product_id required'], 400);
            }
            
            // DELETE specific wishlist item
            // Both user_id and product_id in WHERE clause (security + specificity)
            $del = $pdo->prepare(
                'DELETE FROM accounts.wishlist_items WHERE user_id = :uid AND product_id = :pid'
            );
            $del->execute([':uid' => $userId, ':pid' => $productId]);
            
            // Return updated wishlist (removed item no longer present)
            jsonResponse(['success' => true, 'data' => getWishlist($pdo, $userId)]);
        }

        /**
         * UNSUPPORTED METHODS
         * Return 405 for any unsupported HTTP methods
         */
        default:
            jsonResponse(['success' => false, 'message' => 'Method not allowed'], 405);
    }
    
/**
 * ERROR HANDLING
 * ────────────────────────────────────────────────────────────────────────
 * Catches database errors (connection, constraints, etc.)
 * Foreign key violations here would indicate invalid product_id
 */
} catch (PDOException $e) {
    jsonResponse(['success' => false, 'message' => 'Database error', 'detail' => $e->getMessage()], 500);
}
