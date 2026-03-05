<?php
/**
 * ============================================================================
 * PcBuildDTO - Saved PC Configuration Data Transfer Object
 * ============================================================================
 * 
 * PURPOSE:
 * Represents a saved PC build configuration from service.pc_builds table
 * Allows users to save, name, and later retrieve custom PC component configurations
 * 
 * PC BUILDER WORKFLOW:
 * 1. Customer uses PC Builder tool (builder/pcbuilder.html or builder/pcbuilder-ai.html)
 * 2. Selects components: CPU, GPU, RAM, motherboard, storage, PSU, case
 * 3. Clicks "Save Build" → creates PcBuildDTO with name
 * 4. Build items (components) saved separately as PcBuildItemDTO[]
 * 5. Customer can load saved builds later from builder/saved-builds.html
 * 6. Can share build link with friends or add entire build to cart
 * 
 * RELATIONSHIP:
 * One build belongs to one user (many:1)
 * One build contains many items/components (1:many PcBuildItemDTO)
 * 
 * USAGE:
 * - Save builds: php/builds/index.php (POST) creates build + items
 * - List builds: php/builds/index.php (GET) retrieves user's saved builds
 * - Load build: Fetch build + JOIN items to restore configuration
 * - Share builds: Generate link like /builder?build=42
 * - Add to cart: Loop through items and add each product to cart
 * 
 * BUILD VALIDATION:
 * When loading build, validate:
 * - All products still exist (some might be discontinued)
 * - All products in stock (show warnings if out of stock)
 * - Compatibility (PSU wattage sufficient, RAM compatible with motherboard)
 * - Price changes since build was saved
 * 
 * DATABASE TABLE: service.pc_builds
 * Schema: service | Table: pc_builds
 */

// Represents a saved PC build configuration with its component items
class PcBuildDTO
{
    /**
     * CONSTRUCTOR PARAMETERS:
     * @param int $id - Primary key, unique build identifier
     * @param int|null $userId - Foreign key to accounts.users (who created this build)
     * @param string $name - User-defined build name (e.g., "Gaming Beast 2024", "Budget Office PC")
     * @param string $createdAt - When build was saved (ISO 8601 format)
     * @param array $items - Component list (PcBuildItemDTO[]), populated via JOIN or separate query
     * 
     * NULLABLE FIELDS:
     * userId can be NULL for anonymous/guest builds (stored in sessionStorage temporarily)
     * 
     * NAME FIELD:
     * User provides meaningful name to identify builds later:
     * - "Gaming Rig 2024" - descriptive and dated
     * - "4K Video Editing Workstation" - purpose-based
     * - "Budget Build Under $800" - budget-focused
     * - "Dream Build" - aspirational
     * 
     * Max length typically 50-100 characters
     * Validate: No profanity, no special HTML characters
     * 
     * ITEMS ARRAY:
     * Not populated by fromRow() - must be fetched separately:
     * $build = PcBuildDTO::fromRow($row);
     * $items = fetchBuildItems($build->id);
     * $build = new PcBuildDTO(...$build, items: $items);
     * 
     * Typical build contains:
     * - 1x CPU
     * - 1x GPU (or integrated graphics)
     * - 1-4x RAM sticks
     * - 1x Motherboard
     * - 1-3x Storage (SSD + HDD)
     * - 1x PSU
     * - 1x Case
     * - Optional: CPU cooler, case fans, RGB strips
     */
    public function __construct(
        public readonly int    $id,
        public readonly ?int   $userId,
        public readonly string $name,
        public readonly string $createdAt,
        public readonly array  $items = [],  // PcBuildItemDTO[]
    ) {}

