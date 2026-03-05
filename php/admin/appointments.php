<?php
/**
 * ============================================================================
 * TECHNICIAN APPOINTMENT MANAGEMENT API
 * ============================================================================
 * 
 * PURPOSE:
 * This endpoint allows technicians and administrators to view and manage
 * service appointments. It provides read and update operations for the
 * appointment workflow.
 * 
 * WORKFLOW:
 * ===========================
 * 1. Customer books appointment (via /assembly/book.php)
 * 2. Appointment appears in technician dashboard (GET)
 * 3. Technician updates status as work progresses (PATCH)
 *    - pending → confirmed (technician accepts)
 *    - confirmed → in_progress (work started)
 *    - in_progress → completed (work finished)
 *    - any → cancelled (if needed)
 * 4. Customer receives status notifications
 * 
 * APPOINTMENT STATUS LIFECYCLE:
 * ===========================
 * pending      → New appointment, awaiting technician confirmation
 * confirmed    → Technician confirmed, scheduled for service
 * in_progress  → Service is currently being performed
 * completed    → Service finished successfully
 * cancelled    → Appointment was cancelled (by customer or admin)
 * 
 * ROLE-BASED ACCESS:
 * ===========================
 * This endpoint requires authentication with 'admin' OR 'technician' role.
 * Regular users cannot access this data (security check in requireAuth).
 * 
 * API CONTRACT:
 * GET /php/admin/appointments.php
 *   Lists all appointments with ticket and user details
 * 
 * PATCH /php/admin/appointments.php
 *   Body: { appointment_id: 1, status: 'completed' }
 *   Updates appointment status
 * 
 * @author PcLab Development Team
 * @version 1.0
 */

require_once __DIR__ . '/../bootstrap.php';
requireAuth(['admin', 'technician']);

$pdo    = getDBConnection();
$method = $_SERVER['REQUEST_METHOD'];

// VALID STATUS VALUES: Whitelist of allowed appointment statuses
$validStatuses = ['pending', 'confirmed', 'in_progress', 'completed', 'cancelled'];

try {
    switch ($method) {

        // ====================================================================
        // GET METHOD: Retrieve All Appointments with Context
        // ====================================================================
        case 'GET': {
            // COMPLEX JOIN QUERY: Combines three tables for complete view
            // 
            // Why this structure?
            // - appointments table has scheduling info
            // - tickets table has service type and description
            // - users table has customer contact information
            // 
            // ORDER BY scheduled_at ASC shows upcoming appointments first
            $stmt = $pdo->query(
                'SELECT a.id, a.ticket_id, a.scheduled_at, a.status, a.notes,
                        t.service_type, t.description, t.user_id,
                        u.email AS user_email
                   FROM service.appointments a
                   JOIN service.tickets t ON t.id = a.ticket_id
                   LEFT JOIN accounts.users u ON u.id = t.user_id
                  ORDER BY a.scheduled_at ASC'
            );
            $rows = $stmt->fetchAll();
            jsonResponse(['success' => true, 'data' => $rows]);
        }

        // ====================================================================
        // PATCH METHOD: Update Appointment Status
        // ====================================================================
        case 'PATCH': {
            $body   = getJsonBody();
            
            // Accept either 'appointment_id' or 'id' for flexibility
            $id     = (int)($body['appointment_id'] ?? $body['id'] ?? 0);
            $status = $body['status'] ?? '';
            
            // INPUT VALIDATION: Ensure both fields are present and valid
            if (!$id || !in_array($status, $validStatuses, true)) {
                jsonResponse([
                    'success' => false, 
                    'message' => 'appointment_id and valid status required'
                ], 400);
            }
            
            // UPDATE QUERY: Use RETURNING to get updated record in one query
            $upd = $pdo->prepare(
                'UPDATE service.appointments 
                    SET status = :status 
                  WHERE id = :id 
                  RETURNING id, status'
            );
            $upd->execute([':status' => $status, ':id' => $id]);
            $row = $upd->fetch();
            
            // CHECK IF RECORD EXISTS: No rows means invalid ID
            if (!$row) {
                jsonResponse([
                    'success' => false, 
                    'message' => 'Appointment not found'
                ], 404);
            }
            
            jsonResponse(['success' => true, 'data' => $row]);
        }

        // ====================================================================
        // UNSUPPORTED METHODS
        // ====================================================================
        default:
            jsonResponse(['success' => false, 'message' => 'Method not allowed'], 405);
    }
} catch (PDOException $e) {
    jsonResponse([
        'success' => false, 
        'message' => 'Database error', 
        'detail' => $e->getMessage()
    ], 500);
}
