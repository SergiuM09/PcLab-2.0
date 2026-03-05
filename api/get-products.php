<?php
/**
 * ═══════════════════════════════════════════════════════════════════════════
 * PRODUCT CATALOG API ENDPOINT
 * ═══════════════════════════════════════════════════════════════════════════
 * 
 * PURPOSE:
 * Public API endpoint for retrieving product catalog data.
 * Supports single product details, category filtering, and full catalog listing.
 * 
 * SUPPORTED HTTP METHODS:
 * - GET: Retrieve product(s)
 * 
 * AUTHENTICATION:
 * ✗ Not required - Public endpoint for browsing products
 * 
 * REQUEST FORMATS:
 * 1. Single product:  GET /api/get-products.php?id=123
 * 2. By category:     GET /api/get-products.php?category=graphics-cards
 * 3. All products:    GET /api/get-products.php
 * 
 * RESPONSE FORMAT:
 * Single product: ProductDTO object (with full details)
 * Multiple products: Array of ProductDTO objects (with basic details)
 * Error: { "error": string } with appropriate HTTP status code
 * 
 * HTTP STATUS CODES:
 * - 200: Success
 * - 404: Product not found (single product query)
 * - 500: Database error
 * 
 * PRODUCT DETAIL LEVELS:
 * 
 * BASIC (list view):
 * - id, name, category, price, oldPrice, image, badge, rating
 * - reviewCount, description, stock, warranty
 * - specs (simple array of strings)
 * 
 * FULL (single product view):
 * - All basic fields PLUS:
 * - fullDescription (longer text)
 * - features (array of feature strings)
 * - technicalSpecs (object with key-value pairs)
 * - reviews (array of customer reviews)
 * 
 * WHY TWO DETAIL LEVELS?
 * - Performance: List view doesn't need reviews/full specs (less data transfer)
 * - User experience: Product page needs complete info, catalog needs summary
 * - Database efficiency: Avoid expensive JOINs for list queries
 * 
 * DATABASE SCHEMA:
 * - store.products: Main product table
 * - store.product_specs: Short specs (bullets) for list view
 * - store.product_features: Feature highlights for detail view
 * - store.technical_specs: Detailed tech specs (key-value pairs)
 * - store.product_reviews: Customer reviews and ratings
 * 
 * CATEGORY FILTERING:
 * - Supports filtering by single category
 * - category='all' returns all products (same as no category)
 * - Used by frontend category navigation
 * 
 * PLACEHOLDER IMAGE GENERATION:
 * - If product has no image, generates SVG placeholder
 * - Color-coded by category (visual consistency)
 * - Embedded as data URI (no external image request)
 * ═══════════════════════════════════════════════════════════════════════════
 */

require_once __DIR__ . '/../php/bootstrap.php';

/**
 * QUERY PARAMETER EXTRACTION AND ROUTING
 * ────────────────────────────────────────────────────────────────────────
 * Determines query mode based on URL parameters:
 * - If ?id present → Single product detail query
 * - If ?category present → Category filter query
 * - If neither → All products query
 */
$productId = isset($_GET['id'])       ? (int)$_GET['id']       : null;
$category  = isset($_GET['category']) ? trim($_GET['category']) : null;

/**
 * MAIN EXECUTION AND ERROR HANDLING
 * ────────────────────────────────────────────────────────────────────────
 * No authentication required (public product catalog).
 * Route to appropriate function based on parameters.
 */
try {
    $pdo = getDBConnection();
    
    if ($productId) {
        // SINGLE PRODUCT QUERY
        // Returns full product details with reviews, features, specs
        echo json_encode(getProductById($pdo, $productId));
    } else {
        // PRODUCT LIST QUERY (all or filtered by category)
        // Returns basic product info (no reviews/detailed specs)
        echo json_encode(getAllProducts($pdo, $category));
    }
} catch (PDOException $e) {
    // Database error (connection failure, query error, etc.)
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}

/**
 * ═══════════════════════════════════════════════════════════════════════════
 * HELPER FUNCTIONS
 * ═══════════════════════════════════════════════════════════════════════════
 */

