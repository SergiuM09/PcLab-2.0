<?php
/**
 * ============================================================================
 * DATABASE CONNECTION TEST UTILITY
 * ============================================================================
 * 
 * PURPOSE:
 * This is a TEMPORARY diagnostic file used to verify that the PostgreSQL
 * database connection is working correctly during development and deployment.
 * 
 * WHAT IT TESTS:
 * 1. PDO Extension Availability - Checks if PHP has PostgreSQL support
 * 2. Database Connection - Attempts to connect using credentials from db-config.php
 * 3. Schema Existence - Verifies all 4 schemas (accounts, service, store, public) exist
 * 4. Table Discovery - Lists all tables in the database
 * 5. Data Verification - Counts rows in accounts.users table
 * 
 * WHEN TO USE:
 * - After initial XAMPP/PostgreSQL installation
 * - After changing database credentials in db-config.php
 * - When experiencing database connection errors
 * - During server migration or deployment
 * - To verify database restore completed successfully
 * 
 * HOW TO USE:
 * 1. Open browser and navigate to: http://localhost/test_pdo.php
 * 2. Check for "✅ DB Connection: SUCCESS" message
 * 3. Verify all expected tables are listed
 * 4. Confirm user count matches expectations
 * 
 * EXPECTED OUTPUT:
 * ---------------
 * PDO drivers available:
 * Array ( [0] => mysql [1] => pgsql [2] => sqlite )
 * 
 * ✅ DB Connection: SUCCESS
 * 
 * Tables found (17):
 *   accounts.cart_items
 *   accounts.carts
 *   accounts.order_items
 *   accounts.orders
 *   accounts.users
 *   accounts.wishlist_items
 *   public.contact_messages
 *   public.job_applications
 *   service.appointments
 *   service.pc_build_items
 *   service.pc_builds
 *   service.tickets
 *   store.product_features
 *   store.product_reviews
 *   store.product_specs
 *   store.products
 *   store.technical_specs
 * 
 * accounts.users rows: 1
 * 
 * TROUBLESHOOTING:
 * ----------------
 * If connection fails:
 * 1. Check PostgreSQL is running (Windows Services or Task Manager)
 * 2. Verify credentials in php/db-config.php match your PostgreSQL setup
 * 3. Ensure PostgreSQL is listening on port 5432 (check postgresql.conf)
 * 4. Check PHP has pgsql extension enabled (php.ini: extension=pgsql)
 * 5. Verify database 'postgres' exists (default database name)
 * 
 * If "pgsql" not in drivers array:
 * - Edit php.ini and uncomment: extension=pdo_pgsql and extension=pgsql
 * - Restart Apache
 * 
 * SECURITY WARNING:
 * -----------------
 * ⚠️ DELETE THIS FILE IN PRODUCTION!
 * This file exposes database structure and should NEVER be accessible
 * on a live website. It's for development/testing only.
 * 
 * AFTER SUCCESSFUL TESTING:
 * -------------------------
 * rm test_pdo.php  (or move it outside webroot for safekeeping)
 */

// Enable error reporting for diagnostic purposes
// This helps identify PHP configuration issues or missing extensions
ini_set('display_errors', '1');
error_reporting(E_ALL);

// Use <pre> tag for readable formatted output
echo '<pre>';

// ============================================================================
// TEST 1: CHECK PDO DRIVERS
// ============================================================================
// Verify that PHP has PDO (PHP Data Objects) extension loaded
// We specifically need 'pgsql' in this array for PostgreSQL support
//
// If 'pgsql' is missing:
// - Uncomment extension=pdo_pgsql in php.ini
// - Uncomment extension=pgsql in php.ini
// - Restart Apache/web server
echo "PDO drivers available:\n";
print_r(PDO::getAvailableDrivers());
// Expected: Array ( [0] => mysql [1] => pgsql [2] => sqlite ... )

// ============================================================================
// TEST 2-5: DATABASE CONNECTION AND QUERIES
// ============================================================================
// Wrap all database operations in try-catch to handle connection failures gracefully
try {
    // Load database configuration and helper functions
    // This defines DB_HOST, DB_PORT, DB_NAME, DB_USER, DB_PASS constants
    // and provides getDBConnection() function
    require_once __DIR__ . '/php/db-config.php';
    
    // Attempt to establish PDO connection to PostgreSQL
    // This will throw PDOException if:
    // - PostgreSQL is not running
    // - Credentials are wrong
    // - Database doesn't exist
    // - Firewall blocks port 5432
    $pdo = getDBConnection();
    
    // If we reach here, connection succeeded
    echo "\n✅ DB Connection: SUCCESS\n";

    // ========================================================================
    // TEST 3: VERIFY SCHEMA AND TABLES EXIST
    // ========================================================================
    // Query PostgreSQL's information_schema to list all tables in our 4 schemas
    // WHY: Confirms database restore/migration was successful and complete
    //
    // information_schema.tables is a system view that lists all tables
    // table_schema: The schema name (accounts, service, store, public)
    // table_name: The table name (users, products, orders, etc.)
    $rows = $pdo->query("
        SELECT table_schema, table_name
        FROM information_schema.tables
        WHERE table_schema IN ('accounts','service','store','public')
        ORDER BY table_schema, table_name
    ")->fetchAll();

    // Display count and list of all tables
    // Expected: 17 tables across 4 schemas
    echo "\nTables found (" . count($rows) . "):\n";
    foreach ($rows as $r) {
        // Format: accounts.users, store.products, etc.
        echo "  {$r['table_schema']}.{$r['table_name']}\n";
    }

    // ========================================================================
    // TEST 4: VERIFY DATA EXISTS
    // ========================================================================
    // Count rows in accounts.users table as a simple data verification
    // WHY: Confirms database has data (not just empty structure)
    //
    // If count is 0:
    // - Database was created but not populated
    // - Need to run INSERT statements or seed data script
    // - Or register first user via signup page
    $count = $pdo->query("SELECT COUNT(*) AS c FROM accounts.users")->fetch();
    echo "\naccounts.users rows: " . $count['c'] . "\n";
    // Expected: At least 1 (your test user: usertest1234@yahoo.com)

} catch (Exception $e) {
    // If any database operation fails, display error message
    // Common errors:
    // - "could not connect to server" → PostgreSQL not running
    // - "password authentication failed" → Wrong DB_PASS in db-config.php
    // - "database \"postgres\" does not exist" → Create database first
    // - "relation \"accounts.users\" does not exist" → Run pg_db_1.sql to create tables
    echo "\n❌ FAILED: " . $e->getMessage() . "\n";
}

echo '</pre>';

/**
 * ============================================================================
 * CLEANUP REMINDER
 * ============================================================================
 * 
 * Once you've verified the database connection works:
 * 
 * 1. REMOVE THIS FILE from your project:
 *    - Right-click → Delete in VS Code
 *    - Or: rm test_pdo.php in terminal
 * 
 * 2. DO NOT commit this file to version control
 *    - Add test_pdo.php to .gitignore
 * 
 * 3. NEVER deploy this file to production server
 *    - Exposes database structure
 *    - Security risk
 * 
 * This file has served its purpose once you see the SUCCESS message above.
 * ============================================================================
 */
