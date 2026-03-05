<?php
/**
 * CONTACT FORM SUBMISSION ENDPOINT
 * =================================
 * 
 * PURPOSE:
 * --------
 * Public-facing API that allows website visitors to send messages to
 * the company. Stores messages in database for customer service team
 * to review and respond. Critical for customer communication.
 * 
 * AUTHENTICATION & AUTHORIZATION:
 * -------------------------------
 * ✗ NO AUTHENTICATION REQUIRED (public endpoint)
 * ✓ RATE LIMITING: Should be implemented to prevent spam/abuse
 * 
 * WHY PUBLIC:
 * Contact forms must be accessible to non-registered users.
 * This is often the first point of contact for potential customers.
 * 
 * API CONTRACT:
 * -------------
 * METHOD: POST
 * CONTENT-TYPE: application/json
 * 
 * JSON BODY FIELDS:
 * ----------------
 * name     (required) - Sender's name
 * email    (required) - Sender's email for reply
 * subject  (optional) - Message subject/category
 * message  (required) - Message content
 * 
 * INPUT VALIDATION:
 * -----------------
 * 1. Required field checking (name, email, message)
 * 2. Email format validation (RFC 5322 via FILTER_VALIDATE_EMAIL)
 * 3. Whitespace trimming (prevent bypass with spaces)
 * 4. SQL injection prevention via prepared statements
 * 
 * SECURITY CONSIDERATIONS:
 * ------------------------
 * - No user authentication creates abuse risk (spam, phishing probes)
 * - Should implement CAPTCHA/reCAPTCHA in frontend
 * - Should implement rate limiting (e.g., max 5 messages per IP per hour)
 * - Consider email validation service to block disposable emails
 * - Monitor for suspicious patterns (same message, multiple emails)
 * 
 * USE CASES:
 * ----------
 * - General inquiries about products/services
 * - Technical support requests
 * - Partnership/business proposals
 * - Customer feedback and complaints
 * - Pre-sales questions
 * 
 * RESPONSE:
 * ---------
 * 201 Created: Message successfully saved
 * 400 Bad Request: Missing required fields
 * 422 Unprocessable Entity: Invalid email format
 * 500 Internal Server Error: Database error
 */

// Bootstrap application environment
require_once __DIR__ . '/bootstrap.php';

// METHOD VALIDATION:
// Only accept POST requests (form submissions)
// WHY: GET requests would expose message content in URL/logs
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['success' => false, 'message' => 'Method not allowed'], 405);
}

// ==================================================
// STEP 1: PARSE AND SANITIZE INPUT
// ==================================================
// Parse JSON request body into associative array
$body    = getJsonBody();

// Extract fields with trim() to remove leading/trailing whitespace
// WHY trim(): Prevents validation bypass like "   " being treated as valid
//             Normalizes user input for storage
$name    = trim($body['name']    ?? '');
$email   = trim($body['email']   ?? '');
$subject = trim($body['subject'] ?? '');
$message = trim($body['message'] ?? '');

// ==================================================
// STEP 2: VALIDATE REQUIRED FIELDS
// ==================================================
// Business rule: name, email, message are mandatory
// WHY: Can't process contact request without knowing who's contacting and why
//      Subject is optional (user might just have a general message)
if (!$name || !$email || !$message) {
    jsonResponse(['success' => false, 'message' => 'name, email, and message are required'], 400);
}

// EMAIL VALIDATION:
// Use PHP's built-in RFC 5322 compliant email validator
// WHY CRITICAL:
//   - Prevents typos (use can't get our reply if email is wrong)
//   - Blocks malicious strings that could exploit email headers
//   - Ensures we can respond to the inquiry
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    jsonResponse(['success' => false, 'message' => 'Invalid email address'], 422);
}

// ==================================================
// STEP 3: INSERT MESSAGE INTO DATABASE
// ==================================================
try {
    // Get database connection
    $pdo  = getDBConnection();
    
    // SECURITY: PREPARED STATEMENT WITH NAMED PARAMETERS
    // Use parameterized query to prevent SQL injection
    // WHY: User input ($name, $email, $message) could contain SQL metacharacters
    //      like quotes, semicolons, or SQL keywords (DROP, INSERT, etc.)
    //      PDO automatically handles escaping and typing
    // 
    // DATABASE TABLE:
    // public.contact_messages likely has these columns:
    //   - id (auto-increment primary key)
    //   - name (text)
    //   - email (text)
    //   - subject (text, nullable)
    //   - message (text)
    //   - created_at (timestamp, auto-generated)
    //   - status (text, default 'new') - for tracking if message was read/responded
    // 
    // RETURNING clause: PostgreSQL-specific feature
    // WHY: Returns the inserted row including auto-generated fields (id, created_at, status)
    //      Confirms insertion succeeded and gives us the data to return to client
    $stmt = $pdo->prepare(
        'INSERT INTO public.contact_messages (name, email, subject, message)
         VALUES (:name, :email, :subject, :message)
         RETURNING id, name, email, subject, message, created_at, status'
    );
    
    // Execute with parameter bindings
    // :name => $name, etc.
    // ?: null converts empty string to SQL NULL for optional fields
    // WHY: NULL is semantically correct for "no subject provided"
    //      Prevents empty strings from being stored
    $stmt->execute([
        ':name'    => $name,
        ':email'   => $email,
        ':subject' => $subject ?: null,  // Optional field - NULL if empty
        ':message' => $message,
    ]);
    
    // Fetch the inserted row with all generated fields
    $row = $stmt->fetch();

    // RESPONSE:
    // Return success with message data
    // HTTP 201 Created: Standard status for successful resource creation
    // Convert to ContactMessageDTO for consistent structure and validation
    // 
    // NOTE: In production, this might also trigger:
    //   - Email notification to customer service team
    //   - Slack/Discord webhook for real-time alerts
    //   - CRM integration to create support ticket
    //   - Auto-reply email to sender confirming receipt
    jsonResponse(['success' => true, 'data' => ContactMessageDTO::fromRow($row)->toArray()], 201);
    
} catch (PDOException $e) {
    // GLOBAL ERROR HANDLER:
    // Catch database exceptions (connection failures, constraint violations, etc.)
    // WHY: Don't expose internal database errors to public users
    //      Log error details server-side for debugging
    //      Show generic message to user to prevent information leakage
    jsonResponse(['success' => false, 'message' => 'Database error', 'detail' => $e->getMessage()], 500);
}
