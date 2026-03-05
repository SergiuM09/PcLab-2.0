<?php
/**
 * ============================================================================
 * JobApplicationDTO - Career Job Application Data Transfer Object
 * ============================================================================
 * 
 * PURPOSE:
 * Represents a job application submission from public.job_applications table
 * Tracks candidate applications for open positions with resume/CV uploads
 * 
 * APPLICATION WORKFLOW:
 * 1. Candidate visits careers page (pages/careers.html)
 * 2. Fills application form: name, email, phone, position, message
 * 3. Uploads CV/resume (PDF, DOC, DOCX)
 * 4. Submits form → creates JobApplicationDTO with status="pending"
 * 5. HR reviews in admin panel (admin/admin_careers.html)
 * 6. Status updated: pending → reviewed → interview → hired/rejected
 * 7. Candidate notified via email at each status change
 * 
 * STATUS LIFECYCLE:
 * - "pending" - Just submitted, awaiting HR review
 * - "reviewed" - HR reviewed, considering for next steps
 * - "interview" - Scheduled for interview
 * - "hired" - Offer accepted, application successful
 * - "rejected" - Application declined
 * 
 * RELATIONSHIP:
 * No foreign keys - applications are public, not tied to user accounts
 * Job seekers don't need to create account to apply
 * 
 * USAGE:
 * - Application form: php/careers/apply.php (POST) creates application
 * - Admin panel: php/admin/careers.php lists applications with filtering
 * - Status updates: php/update_application_status.php changes status
 * - Email notifications: Send confirmation/rejection emails
 * - Analytics: Track applications by position, conversion rate
 * 
 * PRIVACY CONSIDERATIONS:
 * Contains PII (personally identifiable information):
 * - Full name, email, phone number, CV/resume
 * - Must comply with GDPR, data retention policies
 * - Secure CV storage, access control to admin panel
 * - Delete or anonymize data after retention period (e.g., 1 year)
 * 
 * DATABASE TABLE: public.job_applications
 * Schema: public | Table: job_applications
 */

// Represents a job application with candidate information and CV
class JobApplicationDTO
{
    /**
     * CONSTRUCTOR PARAMETERS:
     * @param int $id - Primary key, unique application identifier
     * @param string $fullName - Candidate's full name (e.g., "John Smith")
     * @param string $email - Contact email (for communication)
     * @param string|null $phone - Contact phone number (optional, but recommended)
     * @param string $position - Position applied for (e.g., "Technician", "Sales Associate")
     * @param string|null $cvUrl - Path/URL to uploaded CV file (e.g., "/uploads/cvs/john_smith_cv.pdf")
     * @param string|null $message - Cover letter or additional message from candidate
     * @param string $createdAt - Application submission timestamp (ISO 8601 format)
     * @param string $status - Application status: pending, reviewed, interview, hired, rejected
     * 
     * FULL_NAME VALIDATION:
     * - Min 2 characters, max 100 characters
     * - Allow spaces, hyphens, apostrophes (e.g., "Mary-Jane O'Connor")
     * - No numbers or special characters
     * - Trim whitespace
     * 
     * EMAIL VALIDATION:
     * - Must be valid email format (use filter_var FILTER_VALIDATE_EMAIL)
     * - Check for disposable email domains (temp-mail.org, etc.)
     * - Store normalized (lowercase)
     * 
     * PHONE VALIDATION:
     * - Optional but recommended
     * - Support multiple formats: (555) 123-4567, +1-555-123-4567, 555.123.4567
     * - Store in consistent format or keep as submitted
     * 
     * POSITION FIELD:
     * Match to open positions in careers listing
     * Common values:
     * - "PC Assembly Technician"
     * - "Technical Support Specialist"
     * - "Sales Associate"
     * - "Warehouse Associate"
     * - "Software Developer"
     * 
     * Validate against allowed positions to prevent spam/typos
     * 
     * CV_URL FIELD:
     * Path to uploaded file, e.g., "/uploads/cvs/1234_john_smith_resume.pdf"
     * File naming convention:
     * - Prefix with application ID or timestamp to avoid collisions
     * - Sanitize filename (remove special chars, spaces)
     * - Store original filename in database if needed for download
     * 
     * Allowed formats: PDF, DOC, DOCX (check MIME type, not just extension)
     * Max file size: 5-10 MB
     * Virus scan uploaded files
     * 
     * MESSAGE FIELD:
     * Optional cover letter or additional info
     * Max length: 1000-2000 characters
     * HTML escape when displaying to prevent XSS
     * Check for spam patterns (repeated links, excessive caps)
     * 
     * STATUS TRANSITIONS:
     * Only HR/admin can change status (not the applicant)
     * Typical flow: pending → reviewed → interview → hired/rejected
     * Can skip steps: pending → rejected (clearly not qualified)
     * Send automated email on each status change
     */
    public function __construct(
        public readonly int     $id,
        public readonly string  $fullName,
        public readonly string  $email,
        public readonly ?string $phone,
        public readonly string  $position,
        public readonly ?string $cvUrl,
        public readonly ?string $message,
        public readonly string  $createdAt,
        public readonly string  $status,
    ) {}