/**
 * GET ALL PRODUCTS (WITH OPTIONAL CATEGORY FILTER)
 * ────────────────────────────────────────────────────────────────────────
 * Retrieves product list for catalog/category pages.
 * Returns basic product info (detail level = false).
 * 
 * @param PDO $pdo         Database connection
 * @param string|null $category  Optional category filter
 * @return array           Array of product objects (basic details)
 * 
 * QUERY BUILDING:
 * - Dynamic WHERE clause based on category parameter
 * - If category='all' or null → No filter (all products)
 * - If category specified → Filter by category
 * 
 * ORDERING:
 * - created_at DESC: Newest products first
 * - Shows recently added items at top of catalog
 * - Could add other sort options (price, rating, name)
 * 
 * PERFORMANCE:
 * - No JOINs for list view (specs/features loaded per-product)
 * - Fast query for catalog page
 * - Pagination should be added for large catalogs (not implemented yet)
 * 
 * SQL INJECTION PREVENTION:
 * - Prepared statement with named parameters
 * - User input ($category) never directly in SQL string
 */
function getAllProducts(PDO $pdo, ?string $category): array
{
    // Build base query
    $sql    = 'SELECT * FROM store.products';
    $params = [];
    
    // Add optional category filter
    if ($category && $category !== 'all') {
        $sql .= ' WHERE category = :category';
        $params[':category'] = $category;
    }
    
    // Order by newest first
    $sql .= ' ORDER BY created_at DESC';
    
    // Execute query with parameters
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    
    // Format each product (includeDetails=false for list view)
    return array_map(fn($row) => formatProduct($pdo, $row, false), $stmt->fetchAll());
}

/**
 * GET SINGLE PRODUCT BY ID
 * ────────────────────────────────────────────────────────────────────────
 * Retrieves complete product details for product detail page.
 * Returns full product info (detail level = true).
 * 
 * @param PDO $pdo    Database connection
 * @param int $id     Product ID
 * @return array      Product object (full details) or error
 * 
 * DETAIL LEVEL:
 * - includeDetails=true triggers loading of:
 *   - Full description
 *   - Feature list
 *   - Technical specifications
 *   - Customer reviews
 * 
 * ERROR HANDLING:
 * - Returns 404 if product doesn't exist
 * - Frontend should show "Product not found" page
 * 
 * SECURITY:
 * - No authentication needed (public data)
 * - Prepared statement prevents SQL injection
 * - LIMIT 1 ensures single result (optimization)
 */