    /**
     * CREATE DTO FROM DATABASE ROW
     * 
     * Converts database row from service.pc_builds into PcBuildDTO
     * Items are NOT included - fetch separately and reconstruct DTO
     * 
     * USAGE EXAMPLE:
     * SELECT * FROM service.pc_builds 
     * WHERE user_id = 42 
     * ORDER BY created_at DESC
     * $builds = array_map(fn($row) => PcBuildDTO::fromRow($row), $stmt->fetchAll());
     * 
     * LOADING BUILD WITH ITEMS:
     * $buildRow = fetchBuild($buildId);
     * $build = PcBuildDTO::fromRow($buildRow);
     * 
     * $itemRows = fetchItems($buildId);  // Separate query
     * $items = array_map(fn($row) => PcBuildItemDTO::fromRow($row), $itemRows);
     * 
     * $build = new PcBuildDTO(
     *   id: $build->id,
     *   userId: $build->userId,
     *   name: $build->name,
     *   createdAt: $build->createdAt,
     *   items: $items
     * );
     * 
     * ALTERNATIVELY, NESTED QUERY:
     * SELECT b.*, 
     *        JSON_ARRAYAGG(
     *          JSON_OBJECT(
     *            'product_id', bi.product_id,
     *            'quantity', bi.quantity,
     *            'name', p.name,
     *            'price', p.price
     *          )
     *        ) as items_json
     * FROM service.pc_builds b
     * LEFT JOIN service.pc_build_items bi ON b.id = bi.build_id
     * LEFT JOIN store.products p ON bi.product_id = p.id
     * WHERE b.id = $buildId
     * GROUP BY b.id
     * 
     * @param array $row - Database row from service.pc_builds
     * @return static - PcBuildDTO without items (add them separately)
     */
    public static function fromRow(array $row): static
    {
        return new static(
            id:        (int)$row['id'],
            userId:    isset($row['user_id']) ? (int)$row['user_id'] : null,
            name:      $row['name'],
            createdAt: $row['created_at'],
        );
    }

    /**
     * CONVERT TO JSON-SERIALIZABLE ARRAY
     * 
     * Converts build and all items to array for JSON output to frontend
     * 
     * OUTPUT EXAMPLE:
     * {
     *   "id": 42,
     *   "user_id": 123,
     *   "name": "Gaming Beast 2024",
     *   "created_at": "2024-01-15 14:30:00",
     *   "items": [
     *     {"product_id": 5, "product_name": "AMD Ryzen 9 7950X", "quantity": 1, "product_price": 549.99},
     *     {"product_id": 8, "product_name": "NVIDIA RTX 4090", "quantity": 1, "product_price": 1599.99},
     *     {"product_id": 12, "product_name": "Corsair 32GB DDR5", "quantity": 2, "product_price": 149.99}
     *   ]
     * }
     * 
     * FRONTEND DISPLAY - Saved Builds Page:
     * <div class="build-card">
     *   <h3>Gaming Beast 2024</h3>
     *   <p class="build-date">Saved on January 15, 2024</p>
     *   <ul class="component-list">
     *     <li>🖥️ AMD Ryzen 9 7950X - $549.99</li>
     *     <li>🎮 NVIDIA RTX 4090 - $1,599.99</li>
     *     <li>💾 Corsair 32GB DDR5 (x2) - $299.98</li>
     *   </ul>
     *   <p class="build-total">Total: $2,449.96</p>
     *   <button onclick="loadBuild(42)">Load in Builder</button>
     *   <button onclick="addBuildToCart(42)">Add All to Cart</button>
     * </div>
     * 
     * FRONTEND CALCULATION:
     * const total = build.items.reduce((sum, item) => {
     *   return sum + (item.product_price * item.quantity);
     * }, 0);
     * 
     * LOAD BUILD IN PC BUILDER:
     * // Restore each component selection
     * build.items.forEach(item => {
     *   selectComponent(item.product_id, item.quantity);
     * });
     * 
     * @return array - Build with nested items array
     */
    public function toArray(): array
    {
        return [
            'id'         => $this->id,
            'user_id'    => $this->userId,
            'name'       => $this->name,
            'created_at' => $this->createdAt,
            'items'      => array_map(fn($i) => $i->toArray(), $this->items),
        ];
    }
}
