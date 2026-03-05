<?php
/**
 * ═══════════════════════════════════════════════════════════════════════════
 * ORDER PLACEMENT ENDPOINT (CHECKOUT)
 * ═══════════════════════════════════════════════════════════════════════════
 * 
 * PURPOSE:
 * Handles order creation from shopping cart (checkout process).
 * Converts cart items into permanent order records with transaction integrity.
 * 
 * SUPPORTED HTTP METHODS:
 * - POST: Create new order from cart items
 * 
 * AUTHENTICATION:
 * ✓ Required - Only authenticated users can place orders
 * 
 * REQUEST FORMAT:
 * POST body (JSON):
 * {
 *   "items": [
 *     {
 *       "product_id": int,
 *       "quantity": int,
 *       "unit_price": float,
 *       "product_name": string
 *     },
 *     ...
 *   ],
 *   "total": float
 * }
 * 
 * RESPONSE FORMAT:
 * Success (201): { "success": true, "data": OrderDTO }
 * Error:         { "success": false, "message": string }
 * 
 * HTTP STATUS CODES:
 * - 201: Created successfully
 * - 400: Bad request (missing/invalid items or total)
 * - 405: Method not allowed (only POST supported)
 * - 500: Database error
 * 
 * WORKFLOW:
 * 1. Validate request (items array and total required)
 * 2. Begin database transaction (ACID compliance)
 * 3. Insert order header (accounts.orders)
 * 4. Insert order items (accounts.order_items) - one row per product
 * 5. Clear user's cart (cart → order conversion)
 * 6. Commit transaction (all-or-nothing)
 * 7. Return created order details
 * 
 * DATABASE TRANSACTION RATIONALE:
 * - Order placement must be atomic (either complete or no changes)
 * - If order_items insert fails, order shouldn't exist (consistency)
 * - Prevents partial orders (data integrity)
 * - Rollback on any error ensures clean state
 * 
 * DATA SNAPSHOT STRATEGY:
 * - Store product_name_snapshot (not just product_id reference)
 * - Why? Product names/prices may change after order placement
 * - Order history must reflect what user actually ordered at that moment
 * - Historical accuracy > normalized database design in this case
 * 
 * SECURITY CONSIDERATIONS:
 * - User can only place orders for themselves (user_id from session)
 * - No price validation here (trust frontend/cart for simplicity)
 * - In production, should re-verify prices against database
 * - Cart clearing prevents accidental double-orders
 * ═══════════════════════════════════════════════════════════════════════════
 */

require_once __DIR__ . '/../bootstrap.php';

// Security gate: Only authenticated users can place orders
requireAuth();

// METHOD VALIDATION
// Only POST allowed (order creation is not idempotent in business sense)
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['success' => false, 'message' => 'Method not allowed'], 405);
}

// PARSE AND EXTRACT REQUEST DATA
$body   = getJsonBody(); // Validates JSON and returns associative array
$items  = $body['items'] ?? []; // Array of cart items to convert to order
$total  = (float)($body['total'] ?? 0); // Order total (sum of item prices * quantities)
$userId = (int)$_SESSION['user_id']; // Authenticated user placing order

// INPUT VALIDATION
// Ensure minimum requirements: at least one item and positive total
// Note: In production, should also validate total matches sum(item prices)
if (empty($items) || $total <= 0) {
    jsonResponse(['success' => false, 'message' => 'items and total are required'], 400);
}

/**
 * DATABASE TRANSACTION HANDLING
 * ────────────────────────────────────────────────────────────────────────
 * Order placement requires ACID transaction properties:
 * - Atomicity: Either complete order creation or nothing (no partial orders)
 * - Consistency: Database constraints maintained throughout
 * - Isolation: Concurrent orders don't interfere
 * - Durability: Once committed, order persists even if system crashes
 * 
 * TRANSACTION SCOPE:
 * 1. Insert order header
 * 2. Insert all order items
 * 3. Clear user's cart
 * 
 * If ANY step fails → ROLLBACK (caught in catch block)
 * If ALL steps succeed → COMMIT
 */
