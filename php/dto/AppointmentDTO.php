<?php
/**
 * ============================================================================
 * AppointmentDTO - Service Appointment Data Transfer Object
 * ============================================================================
 * 
 * PURPOSE:
 * Represents a scheduled service appointment from service.appointments table
 * Links service tickets to technicians with scheduled date/time
 * 
 * APPOINTMENT WORKFLOW:
 * 1. Customer creates service request → creates Ticket
 * 2. Admin/system assigns ticket to technician → creates Appointment
 * 3. Technician receives notification with scheduled time
 * 4. Service completed → update ticket status to 'completed'
 * 5. Appointment record kept for history/analytics
 * 
 * RELATIONSHIP:
 * Many appointments belong to one ticket (many:1, for rescheduling history)
 * Many appointments belong to one technician (many:1)
 * One ticket can have multiple appointments (if rescheduled)
 * 
 * USAGE:
 * - Technician dashboard: php/admin/appointments.php shows assigned appointments
 * - Booking system: assembly/book-assembly.html creates appointments
 * - Calendar view: Display appointments in calendar UI
 * - Notifications: Remind technician 1 hour before scheduledAt
 * - Analytics: Track technician workload, average service time
 * 
 * SCHEDULING CONSIDERATIONS:
 * - scheduledAt is target start time, not necessarily when service actually happens
 * - Technicians need buffer time between appointments (e.g., 15 min travel + 30-120 min service)
 * - Check technician availability before scheduling:
 *   SELECT COUNT(*) FROM service.appointments 
 *   WHERE technician_id = $id 
 *     AND scheduled_at BETWEEN $start AND $end
 * 
 * DATABASE TABLE: service.appointments
 * Schema: service | Table: appointments
 */

// Represents a scheduled service appointment with technician assignment
class AppointmentDTO
{
    /**
     * CONSTRUCTOR PARAMETERS:
     * @param int $id - Primary key, unique appointment identifier
     * @param int|null $ticketId - Foreign key to service.tickets (which service request)
     * @param int|null $technicianId - Foreign key to accounts.users (which tech is assigned)
     * @param string $scheduledAt - Appointment date and time (ISO 8601 format: "2024-01-15 14:00:00")
     * @param string|null $notes - Internal notes (e.g., "Bring thermal paste", "Customer prefers afternoon")
     * 
     * NULLABLE FIELDS:
     * ticketId can be NULL for walk-in appointments without prior ticket
     * technicianId can be NULL if appointment not yet assigned to technician
     * 
     * SCHEDULED_AT FORMAT:
     * Always store in database timezone (UTC recommended)
     * Convert to customer's local timezone when displaying:
     * $dt = new DateTime($appointment->scheduledAt, new DateTimeZone('UTC'));
     * $dt->setTimezone(new DateTimeZone('America/New_York'));
     * echo $dt->format('M j, Y g:i A');  // "Jan 15, 2024 2:00 PM"
     * 
     * NOTES FIELD USAGE:
     * - Special equipment needed: "Requires laptop diagnostic tools"
     * - Customer preferences: "Customer only available after 6 PM"
     * - Location details: "Building B, Floor 3, Room 305"
     * - Rescheduling reason: "Customer requested reschedule due to emergency"
     * - Internal warnings: "Customer reports liquid spill - bring spare parts"
     * 
     * TECHNICIAN ASSIGNMENT:
     * Assign based on:
     * - Availability (check existing appointments)
     * - Expertise (match ticket type to technician skills)
     * - Workload balancing (SELECT technician_id, COUNT(*) FROM...)
     * - Geographic proximity (if on-site service)
     */
    public function __construct(
        public readonly int     $id,
        public readonly ?int    $ticketId,
        public readonly ?int    $technicianId,
        public readonly string  $scheduledAt,
        public readonly ?string $notes,
    ) {}

    /**
     * CREATE DTO FROM DATABASE ROW
     * 
     * Converts database row from service.appointments into AppointmentDTO
     * 
     * USAGE EXAMPLE:
     * SELECT * FROM service.appointments 
     * WHERE technician_id = 5 
     *   AND scheduled_at >= NOW()
     * ORDER BY scheduled_at ASC
     * $appointments = array_map(fn($row) => AppointmentDTO::fromRow($row), $stmt->fetchAll());
     * 
     * COMMON JOIN PATTERN:
     * SELECT a.*, 
     *        t.type as ticket_type, 
     *        t.description as ticket_description,
     *        u.email as customer_email
     * FROM service.appointments a
     * JOIN service.tickets t ON a.ticket_id = t.id
     * JOIN accounts.users u ON t.user_id = u.id
     * WHERE a.technician_id = $techId
     * 
     * This gives technician full context: what service, for whom, when
     * 
     * CALENDAR VIEW QUERY:
     * SELECT a.*, u.email as tech_email
     * FROM service.appointments a
     * LEFT JOIN accounts.users u ON a.technician_id = u.id
     * WHERE scheduled_at BETWEEN '$startDate' AND '$endDate'
     * ORDER BY scheduled_at ASC
     * 
     * @param array $row - Database row from service.appointments
     * @return static - AppointmentDTO instance
     */
    public static function fromRow(array $row): static
    {
        return new static(
            id:           (int)$row['id'],
            ticketId:     isset($row['ticket_id'])     ? (int)$row['ticket_id']     : null,
            technicianId: isset($row['technician_id']) ? (int)$row['technician_id'] : null,
            scheduledAt:  $row['scheduled_at'],
            notes:        $row['notes'] ?? null,
        );
    }

    /**
     * CONVERT TO JSON-SERIALIZABLE ARRAY
     * 
     * Converts appointment to array for JSON output to frontend
     * 
     * OUTPUT EXAMPLE:
     * {
     *   "id": 42,
     *   "ticket_id": 15,
     *   "technician_id": 5,
     *   "scheduled_at": "2024-01-15 14:00:00",
     *   "notes": "Customer prefers afternoon appointments"
     * }
     * 
     * FRONTEND DISPLAY - Technician Dashboard:
     * <div class="appointment-card">
     *   <h3>Assembly Service</h3>
     *   <p class="time">🕒 January 15, 2024 at 2:00 PM</p>
     *   <p class="customer">👤 john@example.com</p>
     *   <p class="notes">📝 Customer prefers afternoon appointments</p>
     *   <button>View Details</button>
     * </div>
     * 
     * CALENDAR EVENT FORMAT:
     * {
     *   title: `Service #${ticket_id}`,
     *   start: scheduledAt,
     *   end: new Date(scheduledAt).getTime() + (90 * 60 * 1000),  // 90 min duration
     *   color: technicianId === currentUserId ? 'blue' : 'gray'
     * }
     * 
     * NOTIFICATION EMAIL:
     * Subject: Upcoming Appointment - Jan 15 at 2:00 PM
     * Body: You have a scheduled appointment:
     *   - Date/Time: January 15, 2024 at 2:00 PM
     *   - Service: Assembly
     *   - Notes: Customer prefers afternoon appointments
     * 
     * @return array - Appointment data for JSON serialization
     */
    public function toArray(): array
    {
        return [
            'id'             => $this->id,
            'ticket_id'      => $this->ticketId,
            'technician_id'  => $this->technicianId,
            'scheduled_at'   => $this->scheduledAt,
            'notes'          => $this->notes,
        ];
    }
}
