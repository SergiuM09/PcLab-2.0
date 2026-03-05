<?php
/**
 * ============================================================================
 * WishlistItemDTO - Wishlist Item Data Transfer Object
 * ============================================================================
 * 
 * PURPOSE:
 * Represents a product saved to a user's wishlist from accounts.wishlist_items table
 * Allows customers to save products for later consideration without committing to purchase
 * 
 * WISHLIST vs CART:
 * - CART: Intent to purchase now, has quantities, expires quickly, leads to checkout
 * - WISHLIST: "Save for later", no quantity, persists long-term, no checkout
 * 
 * COMMON USE CASES:
 * - "I want this but can't afford it now" - wait for sale/price drop
 * - "Compare multiple options" - save 3 GPUs to compare specs/prices
 * - "Gift ideas" - share wishlist with friends/family
 * - "Track price changes" - get notified when wishlisted item goes on sale
 * 
 * RELATIONSHIP:
 * Many wishlist items belong to one user (many:1)
 * Many wishlist items reference one product (many:1)
 * Composite primary key: (user_id, product_id) - can't wishlist same product twice
 * 
 * USAGE:
 * - Add to wishlist: php/wishlist/index.php (POST)
 * - View wishlist: store/wishlist.html displays saved items
 * - Move to cart: Remove from wishlist, add to cart
 * - Price alerts: Cron job checks if wishlisted products went on sale
 * - Gift registry: Share wishlist URL with friends
 * 
 * TYPICAL QUERY:
 * SELECT wi.*, p.name, p.price, p.image, p.old_price, p.stock
 * FROM accounts.wishlist_items wi
 * JOIN store.products p ON wi.product_id = p.id
 * WHERE wi.user_id = 42
 * ORDER BY wi.created_at DESC
 * 
 * DATABASE TABLE: accounts.wishlist_items
 * Schema: accounts | Table: wishlist_items
 */

// Represents a product saved in a user's wishlist
class WishlistItemDTO
{
    /**
     * CONSTRUCTOR PARAMETERS:
     * @param int $userId - Foreign key to accounts.users (whose wishlist this belongs to)
     * @param int $productId - Foreign key to store.products (which product is wishlisted)
     * @param string $createdAt - When item was added to wishlist (ISO 8601 format)
     * @param string|null $productName - Cached product name (from JOIN, not in database table)
     * @param float|null $productPrice - Cached product price (from JOIN, not in database table)
     * @param string|null $productImage - Cached product image URL (from JOIN, not in database table)
     * 
     * COMPOSITE PRIMARY KEY:
     * (user_id, product_id) - Can't add same product twice to wishlist
     * Attempting to add again either:
     * - Does nothing (ON DUPLICATE KEY IGNORE)
     * - Updates created_at to "bump" to top (ON DUPLICATE KEY UPDATE created_at=NOW())
     * 
     * NO QUANTITY FIELD:
     * Unlike cart items, wishlist doesn't track quantity
     * When user moves to cart, they specify quantity at that time
     * Wishlist is just "I'm interested in this product"
     * 
     * CREATED_AT USAGE:
     * - Sort by newest first (ORDER BY created_at DESC)
     * - Show "Added 3 days ago" in UI
     * - Clean up old items (e.g., delete wishlist items older than 1 year)
     * 
     * CACHED PRODUCT FIELDS:
     * These are populated via JOIN, NOT stored in accounts.wishlist_items table:
     * - productName: Display product name without extra query
     * - productPrice: Show current price (may differ from price when wishlisted)
     * - productImage: Show thumbnail
     * 
     * These can be NULL if:
     * - Query didn't include JOIN to products table
     * - Product was deleted from catalog
     * 
     * HANDLING DELETED PRODUCTS:
     * if ($item->productName === null) {
     *   echo "This product is no longer available";
     *   // Offer to remove from wishlist
     * }
     */
    public function __construct(
        public readonly int    $userId,
        public readonly int    $productId,
        public readonly string $createdAt,
        public readonly ?string $productName  = null,
        public readonly ?float  $productPrice = null,
        public readonly ?string $productImage = null,
    ) {}

