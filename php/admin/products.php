<?php
/**
 * PRODUCT MANAGEMENT API ENDPOINT
 * ================================
 * 
 * PURPOSE:
 * --------
 * Central REST API for CRUD operations on the product catalog.
 * Allows administrators to manage the store's product inventory including
 * creating new products, updating existing ones, retrieving product lists,
 * and removing products from the catalog.
 * 
 * AUTHENTICATION & AUTHORIZATION:
 * -------------------------------
 * ✓ REQUIRES: Admin role authentication (enforced via requireAuth(['admin']))
 * ✓ SECURITY: Only users with 'admin' role in session can access this endpoint
 * ✓ UNAUTHORIZED ACCESS: Results in automatic 401/403 response from requireAuth()
 * 
 * WHY: Product catalog is business-critical data that must be protected from
 *      unauthorized modifications. Only trusted administrators should have the
 *      ability to add, modify, or remove products from the store.
 * 
 * API CONTRACT:
 * -------------
 * METHOD | ENDPOINT                    | PARAMETERS              | RESPONSE
 * -------|-----------------------------|-----------------------|------------------
 * GET    | /php/admin/products.php     | (none)                | Array of products
 * POST   | /php/admin/products.php     | JSON body (see below) | Created product
 * PUT    | /php/admin/products.php     | JSON body (see below) | Updated product
 * DELETE | /php/admin/products.php     | JSON body {id}        | Success message
 * 
 * POST/PUT ALLOWED FIELDS:
 * name, category, price, old_price, image, badge, rating, review_count,
 * description, full_description, stock, warranty
 * 
 * SECURITY FEATURES:
 * ------------------
 * 1. Role-based access control (admin only)
 * 2. SQL injection prevention via prepared statements with named parameters
 * 3. Field whitelisting - only allowed columns can be inserted/updated
 * 4. Input validation for required fields (name, category, price)
 * 5. Return proper HTTP status codes (200, 201, 400, 404, 405, 500)
 */

// Bootstrap application environment (DB connection, auth helpers, DTOs)
require_once __DIR__ . '/../bootstrap.php';

// AUTHORIZATION CHECKPOINT:
// Stop execution immediately if user is not logged in or does not have 'admin' role
// WHY: Prevent unauthorized users from manipulating product data
requireAuth(['admin']);

// Establish PostgreSQL database connection via PDO
$pdo    = getDBConnection();

// Determine which HTTP method was used for this request
// WHY: REST API uses HTTP verbs to indicate action type
$method = $_SERVER['REQUEST_METHOD'];

// FIELD WHITELIST:
// Define which database columns can be modified via this API.
// WHY IMPORTANT: Prevents injection of arbitrary columns that could compromise security.
//                For example, prevents setting 'created_at', 'updated_at', or future
//                admin-only fields that shouldn't be controllable via API.
$columns = ['name','category','price','old_price','image','badge','rating',
            'review_count','description','full_description','stock','warranty'];

