<?php
/**
 * ============================================================================
 * PC BUILDS API ENDPOINT
 * ============================================================================
 * 
 * PURPOSE:
 * This endpoint manages PC configuration builds for authenticated users.
 * Users can save, retrieve, and delete their custom PC configurations.
 * 
 * SUPPORTED HTTP METHODS:
 * - GET    : Retrieve all saved builds for the current user
 * - POST   : Save a new PC build configuration
 * - DELETE : Remove a specific build by ID
 * 
 * WORKFLOW:
 * 1. User authenticates (session required)
 * 2. User creates a PC configuration in the builder interface
 * 3. Configuration is saved with name and component list
 * 4. Each build contains metadata (name, date) and items (product_id, quantity)
 * 5. Builds are linked to products via JOIN to get real-time pricing
 * 
 * DATABASE SCHEMA:
 * - service.pc_builds: Stores build metadata (id, user_id, name, created_at)
 * - service.pc_build_items: Stores build components (build_id, product_id, quantity)
 * - store.products: Product catalog (id, name, price, image)
 * 
 * SECURITY:
 * - requireAuth() ensures only logged-in users can access
 * - User ID from session prevents unauthorized access to other users' builds
 * - Parameterized queries prevent SQL injection
 * - Transaction rollback on errors ensures data consistency
 * 
 * API CONTRACT:
 * GET /php/builds/index.php
 *   Response: { success: true, data: [{ id, name, created_at, items: [...] }] }
 * 
 * POST /php/builds/index.php
 *   Body: { name: "My Gaming Build", items: [{ product_id: 1, quantity: 1 }, ...] }
 *   Response: { success: true, data: [all builds] }
 * 
 * DELETE /php/builds/index.php
 *   Body: { build_id: 5 }
 *   Response: { success: true, data: [remaining builds] }
 * 
 * @author PcLab Development Team
 * @version 1.0
 */

// Load core application dependencies and helper functions
require_once __DIR__ . '/../bootstrap.php';

// AUTHENTICATION: Verify user is logged in before proceeding
// This function checks $_SESSION['user_id'] and terminates if not authenticated
requireAuth();

// Initialize database connection using PDO for prepared statements
$pdo = getDBConnection();

// Extract authenticated user ID from session (cast to int for type safety)
$userId = (int)$_SESSION['user_id'];

// Determine HTTP method to route the request appropriately
$method = $_SERVER['REQUEST_METHOD'];

/**
 * Retrieve all PC builds for a specific user with their components
 * 
 * This function performs a two-step query:
 * 1. Fetch all builds belonging to the user (metadata)
 * 2. For each build, fetch all component items with product details
 * 
 * WHY THIS APPROACH:
 * - Separating queries allows better data organization
 * - JOIN with products table ensures real-time pricing
 * - Using DTOs (Data Transfer Objects) standardizes response format
 * 
 * @param PDO $pdo Database connection instance
 * @param int $userId ID of the authenticated user
 * @return array Array of builds, each containing metadata and items array
 */
function getBuilds(PDO $pdo, int $userId): array
{
    // STEP 1: Fetch all build records for this user
    // Ordered by created_at DESC shows newest builds first
    $stmt = $pdo->prepare(
        'SELECT id, user_id, name, created_at
           FROM service.pc_builds 
          WHERE user_id = :uid 
          ORDER BY created_at DESC'
    );
    $stmt->execute([':uid' => $userId]);
    
    $builds = [];
    
    // STEP 2: For each build, fetch all component items with product data
    foreach ($stmt->fetchAll() as $row) {
        // JOIN with products table to get current name, price, and image
        // This ensures pricing is always up-to-date
        $iStmt = $pdo->prepare(
            'SELECT bi.build_id, bi.product_id, bi.quantity, 
                    p.name, p.price, p.image
               FROM service.pc_build_items bi
               JOIN store.products p ON p.id = bi.product_id
              WHERE bi.build_id = :bid'
        );
        $iStmt->execute([':bid' => $row['id']]);
        
        // Transform each item row into a standardized DTO array
        // This ensures consistent JSON structure in API responses
        $items = array_map(
            fn($r) => PcBuildItemDTO::fromRow($r)->toArray(), 
            $iStmt->fetchAll()
        );
        
        // Convert build metadata to DTO and merge with items
        $b = PcBuildDTO::fromRow($row);
        $builds[] = array_merge($b->toArray(), ['items' => $items]);
    }
    
    return $builds;
}