function getProductById(PDO $pdo, int $id): array
{
    // Query product by ID
    $stmt = $pdo->prepare('SELECT * FROM store.products WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => $id]);
    $row = $stmt->fetch();
    
    // Handle product not found
    if (!$row) {
        http_response_code(404);
        return ['error' => 'Product not found'];
    }
    
    // Format with full details
    return formatProduct($pdo, $row, true);
}

/**
 * FORMAT PRODUCT DATA FOR API RESPONSE
 * ────────────────────────────────────────────────────────────────────────
 * Transforms database row into structured product object.
 * Handles two detail levels: basic (list) and full (detail page).
 * 
 * @param PDO $pdo              Database connection
 * @param array $row            Raw product row from database
 * @param bool $includeDetails  True for full details, false for basic
 * @return array                Formatted product object
 * 
 * TYPE COERCION:
 * - Cast numeric fields to int/float (database may return strings)
 * - Ensures consistent JSON types for frontend
 * 
 * NULL COALESCING:
 * - Use ?? operator for optional fields
 * - Prevents "undefined index" warnings
 * - Returns null instead of missing key
 * 
 * IMAGE HANDLING:
 * - Check if image URL exists and is not placeholder
 * - Generate SVG placeholder if needed
 * - Ensures all products have displayable image
 * 
 * CONDITIONAL LOADING:
 * - Basic details: Always loaded (fast, single query)
 * - Full details: Only when includeDetails=true (slower, multiple queries)
 * - Optimization: Don't load reviews for list view
 */
function formatProduct(PDO $pdo, array $row, bool $includeDetails): array
{
    // HANDLE PRODUCT IMAGE
    // Generate placeholder if image missing or is placeholder
    $image = $row['image'] ?? '';
    if (empty($image) || str_contains($image, 'placeholder')) {
        $image = generateProductImage($row['name'], $row['category']);
    }
    
    // BUILD BASIC PRODUCT OBJECT
    // Always included regardless of detail level
    $product = [
        'id'          => (int)$row['id'],
        'name'        => $row['name'],
        'category'    => $row['category'],
        'price'       => (float)$row['price'],
        'oldPrice'    => $row['old_price']   ? (float)$row['old_price']  : null, // For sale pricing
        'image'       => $image,
        'badge'       => $row['badge']       ?? null, // "NEW", "SALE", etc.
        'rating'      => $row['rating']      ? (float)$row['rating']     : null, // Average rating
        'reviewCount' => (int)$row['review_count'], // Number of reviews
        'description' => $row['description'] ?? null, // Short description
        'stock'       => (int)$row['stock'], // Available quantity
        'warranty'    => $row['warranty']    ?? null, // Warranty info
        'specs'       => getProductSpecs($pdo, (int)$row['id']), // Basic specs array
    ];
    
    // ADD DETAILED INFORMATION (only for single product view)
    // These queries are expensive, so only run when needed
    if ($includeDetails) {
        $product['fullDescription'] = $row['full_description'] ?? null; // Long description
        $product['features']        = getProductFeatures($pdo, (int)$row['id']); // Feature bullets
        $product['technicalSpecs']  = getTechnicalSpecs($pdo,  (int)$row['id']); // Detailed specs object
        $product['reviews']         = getProductReviews($pdo,  (int)$row['id']); // Customer reviews
    }
    
    return $product;
}

/**
 * GET PRODUCT SPECIFICATIONS (BASIC)
 * ────────────────────────────────────────────────────────────────────────
 * Retrieves short spec list for product card/list view.
 * 
 * @param PDO $pdo   Database connection
 * @param int $pid   Product ID
 * @return array     Array of spec strings (e.g., ["8GB RAM", "256GB SSD"])
 * 
 * USAGE:
 * - Display as bullet points on product cards
 * - Quick overview of key features
 * - Short strings only (not detailed specs)
 * 
 * ORDERING:
 * - spec_order field controls display order
 * - Most important specs first (e.g., capacity before color)
 * 
 * ARRAY COLUMN:
 * - Extracts single column from result set
 * - Returns flat array instead of array of arrays
 * - Cleaner JSON output
 */
function getProductSpecs(PDO $pdo, int $pid): array
{
    $s = $pdo->prepare('SELECT spec_text FROM store.product_specs WHERE product_id=:pid ORDER BY spec_order');
    $s->execute([':pid' => $pid]);
    return array_column($s->fetchAll(), 'spec_text');
}

/**
 * GET PRODUCT FEATURES (DETAILED)
 * ────────────────────────────────────────────────────────────────────────
 * Retrieves marketing feature list for product detail page.
 * 
 * @param PDO $pdo   Database connection
 * @param int $pid   Product ID
 * @return array     Array of feature strings
 * 
 * FEATURES VS SPECS:
 * - Features: Marketing highlights ("Ultra-fast performance!")
 * - Specs: Technical details ("8GB RAM")
 * - Features sell the product, specs inform
 * 
 * USAGE:
 * - Only loaded for detailed product view
 * - Display as highlighted bullets or icons
 * - Example: "Ray tracing support", "RGB lighting"
 */
function getProductFeatures(PDO $pdo, int $pid): array
{
    $s = $pdo->prepare('SELECT feature_text FROM store.product_features WHERE product_id=:pid ORDER BY feature_order');
    $s->execute([':pid' => $pid]);
    return array_column($s->fetchAll(), 'feature_text');
}

/**
 * GET TECHNICAL SPECIFICATIONS (KEY-VALUE)
 * ────────────────────────────────────────────────────────────────────────
 * Retrieves detailed technical specs as key-value pairs.
 * 
 * @param PDO $pdo   Database connection
 * @param int $pid   Product ID
 * @return object    Specs as object (e.g., {"RAM": "8GB", "Storage": "256GB SSD"})
 * 
 * RETURN TYPE:
 * - Returns object, not array (JSON object with named properties)
 * - Frontend can access as specs.RAM instead of specs['RAM']
 * - Better developer experience
 * 
 * USAGE:
 * - Display in specifications table on product page
 * - Structured data for search/filtering
 * - Example: Display "RAM: 8GB" in table row
 * 
 * DATABASE STRUCTURE:
 * - key-value pairs allow flexible specifications per product type
 * - CPU has different specs than GPU
 * - No need for fixed schema with all possible spec columns
 */
function getTechnicalSpecs(PDO $pdo, int $pid): object
{
    $s = $pdo->prepare('SELECT spec_key, spec_value FROM store.technical_specs WHERE product_id=:pid');
    $s->execute([':pid' => $pid]);
    
    // Build object dynamically from key-value pairs
    $obj = new stdClass();
    foreach ($s->fetchAll() as $r) { 
        $obj->{$r['spec_key']} = $r['spec_value']; 
    }
    return $obj;
}

/**
 * GET PRODUCT REVIEWS
 * ────────────────────────────────────────────────────────────────────────
 * Retrieves customer reviews for product detail page.
 * 
 * @param PDO $pdo   Database connection
 * @param int $pid   Product ID
 * @return array     Array of review objects
 * 
 * REVIEW STRUCTURE:
 * - user_id: Reviewer (could JOIN users for name, but privacy concern)
 * - rating: Star rating (1.0-5.0)
 * - date: When review posted
 * - text: Review content
 * - verified: "Verified purchase" badge (user actually bought product)
 * 
 * ORDERING:
 * - review_date DESC: Most recent reviews first
 * - Helps identify current product quality
 * - Could add other sort options (highest rating, most helpful)
 * 
 * VERIFIED PURCHASES:
 * - verified flag indicates user bought product
 * - More trustworthy than unverified reviews
 * - Frontend can display "Verified Purchase" badge
 * 
 * PERFORMANCE:
 * - Only loaded for detail view (not list)
 * - Could add pagination for products with many reviews
 * - No LIMIT currently (could be slow for popular products)
 */
function getProductReviews(PDO $pdo, int $pid): array
{
    $s = $pdo->prepare(
        'SELECT user_id, rating, review_date, review_text, verified
           FROM store.product_reviews WHERE product_id=:pid ORDER BY review_date DESC'
    );
    $s->execute([':pid' => $pid]);
    
    // Transform rows and cast types for JSON
    return array_map(fn($r) => [
        'user_id'  => $r['user_id'], // Could be replaced with username
        'rating'   => (float)$r['rating'], // Ensure float type (1.0-5.0)
        'date'     => $r['review_date'],
        'text'     => $r['review_text'],
        'verified' => (bool)$r['verified'], // Ensure boolean type
    ], $s->fetchAll());
}

/**
 * GENERATE PLACEHOLDER PRODUCT IMAGE
 * ────────────────────────────────────────────────────────────────────────
 * Creates SVG placeholder image when product has no image URL.
 * 
 * @param string $name      Product name (unused currently)
 * @param string $category  Product category (determines color)
 * @return string           Data URI with embedded SVG
 * 
 * WHY SVG PLACEHOLDERS?
 * - No external image dependencies (works offline)
 * - Scalable (looks good at any size)
 * - Small file size (embedded in response)
 * - Instant display (no image loading delay)
 * 
 * COLOR CODING:
 * - Each category has distinct color palette
 * - Visual consistency across product types
 * - Brand colors for familiar categories (Intel blue, NVIDIA green)
 * - Helps users quickly identify product type
 * 
 * DATA URI FORMAT:
 * - data:image/svg+xml;base64,[base64-encoded SVG]
 * - Can be used directly in <img src="..."> tags
 * - No separate image file needed
 * - Inline SVG alternative available but base64 more compatible
 * 
 * SECURITY:
 * - htmlspecialchars prevents XSS in category name
 * - ENT_XML1 flag for XML/SVG context
 * - mb_strtoupper for proper Unicode uppercase
 * 
 * CUSTOMIZATION:
 * - Could add product initial or icon
 * - Could generate pattern based on product name hash
 * - Currently just shows category label
 */
function generateProductImage(string $name, string $category): string
{
    // CATEGORY COLOR PALETTE
    // [background, foreground] pairs for readability
    $palette = [
        'processors'     => ['#0071c5', '#ffffff'], // Intel blue
        'graphics-cards' => ['#76b900', '#ffffff'], // NVIDIA green
        'motherboards'   => ['#ff0000', '#ffffff'], // Red (bold)
        'memory'         => ['#ffcc00', '#000000'], // Gold/yellow
        'storage'        => ['#00bcd4', '#ffffff'], // Cyan
    ];
    
    // Get colors for category (default gray if unknown category)
    [$bg, $fg] = $palette[$category] ?? ['#333333', '#ffffff'];
    
    // Prepare category name for SVG (uppercase, escape special chars)
    $label = htmlspecialchars(mb_strtoupper($category), ENT_XML1);
    
    // Build SVG with colored background and centered text
    $svg = "<svg xmlns=\"http://www.w3.org/2000/svg\" width=\"300\" height=\"300\">"
         . "<rect width=\"300\" height=\"300\" fill=\"$bg\"/>"
         . "<text x=\"150\" y=\"155\" text-anchor=\"middle\" font-family=\"Arial\" font-size=\"28\" fill=\"$fg\">$label</text>"
         . "</svg>";
    
    // Return as data URI (can be used directly in img src)
    return 'data:image/svg+xml;base64,' . base64_encode($svg);
}

