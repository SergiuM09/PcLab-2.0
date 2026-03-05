<?php
/**
 * ============================================================================
 * CartDTO - Shopping Cart Data Transfer Object
 * ============================================================================
 * 
 * PURPOSE:
 * Represents a user's shopping cart from accounts.carts table
 * Contains the cart metadata and array of cart items
 * 
 * CART LIFECYCLE:
 * 1. Created when user adds first item (php/cart/index.php POST)
 * 2. Updated when items added/removed/modified (updatedAt timestamp changes)
 * 3. Cleared when order is placed (php/orders/place.php)
 * 4. Persists across sessions (stored in database, not just sessionStorage)
 * 
 * RELATIONSHIP:
 * One cart belongs to one user (1:1)
 * One cart contains many cart items (1:many)
 * 
 * USAGE:
 * - Retrieve cart: php/cart/index.php (GET)
 * - Add/update items: php/cart/index.php (POST/PUT)
 * - Remove items: php/cart/index.php (DELETE)
 * - Frontend: store/cart.html displays cart contents
 * 
 * DATABASE TABLE: accounts.carts
 * Schema: accounts | Table: carts
 */

// Represents a shopping cart with its items
class CartDTO
{
    /**
     * CONSTRUCTOR PARAMETERS:
     * @param int $id - Cart ID (primary key)
     * @param int|null $userId - Owner of the cart (foreign key to accounts.users)
     * @param string $updatedAt - Last modification timestamp (updates on add/remove items)
     * @param array $items - Cart items (CartItemDTO[]), populated via JOIN or separate query
     * 
     * WHY TRACK updatedAt?
     * - Show "Last updated: 5 minutes ago" in UI
     * - Clean up abandoned carts (e.g., delete carts not updated in 30 days)
     * - Detect stale pricing (if updatedAt is old, warn user prices may have changed)
     */
    public function __construct(
        public readonly int    $id,
        public readonly ?int   $userId,
        public readonly string $updatedAt,
        public readonly array  $items = [],   // CartItemDTO[] - Added after fromRow()
    ) {}

    /**
     * CREATE DTO FROM DATABASE ROW
     * 
     * Converts database row from accounts.carts into CartDTO
     * Items are NOT included here - must be fetched separately and added
     * 
     * TYPICAL USAGE:
     * $cart = CartDTO::fromRow($row);
     * $items = fetchCartItems($cart->id);  // Separate query
     * $cart = new CartDTO(...$cart, items: $items);  // Reconstruct with items
     * 
     * @param array $row - Database row from accounts.carts
     * @return static - CartDTO without items
     */
    public static function fromRow(array $row): static
    {
        return new static(
            id:        (int)$row['id'],
            userId:    isset($row['user_id']) ? (int)$row['user_id'] : null,
            updatedAt: $row['updated_at'],
        );
    }

    /**
     * CONVERT TO JSON-SERIALIZABLE ARRAY
     * 
     * Converts cart and all items to array for JSON output
     * Frontend uses this to display cart contents and calculate totals
     * 
     * OUTPUT EXAMPLE:
     * {
     *   "id": 42,
     *   "user_id": 123,
     *   "updated_at": "2024-01-15 14:30:00",
     *   "items": [
     *     {"product_id": 5, "product_name": "RTX 4090", "quantity": 1, "unit_price": 1599.99},
     *     {"product_id": 12, "product_name": "i9-14900K", "quantity": 1, "unit_price": 589.99}
     *   ]
     * }
     * 
     * FRONTEND CALCULATION:
     * const total = cart.items.reduce((sum, item) => sum + (item.quantity * item.unit_price), 0);
     * 
     * @return array - Cart with nested items array
     */
    public function toArray(): array
    {
        return [
            'id'         => $this->id,
            'user_id'    => $this->userId,
            'updated_at' => $this->updatedAt,
            'items'      => array_map(fn($i) => $i->toArray(), $this->items),
        ];
    }
}