// ============================================================================
// REQUEST ROUTING AND HANDLING
// ============================================================================

try {
    switch ($method) {

        // ====================================================================
        // GET METHOD: Retrieve all saved builds for current user
        // ====================================================================
        case 'GET':
            // Simply fetch and return all builds
            // The getBuilds() function handles all the JOIN logic
            jsonResponse(['success' => true, 'data' => getBuilds($pdo, $userId)]);

        // ====================================================================
        // POST METHOD: Save a new PC build configuration
        // ====================================================================
        case 'POST': {
            // STEP 1: Parse and validate request body
            $body  = getJsonBody(); // Helper function that parses php://input as JSON
            $name  = trim($body['name']  ?? ''); // Build name (e.g., "Gaming Build 2024")
            $items = $body['items']      ?? [];  // Array of components [{product_id, quantity}, ...]
            
            // INPUT VALIDATION: Ensure required fields are present
            if (!$name || empty($items)) {
                jsonResponse(['success' => false, 'message' => 'name and items are required'], 400);
            }

            // STEP 2: Begin database transaction
            // WHY: We need to insert into TWO tables atomically
            // If items insertion fails, we must rollback the builds insertion
            $pdo->beginTransaction();

            // STEP 3: Insert build metadata and get auto-generated ID
            // PostgreSQL RETURNING clause returns the inserted row without additional query
            $ins = $pdo->prepare(
                'INSERT INTO service.pc_builds (user_id, name) 
                 VALUES (:uid, :name) 
                 RETURNING id, user_id, name, created_at'
            );
            $ins->execute([':uid' => $userId, ':name' => $name]);
            $buildRow = $ins->fetch();
            $buildId  = (int)$buildRow['id'];

            // STEP 4: Insert all component items linked to this build
            // Each item references both the build and the product catalog
            $iIns = $pdo->prepare(
                'INSERT INTO service.pc_build_items (build_id, product_id, quantity) 
                 VALUES (:bid, :pid, :qty)'
            );
            
            // Loop through all components and insert them
            foreach ($items as $item) {
                $iIns->execute([
                    ':bid' => $buildId,
                    ':pid' => (int)$item['product_id'],    // Foreign key to store.products
                    ':qty' => (int)($item['quantity'] ?? 1), // Default to 1 if not specified
                ]);
            }

            // STEP 5: Commit transaction - makes all changes permanent
            $pdo->commit();
            
            // STEP 6: Return updated list of all builds (includes the new one)
            // HTTP 201 Created indicates successful resource creation
            jsonResponse(['success' => true, 'data' => getBuilds($pdo, $userId)], 201);
        }

        // ====================================================================
        // DELETE METHOD: Remove a specific build
        // ====================================================================
        case 'DELETE': {
            // STEP 1: Parse request and extract build ID
            $body    = getJsonBody();
            $buildId = (int)($body['build_id'] ?? 0);
            
            // INPUT VALIDATION: Ensure build_id is provided
            if (!$buildId) {
                jsonResponse(['success' => false, 'message' => 'build_id required'], 400);
            }
            
            // STEP 2: Delete the build (items are cascade deleted via foreign key)
            // WHY user_id in WHERE: Prevents users from deleting others' builds
            // This is a critical security check!
            $del = $pdo->prepare(
                'DELETE FROM service.pc_builds 
                  WHERE id = :bid AND user_id = :uid'
            );
            $del->execute([':bid' => $buildId, ':uid' => $userId]);
            
            // STEP 3: Return updated list of remaining builds
            jsonResponse(['success' => true, 'data' => getBuilds($pdo, $userId)]);
        }

        // ====================================================================
        // UNSUPPORTED METHODS: Return 405 Method Not Allowed
        // ====================================================================
        default:
            jsonResponse(['success' => false, 'message' => 'Method not allowed'], 405);
    }
    
// ============================================================================
// ERROR HANDLING
// ============================================================================
} catch (PDOException $e) {
    // DATABASE ERROR: Rollback transaction if active
    // This prevents partial data from being saved
    if (isset($pdo) && $pdo->inTransaction()) { 
        $pdo->rollBack(); 
    }
    
    // Return error details to client
    // In production, consider logging $e->getMessage() and returning generic error
    jsonResponse([
        'success' => false, 
        'message' => 'Database error', 
        'detail' => $e->getMessage()
    ], 500);
}
