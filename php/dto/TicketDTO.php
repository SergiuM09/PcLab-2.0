<?php
/**
 * ============================================================================
 * TicketDTO - Service Request Ticket Data Transfer Object
 * ============================================================================
 * 
 * PURPOSE:
 * Represents a customer service request from service.tickets table
 * Tracks support requests from initial submission through resolution
 * 
 * TICKET TYPES:
 * Common types: "assembly", "repair", "consultation", "warranty", "other"
 * Determines which technician skills are needed and expected resolution time
 * 
 * TICKET STATUS:
 * Typical workflow:
 * 1. "pending" - Just submitted, awaiting assignment
 * 2. "assigned" - Assigned to technician, appointment scheduled
 * 3. "in_progress" - Technician is working on it
 * 4. "completed" - Service finished successfully
 * 5. "cancelled" - Customer or system cancelled
 * 
 * RELATIONSHIP:
 * Many tickets belong to one user (many:1)
 * One ticket can have many appointments (1:many, for rescheduling)
 * 
 * USAGE:
 * - Service request form: pages/contact.html, assembly/book-assembly.html
 * - Admin dashboard: php/admin/orders.php lists pending tickets
 * - Technician view: assembly/technician-assembly.html shows assigned tickets
 * - Customer history: Show ticket status and appointment details
 * - Analytics: Track resolution time, ticket volume by type
 * 
 * LIFECYCLE EXAMPLE:
 * 1. Customer submits assembly request form
 * 2. System creates ticket with type="assembly", status="pending"
 * 3. Admin assigns to technician → creates appointment
 * 4. Status changes to "assigned"
 * 5. Technician starts work → status="in_progress"
 * 6. Work completed → status="completed"
 * 
 * DATABASE TABLE: service.tickets
 * Schema: service | Table: tickets
 */

// Represents a customer service request ticket
class TicketDTO
{
    /**
     * CONSTRUCTOR PARAMETERS:
     * @param int $id - Primary key, unique ticket identifier (e.g., Ticket #1234)
     * @param int|null $userId - Foreign key to accounts.users (who submitted the request)
     * @param string $type - Service type: "assembly", "repair", "consultation", "warranty", "other"
     * @param string|null $description - Customer's description of the issue/request
     * @param string $status - Current state: pending, assigned, in_progress, completed, cancelled
     * @param string $createdAt - When ticket was created (ISO 8601 format)
     * 
     * NULLABLE FIELDS:
     * userId can be NULL for anonymous/guest service requests (phone/walk-in)
     * description is technically optional but highly recommended for context
     * 
     * TYPE FIELD:
     * Choose appropriate type to route to correct technician:
     * - "assembly": Building new PC from components
     * - "repair": Fixing existing PC issues
     * - "consultation": Advice/recommendations, no hands-on work
     * - "warranty": Warranty claim or RMA process
     * - "other": Catch-all for unusual requests
     * 
     * STATUS TRANSITIONS:
     * pending → assigned: When appointment created
     * assigned → in_progress: Technician starts work
     * in_progress → completed: Work successfully finished
     * Any status → cancelled: Customer or admin cancels
     * 
     * Not all tickets follow linear path:
     * - May skip "assigned" if handled immediately
     * - May go back to "pending" if technician unavailable
     * - "in_progress" could last days for complex issues
     * 
     * DESCRIPTION BEST PRACTICES:
     * - Include symptoms: "PC won't boot, fans spin but no display"
     * - Include recent changes: "Started after Windows update"
     * - Include urgency: "Needed for work presentation tomorrow"
     * - Include preferences: "Only available weekends"
     * - Avoid PII in description (store separately if needed)
     */
    public function __construct(
        public readonly int     $id,
        public readonly ?int    $userId,
        public readonly string  $type,
        public readonly ?string $description,
        public readonly string  $status,
        public readonly string  $createdAt,
    ) {}

