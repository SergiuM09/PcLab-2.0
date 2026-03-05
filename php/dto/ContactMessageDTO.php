<?php
/**
 * ============================================================================
 * ContactMessageDTO - Contact Form Message Data Transfer Object
 * ============================================================================
 * 
 * PURPOSE:
 * Represents a customer inquiry/message from public.contact_messages table
 * Tracks contact form submissions for customer support and general inquiries
 * 
 * CONTACT FORM USE CASES:
 * - General inquiries: "Do you ship internationally?"
 * - Pre-sales questions: "Is this GPU compatible with my motherboard?"
 * - Support requests: "My order hasn't arrived"
 * - Partnership inquiries: "Interested in bulk ordering"
 * - Feedback: "Great service, minor suggestion..."
 * - Complaints: "Issue with recent purchase"
 * 
 * MESSAGE vs TICKET:
 * - CONTACT MESSAGE (this DTO): Public contact form, no account required, general inquiries
 * - SERVICE TICKET (TicketDTO): Authenticated users, specific service requests (repair, assembly)
 * 
 * WORKFLOW:
 * 1. Visitor fills contact form (pages/contact.html)
 * 2. Submits: name, email, optional subject, message
 * 3. System creates ContactMessageDTO with status="new"
 * 4. Admin reviews in dashboard
 * 5. Admin responds via email, updates status to "responded"
 * 6. If resolved, status changes to "closed"
 * 7. If spam, status changes to "spam"
 * 
 * STATUS LIFECYCLE:
 * - "new" - Just submitted, awaiting review
 * - "in_progress" - Admin is working on response
 * - "responded" - Reply sent to customer
 * - "closed" - Issue resolved or no further action needed
 * - "spam" - Marked as spam, ignored
 * 
 * RELATIONSHIP:
 * No foreign keys - messages are public, not tied to user accounts
 * Anyone can submit contact form without creating account
 * 
 * USAGE:
 * - Contact form: php/contact.php (POST) creates message
 * - Admin dashboard: List and respond to messages
 * - Email notifications: Notify admin of new messages
 * - Auto-responder: Send confirmation email to sender
 * - Analytics: Track common inquiry types, response times
 * 
 * SPAM PREVENTION:
 * - CAPTCHA/reCAPTCHA on form
 * - Rate limiting (max 3 submissions per IP per hour)
 * - Honeypot fields (hidden inputs that bots fill)
 * - Email validation (check MX records)
 * - Content filtering (block common spam phrases)
 * 
 * DATABASE TABLE: public.contact_messages
 * Schema: public | Table: contact_messages
 */

// Represents a contact form submission or customer inquiry
class ContactMessageDTO
{
    /**
     * CONSTRUCTOR PARAMETERS:
     * @param int $id - Primary key, unique message identifier
     * @param string $name - Sender's name (doesn't need to be real name)
     * @param string $email - Sender's email (for reply)
     * @param string|null $subject - Optional message subject/topic
     * @param string $message - The actual inquiry/message content
     * @param string $createdAt - Message submission timestamp (ISO 8601 format)
     * @param string $status - Message status: new, in_progress, responded, closed, spam
     * 
     * NAME FIELD:
     * Can be anything (not validated strictly):
     * - Real name: "John Smith"
     * - Nickname: "TechGuy123"
     * - Company: "ABC Corporation"
     * Min length: 2 characters, max: 100 characters
     * 
     * EMAIL VALIDATION:
     * Critical for replies - must be valid email
     * - Check format: filter_var FILTER_VALIDATE_EMAIL
     * - Check MX records: checkdnsrr(domain, 'MX')
     * - Warn about typos: "Did you mean @gmail.com instead of @gmial.com?"
     * - Block disposable email services if desired
     * 
     * SUBJECT FIELD:
     * Optional but helpful for categorization
     * Common subjects:
     * - "Product Inquiry"
     * - "Order Status"
     * - "Technical Support"
     * - "Partnership Opportunity"
     * - "Website Feedback"
     * 
     * Can auto-categorize based on subject keywords
     * Max length: 200 characters
     * 
     * MESSAGE FIELD:
     * The main content - customer's question/concern
     * Required field (can't submit empty message)
     * Min length: 10 characters (prevent "test" submissions)
     * Max length: 2000-5000 characters (reasonable for contact form)
     * 
     * HTML escape when displaying to prevent XSS
     * Preserve line breaks: nl2br() when displaying
     * 
     * SPAM INDICATORS:
     * - Multiple links in message
     * - ALL CAPS TEXT
     * - Foreign characters in English form
     * - Suspicious keywords: "Bitcoin", "Casino", "SEO services"
     * 
     * STATUS FIELD:
     * Tracks message handling:
     * - "new": Needs attention (show badge count to admin)
     * - "in_progress": Someone is working on it
     * - "responded": Reply sent, awaiting customer response
     * - "closed": Resolved or no action needed
     * - "spam": Marked as spam, auto-delete after 30 days
     * 
     * AUTO-RESPONSE EMAIL:
     * When status="new", send confirmation:
     * Subject: We received your message
     * Body:
     *   Thank you for contacting us, ${name}!
     *   We received your message about "${subject}".
     *   Our team will respond within 24-48 hours.
     *   Message ID: #${id} (for reference)
     */
    public function __construct(
        public readonly int    $id,
        public readonly string $name,
        public readonly string $email,
        public readonly ?string $subject,
        public readonly string $message,
        public readonly string $createdAt,
        public readonly string $status,
    ) {}

