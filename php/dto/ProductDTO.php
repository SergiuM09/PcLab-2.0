<?php
/**
 * ============================================================================
 * ProductDTO - Product Catalog Data Transfer Object
 * ============================================================================
 * 
 * PURPOSE:
 * Represents a product from the store.products table with all related data
 * (specifications, features, technical specs, and reviews)
 * 
 * WHY SO MANY PROPERTIES?
 * Products are complex entities with lots of metadata needed for display:
 * - Basic info: name, price, category (for browsing/filtering)
 * - Marketing: badge, old_price, description (to attract customers)
 * - Logistics: stock, warranty (for fulfillment)
 * - Social proof: rating, review_count, reviews (build trust)
 * - Technical: specs, features, technical_specs (inform decisions)
 * 
 * RELATIONSHIPS:
 * One product has many related items (1:many):
 * - specs: Short bullet points (ProductSpecDTO[])
 * - features: Highlighted selling points (ProductFeatureDTO[])
 * - technicalSpecs: Detailed key-value pairs (TechnicalSpecDTO[])
 * - reviews: Customer feedback (ProductReviewDTO[])
 * 
 * USAGE:
 * - Store catalog: api/get-products.php lists all products
 * - Product details: Fetch with JOIN to include specs/features/reviews
 * - Cart/Orders: Reference products by ID
 * - PC Builder: Filter by category to show compatible components
 * 
 * DATABASE TABLE: store.products
 * Schema: store | Table: products
 */

// Represents a row from store.products with optional related data
class ProductDTO
{
    /**
     * CONSTRUCTOR PARAMETERS:
     * 
     * CORE PRODUCT DATA:
     * @param int $id - Primary key, unique product identifier
     * @param string $name - Product name (e.g., "NVIDIA GeForce RTX 4090 24GB")
     * @param string $category - Type: cpu, gpu, ram, motherboard, storage, psu, case, etc.
     * @param float $price - Current selling price (€, $, etc.)
     * @param float|null $oldPrice - Original price before discount (NULL = no discount)
     * @param string|null $image - URL/path to product image
     * @param string|null $badge - Special label: NEW | HOT | SALE | LIMITED
     * @param float|null $rating - Average customer rating (1.0-5.0 stars)
     * @param int $reviewCount - Number of customer reviews
     * @param string|null $description - Short marketing text for product cards
     * @param string|null $fullDescription - Detailed description for product page
     * @param int $stock - Available quantity (0 = out of stock)
     * @param string|null $warranty - Warranty info (e.g., "3 Years Manufacturer")
     * @param string $createdAt - When product was added to catalog
     * @param string $updatedAt - Last modification timestamp
     * 
     * RELATED DATA (POPULATED VIA JOINS OR SEPARATE QUERIES):
     * @param array $specs - Short specification bullets (ProductSpecDTO[])
     * @param array $features - Marketing features/highlights (ProductFeatureDTO[])
     * @param array $technicalSpecs - Detailed key-value specs (TechnicalSpecDTO[])
     * @param array $reviews - Customer reviews (ProductReviewDTO[])
     * 
     * PRICING LOGIC:
     * if ($oldPrice && $oldPrice > $price) {
     *   $discount = (($oldPrice - $price) / $oldPrice) * 100;  // e.g., 20% off
     *   // Display strikethrough old price + discount badge
     * }
     * 
     * STOCK MANAGEMENT:
     * if ($stock === 0) {
     *   // Show "Out of Stock", disable "Add to Cart" button
     * }
     */
    public function __construct(
        public readonly int     $id,
        public readonly string  $name,
        public readonly string  $category,
        public readonly float   $price,
        public readonly ?float  $oldPrice,
        public readonly ?string $image,
        public readonly ?string $badge,
        public readonly ?float  $rating,
        public readonly int     $reviewCount,
        public readonly ?string $description,
        public readonly ?string $fullDescription,
        public readonly int     $stock,
        public readonly ?string $warranty,
        public readonly string  $createdAt,
        public readonly string  $updatedAt,
        public readonly array   $specs          = [],  // ProductSpecDTO[]
        public readonly array   $features       = [],  // ProductFeatureDTO[]
        public readonly array   $technicalSpecs = [],  // TechnicalSpecDTO[]
        public readonly array   $reviews        = [],  // ProductReviewDTO[]
    ) {}

