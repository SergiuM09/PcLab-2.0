<?php
/**
 * ============================================================================
 * OrderItemDTO - Order Line Item Data Transfer Object
 * ============================================================================
 * 
 * PURPOSE:
 * Represents a single line item within an order from accounts.order_items table
 * Captures a snapshot of product details at the time of purchase
 * 
 * WHY SNAPSHOT PRODUCT NAME?
 * Product names can change over time (e.g., "RTX 4090" → "RTX 4090 Ti")
 * We store the name at purchase time so order history shows what was actually bought
 * Even if the product is renamed or deleted later, the order record remains accurate
 * 
 * RELATIONSHIP:
 * Many order items belong to one order (many:1)
 * One order item references one product (many:1, but product might be deleted later)
 * 
 * USAGE:
 * - Order details: php/orders/history.php displays items in each order
 * - Order placement: php/orders/place.php creates items from cart
 * - Admin panel: php/admin/orders.php shows order contents
 * - Invoice generation: Loop through items to calculate total
 * 
 * COMPOSITE PRIMARY KEY:
 * (order_id, product_id) - Same product can't appear twice in one order
 * If user wants 3x RTX 4090, quantity=3, not 3 separate rows
 * 
 * DATABASE TABLE: accounts.order_items
 * Schema: accounts | Table: order_items
 */

// Represents a line item in a customer order with product snapshot
class OrderItemDTO
{
    /**
     * CONSTRUCTOR PARAMETERS:
     * @param int $orderId - Foreign key to accounts.orders (which order this item belongs to)
     * @param int $productId - Foreign key to store.products (which product was ordered)
     * @param int $quantity - Number of units ordered (e.g., 2x RAM sticks, 1x GPU)
     * @param float $unitPrice - Price per unit at time of purchase (NOT current price!)
     * @param string $productNameSnapshot - Product name at purchase time (for historical accuracy)
     * 
     * PRICE CALCULATION:
     * Line item total = quantity * unitPrice
     * Order total = SUM(quantity * unitPrice) for all items in order
     * 
     * WHY STORE unitPrice?
     * Prices change! We must preserve the price the customer actually paid
     * Example: GPU was $1599 when ordered, now it's $1299 → still show $1599 in order history
     * 
     * SNAPSHOT IMMUTABILITY:
     * Once an order is placed, these values NEVER change
     * productNameSnapshot and unitPrice are frozen in time
     * Even if product is deleted from catalog, order history remains intact
     */
    public function __construct(
        public readonly int    $orderId,
        public readonly int    $productId,
        public readonly int    $quantity,
        public readonly float  $unitPrice,
        public readonly string $productNameSnapshot,
    ) {}

    /**
     * CREATE DTO FROM DATABASE ROW
     * 
     * Converts database row from accounts.order_items into OrderItemDTO
     * 
     * USAGE EXAMPLE:
     * SELECT * FROM accounts.order_items WHERE order_id = 42
     * $items = array_map(fn($row) => OrderItemDTO::fromRow($row), $stmt->fetchAll());
     * 
     * COMMON JOIN PATTERN:
     * SELECT oi.*, p.name as current_name, p.price as current_price
     * FROM accounts.order_items oi
     * LEFT JOIN store.products p ON oi.product_id = p.id
     * WHERE oi.order_id = 42
     * 
     * This lets you compare snapshot vs current data:
     * if ($item->productNameSnapshot !== $currentName) {
     *   echo "Product was renamed from {$item->productNameSnapshot} to {$currentName}";
     * }
     * 
     * @param array $row - Database row from accounts.order_items
     * @return static - OrderItemDTO instance
     */
    public static function fromRow(array $row): static
    {
        return new static(
            orderId:             (int)$row['order_id'],
            productId:           (int)$row['product_id'],
            quantity:            (int)$row['quantity'],
            unitPrice:           (float)$row['unit_price'],
            productNameSnapshot: $row['product_name_snapshot'],
        );
    }

    /**
     * CONVERT TO JSON-SERIALIZABLE ARRAY
     * 
     * Converts order item to array for JSON output to frontend
     * Includes multiple aliases for backward compatibility with different UIs
     * 
     * OUTPUT EXAMPLE:
     * {
     *   "order_id": 42,
     *   "product_id": 8,
     *   "quantity": 2,
     *   "unit_price": 89.99,
     *   "price": 89.99,                    // Legacy UI uses "price"
     *   "product_name_snapshot": "Corsair Vengeance RGB 32GB",
     *   "name": "Corsair Vengeance RGB 32GB",        // Admin UI uses "name"
     *   "product_name": "Corsair Vengeance RGB 32GB"  // Some UIs use "product_name"
     * }
     * 
     * ALIASES EXPLANATION:
     * Different parts of the frontend were built at different times
     * Rather than refactor all JS, we provide multiple aliases for the same data
     * - price = unit_price (legacy store UI)
     * - name = product_name_snapshot (admin dashboard)
     * - product_name = product_name_snapshot (order history page)
     * 
     * FRONTEND CALCULATION:
     * const lineTotal = item.quantity * item.unit_price;
     * const orderTotal = items.reduce((sum, item) => sum + (item.quantity * item.unit_price), 0);
     * 
     * @return array - Order item with all aliases for UI compatibility
     */
    public function toArray(): array
    {
        return [
            'order_id'              => $this->orderId,
            'product_id'            => $this->productId,
            'quantity'              => $this->quantity,
            'unit_price'            => $this->unitPrice,
            'price'                 => $this->unitPrice,              // alias for legacy UI
            'product_name_snapshot' => $this->productNameSnapshot,
            'name'                  => $this->productNameSnapshot,    // alias for admin UI
            'product_name'          => $this->productNameSnapshot,    // alias for admin UI
        ];
    }
}
