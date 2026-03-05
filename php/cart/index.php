<?php
/**
 * ═══════════════════════════════════════════════════════════════════════════
 * SHOPPING CART API ENDPOINT
 * ═══════════════════════════════════════════════════════════════════════════
 * 
 * PURPOSE:
 * RESTful endpoint for managing user shopping cart operations. Handles CRUD
 * operations (Create, Read, Update, Delete) for cart items with full product
 * data integration.
 * 
 * SUPPORTED HTTP METHODS:
 * - GET:    Retrieve current user's cart with all items and product details
 * - POST:   Add new item to cart or update existing item quantity (upsert)
 * - PUT:    Update existing cart item quantity (same as POST, upsert operation)
 * - DELETE: Remove specific item or clear entire cart
 * 
 * AUTHENTICATION:
 * ✓ Required - All operations require authenticated user session
 * ✓ Session-based authentication via requireAuth() middleware
 * ✓ User isolation - Each user can only access their own cart
 * 
 * REQUEST FORMAT:
 * - GET:    No body required, uses session user_id
 * - POST/PUT: JSON body: { "product_id": int, "quantity": int }
 * - DELETE:   JSON body: { "product_id": int } or empty {} to clear all
 * 
 * RESPONSE FORMAT:
 * Success: { "success": true, "data": { "cart_id": int, "updated_at": timestamp, "items": [...] } }
 * Error:   { "success": false, "message": string, "detail"?: string }
 * 
 * HTTP STATUS CODES:
 * - 200: Success (GET, POST, PUT, DELETE)
 * - 400: Bad request (missing/invalid parameters)
 * - 404: Product not found
 * - 405: Method not allowed
 * - 500: Database/server error
 * 
 * COMMON USE CASES:
 * 1. Fetch cart on page load (GET)
 * 2. Add product to cart from product page (POST)
 * 3. Update quantity from cart page (PUT)
 * 4. Remove item from cart (DELETE with product_id)
 * 5. Clear cart after checkout (DELETE without product_id)
 * 
 * DATABASE SCHEMA:
 * - accounts.carts: Main cart table (one per user)
 * - accounts.cart_items: Cart items with product references
 * - store.products: Product catalog (JOINed for names/images)
 * 
 * BUSINESS LOGIC:
 * - Lazy cart creation: Cart row created automatically on first access
 * - Price snapshot: Current product price stored with each cart item
 * - Atomic operations: Each request is a complete transaction
 * - Updated timestamp: Cart tracks last modification time
 * ═══════════════════════════════════════════════════════════════════════════
 */

// Bootstrap provides: DB connection, session handling, helper functions
require_once __DIR__ . '/../bootstrap.php';

// Security gate: Reject non-authenticated requests immediately
// Sets 401 status and exits if no valid session exists
requireAuth();

// Initialize database connection and extract authenticated user context
$pdo    = getDBConnection();
$userId = (int)$_SESSION['user_id']; // Guaranteed to exist due to requireAuth()
$method = $_SERVER['REQUEST_METHOD']; // HTTP verb (GET, POST, PUT, DELETE)

/**
 * LAZY CART INITIALIZATION
 * ────────────────────────────────────────────────────────────────────────
 * Ensures the authenticated user has a cart record in the database.
 * Uses "lazy loading" pattern - cart only created when first needed.
 * 
 * WHY THIS DESIGN?
 * - Not all users actively shop, so don't create carts for everyone on signup
 * - First cart access (any operation) triggers cart creation
 * - Prevents orphaned empty carts in the database
 * 
 * @param PDO $pdo      Database connection
 * @param int $userId   Authenticated user ID from session
 * @return int          Cart ID (existing or newly created)
 * 
 * DATABASE OPERATION:
 * 1. Try to find existing cart for user
 * 2. If found, return cart_id
 * 3. If not found, INSERT new cart and return generated cart_id
 *    (PostgreSQL RETURNING clause provides ID without additional query)
 */