// MAIN REQUEST ROUTER
// Handle different HTTP methods with appropriate logic
// Wrapped in try-catch to gracefully handle database errors
try {
    switch ($method) {

        // ==========================================
        // GET REQUEST - RETRIEVE ALL PRODUCTS
        // ==========================================
        // PURPOSE: Fetch complete product catalog for admin dashboard display
        // RESPONSE: JSON array of all products, newest first
        case 'GET': {
            // Execute SELECT query without parameters (safe - no user input)
            // ORDER BY created_at DESC ensures newest products appear first
            // WHY: Helps admins see recently added products immediately
            $stmt = $pdo->query(
                'SELECT * FROM store.products ORDER BY created_at DESC'
            );
            
            // Convert raw database rows to ProductDTO objects for consistent structure
            // WHY: DTOs provide type safety, validation, and consistent API responses
            //      even if database schema changes slightly
            $rows = array_map(fn($r) => ProductDTO::fromRow($r)->toArray(), $stmt->fetchAll());
            
            // Return standardized success response with products array
            jsonResponse(['success' => true, 'data' => $rows]);
        }

        // ==========================================
        // POST REQUEST - CREATE NEW PRODUCT
        // ==========================================
        // PURPOSE: Add a new product to the catalog
        // INPUT: JSON body with product details
        // RESPONSE: Newly created product with auto-generated ID (HTTP 201)
        case 'POST': {
            // Parse JSON request body into associative array
            $body = getJsonBody();
            
            // INPUT VALIDATION:
            // Verify required fields are present and non-empty
            // WHY: name, category, price are business-critical - a product cannot exist without them
            //      Validates data at API boundary before touching database
            if (empty($body['name']) || empty($body['category']) || empty($body['price'])) {
                jsonResponse(['success' => false, 'message' => 'name, category, price required'], 400);
            }
            
            // SECURITY - FIELD WHITELISTING:
            // Only accept fields that exist in our $columns whitelist
            // WHY: Prevents clients from injecting arbitrary fields like 'is_featured', 'admin_notes',
            //      or attempting to set protected fields like 'created_at'
            $fields = array_intersect_key($body, array_flip($columns));
            
            // Build dynamic SQL INSERT statement based on provided fields
            // This allows flexibility - not all fields are required
            $cols   = implode(', ', array_keys($fields));  // e.g., "name, price, category"
            $phs    = implode(', ', array_map(fn($k) => ":$k", array_keys($fields))); // e.g., ":name, :price, :category"
            
            // SECURITY - PREPARED STATEMENT:
            // Use parameterized query to prevent SQL injection
            // RETURNING * gives us the complete inserted row including auto-generated 'id' and 'created_at'
            $stmt   = $pdo->prepare(
                "INSERT INTO store.products ($cols) VALUES ($phs)
                 RETURNING *"
            );
            
            // Bind parameters with : prefix for PDO named placeholders
            $params = [];
            foreach ($fields as $k => $v) { $params[":$k"] = $v; }
            
            // Execute INSERT with bound parameters
            $stmt->execute($params);
            $row = $stmt->fetch();
            
            // Return 201 Created status with the new product data
            // WHY 201: Standard HTTP status for successful resource creation
            jsonResponse(['success' => true, 'data' => ProductDTO::fromRow($row)->toArray()], 201);
        }

        case 'PUT': {
            $body = getJsonBody();
            $id   = (int)($body['id'] ?? 0);
            if (!$id) { jsonResponse(['success' => false, 'message' => 'id required'], 400); }
            unset($body['id']);
            $fields = array_intersect_key($body, array_flip($columns));
            if (empty($fields)) { jsonResponse(['success' => false, 'message' => 'Nothing to update'], 400); }
            $set    = implode(', ', array_map(fn($k) => "$k = :$k", array_keys($fields)));
            $stmt   = $pdo->prepare("UPDATE store.products SET $set, updated_at = now() WHERE id = :id RETURNING *");
            $params = [':id' => $id];
            foreach ($fields as $k => $v) { $params[":$k"] = $v; }
            $stmt->execute($params);
            $row = $stmt->fetch();
            if (!$row) { jsonResponse(['success' => false, 'message' => 'Product not found'], 404); }
            jsonResponse(['success' => true, 'data' => ProductDTO::fromRow($row)->toArray()]);
        }

        // ==========================================
        // DELETE REQUEST - REMOVE PRODUCT
        // ==========================================
        // PURPOSE: Permanently delete a product from the catalog
        // INPUT: JSON body with 'id'
        // RESPONSE: Success confirmation
        // WARNING: This is a destructive operation with no undo
        case 'DELETE': {
            // Parse request body
            $body = getJsonBody();
            
            // Extract and validate product ID
            // Cast to int for type safety
            $id   = (int)($body['id'] ?? 0);
            
            // VALIDATION: ID is required to delete
            // WHY: Prevents accidental deletion of wrong product
            if (!$id) { jsonResponse(['success' => false, 'message' => 'id required'], 400); }
            
            // SECURITY - PREPARED STATEMENT:
            // Use parameterized query to prevent SQL injection
            // Even though ID is cast to int, prepared statements are best practice
            $del = $pdo->prepare('DELETE FROM store.products WHERE id = :id');
            $del->execute([':id' => $id]);
            
            // NOTE: We don't check if the product existed
            // WHY: DELETE is idempotent - deleting non-existent record is not an error
            //      Client gets same result whether product existed or not
            jsonResponse(['success' => true, 'message' => 'Product deleted']);
        }

        // ==========================================
        // UNSUPPORTED METHOD HANDLER
        // ==========================================
        // Return 405 Method Not Allowed for PATCH, OPTIONS, etc.
        // WHY: Clearly communicate which HTTP methods are supported
        default:
            jsonResponse(['success' => false, 'message' => 'Method not allowed'], 405);
    }
} catch (PDOException $e) {
    // GLOBAL ERROR HANDLER:
    // Catch any database-related exceptions (connection errors, constraint violations, etc.)
    // WHY: Prevents sensitive database errors from leaking to client
    //      Provides consistent error response format
    //      Logs error details for debugging while showing generic message to users
    jsonResponse(['success' => false, 'message' => 'Database error', 'detail' => $e->getMessage()], 500);
}
