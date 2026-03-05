<?php
/**
 * ============================================================================
 * CartItemDTO - Shopping Cart Item Data Transfer Object
 * ============================================================================
 * 
 * PURPOSE:
 * Represents a single product in a shopping cart
 * Junction between cart and product (many-to-many relationship)
 * 
 * PROPERTIES:
 * - Stores which product, how many units, and what price
 * - Optionally includes product name/image (from JOIN) for display
 * 
 * WHY STORE unitPrice HERE?
 * Prices can change while customer is shopping. We capture the price when
 * added to cart so the checkout amount matches what they saw initially.
 * 
 * TYPICAL QUERY:
 * SELECT ci.*, p.name, p.image 
 * FROM accounts.cart_items ci
 * JOIN store.products p ON p.id = ci.product_id
 * WHERE ci.cart_id = :cart_id
 * 
 * This gives us cart item data PLUS product name/image for display
 * 
 * DATABASE TABLE: accounts.cart_items
 * Schema: accounts | Table: cart_items
 */

// Represents one product in a shopping cart
class CartItemDTO
{
    /**
     * CONSTRUCTOR PARAMETERS:
     * @param int $cartId - Which cart this item belongs to
     * @param int $productId - Which product is in the cart
     * @param int $quantity - How many units (1, 2, 3, etc.)
     * @param float $unitPrice - Price per unit when added to cart
     * @param string|null $productName - Product name (from JOIN, for display)
     * @param string|null $productImage - Product image URL (from JOIN, for display)
     * 
     * CALCULATION:
     * Item subtotal = quantity × unitPrice
     * Cart total = sum of all item subtotals
     */
    public function __construct(
        public readonly int    $cartId,
        public readonly int    $productId,
        public readonly int    $quantity,
        public readonly float  $unitPrice,
        public readonly ?string $productName = null,   // From JOIN with products table
        public readonly ?string $productImage = null,  // From JOIN with products table
    ) {}

    /**
     * CREATE DTO FROM DATABASE ROW
     * 
     * Typically called with results from a JOIN query that includes product details
     * @param array $row - Row with cart_item columns plus optional product columns
     * @return static
     */
    public static function fromRow(array $row): static
    {
        return new static(
            cartId:       (int)$row['cart_id'],
            productId:    (int)$row['product_id'],
            quantity:     (int)$row['quantity'],
            unitPrice:    (float)$row['unit_price'],
            productName:  $row['name'] ?? null,   // May not exist if no JOIN
            productImage: $row['image'] ?? null,  // May not exist if no JOIN
        );
    }

    /**
     * CONVERT TO JSON-SERIALIZABLE ARRAY
     * Frontend uses this to display cart contents
     * @return array
     */
    public function toArray(): array
    {
        return [
            'cart_id'       => $this->cartId,
            'product_id'    => $this->productId,
            'quantity'      => $this->quantity,
            'unit_price'    => $this->unitPrice,
            'product_name'  => $this->productName,
            'product_image' => $this->productImage,
        ];
    }
}
