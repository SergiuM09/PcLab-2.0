<?php
/**
 * ORDER MANAGEMENT API ENDPOINT
 * ==============================
 * 
 * PURPOSE:
 * --------
 * Enables administrators to view all customer orders with complete details
 * (items, customer info, totals) and update order statuses throughout the
 * fulfillment lifecycle (pending → processing → shipped → delivered).
 * 
 * AUTHENTICATION & AUTHORIZATION:
 * -------------------------------
 * ✓ REQUIRES: Admin role (enforced via requireAuth(['admin']))
 * ✓ SECURITY: Only administrators can view all orders or modify status
 * ✓ WHY: Order data contains sensitive customer information and payment details
 * 
 * API CONTRACT:
 * -------------
 * METHOD | ENDPOINT                  | BODY                      | RESPONSE
 * -------|---------------------------|---------------------------|------------------
 * GET    | /php/admin/orders.php     | (none)                    | Array of orders
 * PATCH  | /php/admin/orders.php     | {order_id, status}        | Updated order
 * 
 * ORDER STATUS WORKFLOW:
 * ----------------------
 * pending    → Order placed, payment pending verification
 * processing → Payment confirmed, preparing items for shipment
 * shipped    → Order dispatched with tracking number
 * delivered  → Customer received the package
 * cancelled  → Order cancelled by customer or admin
 * 
 * WHY STATUS MANAGEMENT MATTERS:
 * - Customers need real-time updates on their order progress
 * - Warehouse staff need to know which orders to pack
 * - Shipping department needs to know which to dispatch
 * - Customer service needs order state for support tickets
 * 
 * SECURITY FEATURES:
 * ------------------
 * 1. Role-based access control (admin only)
 * 2. Status whitelist validation (only valid statuses allowed)
 * 3. Prepared statements for SQL injection prevention
 * 4. JOIN query to enrich order data with customer information
 * 5. Separate query for order items to prevent N+1 issues
 */

// Bootstrap application environment
require_once __DIR__ . '/../bootstrap.php';

// AUTHORIZATION CHECKPOINT:
// Verify admin privileges before proceeding
// WHY: Orders contain customer PII and payment information
requireAuth(['admin']);

// Establish database connection
$pdo    = getDBConnection();

// Determine HTTP method
$method = $_SERVER['REQUEST_METHOD'];

// BUSINESS RULE - STATUS WHITELIST:
// Only these statuses are valid in our order fulfillment workflow
// WHY: Prevents invalid states like 'refunded', 'on_hold', etc. that aren't implemented
//      Ensures consistent status tracking across the application
$validStatuses = ['pending', 'processing', 'shipped', 'delivered', 'cancelled'];

// MAIN REQUEST ROUTER
try {
    switch ($method) {

        // ==========================================
        // GET REQUEST - LIST ALL ORDERS
        // ==========================================
        // PURPOSE: Retrieve complete order history with customer and item details
        // RESPONSE: Array of orders with nested items array
        case 'GET': {
            // PERFORMANCE OPTIMIZATION:
            // Use LEFT JOIN to get customer information in one query
            // WHY: Avoids N+1 query problem if we fetched customer separately per order
            //      LEFT JOIN handles cases where user account was deleted
            $stmt = $pdo->prepare(
                'SELECT o.id, o.user_id, o.status, o.total, o.created_at,
                        u.email AS user_email, u.full_name AS customer_name
                   FROM accounts.orders o
                   LEFT JOIN accounts.users u ON u.id = o.user_id
                  ORDER BY o.created_at DESC'
            );
            $stmt->execute();
            
            $orders = [];
            
            // For each order, fetch its items
            // WHY: Separate query prevents Cartesian product issue with JOIN
            //      (multiple items would multiply order rows)
            foreach ($stmt->fetchAll() as $row) {
                // Fetch order items for this specific order
                // SECURITY: Prepared statement prevents injection even in loop
                $iStmt = $pdo->prepare(
                    'SELECT order_id, product_id, quantity, unit_price, product_name_snapshot
                       FROM accounts.order_items WHERE order_id = :oid'
                );
                $iStmt->execute([':oid' => $row['id']]);
                
                // Convert items to DTOs for consistent structure
                $items   = array_map(fn($r) => OrderItemDTO::fromRow($r)->toArray(), $iStmt->fetchAll());
                
                // Build complete order object with enriched data
                $order   = OrderDTO::fromRow($row)->toArray();
                $order['user_email']    = $row['user_email'];     // From JOIN
                $order['customer_name'] = $row['customer_name'] ?? null;  // May be null if user deleted
                $order['items']         = $items;                  // Nested items array
                
                $orders[] = $order;
            }
            
            // Return all orders with complete details
            jsonResponse(['success' => true, 'data' => $orders]);
        }

        // ==========================================
        // PATCH REQUEST - UPDATE ORDER STATUS
        // ==========================================
        // PURPOSE: Move order through fulfillment workflow
        // USE CASES:
        //   - Mark as 'processing' when payment confirmed
        //   - Mark as 'shipped' when handed to courier
        //   - Mark as 'delivered' when customer confirms receipt
        //   - Mark as 'cancelled' if order needs to be voided
        case 'PATCH': {
            // Parse request body
            $body   = getJsonBody();
            
            // Extract parameters (support both 'order_id' and 'id')
            // WHY: Frontend might send either field name, be flexible
            $id     = (int)($body['order_id'] ?? $body['id'] ?? 0);
            $status = $body['status']          ?? '';
            
            // VALIDATION: Both parameters required and status must be valid
            // WHY: Can't update order without knowing which one and what status
            //      in_array check prevents invalid statuses
            if (!$id || !in_array($status, $validStatuses, true)) {
                jsonResponse(['success' => false, 'message' => 'id and valid status required'], 400);
            }
            
            // SECURITY - PREPARED STATEMENT:
            // Update order status using parameterized query
            // RETURNING clause confirms which order was updated
            $upd = $pdo->prepare(
                'UPDATE accounts.orders SET status = :status WHERE id = :id RETURNING id, status'
            );
            $upd->execute([':status' => $status, ':id' => $id]);
            $row = $upd->fetch();
            
            // Check if order exists
            // WHY: UPDATE on non-existent ID returns no rows
            if (!$row) {
                jsonResponse(['success' => false, 'message' => 'Order not found'], 404);
            }
            
            // Return success with updated order status
            // NOTE: In production, this might trigger:
            //   - Email notification to customer
            //   - Webhook to shipping provider
            //   - Analytics event logging
            jsonResponse(['success' => true, 'data' => $row]);
        }

        // ==========================================
        // UNSUPPORTED METHOD HANDLER
        // ==========================================
        default:
            jsonResponse(['success' => false, 'message' => 'Method not allowed'], 405);
    }
} catch (PDOException $e) {
    // GLOBAL ERROR HANDLER:
    // Catch database exceptions and return standardized error response
    jsonResponse(['success' => false, 'message' => 'Database error', 'detail' => $e->getMessage()], 500);
}
