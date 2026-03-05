<?php
/**
 * ═══════════════════════════════════════════════════════════════════════════
 * ORDER HISTORY ENDPOINT
 * ═══════════════════════════════════════════════════════════════════════════
 * 
 * PURPOSE:
 * Retrieves complete order history for authenticated user with full details.
 * Used for "My Orders" page showing past purchases.
 * 
 * SUPPORTED HTTP METHODS:
 * - GET: Retrieve all orders for current user
 * 
 * AUTHENTICATION:
 * ✓ Required - Users can only view their own order history
 * 
 * REQUEST FORMAT:
 * - GET: No parameters required (uses session user_id)
 * 
 * RESPONSE FORMAT:
 * Success: { "success": true, "data": [Order, Order, ...] }
 * Error:   { "success": false, "message": string }
 * 
 * Each Order object contains:
 * - Order metadata (id, user_id, status, total, created_at)
 * - Array of order items (product snapshots with quantities and prices)
 * 
 * HTTP STATUS CODES:
 * - 200: Success (may return empty array if user has no orders)
 * - 500: Database error
 * 
 * QUERY PATTERN:
 * Uses N+1 query approach:
 * 1. Fetch all order headers for user (single query)
 * 2. For each order, fetch its items (N queries where N = order count)
 * 
 * N+1 QUERY TRADE-OFF:
 * PROS:
 * - Simple, readable code
 * - Good for small result sets (typical user has 0-50 orders)
 * - Easy to understand and maintain
 * 
 * CONS:
 * - Not optimal for users with hundreds of orders
 * - N+1 database round-trips
 * 
 * ALTERNATIVE APPROACHES:
 * - Single JOIN query with grouping (more complex SQL)
 * - Two queries with manual grouping (better performance)
 * - For now, simplicity wins (premature optimization is root of evil)
 * 
 * DATA SNAPSHOT BENEFIT:
 * - product_name_snapshot stored in order_items
 * - No JOIN to products table needed
 * - Faster queries (fewer tables)
 * - Shows historical product name even if product deleted
 * ═══════════════════════════════════════════════════════════════════════════
 */

require_once __DIR__ . '/../bootstrap.php';

// Security: Only authenticated users can view order history
requireAuth();

/**
 * ORDER RETRIEVAL LOGIC
 * ────────────────────────────────────────────────────────────────────────
 */
try {
    $pdo    = getDBConnection();
    $userId = (int)$_SESSION['user_id']; // Authenticated user

    /**
     * FETCH ALL ORDERS FOR USER
     * ────────────────────────────────────────────────
     * Retrieves parent order records only (no items yet).
     * 
     * ORDERING:
     * - created_at DESC: Most recent orders first
     * - Users typically care about recent purchases
     * - "My Orders" page shows newest at top
     * 
     * SECURITY:
     * - WHERE user_id = :uid ensures user isolation
     * - User cannot see others' orders (even if they guess order_id)
     */
    $stmt = $pdo->prepare(
        'SELECT id, user_id, status, total, created_at
           FROM accounts.orders
          WHERE user_id = :uid
          ORDER BY created_at DESC'
    );
    $stmt->execute([':uid' => $userId]);
    $orderRows = $stmt->fetchAll();

    /**
     * FETCH ITEMS FOR EACH ORDER (N+1 PATTERN)
     * ────────────────────────────────────────────────
     * For each order, query its associated items.
     * 
     * N+1 QUERY EXPLANATION:
     * - 1 query to get all orders
     * - N queries to get items for each order (where N = number of orders)
     * - Example: User with 10 orders → 1 + 10 = 11 database queries
     * 
     * WHY THIS IS OK HERE:
     * - Most users have relatively few orders (< 50)
     * - 11-50 queries is acceptable for this use case
     * - Simpler code maintenance
     * - PDO query overhead is minimal
     * 
     * WHEN TO OPTIMIZE:
     * - If users regularly have 100+ orders
     * - If this endpoint shows performance issues
     * - Solution: Single query with JOIN and GROUP BY
     * 
     * DATA SNAPSHOT BENEFIT:
     * - order_items has product_name_snapshot column
     * - No need to JOIN products table
     * - Works even if product was deleted from catalog
     */
    $orders = [];
    foreach ($orderRows as $row) {
        // Query items for this specific order
        // No JOIN needed (product name already stored)
        $iStmt = $pdo->prepare(
            'SELECT order_id, product_id, quantity, unit_price, product_name_snapshot
               FROM accounts.order_items WHERE order_id = :oid'
        );
        $iStmt->execute([':oid' => $row['id']]);

        // Transform order_items rows into DTOs
        $items = array_map(fn($r) => OrderItemDTO::fromRow($r)->toArray(), $iStmt->fetchAll());
        
        // Transform order row into DTO
        $order = OrderDTO::fromRow($row);

        // Merge order data with items array for complete order representation
        $orders[] = array_merge($order->toArray(), ['items' => $items]);
    }

    /**
     * RETURN COMPLETE ORDER HISTORY
     * ────────────────────────────────────────────────
     * Array of order objects, each containing items.
     * May be empty array if user has never placed an order.
     * 
     * EXAMPLE RESPONSE:
     * {
     *   "success": true,
     *   "data": [
     *     {
     *       "id": 123,
     *       "user_id": 42,
     *       "status": "delivered",
     *       "total": 1899.98,
     *       "created_at": "2026-02-20T14:30:00Z",
     *       "items": [
     *         {"product_id": 5, "product_name_snapshot": "RTX 4090", "quantity": 1, ...}
     *       ]
     *     }
     *   ]
     * }
     */
    jsonResponse(['success' => true, 'data' => $orders]);
    
/**
 * ERROR HANDLING
 * ────────────────────────────────────────────────────────────────────────
 * Catch database connection or query errors.
 * Read-only operation, so no transaction rollback needed.
 */
} catch (PDOException $e) {
    jsonResponse(['success' => false, 'message' => 'Database error', 'detail' => $e->getMessage()], 500);
}
