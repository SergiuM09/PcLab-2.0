<?php
/**
 * ============================================================================
 * ProductSpecDTO - Product Specification Bullet Point DTO
 * ============================================================================
 * 
 * PURPOSE:
 * Represents a short specification bullet point for quick product overview
 * Displayed on product cards in store listing (not detailed technical specs)
 * 
 * EXAMPLES:
 * - "16GB DDR5 RAM"
 * - "1TB NVMe SSD"
 * - "WiFi 6E + Bluetooth 5.2"
 * - "500W 80+ Gold PSU"
 * 
 * DIFFERENCE FROM TechnicalSpecDTO:
 * - ProductSpecDTO: Short bullets for quick scanning (max 255 chars)
 * - TechnicalSpecDTO: Detailed key-value pairs ("CPU Model: Intel Core i9-14900K")
 * 
 * DISPLAY:
 * Product cards show 3-5 quick specs beneath the price
 * Full product page shows technical_specs table
 * 
 * DATABASE TABLE: store.product_specs
 * Schema: store | Table: product_specs
 */

// Represents a short specification bullet for a product
class ProductSpecDTO
{
    /**
     * @param int $id - Primary key
     * @param int $productId - Which product this spec belongs to
     * @param string $specText - The specification text (keep it short!)
     * @param int $specOrder - Display order (0, 1, 2, ... for sorting)
     */
    public function __construct(
        public readonly int    $id,
        public readonly int    $productId,
        public readonly string $specText,
        public readonly int    $specOrder,  // Lower numbers display first
    ) {}

    /** Create from database row */
    public static function fromRow(array $row): static
    {
        return new static(
            id:        (int)$row['id'],
            productId: (int)$row['product_id'],
            specText:  $row['spec_text'],
            specOrder: (int)$row['spec_order'],
        );
    }

    /** Convert to JSON array */
    public function toArray(): array
    {
        return [
            'id'         => $this->id,
            'product_id' => $this->productId,
            'spec_text'  => $this->specText,
            'spec_order' => $this->specOrder,
        ];
    }
}