    /**
     * CREATE DTO FROM DATABASE ROW
     * 
     * Converts database row into ProductDTO
     * Related data (specs, features, etc.) must be added separately
     * 
     * TYPICAL USAGE PATTERN:
     * 
     * // Step 1: Fetch product
     * $stmt = $pdo->prepare('SELECT * FROM store.products WHERE id = :id');
     * $stmt->execute(['id' => $productId]);
     * $product = ProductDTO::fromRow($stmt->fetch());
     * 
     * // Step 2: Fetch related specs (optional)
     * $stmt = $pdo->prepare('SELECT * FROM store.product_specs WHERE product_id = :id');
     * $stmt->execute(['id' => $productId]);
     * $specs = array_map([ProductSpecDTO::class, 'fromRow'], $stmt->fetchAll());
     * 
     * // Step 3: Create complete product with specs
     * $product = new ProductDTO(...$product, specs: $specs);
     * 
     * OPTIMIZATION TIP:
     * For listing many products, fetch basic data only (no specs/reviews)
     * For product detail page, fetch everything with JOINs
     * 
     * @param array $row - Database row from store.products
     * @return static - ProductDTO instance (without related data)
     */
    public static function fromRow(array $row): static
    {
        return new static(
            id:              (int)$row['id'],
            name:            $row['name'],
            category:        $row['category'],
            price:           (float)$row['price'],
            oldPrice:        isset($row['old_price']) ? (float)$row['old_price'] : null,
            image:           $row['image']            ?? null,
            badge:           $row['badge']            ?? null,
            rating:          isset($row['rating'])    ? (float)$row['rating']    : null,
            reviewCount:     (int)($row['review_count'] ?? 0),
            description:     $row['description']      ?? null,
            fullDescription: $row['full_description'] ?? null,
            stock:           (int)($row['stock']      ?? 0),
            warranty:        $row['warranty']         ?? null,
            createdAt:       $row['created_at'],
            updatedAt:       $row['updated_at'],
        );
    }

    /**
     * CONVERT TO JSON-SERIALIZABLE ARRAY
     * 
     * Converts product and ALL related data to array for JSON output
     * 
     * NESTED DATA SERIALIZATION:
     * Each related array (specs, features, technicalSpecs, reviews) is also
     * converted to arrays using array_map with their respective toArray() methods
     * 
     * EXAMPLE OUTPUT:
     * {
     *   "id": 42,
     *   "name": "RTX 4090",
     *   "category": "gpu",
     *   "price": 1599.99,
     *   "old_price": 1999.99,
     *   "stock": 5,
     *   "specs": [
     *     {"id": 1, "spec_text": "24GB GDDR6X", "spec_order": 0},
     *     {"id": 2, "spec_text": "16384 CUDA Cores", "spec_order": 1}
     *   ],
     *   "features": [
     *     {"id": 1, "feature_text": "Ray Tracing", "feature_order": 0}
     *   ],
     *   "technical_specs": [
     *     {"id": 1, "spec_key": "Architecture", "spec_value": "Ada Lovelace"}
     *   ],
     *   "reviews": [...]
     * }
     * 
     * PERFORMANCE NOTE:
     * If a product has many reviews (100+), this can create a large JSON response
     * Consider pagination for reviews or lazy-loading them separately
     * 
     * @return array - Complete product data including all relationships
     */
    public function toArray(): array
    {
        return [
            'id'               => $this->id,
            'name'             => $this->name,
            'category'         => $this->category,
            'price'            => $this->price,
            'old_price'        => $this->oldPrice,
            'image'            => $this->image,
            'badge'            => $this->badge,
            'rating'           => $this->rating,
            'review_count'     => $this->reviewCount,
            'description'      => $this->description,
            'full_description' => $this->fullDescription,
            'stock'            => $this->stock,
            'warranty'         => $this->warranty,
            'created_at'       => $this->createdAt,
            'updated_at'       => $this->updatedAt,
            // Convert nested DTO arrays to arrays
            'specs'            => array_map(fn($s) => $s->toArray(), $this->specs),
            'features'         => array_map(fn($f) => $f->toArray(), $this->features),
            'technical_specs'  => array_map(fn($t) => $t->toArray(), $this->technicalSpecs),
            'reviews'          => array_map(fn($r) => $r->toArray(), $this->reviews),
        ];
    }
}
