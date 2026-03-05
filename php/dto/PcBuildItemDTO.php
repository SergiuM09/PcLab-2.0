<?php
/**
 * ============================================================================
 * PcBuildItemDTO - PC Build Component Item Data Transfer Object
 * ============================================================================
 * 
 * PURPOSE:
 * Represents a single component/product within a saved PC build from service.pc_build_items table
 * Links products to builds with quantity and optionally cached product details
 * 
 * WHY CACHE PRODUCT INFO?
 * Product details (name, price, image) are cached in this DTO to:
 * - Avoid N+1 query problem (fetch all items + products in one JOIN)
 * - Display build quickly without multiple product lookups
 * - Show original price when build was saved (even if current price changed)
 * 
 * RELATIONSHIP:
 * Many items belong to one build (many:1)
 * Many items reference one product (many:1)
 * Composite primary key: (build_id, product_id)
 * 
 * USAGE:
 * - Save build component: php/builds/index.php (POST) creates build items
 * - Load build: Fetch items with JOIN to products for display
 * - Add to cart: Loop through items and add each product_id with quantity
 * - Validation: Check if all product_ids still exist and are in stock
 * 
 * TYPICAL QUERY:
 * SELECT bi.*, p.name, p.price, p.image
 * FROM service.pc_build_items bi
 * JOIN store.products p ON bi.product_id = p.id
 * WHERE bi.build_id = 42
 * 
 * DATABASE TABLE: service.pc_build_items
 * Schema: service | Table: pc_build_items
 */

// Represents a component/product in a saved PC build
class PcBuildItemDTO
{
    /**
     * CONSTRUCTOR PARAMETERS:
     * @param int $buildId - Foreign key to service.pc_builds (which build this component belongs to)
     * @param int $productId - Foreign key to store.products (which product/component)
     * @param int $quantity - How many of this component (usually 1, except RAM, fans, storage)
     * @param string|null $productName - Cached product name (from JOIN, not in database table)
     * @param float|null $productPrice - Cached product price (from JOIN, not in database table)
     * @param string|null $productImage - Cached product image URL (from JOIN, not in database table)
     * 
     * COMPOSITE PRIMARY KEY:
     * (build_id, product_id) - Can't add same product twice to same build
     * If user wants 2x same RAM, use quantity=2, not two separate rows
     * 
     * QUANTITY PATTERNS:
     * - Usually 1: CPU, GPU, motherboard, PSU, case, CPU cooler
     * - Can be 2-4: RAM sticks (2x 16GB = 32GB total)
     * - Can be 2-3: Storage drives (1x NVMe SSD boot + 1x SATA SSD games + 1x HDD storage)
     * - Can be 3-9: Case fans (3x intake + 3x exhaust + 3x radiator)
     * 
     * CACHED PRODUCT FIELDS:
     * These are populated via JOIN, NOT stored in service.pc_build_items table:
     * - productName: For display without extra query
     * - productPrice: Show price at time of loading (may differ from saved price)
     * - productImage: Show thumbnail in build list
     * 
     * These can be NULL if:
     * - Query didn't include JOIN to products table
     * - Product was deleted from catalog (product_id references non-existent product)
     * 
     * HANDLING DELETED PRODUCTS:
     * if ($item->productName === null) {
     *   echo "This component is no longer available";
     *   // Optionally suggest replacement product
     * }
     */
    public function __construct(
        public readonly int    $buildId,
        public readonly int    $productId,
        public readonly int    $quantity,
        public readonly ?string $productName  = null,
        public readonly ?float  $productPrice = null,
        public readonly ?string $productImage = null,
    ) {}

    /**
     * CREATE DTO FROM DATABASE ROW
     * 
     * Converts database row from service.pc_build_items into PcBuildItemDTO
     * Handles optional product data from LEFT JOIN
     * 
     * USAGE EXAMPLE - Simple (no product info):
     * SELECT * FROM service.pc_build_items WHERE build_id = 42
     * $items = array_map(fn($row) => PcBuildItemDTO::fromRow($row), $stmt->fetchAll());
     * // productName, productPrice, productImage will be NULL
     * 
     * USAGE EXAMPLE - With product info (recommended):
     * SELECT bi.build_id, bi.product_id, bi.quantity,
     *        p.name, p.price, p.image
     * FROM service.pc_build_items bi
     * LEFT JOIN store.products p ON bi.product_id = p.id
     * WHERE bi.build_id = 42
     * $items = array_map(fn($row) => PcBuildItemDTO::fromRow($row), $stmt->fetchAll());
     * // Now productName, productPrice, productImage are populated
     * 
     * WHY LEFT JOIN?
     * If product is deleted, we still want to show the build item
     * LEFT JOIN returns NULL for product columns instead of excluding the row
     * 
     * COLUMN NAME MAPPING:
     * Database column 'name' maps to constructor param 'productName'
     * Database column 'price' maps to constructor param 'productPrice'
     * Database column 'image' maps to constructor param 'productImage'
     * 
     * This allows JOIN queries to use simple column names from products table
     * 
     * @param array $row - Database row from service.pc_build_items (possibly with JOIN)
     * @return static - PcBuildItemDTO instance
     */
    public static function fromRow(array $row): static
    {
        return new static(
            buildId:      (int)$row['build_id'],
            productId:    (int)$row['product_id'],
            quantity:     (int)$row['quantity'],
            productName:  $row['name']  ?? null,   // From products.name via JOIN
            productPrice: isset($row['price']) ? (float)$row['price'] : null,  // From products.price
            productImage: $row['image'] ?? null,   // From products.image
        );
    }

    /**
     * CONVERT TO JSON-SERIALIZABLE ARRAY
     * 
     * Converts build item to array for JSON output to frontend
     * 
     * OUTPUT EXAMPLE:
     * {
     *   "build_id": 42,
     *   "product_id": 8,
     *   "quantity": 2,
     *   "product_name": "Corsair Vengeance RGB 16GB DDR5",
     *   "product_price": 89.99,
     *   "product_image": "/images/ram-corsair.jpg"
     * }
     * 
     * FRONTEND DISPLAY:
     * <div class="build-item">
     *   <img src="${item.product_image}" alt="${item.product_name}">
     *   <div class="item-details">
     *     <h4>${item.product_name}</h4>
     *     <p class="quantity">Quantity: ${item.quantity}</p>
     *     <p class="price">$${item.product_price.toFixed(2)} each</p>
     *     <p class="subtotal">Subtotal: $${(item.quantity * item.product_price).toFixed(2)}</p>
     *   </div>
     * </div>
     * 
     * LOAD IN PC BUILDER:
     * // Restore component selection in builder UI
     * selectProductInCategory(item.product_id, item.quantity);
     * 
     * ADD TO CART:
     * fetch('/php/cart/index.php', {
     *   method: 'POST',
     *   body: JSON.stringify({
     *     product_id: item.product_id,
     *     quantity: item.quantity
     *   })
     * });
     * 
     * HANDLE MISSING PRODUCTS:
     * if (!item.product_name) {
     *   return `<div class="unavailable-item">
     *     <p>⚠️ Product ID ${item.product_id} is no longer available</p>
     *     <button onclick="removeFromBuild(${item.build_id}, ${item.product_id})">Remove</button>
     *   </div>`;
     * }
     * 
     * @return array - Build item with product details for JSON serialization
     */
    public function toArray(): array
    {
        return [
            'build_id'      => $this->buildId,
            'product_id'    => $this->productId,
            'quantity'      => $this->quantity,
            'product_name'  => $this->productName,
            'product_price' => $this->productPrice,
            'product_image' => $this->productImage,
        ];
    }
}