    /**
     * CREATE DTO FROM DATABASE ROW
     * 
     * Converts database row from public.contact_messages into ContactMessageDTO
     * 
     * USAGE EXAMPLE:
     * SELECT * FROM public.contact_messages 
     * WHERE status = 'new' 
     * ORDER BY created_at DESC
     * $messages = array_map(fn($row) => ContactMessageDTO::fromRow($row), $stmt->fetchAll());
     * 
     * ADMIN DASHBOARD QUERY - Unread messages:
     * SELECT * FROM public.contact_messages
     * WHERE status IN ('new', 'in_progress')
     * ORDER BY created_at DESC
     * 
     * ADMIN DASHBOARD QUERY - Recent activity:
     * SELECT * FROM public.contact_messages
     * WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
     * ORDER BY created_at DESC
     * 
     * SEARCH QUERY:
     * SELECT * FROM public.contact_messages
     * WHERE (name LIKE '%John%' 
     *        OR email LIKE '%john%' 
     *        OR subject LIKE '%John%'
     *        OR message LIKE '%John%')
     * ORDER BY created_at DESC
     * 
     * SPAM CLEANUP:
     * DELETE FROM public.contact_messages
     * WHERE status = 'spam' 
     *   AND created_at < DATE_SUB(NOW(), INTERVAL 30 DAY)
     * 
     * ANALYTICS QUERY:
     * SELECT 
     *   DATE(created_at) as date,
     *   COUNT(*) as total_messages,
     *   SUM(CASE WHEN status IN ('responded', 'closed') THEN 1 ELSE 0 END) as handled
     * FROM public.contact_messages
     * WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
     * GROUP BY DATE(created_at)
     * 
     * This shows daily message volume and response rate
     * 
     * @param array $row - Database row from public.contact_messages
     * @return static - ContactMessageDTO instance
     */
    public static function fromRow(array $row): static
    {
        return new static(
            id:        (int)$row['id'],
            name:      $row['name'],
            email:     $row['email'],
            subject:   $row['subject'] ?? null,
            message:   $row['message'],
            createdAt: $row['created_at'],
            status:    $row['status'],
        );
    }

    /**
     * CONVERT TO JSON-SERIALIZABLE ARRAY
     * 
     * Converts contact message to array for JSON output to frontend
     * 
     * OUTPUT EXAMPLE:
     * {
     *   "id": 123,
     *   "name": "John Smith",
     *   "email": "john@example.com",
     *   "subject": "Product Inquiry",
     *   "message": "I'm interested in the RTX 4090. Is it compatible with...",
     *   "created_at": "2024-01-15 10:30:00",
     *   "status": "new"
     * }
     * 
     * FRONTEND DISPLAY - Admin Dashboard:
     * <div class="message-card status-${msg.status}">
     *   <div class="message-header">
     *     <span class="message-id">#${msg.id}</span>
     *     <span class="status-badge badge-${msg.status}">${msg.status}</span>
     *     <span class="timestamp">${formatDate(msg.created_at)}</span>
     *   </div>
     *   <div class="message-sender">
     *     <strong>${msg.name}</strong>
     *     <a href="mailto:${msg.email}">${msg.email}</a>
     *   </div>
     *   <h4 class="message-subject">${msg.subject || '(No subject)'}</h4>
     *   <p class="message-text">${escapeHtml(msg.message)}</p>
     *   <div class="message-actions">
     *     <button onclick="replyTo('${msg.email}', ${msg.id})">Reply</button>
     *     <button onclick="markAsResponded(${msg.id})">Mark Responded</button>
     *     <button onclick="markAsSpam(${msg.id})">Mark Spam</button>
     *     <button onclick="closeMessage(${msg.id})">Close</button>
     *   </div>
     * </div>
     * 
     * STATUS BADGE COLORS:
     * new: red (urgent, needs attention)
     * in_progress: yellow (being handled)
     * responded: blue (awaiting customer)
     * closed: green (resolved)
     * spam: gray (ignored)
     * 
     * REPLY TEMPLATE:
     * function replyTo(email, messageId) {
     *   const subject = `Re: Your inquiry #${messageId}`;
     *   const body = `Dear customer,\n\nThank you for contacting us...`;
     *   window.location.href = `mailto:${email}?subject=${subject}&body=${body}`;
     * }
     * 
     * AUTO-CATEGORIZATION:
     * function categorize(message) {
     *   const text = message.message.toLowerCase();
     *   if (text.includes('order') || text.includes('shipping')) return 'Order Status';
     *   if (text.includes('compatible') || text.includes('technical')) return 'Technical';
     *   if (text.includes('refund') || text.includes('return')) return 'Returns';
     *   return 'General Inquiry';
     * }
     * 
     * PRIVACY NOTE:
     * Store securely - contains PII (email, possibly phone in message)
     * Delete or anonymize after retention period (e.g., 1-2 years)
     * Don't expose to unauthorized users
     * 
     * @return array - Contact message data for JSON serialization
     */
    public function toArray(): array
    {
        return [
            'id'         => $this->id,
            'name'       => $this->name,
            'email'      => $this->email,
            'subject'    => $this->subject,
            'message'    => $this->message,
            'created_at' => $this->createdAt,
            'status'     => $this->status,
        ];
    }
}
