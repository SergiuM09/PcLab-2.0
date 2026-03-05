<?php
/**
 * ============================================================================
 * TechnicalSpecDTO - Detailed Technical Specifications Data Transfer Object
 * ============================================================================
 * 
 * PURPOSE:
 * Represents detailed key-value technical specifications from store.technical_specs table
 * Provides granular technical details for informed purchasing decisions
 * 
 * SPECS vs FEATURES vs TECHNICAL_SPECS:
 * - SPECS (ProductSpecDTO): Short bullets ("8GB GDDR6", "Boost: 2.5GHz")
 * - FEATURES (ProductFeatureDTO): Marketing highlights ("Ray Tracing", "RGB Lighting")
 * - TECHNICAL_SPECS (this DTO): Detailed pairs ("Memory Type" → "GDDR6X", "Base Clock" → "2310 MHz")
 * 
 * DISPLAY EXAMPLE:
 * Memory Type:        GDDR6X
 * Memory Size:        24GB
 * Base Clock:         2310 MHz
 * Boost Clock:        2520 MHz
 * Memory Interface:   384-bit
 * TDP:                450W
 * Recommended PSU:    850W
 * 
 * RELATIONSHIP:
 * Many technical specs belong to one product (many:1)
 * 
 * USAGE:
 * - Product detail page: Display specs in expandable table
 * - Comparison tool: Side-by-side spec comparison
 * - Filtering: "Show only GPUs with 16GB+ VRAM"
 * - PC Builder: Check compatibility (e.g., PSU wattage, RAM speed)
 * - Search: "Find products where spec_key='Memory Size' AND spec_value LIKE '32GB%'"
 * 
 * STANDARDIZATION:
 * Use consistent spec_key names across similar products for reliable filtering:
 * - "Memory Size" not "VRAM" or "RAM Capacity"
 * - "Base Clock" not "Clock Speed" or "Frequency"
 * This enables accurate comparison and filtering
 * 
 * DATABASE TABLE: store.technical_specs
 * Schema: store | Table: technical_specs
 */

// Represents a single technical specification as a key-value pair
class TechnicalSpecDTO
{
    /**
     * CONSTRUCTOR PARAMETERS:
     * @param int $id - Primary key, unique spec identifier
     * @param int $productId - Foreign key to store.products (which product this spec describes)
     * @param string $specKey - Specification name/label (e.g., "Memory Type", "Base Clock")
     * @param string $specValue - Specification value (e.g., "GDDR6X", "2310 MHz")
     * 
     * SPEC KEY CONVENTIONS:
     * - Use Title Case: "Memory Type" not "memory type" or "MEMORY TYPE"
     * - Be specific: "Base Clock" and "Boost Clock", not just "Clock"
     * - Use consistent units: "TDP" always in watts (W), "Memory Size" always in GB
     * - Group related specs: All clock speeds, all dimensions, all power specs
     * 
     * SPEC VALUE CONVENTIONS:
     * - Include units: "24GB" not "24", "2520 MHz" not "2520"
     * - Be precise: "384-bit" not "384 bit" or "384-bits"
     * - Use standard abbreviations: MHz, GHz, GB, TB, W, mm
     * - Ranges use hyphen: "100-240V" not "100 to 240V"
     * 
     * COMMON SPEC KEYS BY CATEGORY:
     * GPU: Memory Type, Memory Size, Base Clock, Boost Clock, CUDA Cores, TDP, Outputs
     * CPU: Cores, Threads, Base Clock, Boost Clock, Cache, TDP, Socket, Architecture
     * RAM: Type, Speed, Capacity, Latency, Voltage, Form Factor
     * Storage: Capacity, Interface, Read Speed, Write Speed, Form Factor, NAND Type
     * PSU: Wattage, Efficiency Rating, Modularity, Form Factor
     * Case: Form Factor, Dimensions, Material, Max GPU Length, Drive Bays
     */
    public function __construct(
        public readonly int    $id,
        public readonly int    $productId,
        public readonly string $specKey,
        public readonly string $specValue,
    ) {}

    /**
     * CREATE DTO FROM DATABASE ROW
     * 
     * Converts database row from store.technical_specs into TechnicalSpecDTO
     * 
     * USAGE EXAMPLE:
     * SELECT * FROM store.technical_specs 
     * WHERE product_id = 8
     * ORDER BY id ASC
     * $specs = array_map(fn($row) => TechnicalSpecDTO::fromRow($row), $stmt->fetchAll());
     * 
     * GROUPED DISPLAY PATTERN:
     * $specsByCategory = [];
     * foreach ($specs as $spec) {
     *   $category = guessCategory($spec->specKey);  // "Performance", "Memory", "Power"
     *   $specsByCategory[$category][] = $spec;
     * }
     * 
     * SEARCH/FILTER EXAMPLE:
     * SELECT p.* FROM store.products p
     * JOIN store.technical_specs ts ON p.id = ts.product_id
     * WHERE ts.spec_key = 'Memory Size' 
     *   AND CAST(SUBSTRING_INDEX(ts.spec_value, 'GB', 1) AS UNSIGNED) >= 16
     * 
     * This finds all products with 16GB+ memory
     * 
     * @param array $row - Database row from store.technical_specs
     * @return static - TechnicalSpecDTO instance
     */
    public static function fromRow(array $row): static
    {
        return new static(
            id:        (int)$row['id'],
            productId: (int)$row['product_id'],
            specKey:   $row['spec_key'],
            specValue: $row['spec_value'],
        );
    }

    /**
     * CONVERT TO JSON-SERIALIZABLE ARRAY
     * 
     * Converts technical spec to array for JSON output to frontend
     * 
     * OUTPUT EXAMPLE:
     * {
     *   "id": 89,
     *   "product_id": 8,
     *   "spec_key": "Memory Type",
     *   "spec_value": "GDDR6X"
     * }
     * 
     * FRONTEND DISPLAY EXAMPLE:
     * <table class="specs-table">
     *   <tbody>
     *     <tr>
     *       <td class="spec-key">Memory Type</td>
     *       <td class="spec-value">GDDR6X</td>
     *     </tr>
     *     <tr>
     *       <td class="spec-key">Memory Size</td>
     *       <td class="spec-value">24GB</td>
     *     </tr>
     *   </tbody>
     * </table>
     * 
     * COMPARISON TABLE:
     * Product A      | Product B      | Product C
     * -------------- | -------------- | --------------
     * GDDR6X         | GDDR6          | GDDR6X
     * 24GB           | 16GB           | 12GB
     * 2520 MHz       | 2400 MHz       | 2600 MHz
     * 
     * STRUCTURED DATA (SEO):
     * {
     *   "@type": "Product",
     *   "additionalProperty": [
     *     {"@type": "PropertyValue", "name": "Memory Type", "value": "GDDR6X"},
     *     {"@type": "PropertyValue", "name": "Memory Size", "value": "24GB"}
     *   ]
     * }
     * 
     * @return array - Technical spec for JSON serialization
     */
    public function toArray(): array
    {
        return [
            'id'         => $this->id,
            'product_id' => $this->productId,
            'spec_key'   => $this->specKey,
            'spec_value' => $this->specValue,
        ];
    }
}