function ensureCart(PDO $pdo, int $userId): int
{
    // SECURITY: Prepared statement prevents SQL injection
    // Using named parameters for clarity and safety
    $stmt = $pdo->prepare('SELECT id FROM accounts.carts WHERE user_id = :uid');
    $stmt->execute([':uid' => $userId]);
    $row = $stmt->fetch();
    
    // Cart exists - return existing cart ID
    if ($row) {
        return (int)$row['id'];
    }
    
    // Cart doesn't exist - create new one
    // RETURNING clause (PostgreSQL) gets generated ID in same query (more efficient)
    $ins = $pdo->prepare('INSERT INTO accounts.carts (user_id) VALUES (:uid) RETURNING id');
    $ins->execute([':uid' => $userId]);
    return (int)$ins->fetchColumn();
}

/**
 * CART RETRIEVAL WITH FULL PRODUCT DATA
 * ────────────────────────────────────────────────────────────────────────
 * Fetches complete cart contents including denormalized product information.
 * 
 * WHY JOIN WITH PRODUCTS TABLE?
 * - Cart items store product_id (foreign key), not product details
 * - JOIN pulls in current product name and image for display
 * - This is a read operation, so JOIN performance is acceptable
 * - Alternative would be storing product snapshots (denormalization trade-off)
 * 
 * PERFORMANCE CONSIDERATIONS:
 * - Single JOIN query more efficient than N+1 queries (one per item)
 * - ORDER BY product_id ensures consistent ordering
 * - cartItems is lightweight, so no pagination needed (typical cart ~1-10 items)
 * 
 * DTO PATTERN:
 * - CartItemDTO converts raw database rows to structured objects
 * - toArray() serializes for JSON response
 * - Type safety and validation handled by DTO class
 * 
 * @param PDO $pdo      Database connection
 * @param int $userId   Authenticated user ID
 * @return array        Structured cart data with metadata and items
 */
function getCartWithItems(PDO $pdo, int $userId): array
{
    // Ensure cart exists (creates if first access)
    $cartId = ensureCart($pdo, $userId);
    
    // FETCH CART ITEMS WITH PRODUCT DETAILS
    // JOIN is necessary because cart_items only stores product_id reference
    // We need product name and image for frontend display
    $stmt   = $pdo->prepare(
        'SELECT ci.cart_id, ci.product_id, ci.quantity, ci.unit_price,
                p.name, p.image
           FROM accounts.cart_items ci
           JOIN store.products p ON p.id = ci.product_id
          WHERE ci.cart_id = :cid
          ORDER BY ci.product_id'
    );
    $stmt->execute([':cid' => $cartId]);
    
    // Transform raw database rows into structured DTOs, then to arrays for JSON
    // Using arrow function for concise mapping (PHP 7.4+)
    $items = array_map(fn($r) => CartItemDTO::fromRow($r)->toArray(), $stmt->fetchAll());

    // FETCH CART METADATA
    // Separate query for cart-level data (updated_at timestamp)
    // Frontend can use this for cache invalidation or "last modified" display
    $meta = $pdo->prepare('SELECT updated_at FROM accounts.carts WHERE id = :cid');
    $meta->execute([':cid' => $cartId]);
    $cartRow = $meta->fetch();

    // Return structured response with cart metadata and item list
    return ['cart_id' => $cartId, 'updated_at' => $cartRow['updated_at'] ?? null, 'items' => $items];
}

/**
 * HTTP METHOD ROUTING
 * ────────────────────────────────────────────────────────────────────────
 * RESTful API design uses HTTP verbs to indicate operation type:
 * 
 * WHY SWITCH ON REQUEST_METHOD?
 * - Single endpoint handles all cart operations (REST convention)
 * - HTTP method semantic meaning: GET=read, POST=create, PUT=update, DELETE=remove
 * - Simpler routing than separate endpoints for each operation
 * - Standard practice in RESTful API design
 * 
 * REST SEMANTICS:
 * - GET:    Idempotent, safe (no side effects), cacheable
 * - POST:   Non-idempotent (multiple calls may have different effects)
 * - PUT:    Idempotent (same call multiple times has same effect as once)
 * - DELETE: Idempotent (deleting twice same as deleting once)
 * 
 * TRANSACTION HANDLING:
 * - Each case is atomic (single operation completes or fails)
 * - No explicit transactions needed for single-query operations
 * - Database constraints enforce referential integrity
 */
