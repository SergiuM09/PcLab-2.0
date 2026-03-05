<?php
/**
 * ============================================================================
 * SERVICE APPOINTMENT BOOKING API
 * ============================================================================
 * 
 * PURPOSE:
 * This endpoint handles service appointment bookings for PC assembly,
 * repairs, and maintenance. It creates both a service ticket and an
 * appointment in a single atomic transaction.
 * 
 * WORKFLOW:
 * ===========================
 * 1. User submits booking form (type, description, date/time, notes)
 * 2. System creates service ticket with status 'new'
 * 3. System creates appointment linked to that ticket
 * 4. Transaction ensures both records are created together
 * 5. Technician sees new appointment in their dashboard
 * 6. Customer receives confirmation with ticket ID
 * 
 * DATABASE SCHEMA:
 * ===========================
 * service.tickets:
 *   - id: Auto-increment primary key
 *   - user_id: Customer who created the ticket
 *   - type: Service type ('assembly', 'repair', 'upgrade', etc.)
 *   - description: Details about the service needed
 *   - status: Current state ('new', 'in_progress', 'completed')
 *   - created_at: Timestamp when ticket was created
 * 
 * service.appointments:
 *   - id: Auto-increment primary key
 *   - ticket_id: Foreign key linking to tickets table
 *   - technician_id: NULL initially, assigned later by admin
 *   - scheduled_at: Date/time when service will be performed
 *   - notes: Additional instructions or special requests
 * 
 * WHY TWO TABLES?
 * - Separation of concerns: tickets track service state, appointments track scheduling
 * - Multiple appointments can exist for one ticket (rescheduling)
 * - Tickets can exist without appointments (walk-in service)
 * - Better reporting and analytics (ticket lifecycle vs appointment scheduling)
 * 
 * TRANSACTION SAFETY:
 * ===========================
 * Using database transactions ensures atomicity:
 * - Either BOTH ticket and appointment are created
 * - Or NEITHER is created (on error)
 * - No orphaned records or inconsistent state
 * 
 * API CONTRACT:
 * POST /php/assembly/book.php
 * Body: {
 *   type: 'assembly',
 *   description: 'AMD Ryzen 7 build with RTX 4070',
 *   scheduled_at: '2025-03-15 14:00:00',
 *   notes: 'Please test RAM before assembly'
 * }
 * Response: {
 *   success: true,
 *   ticket: { id, type, status, created_at },
 *   appointment: { id, scheduled_at, notes }
 * }
 * 
 * SECURITY:
 * - requireAuth() ensures only logged-in users can book
 * - User ID from session prevents impersonation
 * - Input sanitization via trim()
 * - Parameterized queries prevent SQL injection
 * 
 * @author PcLab Development Team
 * @version 1.0
 */

require_once __DIR__ . '/../bootstrap.php';

// AUTHENTICATION: Only logged-in users can book services
requireAuth();

// ============================================================================
// HTTP METHOD VALIDATION
// ============================================================================
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['success' => false, 'message' => 'Method not allowed'], 405);
}

// ============================================================================
// INPUT EXTRACTION AND VALIDATION
// ============================================================================
$body        = getJsonBody(); // Parse JSON request body
$type        = trim($body['type']         ?? ''); // Service type (assembly, repair, etc.)
$description = trim($body['description']  ?? ''); // Component list or problem description
$scheduledAt = trim($body['scheduled_at'] ?? ''); // ISO 8601 datetime
$notes       = trim($body['notes']        ?? ''); // Special instructions
$userId      = (int)$_SESSION['user_id'];         // Customer ID from session

// REQUIRED FIELDS VALIDATION
// Type and scheduled_at are mandatory for creating an appointment
if (!$type || !$scheduledAt) {
    jsonResponse(['success' => false, 'message' => 'type and scheduled_at are required'], 400);
}

// ============================================================================
// DATABASE TRANSACTION: Create Ticket + Appointment Atomically
// ============================================================================
try {
    $pdo = getDBConnection();
    
    // BEGIN TRANSACTION: Ensures all-or-nothing execution
    $pdo->beginTransaction();

    // ------------------------------------------------------------------------
    // STEP 1: Create Service Ticket
    // ------------------------------------------------------------------------
    // The ticket represents the service request itself
    // Status 'new' indicates it hasn't been assigned to a technician yet
    $tStmt = $pdo->prepare(
        'INSERT INTO service.tickets (user_id, type, description, status)
         VALUES (:uid, :type, :desc, :status)
         RETURNING id, user_id, type, description, status, created_at'
    );
    $tStmt->execute([
        ':uid'    => $userId,
        ':type'   => $type,                  // 'assembly', 'repair', 'upgrade'
        ':desc'   => $description ?: null,   // Can be NULL if not provided
        ':status' => 'new',                  // Initial status for new tickets
    ]);
    
    // Fetch the newly created ticket data
    // PostgreSQL RETURNING clause avoids a second SELECT query
    $ticketRow = $tStmt->fetch();
    $ticketId  = (int)$ticketRow['id'];

    // ------------------------------------------------------------------------
    // STEP 2: Create Appointment Linked to Ticket
    // ------------------------------------------------------------------------
    // The appointment schedules when the service will be performed
    // technician_id is NULL initially and assigned later by admin
    $aStmt = $pdo->prepare(
        'INSERT INTO service.appointments (ticket_id, scheduled_at, notes)
         VALUES (:tid, :sat, :notes)
         RETURNING id, ticket_id, technician_id, scheduled_at, notes'
    );
    $aStmt->execute([
        ':tid'   => $ticketId,               // Link to the ticket we just created
        ':sat'   => $scheduledAt,            // Customer's preferred date/time
        ':notes' => $notes ?: null,          // Optional special instructions
    ]);
    
    // Fetch the newly created appointment data
    $apptRow = $aStmt->fetch();

    // ------------------------------------------------------------------------
    // COMMIT TRANSACTION: Make both inserts permanent
    // ------------------------------------------------------------------------
    $pdo->commit();

    // ------------------------------------------------------------------------
    // SUCCESS RESPONSE: Return both ticket and appointment data
    // ------------------------------------------------------------------------
    // HTTP 201 Created indicates new resources were successfully created
    jsonResponse([
        'success'     => true,
        'ticket'      => TicketDTO::fromRow($ticketRow)->toArray(),
        'appointment' => AppointmentDTO::fromRow($apptRow)->toArray(),
    ], 201);
    
// ============================================================================
// ERROR HANDLING
// ============================================================================
} catch (PDOException $e) {
    // ROLLBACK: If any error occurs, undo all changes
    // This prevents partial data (ticket without appointment or vice versa)
    if (isset($pdo) && $pdo->inTransaction()) { 
        $pdo->rollBack(); 
    }
    
    // Return error details to client
    // In production, consider logging details and returning generic message
    jsonResponse([
        'success' => false, 
        'message' => 'Database error', 
        'detail' => $e->getMessage()
    ], 500);
}
