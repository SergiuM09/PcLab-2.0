<?php
/**
 * ============================================================================
 * OrderDTO - Customer Order Data Transfer Object
 * ============================================================================
 * 
 * PURPOSE:
 * Represents a completed purchase from accounts.orders table
 * Created when customer completes checkout and payment
 * Immutable after creation (order cannot be edited, only status can change)
 * 
 * ORDER LIFECYCLE:
 * 1. Created when user completes checkout (php/orders/place.php)
 * 2. Status updated by admin as order is processed
 * 3. Customer views in order history (php/orders/history.php)
 * 4. Never deleted (permanent record for accounting/legal purposes)
 * 
 * STATUS WORKFLOW:
 * pending → processing → shipped → delivered
 * (or pending → cancelled if order is cancelled)
 * 
 * RELATIONSHIP:
 * One order belongs to one user (many:1)
 * One order contains many order items (1:many)
 * 
 * USAGE:
 * - Place order: php/orders/place.php (creates order from cart)
 * - View orders: php/orders/history.php (customer's order history)
 * - Manage orders: php/admin/orders.php (admin view/update status)
 * - Frontend: store/order-history.html displays past orders
 * 
 * DATABASE TABLE: accounts.orders
 * Schema: accounts | Table: orders
 */

// Represents a completed customer order
class OrderDTO
{
    /**
     * CONSTRUCTOR PARAMETERS:
     * @param int $id - Order number (primary key, shown to customer)
     * @param int|null $userId - Customer who placed order (foreign key to accounts.users)
     * @param string $status - Processing stage (pending | processing | shipped | delivered | cancelled)
     * @param float $total - Total order amount (sum of all items, captured for easy display/reporting)
     * @param string $createdAt - Order placement timestamp (for sorting/filtering order history)
     * @param array $items - Order items (OrderItemDTO[]), what was actually purchased
     * 
     * WHY STORE total SEPARATELY?
     * - Quick display without calculating from items
     * - Historical accuracy even if item prices change
     * - Reporting/analytics (total sales per day/month)
     * 
     * ORDER STATUS MEANINGS:
     * - pending: Order placed, awaiting payment confirmation
     * - processing: Payment confirmed, preparing for shipment
     * - shipped: Package sent to customer (tracking number would go here)
     * - delivered: Customer confirmed receipt
     * - cancelled: Order cancelled (refund issued)
     */
    public function __construct(
        public readonly int    $id,
        public readonly ?int   $userId,
        public readonly string $status,
        public readonly float  $total,
        public readonly string $createdAt,
        public readonly array  $items = [],  // OrderItemDTO[] - Populated via JOIN
    ) {}

    /**
     * CREATE DTO FROM DATABASE ROW
     * 
     * Converts database row from accounts.orders into OrderDTO
     * Items must be fetched separately (see php/orders/history.php for example)
     * 
     * @param array $row - Database row from accounts.orders
     * @return static - OrderDTO without items
     */
    public static function fromRow(array $row): static
    {
        return new static(
            id:        (int)$row['id'],
            userId:    isset($row['user_id']) ? (int)$row['user_id'] : null,
            status:    $row['status'],
            total:     (float)$row['total'],
            createdAt: $row['created_at'],
        );
    }

    /**
     * CONVERT TO JSON-SERIALIZABLE ARRAY
     * 
     * Converts order and all items to array for JSON output
     * Used in order history and order confirmation pages
     * 
     * OUTPUT EXAMPLE:
     * {
     *   "id": 12345,
     *   "user_id": 123,
     *   "status": "shipped",
     *   "total": 2189.98,
     *   "created_at": "2024-01-15 14:30:00",
     *   "items": [
     *     {"product_name": "RTX 4090", "quantity": 1, "unit_price": 1599.99},
     *     {"product_name": "i9-14900K", "quantity": 1, "unit_price": 589.99}
     *   ]
     * }
     * 
     * FRONTEND DISPLAY:
     * Order #12345 - Shipped
     * Placed: Jan 15, 2024 2:30 PM
     * Total: $2,189.98
     * 
     * @return array - Complete order data with items
     */
    public function toArray(): array
    {
        return [
            'id'         => $this->id,
            'user_id'    => $this->userId,
            'status'     => $this->status,
            'total'      => $this->total,
            'created_at' => $this->createdAt,
            'items'      => array_map(fn($i) => $i->toArray(), $this->items),
        ];
    }
}
