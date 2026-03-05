<?php
/**
 * LEGACY: JOB APPLICATIONS RETRIEVAL (JSON FILE-BASED)
 * =====================================================
 * 
 * ⚠️ DEPRECATED: This is a legacy endpoint using JSON file storage.
 * ⚠️ MIGRATION: Should migrate to database-backed php/admin/careers.php
 * 
 * PURPOSE:
 * --------
 * Retrieves all job applications from a JSON file for display in admin interface.
 * This was likely the initial implementation before database tables were created.
 * 
 * FILE STORAGE:
 * -------------
 * - Location: ../data/career_applications.json
 * - Format: JSON array of application objects
 * - Access: File permissions must allow PHP to read (644 recommended)
 * 
 * WHY FILE STORAGE IS PROBLEMATIC:
 * --------------------------------
 * 1. CONCURRENCY: Multiple admins viewing simultaneously could corrupt file
 * 2. NO TRANSACTIONS: Can't rollback failed operations
 * 3. NO INDEXING: Slow performance with many applications
 * 4. NO RELATIONSHIPS: Can't JOIN with other data (users, positions)
 * 5. BACKUP COMPLEXITY: Requires separate file backup strategy
 * 6. NO QUERY LANGUAGE: Can't filter/sort efficiently
 * 
 * AUTHENTICATION:
 * ---------------
 * ✗ NO AUTHENTICATION: Any user can call this endpoint
 * ⚠️ SECURITY ISSUE: Should require admin role check
 * 
 * RECOMMENDATION:
 * ---------------
 * Migrate to php/admin/careers.php which uses proper database storage
 * with authentication and all benefits of relational data.
 */

// Return JSON response header
header('Content-Type: application/json');

// Define paths to data directory and applications file
$dataDir = '../data/';
$applicationsFile = $dataDir . 'career_applications.json';

// Initialize response structure
// WHY: Consistent response format even if error occurs
$response = ['success' => false, 'applications' => []];

try {
    // Check if applications file exists
    // WHY: file_get_contents() on non-existent file throws warning
    if (file_exists($applicationsFile)) {
        // Read entire file contents as string and decode JSON
        // TRUE parameter makes json_decode return associative array instead of object
        // WHY: Arrays are easier to work with in PHP than stdClass objects
        $applications = json_decode(file_get_contents($applicationsFile), true);
        
        // Validate JSON decode succeeded and result is array
        // WHY: Corrupted JSON returns NULL, which would break sort
        if ($applications && is_array($applications)) {
            // SORTING: Sort by submission date, newest first
            // WHY: Admin wants to see latest applications first
            // usort() uses custom comparison function
            usort($applications, function($a, $b) {
                // Compare Unix timestamps of submitted_date fields
                // WHY: strtotime converts date strings to comparable integers
                //      Subtracting gives us sort order (negative = $b is newer)
                return strtotime($b['submitted_date']) - strtotime($a['submitted_date']);
            });
            
            // Success: Return sorted applications
            $response['success'] = true;
            $response['applications'] = $applications;
        } else {
            // File exists but contained invalid/empty JSON
            // WHY: Treat as success with empty array (benign error)
            $response['success'] = true;
            $response['applications'] = [];
        }
    } else {
        // File doesn't exist yet (no applications submitted)
        // WHY: Treat as success with empty array (not an error condition)
        $response['success'] = true;
        $response['applications'] = [];
    }
} catch (Exception $e) {
    // GLOBAL ERROR HANDLER:
    // Catch file read errors, JSON errors, etc.
    // WHY: Prevents uncaught exceptions from exposing sensitive info
    $response['success'] = false;
    $response['message'] = $e->getMessage();
}

// Output JSON response
echo json_encode($response);
?>