try {
    $pdo = getDBConnection();
    
    // BEGIN TRANSACTION
    // All subsequent queries part of atomic transaction unit
    $pdo->beginTransaction();

    /**
     * STEP 1: CREATE ORDER HEADER
     * ────────────────────────────────────────────────
     * Insert parent order record with user reference and total.
     * 
     * STATUS FIELD:
     * - 'pending': Order created, awaiting payment/processing
     * - Future statuses: 'paid', 'shipped', 'delivered', 'cancelled'
     * 
     * RETURNING CLAUSE:
     * - PostgreSQL feature returns inserted row data
     * - Avoids separate SELECT query to get generated order_id
     * - More efficient and prevents race conditions
     */
    $stmt = $pdo->prepare(
        'INSERT INTO accounts.orders (user_id, status, total)
         VALUES (:uid, :status, :total) RETURNING id, user_id, status, total, created_at'
    );
    $stmt->execute([':uid' => $userId, ':status' => 'pending', ':total' => $total]);
    $orderRow = $stmt->fetch();
    $orderId  = (int)$orderRow['id']; // Generated order ID for child records

    /**
     * STEP 2: INSERT ORDER ITEMS
     * ────────────────────────────────────────────────
     * Create detail records for each product in the order.
     * 
     * DATA SNAPSHOT RATIONALE:
     * - Store product_name, unit_price AT TIME OF ORDER
     * - Products may be renamed/repriced later
     * - Order history must show what customer actually purchased
     * - Example: "RTX 4090" today might be "RTX 4090 Legacy" next year
     * 
     * DENORMALIZATION TRADE-OFF:
     * - Violates 3NF (product name stored in multiple places)
     * - But essential for historical accuracy
     * - Database size impact minimal (orders don't change often)
     * - Query performance benefit (no JOIN needed to display order history)
     * 
     * PREPARED STATEMENT REUSE:
     * - Prepare once, execute multiple times (more efficient)
     * - Database caches execution plan
     * - Prevents SQL injection (still important even in transaction)
     */
    $ins = $pdo->prepare(
        'INSERT INTO accounts.order_items (order_id, product_id, quantity, unit_price, product_name_snapshot)
         VALUES (:oid, :pid, :qty, :price, :name)'
    );

    // Build array of OrderItemDTO objects while inserting
    // Used for response payload later
    $orderItems = [];
    foreach ($items as $item) {
        // Insert order item record
        $ins->execute([
            ':oid'   => $orderId,
            ':pid'   => (int)$item['product_id'],
            ':qty'   => (int)$item['quantity'],
            ':price' => (float)$item['unit_price'], // Price snapshot from cart
            ':name'  => (string)$item['product_name'], // Name snapshot
        ]);
        
        // Create DTO for response (mirrors database record)
        $orderItems[] = new OrderItemDTO(
            orderId:             $orderId,
            productId:           (int)$item['product_id'],
            quantity:            (int)$item['quantity'],
            unitPrice:           (float)$item['unit_price'],
            productNameSnapshot: (string)$item['product_name'],
        );
    }

    /**
     * STEP 3: CLEAR USER'S CART
     * ────────────────────────────────────────────────
     * Remove cart items after successful order creation.
     * 
     * WHY CLEAR CART?
     * - Cart → Order conversion is one-way
     * - Prevents accidental duplicate orders
     * - Clean slate for next shopping session
     * - User expects empty cart after checkout
     * 
     * WHY CHECK IF CART EXISTS?
     * - Cart might not exist (edge case: direct API call)
     * - No error if cart doesn't exist (idempotent operation)
     * - Safe approach: check then delete
     * 
     * TRANSACTION SAFETY:
     * - If this step fails, entire order rolls back
     * - User keeps cart items and can retry
     * - Better than: order created but cart not cleared (inconsistent state)
     */
    $cart = $pdo->prepare('SELECT id FROM accounts.carts WHERE user_id = :uid');
    $cart->execute([':uid' => $userId]);
    $cartRow = $cart->fetch();
    if ($cartRow) {
        // Delete all cart items for this user
        // Cart record itself remains (preserves cart_id for future use)
        $pdo->prepare('DELETE FROM accounts.cart_items WHERE cart_id = :cid')
            ->execute([':cid' => $cartRow['id']]);
    }

    /**
     * COMMIT TRANSACTION
     * ────────────────────────────────────────────────
     * All steps succeeded - make changes permanent.
     * 
     * After commit:
     * - Order and items visible to other queries
     * - Cart is cleared
     * - Changes survive database restart
     * - No rollback possible (permanent record)
     */
    $pdo->commit();

    /**
     * BUILD RESPONSE PAYLOAD
     * ────────────────────────────────────────────────
     * Construct OrderDTO with complete order details.
     * DTO pattern provides:
     * - Type safety
     * - Consistent serialization
     * - Separation of database model from API contract
     */
    $order = new OrderDTO(
        id:        $orderId,
        userId:    $userId,
        status:    $orderRow['status'], // 'pending'
        total:     (float)$orderRow['total'],
        createdAt: $orderRow['created_at'], // Database timestamp
        items:     $orderItems, // Array of OrderItemDTO objects
    );

    // Return 201 Created (RESTful convention for resource creation)
    // Frontend can use order_id to redirect to order confirmation page
    jsonResponse(['success' => true, 'data' => $order->toArray()], 201);
    
/**
 * ERROR HANDLING AND ROLLBACK
 * ────────────────────────────────────────────────────────────────────────
 * If ANY database operation fails, entire transaction rolls back.
 * 
 * ROLLBACK SCENARIOS:
 * - Database connection lost mid-transaction
 * - Foreign key constraint violation (invalid product_id)
 * - Insufficient permissions
 * - Disk full / storage error
 * 
 * ROLLBACK BEHAVIOR:
 * - All changes since beginTransaction() are undone
 * - Order record deleted (if it was inserted)
 * - Order items deleted (if any were inserted)
 * - Cart remains unchanged
 * - Database returns to state before beginTransaction()
 * 
 * USER IMPACT:
 * - Order not created (user can retry)
 * - Cart still has items (no data loss)
 * - Error message explains failure
 * 
 * IDEMPOTENCY:
 * - Same request can be retried safely
 * - Each attempt is independent transaction
 */
} catch (PDOException $e) {
    // Rollback transaction if still active (undo all changes)
    if (isset($pdo) && $pdo->inTransaction()) { 
        $pdo->rollBack(); 
    }
    
    // Return 500 Internal Server Error with details
    jsonResponse(['success' => false, 'message' => 'Database error', 'detail' => $e->getMessage()], 500);
}
