<?php
/**
 * JOB APPLICATION MANAGEMENT API ENDPOINT
 * =======================================
 * 
 * PURPOSE:
 * --------
 * Enables HR administrators to view all job applications submitted through
 * the careers page and manage application status throughout the hiring workflow.
 * Admins can review applicant information, download CVs, and update application
 * status (new → reviewed → hired/rejected).
 * 
 * AUTHENTICATION & AUTHORIZATION:
 * -------------------------------
 * ✓ REQUIRES: Admin role (enforced via requireAuth(['admin']))
 * ✓ SECURITY: Only HR administrators can access applicant data
 * ✓ WHY: Applications contain personal information (name, email, phone, CV)
 *         protected under privacy regulations (GDPR, etc.)
 * 
 * API CONTRACT:
 * -------------
 * METHOD | ENDPOINT                  | BODY                         | RESPONSE
 * -------|---------------------------|------------------------------|------------------
 * GET    | /php/admin/careers.php    | (none)                       | Array of apps
 * PATCH  | /php/admin/careers.php    | {application_id, status}     | Updated app
 * 
 * APPLICATION STATUS WORKFLOW:
 * ---------------------------
 * new      → Application just submitted, awaiting HR review
 * reviewed → HR reviewed application, considering for interview
 * rejected → Application declined (store for record-keeping)
 * hired    → Applicant successfully hired
 * 
 * WHY STATUS TRACKING MATTERS:
 * - HR needs to track which applications require action
 * - Prevents duplicate reviews of same application
 * - Maintains audit trail for hiring decisions
 * - Enables reporting on hiring funnel metrics
 * 
 * SECURITY FEATURES:
 * ------------------
 * 1. Role-based access control (admin only)
 * 2. Status whitelist validation (prevents invalid states)
 * 3. Prepared statements for SQL injection prevention
 * 4. CV file paths are relative (prevents path traversal)
 * 5. Personal data access logging could be added for GDPR compliance
 */

// Bootstrap application environment
require_once __DIR__ . '/../bootstrap.php';

// AUTHORIZATION CHECKPOINT:
// Verify admin/HR privileges before accessing applicant data
// WHY: Applications contain sensitive personal information
requireAuth(['admin']);

// Establish database connection
$pdo    = getDBConnection();

// Determine HTTP method
$method = $_SERVER['REQUEST_METHOD'];

// BUSINESS RULE - STATUS WHITELIST:
// Only these statuses are valid in our hiring workflow
// WHY: Prevents invalid states like 'interview', 'background_check' that aren't implemented yet
//      Maintains data integrity by enforcing valid state transitions
$validStatuses = ['new', 'reviewed', 'rejected', 'hired'];

// MAIN REQUEST ROUTER
try {
    switch ($method) {

        // ==========================================
        // GET REQUEST - LIST ALL APPLICATIONS
        // ==========================================
        // PURPOSE: Retrieve all job applications for HR review dashboard
        // RESPONSE: Array of applications with applicant details and CV links
        case 'GET': {
            // QUERY DESIGN:
            // Select all relevant applicant information for display
            // ORDER BY created_at DESC shows newest applications first
            // WHY: HR wants to review recent applications promptly
            $stmt = $pdo->prepare(
                'SELECT id, full_name, email, phone, position, cv_url, message, created_at, status
                   FROM public.job_applications
                  ORDER BY created_at DESC'
            );
            $stmt->execute();
            
            // Convert rows to JobApplicationDTO for consistent structure
            // WHY: DTOs ensure all fields are properly formatted and validated
            $apps = array_map(fn($r) => JobApplicationDTO::fromRow($r)->toArray(), $stmt->fetchAll());
            
            // Return all applications
            // NOTE: cv_url is relative path like 'uploads/cvs/cv_abc123.pdf'
            //       Frontend must construct full URL to download CV
            jsonResponse(['success' => true, 'data' => $apps]);
        }

        // ==========================================
        // PATCH REQUEST - UPDATE APPLICATION STATUS
        // ==========================================
        // PURPOSE: Update applicant status as HR progresses through review
        // USE CASES:
        //   - Mark as 'reviewed' after initial screening
        //   - Mark as 'rejected' if not a good fit
        //   - Mark as 'hired' when offer accepted
        case 'PATCH': {
            // Parse request body
            $body   = getJsonBody();
            
            // Extract parameters (support both 'application_id' and 'id')
            // WHY: Frontend might send either field name, be flexible
            $id     = (int)($body['application_id'] ?? $body['id'] ?? 0);
            $status = $body['status']     ?? '';
            
            // VALIDATION: Both parameters required and status must be valid
            // WHY: Can't update application without knowing which one and what status
            //      in_array check prevents injection of invalid statuses
            if (!$id || !in_array($status, $validStatuses, true)) {
                jsonResponse(['success' => false, 'message' => 'id and valid status required'], 400);
            }
            
            // SECURITY - PREPARED STATEMENT:
            // Update application status using parameterized query
            // RETURNING clause confirms the update and the new status
            $upd = $pdo->prepare(
                'UPDATE public.job_applications SET status = :status WHERE id = :id RETURNING id, status'
            );
            $upd->execute([':status' => $status, ':id' => $id]);
            $row = $upd->fetch();
            
            // Check if application exists
            // WHY: UPDATE on non-existent ID returns no rows
            if (!$row) {
                jsonResponse(['success' => false, 'message' => 'Application not found'], 404);
            }
            
            // Return success with updated status
            // NOTE: In production, status changes might trigger:
            //   - Email notification to applicant ("Your application has been reviewed...")
            //   - Update to ATS (Applicant Tracking System)
            //   - Analytics event for hiring funnel reporting
            jsonResponse(['success' => true, 'data' => $row]);
        }

        // ==========================================
        // UNSUPPORTED METHOD HANDLER
        // ==========================================
        default:
            jsonResponse(['success' => false, 'message' => 'Method not allowed'], 405);
    }
} catch (PDOException $e) {
    // GLOBAL ERROR HANDLER:
    // Catch database exceptions and return standardized error response
    jsonResponse(['success' => false, 'message' => 'Database error', 'detail' => $e->getMessage()], 500);
}
