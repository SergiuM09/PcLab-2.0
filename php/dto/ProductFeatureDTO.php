<?php
/**
 * ============================================================================
 * ProductFeatureDTO - Product Marketing Features Data Transfer Object
 * ============================================================================
 * 
 * PURPOSE:
 * Represents highlighted marketing features/selling points from store.product_features table
 * These are customer-facing benefits and highlights displayed prominently on product pages
 * 
 * FEATURES vs SPECS vs TECHNICAL_SPECS:
 * - FEATURES (this DTO): Marketing highlights ("Ray Tracing", "RGB Lighting", "Quiet Operation")
 * - SPECS (ProductSpecDTO): Short bullet points ("8GB GDDR6", "Boost: 2.5GHz")
 * - TECHNICAL_SPECS (TechnicalSpecDTO): Detailed key-value pairs ("Memory Type": "GDDR6X")
 * 
 * DISPLAY EXAMPLES:
 * ✅ Ray Tracing Support
 * ✅ DLSS 3.0 Technology
 * ✅ 3-Year Warranty Included
 * ✅ RGB Lighting with Software Control
 * 
 * RELATIONSHIP:
 * Many features belong to one product (many:1)
 * 
 * USAGE:
 * - Product page: Display features as checkmark list or badges
 * - Product cards: Show top 3 features (ORDER BY feature_order LIMIT 3)
 * - Comparison tools: Compare features side-by-side
 * - SEO: Include features in meta descriptions
 * 
 * ORDERING:
 * featureOrder controls display sequence (1 = first, 2 = second, etc.)
 * Most important features should have lower order numbers
 * 
 * DATABASE TABLE: store.product_features
 * Schema: store | Table: product_features
 */

// Represents a marketing feature/highlight for a product
class ProductFeatureDTO
{
    /**
     * CONSTRUCTOR PARAMETERS:
     * @param int $id - Primary key, unique feature identifier
     * @param int $productId - Foreign key to store.products (which product this feature describes)
     * @param string $featureText - Marketing highlight (e.g., "Ray Tracing Support", "RGB Lighting")
     * @param int $featureOrder - Display sequence (1 = first, 2 = second, etc.)
     * 
     * FEATURE TEXT GUIDELINES:
     * - Keep concise (3-6 words ideal)
     * - Focus on benefits, not just specs ("Whisper-Quiet Operation" > "Low Noise Fan")
     * - Use positive language ("Advanced Cooling" > "Doesn't Overheat")
     * - Include emojis or icons in frontend, not in database text
     * 
     * ORDERING STRATEGY:
     * 1. Unique selling proposition (what makes this product special)
     * 2. Performance highlights
     * 3. Quality/warranty features
     * 4. Aesthetic features (RGB, design)
     * 5. Compatibility/ease-of-use features
     */
    public function __construct(
        public readonly int    $id,
        public readonly int    $productId,
        public readonly string $featureText,
        public readonly int    $featureOrder,
    ) {}

    /**
     * CREATE DTO FROM DATABASE ROW
     * 
     * Converts database row from store.product_features into ProductFeatureDTO
     * 
     * USAGE EXAMPLE:
     * SELECT * FROM store.product_features 
     * WHERE product_id = 8 
     * ORDER BY feature_order ASC
     * $features = array_map(fn($row) => ProductFeatureDTO::fromRow($row), $stmt->fetchAll());
     * 
     * COMMON PATTERN WITH PRODUCT:
     * $product = ProductDTO::fromRow($productRow);
     * $features = fetchFeatures($product->id);
     * $product = new ProductDTO(...$product, features: $features);
     * 
     * FRONTEND DISPLAY:
     * features.forEach(feat => {
     *   const li = document.createElement('li');
     *   li.innerHTML = `<i class="check-icon"></i> ${feat.feature_text}`;
     *   featuresList.appendChild(li);
     * });
     * 
     * @param array $row - Database row from store.product_features
     * @return static - ProductFeatureDTO instance
     */
    public static function fromRow(array $row): static
    {
        return new static(
            id:           (int)$row['id'],
            productId:    (int)$row['product_id'],
            featureText:  $row['feature_text'],
            featureOrder: (int)$row['feature_order'],
        );
    }

    /**
     * CONVERT TO JSON-SERIALIZABLE ARRAY
     * 
     * Converts feature to array for JSON output to frontend
     * 
     * OUTPUT EXAMPLE:
     * {
     *   "id": 42,
     *   "product_id": 8,
     *   "feature_text": "Ray Tracing Support",
     *   "feature_order": 1
     * }
     * 
     * FRONTEND USAGE:
     * const features = productData.features.sort((a, b) => a.feature_order - b.feature_order);
     * const featureList = features.map(f => `
     *   <li class="feature-item">
     *     <svg class="check-icon">...</svg>
     *     <span>${f.feature_text}</span>
     *   </li>
     * `).join('');
     * 
     * SEO OPTIMIZATION:
     * Include features in structured data:
     * "description": features.map(f => f.feature_text).join(', ')
     * 
     * @return array - Feature data for JSON serialization
     */
    public function toArray(): array
    {
        return [
            'id'            => $this->id,
            'product_id'    => $this->productId,
            'feature_text'  => $this->featureText,
            'feature_order' => $this->featureOrder,
        ];
    }
}
