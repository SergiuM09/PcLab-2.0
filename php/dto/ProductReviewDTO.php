<?php
/**
 * ============================================================================
 * ProductReviewDTO - Customer Product Review Data Transfer Object
 * ============================================================================
 * 
 * PURPOSE:
 * Represents a customer review/rating from store.product_reviews table
 * Provides social proof and feedback to help future customers make informed decisions
 * 
 * VERIFIED REVIEWS:
 * verified = true means the reviewer purchased the product ("Verified Purchase" badge)
 * verified = false means review from non-purchaser (still valid, but less weight)
 * 
 * RATING SCALE:
 * 1.0 = Terrible (1 star)
 * 2.0 = Poor (2 stars)
 * 3.0 = Average (3 stars)
 * 4.0 = Good (4 stars)
 * 5.0 = Excellent (5 stars)
 * 
 * RELATIONSHIP:
 * Many reviews belong to one product (many:1)
 * Many reviews belong to one user (many:1, optional - anonymous reviews allowed)
 * 
 * USAGE:
 * - Product page: Display reviews with star ratings
 * - Rating calculation: AVG(rating) for product.rating field
 * - Review count: COUNT(*) for product.review_count field
 * - Moderation: Filter by verified status or report inappropriate content
 * 
 * AGGREGATE UPDATE PATTERN:
 * When a review is added:
 * UPDATE store.products SET 
 *   rating = (SELECT AVG(rating) FROM store.product_reviews WHERE product_id = $id),
 *   review_count = (SELECT COUNT(*) FROM store.product_reviews WHERE product_id = $id)
 * WHERE id = $id
 * 
 * DATABASE TABLE: store.product_reviews
 * Schema: store | Table: product_reviews
 */

// Represents a customer review with rating and optional text feedback
class ProductReviewDTO
{
    /**
     * CONSTRUCTOR PARAMETERS:
     * @param int $id - Primary key, unique review identifier
     * @param int $productId - Foreign key to store.products (which product is being reviewed)
     * @param float $rating - Star rating from 1.0 to 5.0 (supports half-stars: 4.5)
     * @param string $reviewDate - Date the review was submitted (displayed to users)
     * @param string|null $reviewText - Written feedback (optional - user can rate without text)
     * @param bool $verified - True if reviewer purchased the product ("Verified Purchase")
     * @param string $createdAt - Record creation timestamp (internal, not usually displayed)
     * @param int|null $userId - Foreign key to accounts.users (NULL for anonymous reviews)
     * 
     * RATING VALIDATION:
     * Rating must be between 1.0 and 5.0 (enforced by database constraint)
     * Frontend typically uses star widgets (5 clickable stars)
     * Half-stars supported for more granular feedback
     * 
     * VERIFIED PURCHASE LOGIC:
     * SELECT COUNT(*) FROM accounts.order_items oi
     * JOIN accounts.orders o ON oi.order_id = o.id
     * WHERE o.user_id = $userId AND oi.product_id = $productId
     * If count > 0, set verified = true when inserting review
     * 
     * ANONYMOUS vs AUTHENTICATED REVIEWS:
     * userId is NULL for guest reviews (if enabled)
     * userId is populated for logged-in users
     * Authenticated reviews can be edited/deleted by the user later
     * 
     * REVIEW TEXT GUIDELINES:
     * - Optional but encouraged
     * - Max length typically 1000-2000 characters
     * - Moderation: Filter profanity, spam, competitor mentions
     * - HTML escaped on display to prevent XSS
     */
    public function __construct(
        public readonly int     $id,
        public readonly int     $productId,
        public readonly float   $rating,
        public readonly string  $reviewDate,
        public readonly ?string $reviewText,
        public readonly bool    $verified,
        public readonly string  $createdAt,
        public readonly ?int    $userId,
    ) {}

    /**
     * CREATE DTO FROM DATABASE ROW
     * 
     * Converts database row from store.product_reviews into ProductReviewDTO
     * 
     * USAGE EXAMPLE:
     * SELECT * FROM store.product_reviews 
     * WHERE product_id = 8 
     * ORDER BY created_at DESC 
     * LIMIT 10
     * $reviews = array_map(fn($row) => ProductReviewDTO::fromRow($row), $stmt->fetchAll());
     * 
     * COMMON JOIN PATTERN:
     * SELECT pr.*, u.email as reviewer_email 
     * FROM store.product_reviews pr
     * LEFT JOIN accounts.users u ON pr.user_id = u.id
     * WHERE pr.product_id = 8
     * 
     * This allows displaying reviewer name/email (with privacy considerations)
     * 
     * HELPFUL SORTING:
     * - Most recent: ORDER BY created_at DESC
     * - Most helpful: ORDER BY helpful_count DESC (if you add voting)
     * - Verified first: ORDER BY verified DESC, created_at DESC
     * - Rating filtered: WHERE rating >= 4.0 (positive reviews only)
     * 
     * @param array $row - Database row from store.product_reviews
     * @return static - ProductReviewDTO instance
     */
    public static function fromRow(array $row): static
    {
        return new static(
            id:          (int)$row['id'],
            productId:   (int)$row['product_id'],
            rating:      (float)$row['rating'],
            reviewDate:  $row['review_date'],
            reviewText:  $row['review_text'] ?? null,
            verified:    (bool)$row['verified'],
            createdAt:   $row['created_at'],
            userId:      isset($row['user_id']) ? (int)$row['user_id'] : null,
        );
    }

    /**
     * CONVERT TO JSON-SERIALIZABLE ARRAY
     * 
     * Converts review to array for JSON output to frontend
     * 
     * OUTPUT EXAMPLE:
     * {
     *   "id": 142,
     *   "product_id": 8,
     *   "rating": 5.0,
     *   "review_date": "2024-01-15",
     *   "review_text": "Amazing GPU! Runs all games at max settings.",
     *   "verified": true,
     *   "created_at": "2024-01-15 14:23:00",
     *   "user_id": 42
     * }
     * 
     * FRONTEND DISPLAY EXAMPLE:
     * <div class="review">
     *   <div class="stars">★★★★★</div>
     *   <span class="verified-badge">Verified Purchase</span>
     *   <p class="review-text">Amazing GPU! Runs all games...</p>
     *   <span class="review-date">January 15, 2024</span>
     * </div>
     * 
     * PRIVACY CONSIDERATIONS:
     * - Don't expose user_id to untrusted clients
     * - Only show reviewer email/name if user opted-in
     * - Mask email: "j***@example.com"
     * 
     * @return array - Review data for JSON serialization
     */
    public function toArray(): array
    {
        return [
            'id'          => $this->id,
            'product_id'  => $this->productId,
            'rating'      => $this->rating,
            'review_date' => $this->reviewDate,
            'review_text' => $this->reviewText,
            'verified'    => $this->verified,
            'created_at'  => $this->createdAt,
            'user_id'     => $this->userId,
        ];
    }
}