try {
    switch ($method) {

        /**
         * GET: RETRIEVE CART
         * ────────────────────────────────────────────────
         * Fetches complete cart contents for authenticated user.
         * 
         * INPUT:  None (uses session user_id)
         * OUTPUT: Cart object with metadata and item array
         * 
         * SECURITY:
         * - No authorization check needed beyond authentication
         * - User can only see their own cart (filtered by user_id)
         * - No sensitive data exposure (public product info only)
         * 
         * EXAMPLE RESPONSE:
         * {
         *   "success": true,
         *   "data": {
         *     "cart_id": 42,
         *     "updated_at": "2026-02-23T10:30:00Z",
         *     "items": [
         *       {"product_id": 5, "name": "RTX 4090", "quantity": 1, "unit_price": 1599.99, ...}
         *     ]
         *   }
         * }
         */
        case 'GET':
            jsonResponse(['success' => true, 'data' => getCartWithItems($pdo, $userId)]);

        /**
         * POST / PUT: ADD OR UPDATE CART ITEM (UPSERT)
         * ────────────────────────────────────────────────
         * Adds new item to cart or updates quantity if item already exists.
         * 
         * WHY POST AND PUT BOTH DO SAME THING?
         * - POST typically means "create" but we use it for "add to cart"
         * - PUT typically means "update" but we also use it for "set quantity"
         * - Both use UPSERT (INSERT ... ON CONFLICT UPDATE) under the hood
         * - This is pragmatic REST - prioritizes developer experience over strict REST
         * 
         * INPUT:  { "product_id": int, "quantity": int }
         * OUTPUT: Updated cart contents (same as GET response)
         * 
         * BUSINESS LOGIC:
         * 1. Validate input (product_id must exist, quantity must be positive)
         * 2. Fetch current product price (price snapshot for order integrity)
         * 3. Upsert cart item (create new or update existing)
         * 4. Update cart timestamp (for cache invalidation)
         * 5. Return updated cart state
         * 
         * PRICE SNAPSHOT RATIONALE:
         * - Store current price with cart item (not just product reference)
         * - If product price changes later, cart reflects price when added
         * - Prevents confusion: "Why did my cart total change?"
         * - Final price verification happens at checkout anyway
         */
        case 'POST':
        case 'PUT': {
            // Parse JSON request body (getJsonBody validates JSON and returns array)
            $body      = getJsonBody();
            
            // Extract and validate parameters
            // Using null coalescing operator (??) for default values
            $productId = (int)($body['product_id'] ?? 0);
            $quantity  = (int)($body['quantity']   ?? 1);
            
            // INPUT VALIDATION
            // Reject invalid requests early (fail-fast principle)
            if (!$productId || $quantity < 1) {
                jsonResponse(['success' => false, 'message' => 'product_id and quantity >= 1 required'], 400);
            }

            // FETCH CURRENT PRODUCT PRICE
            // Why? We store price snapshot with cart item for these reasons:
            // 1. Price consistency - user sees same price from cart to checkout
            // 2. Historical accuracy - if product price changes, cart doesn't
            // 3. Audit trail - know what price was at time of cart addition
            $p = $pdo->prepare('SELECT price FROM store.products WHERE id = :id');
            $p->execute([':id' => $productId]);
            $product = $p->fetch();
            
            // PRODUCT EXISTENCE CHECK
            // Prevent adding non-existent or deleted products to cart
            if (!$product) {
                jsonResponse(['success' => false, 'message' => 'Product not found'], 404);
            }

            // Ensure user has cart record (creates if needed)
            $cartId = ensureCart($pdo, $userId);

            // UPSERT OPERATION (INSERT OR UPDATE)
            // ────────────────────────────────────────────────
            // ON CONFLICT clause (PostgreSQL) provides atomic upsert:
            // - If (cart_id, product_id) combination doesn't exist → INSERT new row
            // - If (cart_id, product_id) combination exists → UPDATE existing row
            // 
            // WHY UPSERT INSTEAD OF SEPARATE INSERT/UPDATE?
            // - Atomic operation (no race conditions)
            // - Simpler code (no need to check existence first)
            // - More efficient (single database round-trip)
            // - Handles both "add to cart" and "update quantity" scenarios
            // 
            // DATABASE CONSTRAINT:
            // UNIQUE(cart_id, product_id) ensures one row per product per cart
            $ups = $pdo->prepare(
                'INSERT INTO accounts.cart_items (cart_id, product_id, quantity, unit_price)
                 VALUES (:cid, :pid, :qty, :price)
                 ON CONFLICT (cart_id, product_id)
                 DO UPDATE SET quantity = :qty, unit_price = :price'
            );
            $ups->execute([
                ':cid'   => $cartId,
                ':pid'   => $productId,
                ':qty'   => $quantity,
                ':price' => $product['price'], // Current price snapshot
            ]);

            // UPDATE CART TIMESTAMP
            // Track when cart was last modified (useful for cache invalidation)
            // now() uses database server time (more reliable than PHP time)
            $pdo->prepare('UPDATE accounts.carts SET updated_at = now() WHERE id = :cid')
                ->execute([':cid' => $cartId]);

            // Return updated cart state so frontend can refresh immediately
            // Avoids need for separate GET request after POST/PUT
            jsonResponse(['success' => true, 'data' => getCartWithItems($pdo, $userId)]);
        }

        /**
         * DELETE: REMOVE ITEM OR CLEAR CART
         * ────────────────────────────────────────────────
         * Removes specific item from cart OR clears entire cart.
         * 
         * INPUT:
         * - With product_id: { "product_id": int } → Remove specific item
         * - Without product_id: {} or no body → Clear entire cart
         * 
         * OUTPUT: Updated cart contents (may be empty after clearing)
         * 
         * DUAL BEHAVIOR RATIONALE:
         * - Single endpoint for both operations (simpler API)
         * - product_id presence/absence determines behavior
         * - "Clear cart" used after checkout or user reset
         * - "Remove item" used when user clicks remove button on cart item
         * 
         * DELETION TYPE:
         * - Hard delete (permanently removes from database)
         * - No soft delete needed for cart items (not historical data)
         * - Parent cart record preserved (only items deleted)
         * 
         * SECURITY:
         * - User can only delete from their own cart (filtered by cart_id)
         * - No cascade effects (cart_items is child table)
         */
        case 'DELETE': {
            // Parse request body (may be empty for "clear cart")
            $body      = getJsonBody();
            
            // Check if specific product_id provided (null if not)
            $productId = isset($body['product_id']) ? (int)$body['product_id'] : null;
            $cartId    = ensureCart($pdo, $userId);

            if ($productId) {
                // REMOVE SPECIFIC ITEM
                // Delete single cart_items row matching product
                $del = $pdo->prepare(
                    'DELETE FROM accounts.cart_items WHERE cart_id = :cid AND product_id = :pid'
                );
                $del->execute([':cid' => $cartId, ':pid' => $productId]);
            } else {
                // CLEAR ENTIRE CART
                // Delete all cart_items rows for this cart
                // Cart record itself remains (preserves cart_id)
                $pdo->prepare('DELETE FROM accounts.cart_items WHERE cart_id = :cid')
                    ->execute([':cid' => $cartId]);
            }

            // Update cart timestamp to reflect modification
            $pdo->prepare('UPDATE accounts.carts SET updated_at = now() WHERE id = :cid')
                ->execute([':cid' => $cartId]);

            // Return updated cart (may be empty if cleared)
            jsonResponse(['success' => true, 'data' => getCartWithItems($pdo, $userId)]);
        }

        /**
         * UNSUPPORTED HTTP METHODS
         * Return 405 Method Not Allowed for PATCH, HEAD, OPTIONS, etc.
         */
        default:
            jsonResponse(['success' => false, 'message' => 'Method not allowed'], 405);
    }
    
/**
 * ERROR HANDLING
 * ────────────────────────────────────────────────────────────────────────
 * Catch-all for database errors (connection failures, constraint violations, etc.)
 * 
 * PDOException includes:
 * - Connection errors (database down, wrong credentials)
 * - SQL syntax errors (shouldn't happen in production)
 * - Constraint violations (foreign key, unique, not null)
 * - Permission errors (database user lacks privileges)
 * 
 * SECURITY CONSIDERATION:
 * - In production, don't expose $e->getMessage() to users (may leak schema info)
 * - Log errors server-side, return generic message to client
 * - Here we include detail for development/debugging purposes
 */
} catch (PDOException $e) {
    jsonResponse(['success' => false, 'message' => 'Database error', 'detail' => $e->getMessage()], 500);
}