    /**
     * CREATE DTO FROM DATABASE ROW
     * 
     * Converts database row from service.tickets into TicketDTO
     * 
     * USAGE EXAMPLE:
     * SELECT * FROM service.tickets 
     * WHERE status = 'pending' 
     * ORDER BY created_at ASC
     * $tickets = array_map(fn($row) => TicketDTO::fromRow($row), $stmt->fetchAll());
     * 
     * COMMON JOIN PATTERNS:
     * 
     * Get tickets with customer info:
     * SELECT t.*, u.email, u.role 
     * FROM service.tickets t
     * LEFT JOIN accounts.users u ON t.user_id = u.id
     * WHERE t.status IN ('pending', 'assigned')
     * 
     * Get tickets with appointment details:
     * SELECT t.*, a.scheduled_at, a.technician_id
     * FROM service.tickets t
     * LEFT JOIN service.appointments a ON t.id = a.ticket_id
     * WHERE t.user_id = $userId
     * 
     * FILTERING EXAMPLES:
     * Urgent tickets (pending > 24 hours):
     * WHERE status = 'pending' AND created_at < NOW() - INTERVAL 24 HOUR
     * 
     * Technician's active tickets:
     * SELECT t.* FROM service.tickets t
     * JOIN service.appointments a ON t.id = a.ticket_id
     * WHERE a.technician_id = $techId AND t.status != 'completed'
     * 
     * @param array $row - Database row from service.tickets
     * @return static - TicketDTO instance
     */
    public static function fromRow(array $row): static
    {
        return new static(
            id:          (int)$row['id'],
            userId:      isset($row['user_id']) ? (int)$row['user_id'] : null,
            type:        $row['type'],
            description: $row['description'] ?? null,
            status:      $row['status'],
            createdAt:   $row['created_at'],
        );
    }

    /**
     * CONVERT TO JSON-SERIALIZABLE ARRAY
     * 
     * Converts ticket to array for JSON output to frontend
     * 
     * OUTPUT EXAMPLE:
     * {
     *   "id": 1234,
     *   "user_id": 42,
     *   "type": "assembly",
     *   "description": "Need help building gaming PC with RTX 4090",
     *   "status": "pending",
     *   "created_at": "2024-01-15 10:30:00"
     * }
     * 
     * FRONTEND DISPLAY - Admin Dashboard:
     * <div class="ticket-card status-pending">
     *   <div class="ticket-header">
     *     <span class="ticket-id">#1234</span>
     *     <span class="ticket-type badge">Assembly</span>
     *     <span class="ticket-status badge-pending">Pending</span>
     *   </div>
     *   <p class="ticket-description">Need help building gaming PC...</p>
     *   <div class="ticket-meta">
     *     <span>👤 john@example.com</span>
     *     <span>🕒 2 hours ago</span>
     *   </div>
     *   <button onclick="assignTicket(1234)">Assign Technician</button>
     * </div>
     * 
     * FRONTEND DISPLAY - Customer View:
     * <div class="my-ticket">
     *   <h3>Assembly Request #1234</h3>
     *   <div class="status-timeline">
     *     <div class="step completed">Submitted</div>
     *     <div class="step active">Pending Assignment</div>
     *     <div class="step">In Progress</div>
     *     <div class="step">Completed</div>
     *   </div>
     *   <p>We received your request and will assign a technician soon.</p>
     * </div>
     * 
     * STATUS BADGE COLORS:
     * pending: yellow/orange (awaiting action)
     * assigned: blue (scheduled)
     * in_progress: purple (actively working)
     * completed: green (done)
     * cancelled: red/gray (closed without completion)
     * 
     * @return array - Ticket data for JSON serialization
     */
    public function toArray(): array
    {
        return [
            'id'          => $this->id,
            'user_id'     => $this->userId,
            'type'        => $this->type,
            'description' => $this->description,
            'status'      => $this->status,
            'created_at'  => $this->createdAt,
        ];
    }
}