    /**
     * CREATE DTO FROM DATABASE ROW
     * 
     * Converts database row from accounts.wishlist_items into WishlistItemDTO
     * Handles optional product data from LEFT JOIN
     * 
     * USAGE EXAMPLE - Simple (no product info):
     * SELECT * FROM accounts.wishlist_items WHERE user_id = 42
     * $items = array_map(fn($row) => WishlistItemDTO::fromRow($row), $stmt->fetchAll());
     * // productName, productPrice, productImage will be NULL
     * 
     * USAGE EXAMPLE - With product info (recommended):
     * SELECT wi.user_id, wi.product_id, wi.created_at,
     *        p.name, p.price, p.image, p.old_price, p.stock
     * FROM accounts.wishlist_items wi
     * LEFT JOIN store.products p ON wi.product_id = p.id
     * WHERE wi.user_id = 42
     * ORDER BY wi.created_at DESC
     * $items = array_map(fn($row) => WishlistItemDTO::fromRow($row), $stmt->fetchAll());
     * 
     * WHY LEFT JOIN?
     * If product is deleted, we still want to show the wishlist item
     * User can then remove obsolete items from their wishlist
     * 
     * COLUMN NAME MAPPING:
     * Database column 'name' maps to constructor param 'productName'
     * Database column 'price' maps to constructor param 'productPrice'
     * Database column 'image' maps to constructor param 'productImage'
     * 
     * PRICE DROP DETECTION:
     * You could store original_price in wishlist_items table, then:
     * if ($row['price'] < $row['original_price']) {
     *   // Send "Price dropped!" notification
     * }
     * 
     * @param array $row - Database row from accounts.wishlist_items (possibly with JOIN)
     * @return static - WishlistItemDTO instance
     */
    public static function fromRow(array $row): static
    {
        return new static(
            userId:       (int)$row['user_id'],
            productId:    (int)$row['product_id'],
            createdAt:    $row['created_at'],
            productName:  $row['name']  ?? null,   // From products.name via JOIN
            productPrice: isset($row['price']) ? (float)$row['price'] : null,  // From products.price
            productImage: $row['image'] ?? null,   // From products.image
        );
    }

    /**
     * CONVERT TO JSON-SERIALIZABLE ARRAY
     * 
     * Converts wishlist item to array for JSON output to frontend
     * 
     * OUTPUT EXAMPLE:
     * {
     *   "user_id": 42,
     *   "product_id": 8,
     *   "created_at": "2024-01-15 10:30:00",
     *   "product_name": "NVIDIA GeForce RTX 4090 24GB",
     *   "product_price": 1599.99,
     *   "product_image": "/images/rtx4090.jpg"
     * }
     * 
     * FRONTEND DISPLAY:
     * <div class="wishlist-item">
     *   <img src="${item.product_image}" alt="${item.product_name}">
     *   <div class="item-details">
     *     <h3>${item.product_name}</h3>
     *     <p class="price">$${item.product_price.toFixed(2)}</p>
     *     <p class="added-date">Added ${formatDate(item.created_at)}</p>
     *     <div class="actions">
     *       <button onclick="addToCart(${item.product_id})">Add to Cart</button>
     *       <button onclick="removeFromWishlist(${item.product_id})">Remove</button>
     *       <a href="/store/product.html?id=${item.product_id}">View Details</a>
     *     </div>
     *   </div>
     * </div>
     * 
     * MOVE TO CART:
     * async function addToCart(productId) {
     *   // Add to cart
     *   await fetch('/php/cart/index.php', {
     *     method: 'POST',
     *     body: JSON.stringify({ product_id: productId, quantity: 1 })
     *   });
     *   
     *   // Remove from wishlist
     *   await fetch('/php/wishlist/index.php', {
     *     method: 'DELETE',
     *     body: JSON.stringify({ product_id: productId })
     *   });
     *   
     *   alert('Added to cart!');
     * }
     * 
     * SHARE WISHLIST:
     * const wishlistUrl = `https://example.com/wishlist/${userId}`;
     * navigator.clipboard.writeText(wishlistUrl);
     * 
     * HANDLE UNAVAILABLE PRODUCTS:
     * if (!item.product_name) {
     *   return `<div class="unavailable-item">
     *     <p>⚠️ This product is no longer available</p>
     *     <button onclick="removeFromWishlist(${item.product_id})">Remove</button>
     *   </div>`;
     * }
     * 
     * @return array - Wishlist item with product details for JSON serialization
     */
    public function toArray(): array
    {
        return [
            'user_id'       => $this->userId,
            'product_id'    => $this->productId,
            'created_at'    => $this->createdAt,
            'product_name'  => $this->productName,
            'product_price' => $this->productPrice,
            'product_image' => $this->productImage,
        ];
    }
}
