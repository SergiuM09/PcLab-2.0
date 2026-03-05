<?php
/**
 * LEGACY: UPDATE JOB APPLICATION STATUS (JSON FILE-BASED)
 * ========================================================
 * 
 * ⚠️ DEPRECATED: This is a legacy endpoint using JSON file storage.
 * ⚠️ MIGRATION: Should migrate to database-backed php/admin/careers.php (PATCH method)
 * 
 * PURPOSE:
 * --------
 * Updates the status of a specific job application in the JSON file.
 * Allows admin to mark applications as 'reviewed', 'rejected', etc.
 * 
 * FILE STORAGE ISSUES:
 * --------------------
 * 1. RACE CONDITION: If two admins update simultaneously, one change is lost
 *    - Example: Admin A reads file, Admin B reads file, Admin A writes, Admin B writes
 *    - Admin A's changes are overwritten by Admin B
 *    - Solution: Use database with row-level locking
 * 
 * 2. NO AUDIT TRAIL: Can't see who changed status or when
 *    - Solution: Database with updated_by and updated_at fields
 * 
 * 3. NO VALIDATION: Can't enforce foreign key constraints
 *    - Solution: Database constraints ensure data integrity
 * 
 * INPUT:
 * ------
 * - id (required): Application ID to update
 * - status (required): New status ('new', 'reviewed', 'rejected')
 * 
 * AUTHENTICATION:
 * ---------------
 * ⚠️ NO AUTHENTICATION: Security vulnerability
 * Anyone who knows the endpoint can change application status
 * 
 * RECOMMENDATION:
 * ---------------
 * Use php/admin/careers.php PATCH endpoint instead.
 */

// Return JSON response header
header('Content-Type: application/json');

// Define paths
$dataDir = '../data/';
$applicationsFile = $dataDir . 'career_applications.json';

// Initialize response
$response = ['success' => false, 'message' => ''];

try {
    // STEP 1: PARSE INPUT
    // Read raw POST body and decode JSON
    // WHY: Cannot use $_POST for JSON payloads (only works for form-urlencoded)
    $input = json_decode(file_get_contents('php://input'), true);
    
    // VALIDATION: Check required parameters exist
    // WHY: Can't update without knowing which application and what status
    if (!isset($input['id']) || !isset($input['status'])) {
        throw new Exception('Missing required parameters');
    }
    
    // Extract parameters
    $id = $input['id'];
    $status = $input['status'];
    
    // SECURITY: STATUS WHITELIST VALIDATION
    // Only allow specific status values
    // WHY: Prevents injection of invalid statuses like 'hired' (not in old system)
    //      Note: This list is different from database version (no 'hired')
    $allowedStatuses = ['new', 'reviewed', 'rejected'];
    if (!in_array($status, $allowedStatuses)) {
        throw new Exception('Invalid status');
    }
    
    // STEP 2: LOAD APPLICATIONS FILE
    // Check file exists before reading
    if (!file_exists($applicationsFile)) {
        throw new Exception('Applications file not found');
    }
    
    // Read and decode JSON file
    // ⚠️ RACE CONDITION WARNING:
    // From this moment until file_put_contents(), another request could
    // modify the file, causing lost updates.
    // WHY PROBLEMATIC:
    //   Time 0: Request A reads file (application status = 'new')
    //   Time 1: Request B reads file (application status = 'new')
    //   Time 2: Request A writes file (status = 'reviewed')
    //   Time 3: Request B writes file (status = 'rejected')
    //   Result: 'reviewed' status is lost, only 'rejected' is saved
    // SOLUTION: Use database with transactions and row locks
    $applications = json_decode(file_get_contents($applicationsFile), true);
    
    // Validate JSON decode succeeded
    if (!$applications || !is_array($applications)) {
        throw new Exception('Invalid applications data');
    }
    
    // STEP 3: FIND AND UPDATE APPLICATION
    // Search for application with matching ID
    // WHY &$app: Reference allows us to modify array element in-place
    $found = false;
    foreach ($applications as &$app) {
        if ($app['id'] === $id) {
            // Update status and timestamp
            $app['status'] = $status;
            $app['updated_date'] = date('Y-m-d H:i:s');  // Record when changed
            $found = true;
            break;  // Stop searching once found
        }
    }
    
    // Validate application was found
    // WHY: If ID doesn't exist, return clear error
    if (!$found) {
        throw new Exception('Application not found');
    }
    
    // STEP 4: SAVE UPDATED APPLICATIONS BACK TO FILE
    // JSON_PRETTY_PRINT: Makes file human-readable (easier debugging)
    // JSON_UNESCAPED_UNICODE: Prevents escaping of non-ASCII characters (Ă, Ș, etc.)
    // WHY: Romanian names/messages should display correctly
    // 
    // ⚠️ RACE CONDITION WARNING:
    // This write could overwrite concurrent changes made between our read and write
    // FILE WRITE RISKS:
    //   1. Disk full - partial write corrupts JSON
    //   2. Permissions error - write fails but original file remains
    //   3. Concurrent writes - one change overwrites another
    // 
    // BETTER APPROACH:
    //   - Use database with BEGIN TRANSACTION ... COMMIT
    //   - Use file locking (flock) - but still not as safe as database
    if (!file_put_contents($applicationsFile, json_encode($applications, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE))) {
        throw new Exception('Failed to save applications');
    }
    
    // Success response
    $response['success'] = true;
    $response['message'] = 'Status updated successfully';
    
} catch (Exception $e) {
    // GLOBAL ERROR HANDLER:
    // Catch all exceptions and return error message
    // WHY: Provides user-friendly error instead of PHP error page
    $response['success'] = false;
    $response['message'] = $e->getMessage();
}

// Output JSON response
echo json_encode($response);
?>