    /**
     * CREATE DTO FROM DATABASE ROW
     * 
     * Converts database row from public.job_applications into JobApplicationDTO
     * 
     * USAGE EXAMPLE:
     * SELECT * FROM public.job_applications 
     * WHERE status = 'pending' 
     * ORDER BY created_at DESC
     * $applications = array_map(fn($row) => JobApplicationDTO::fromRow($row), $stmt->fetchAll());
     * 
     * ADMIN PANEL QUERY - Filter by status:
     * SELECT * FROM public.job_applications
     * WHERE status IN ('pending', 'reviewed')
     * ORDER BY created_at DESC
     * 
     * ADMIN PANEL QUERY - Filter by position:
     * SELECT * FROM public.job_applications
     * WHERE position = 'PC Assembly Technician'
     *   AND status != 'rejected'
     * ORDER BY created_at DESC
     * 
     * SEARCH QUERY:
     * SELECT * FROM public.job_applications
     * WHERE (full_name LIKE '%Smith%' OR email LIKE '%Smith%')
     *   AND created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
     * 
     * ANALYTICS QUERY:
     * SELECT position, status, COUNT(*) as count
     * FROM public.job_applications
     * WHERE created_at >= DATE_SUB(NOW(), INTERVAL 1 YEAR)
     * GROUP BY position, status
     * 
     * This shows application volume and conversion rates by position
     * 
     * @param array $row - Database row from public.job_applications
     * @return static - JobApplicationDTO instance
     */
    public static function fromRow(array $row): static
    {
        return new static(
            id:        (int)$row['id'],
            fullName:  $row['full_name'],
            email:     $row['email'],
            phone:     $row['phone']   ?? null,
            position:  $row['position'],
            cvUrl:     $row['cv_url']  ?? null,
            message:   $row['message'] ?? null,
            createdAt: $row['created_at'],
            status:    $row['status'],
        );
    }

    /**
     * CONVERT TO JSON-SERIALIZABLE ARRAY
     * 
     * Converts application to array for JSON output to frontend
     * Includes multiple aliases for backward compatibility with different UIs
     * 
     * OUTPUT EXAMPLE:
     * {
     *   "id": 42,
     *   "full_name": "John Smith",
     *   "name": "John Smith",              // Alias for admin UI
     *   "email": "john@example.com",
     *   "phone": "+1-555-123-4567",
     *   "position": "PC Assembly Technician",
     *   "cv_url": "/uploads/cvs/42_john_smith_resume.pdf",
     *   "cv_path": "/uploads/cvs/42_john_smith_resume.pdf",  // Alias for admin UI
     *   "message": "I have 5 years of experience building custom PCs...",
     *   "created_at": "2024-01-15 10:30:00",
     *   "submitted_at": "2024-01-15 10:30:00",  // Alias for admin UI
     *   "status": "pending"
     * }
     * 
     * ALIASES EXPLANATION:
     * Multiple UIs were built at different times, each expects different property names:
     * - name = full_name (admin dashboard shorthand)
     * - cv_path = cv_url (file management context)
     * - submitted_at = created_at (admin panel uses "submitted" terminology)
     * 
     * FRONTEND DISPLAY - Admin Panel:
     * <tr class="application-row status-${app.status}">
     *   <td>${app.id}</td>
     *   <td>${app.name}</td>
     *   <td><a href="mailto:${app.email}">${app.email}</a></td>
     *   <td>${app.phone || 'N/A'}</td>
     *   <td>${app.position}</td>
     *   <td><a href="${app.cv_path}" target="_blank">View CV</a></td>
     *   <td>${formatDate(app.submitted_at)}</td>
     *   <td>
     *     <select onchange="updateStatus(${app.id}, this.value)">
     *       <option value="pending" ${app.status === 'pending' ? 'selected' : ''}>Pending</option>
     *       <option value="reviewed" ${app.status === 'reviewed' ? 'selected' : ''}>Reviewed</option>
     *       <option value="interview" ${app.status === 'interview' ? 'selected' : ''}>Interview</option>
     *       <option value="hired" ${app.status === 'hired' ? 'selected' : ''}>Hired</option>
     *       <option value="rejected" ${app.status === 'rejected' ? 'selected' : ''}>Rejected</option>
     *     </select>
     *   </td>
     * </tr>
     * 
     * CV DOWNLOAD:
     * <a href="${app.cv_url}" download="${app.name}_Resume.pdf">
     *   <i class="download-icon"></i> Download CV
     * </a>
     * 
     * EMAIL NOTIFICATION:
     * When status changes, send email:
     * Subject: Your application for ${position} - Status Update
     * Body: 
     *   Dear ${full_name},
     *   Your application for the ${position} position has been updated to: ${status}
     *   [Additional details based on status]
     * 
     * PRIVACY PROTECTION:
     * Don't expose phone/email to unauthorized users
     * Only HR/admin should see full application details
     * Public careers page should NOT list applications
     * 
     * @return array - Application data with aliases for JSON serialization
     */
    public function toArray(): array
    {
        return [
            'id'         => $this->id,
            'full_name'  => $this->fullName,
            'name'       => $this->fullName,   // alias used by admin UI
            'email'      => $this->email,
            'phone'      => $this->phone,
            'position'   => $this->position,
            'cv_url'     => $this->cvUrl,
            'cv_path'    => $this->cvUrl,       // alias used by admin UI
            'message'    => $this->message,
            'created_at' => $this->createdAt,
            'submitted_at' => $this->createdAt, // alias used by admin UI
            'status'     => $this->status,
        ];
    }
}
