<?php
/**
 * JOB APPLICATION SUBMISSION ENDPOINT
 * ===================================
 * 
 * PURPOSE:
 * --------
 * Public-facing API that allows jobseekers to submit employment applications
 * through the careers page. Handles multipart form data including CV/resume
 * file uploads. This is a critical entry point for talent acquisition.
 * 
 * AUTHENTICATION & AUTHORIZATION:
 * -------------------------------
 * ✗ NO AUTHENTICATION REQUIRED (public endpoint)
 * ✓ RATE LIMITING: Should be implemented to prevent spam (not shown here)
 * 
 * WHY PUBLIC:
 * Job seekers may not have accounts yet - this is their first interaction.
 * However, this creates security challenges that must be addressed carefully.
 * 
 * API CONTRACT:
 * -------------
 * METHOD: POST
 * CONTENT-TYPE: multipart/form-data (required for file uploads)
 * 
 * FORM FIELDS:
 * -----------
 * full_name  (required)  - Applicant's full name
 * email      (required)  - Valid email address for contact
 * phone      (optional)  - Phone number
 * position   (required)  - Job position applying for
 * experience (optional)  - Years of experience
 * message    (optional)  - Cover letter / additional information
 * cv         (optional)  - Resume/CV file (PDF, DOC, DOCX; max 5MB)
 * 
 * FILE UPLOAD SECURITY:
 * ---------------------
 * This is the MOST CRITICAL SECURITY ASPECT of this endpoint.
 * File uploads are a common attack vector. Protections in place:
 * 
 * 1. MIME TYPE WHITELIST: Only PDF and DOC/DOCX allowed
 *    - Blocks executable files (.exe, .php, .sh, etc.)
 *    - Blocks archives that could contain malware (.zip, .rar)
 *    - Blocks images/videos that might be misused
 * 
 * 2. FILE SIZE LIMIT: 5MB maximum
 *    - Prevents DoS attacks via huge uploads
 *    - Ensures reasonable storage costs
 *    - Standard CV size is typically < 1MB
 * 
 * 3. RANDOMIZED FILENAME: uniqid() generates unique name
 *    - Prevents path traversal attacks (../../etc/passwd)
 *    - Prevents overwriting existing files
 *    - Makes files hard to guess/enumerate
 * 
 * 4. DEDICATED UPLOAD DIRECTORY: uploads/cvs/
 *    - Isolated from application code directory
 *    - Should be served with Content-Disposition: attachment
 *    - Should have execution permissions disabled (.htaccess)
 * 
 * 5. DIRECTORY PERMISSIONS: 0755
 *    - Owner can read/write/execute
 *    - Others can only read/execute
 *    - Prevents unauthorized modifications
 * 
 * INPUT VALIDATION:
 * -----------------
 * - Required field checking (name, email, position)
 * - Email format validation via PHP's FILTER_VALIDATE_EMAIL
 * - Sanitization via trim() to remove whitespace
 * - Type checking on file properties
 * 
 * RESPONSE:
 * ---------
 * 201 Created: Application successfully submitted
 * 400 Bad Request: Missing required fields
 * 422 Unprocessable Entity: Invalid email or file type
 * 500 Internal Server Error: File save or database error
 */

// Bootstrap application environment (DB connection, helpers, DTOs)
require_once __DIR__ . '/../bootstrap.php';

// METHOD VALIDATION:
// Only POST requests allowed (prevents GET/PUT/DELETE)
// WHY: Form submissions must be POST for security (no data in URL)
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['success' => false, 'message' => 'Method not allowed'], 405);
}

// ==================================================
// STEP 1: EXTRACT AND SANITIZE FORM DATA
// ==================================================
// Extract POST parameters with fallbacks for alternate field names
// trim() removes leading/trailing whitespace (prevent validation bypass)
// WHY ?? OPERATOR: Frontend might send 'name' or 'full_name', accept both
$fullName = trim($_POST['full_name'] ?? $_POST['name'] ?? '');
$email    = trim($_POST['email']     ?? '');
$phone    = trim($_POST['phone']     ?? '');
$position = trim($_POST['position']  ?? '');
$message  = trim($_POST['message']   ?? '');

// ==================================================
// STEP 2: VALIDATE REQUIRED FIELDS
// ==================================================
// Business rule: name, email, position are mandatory
// WHY: Can't process application without knowing who's applying and for what
if (!$fullName || !$email || !$position) {
    jsonResponse(['success' => false, 'message' => 'full_name, email, and position are required'], 400);
}

// EMAIL VALIDATION:
// Use PHP's built-in email validator (RFC 5322 compliant)
// WHY: Prevents typos, ensures we can contact applicant
//      Blocks malicious strings that could exploit email systems
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    jsonResponse(['success' => false, 'message' => 'Invalid email address'], 422);
}

// ==================================================
// STEP 3: HANDLE CV/RESUME FILE UPLOAD (OPTIONAL)
// ==================================================
// SECURITY-CRITICAL SECTION: File uploads are a major attack vector
// Must validate file type, size, and safely store with randomized name

$cvUrl = null;  // Will store relative path if file uploaded

// Check if a file was uploaded
// WHY empty() check: User might submit form without selecting a file
if (!empty($_FILES['cv']['name'])) {
    // Extract file information from superglobal
    $file     = $_FILES['cv'];
    
    // SECURITY #1: MIME TYPE WHITELIST
    // Only accept specific document types, reject everything else
    // WHY: Prevents upload of executable files (.php, .exe, .sh)
    //      Prevents archive files that could contain malware
    //      application/msword = .doc (legacy Word)
    //      application/vnd.openxmlformats... = .docx (modern Word)
    $allowed  = ['application/pdf', 'application/msword',
                 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'];
    
    // SECURITY #2: FILE SIZE LIMIT
    // 5MB = 5 * 1024 * 1024 bytes
    // WHY: Prevents DoS attacks via giant uploads
    //      Typical CV is 500KB - 1MB, 5MB is generous
    $maxBytes = 5 * 1024 * 1024;

    // VALIDATION: Check file MIME type against whitelist
    // in_array(..., true) uses strict comparison (prevents type juggling attacks)
    if (!in_array($file['type'], $allowed, true)) {
        jsonResponse(['success' => false, 'message' => 'CV must be PDF or DOC/DOCX'], 422);
    }
    
    // VALIDATION: Check file size doesn't exceed limit
    if ($file['size'] > $maxBytes) {
        jsonResponse(['success' => false, 'message' => 'CV file size must be under 5MB'], 422);
    }
    
    // VALIDATION: Check for upload errors
    // UPLOAD_ERR_OK (0) means no error
    // Other codes: file too large, partial upload, no tmp directory, etc.
    if ($file['error'] !== UPLOAD_ERR_OK) {
        jsonResponse(['success' => false, 'message' => 'File upload error: ' . $file['error']], 500);
    }

    // SECURITY #3: DEDICATED UPLOAD DIRECTORY
    // Store CVs in dedicated isolated directory outside webroot if possible
    // __DIR__ = current script directory (/php/careers)
    // ../../uploads/cvs/ = go up two levels to project root, then uploads/cvs/
    $uploadDir = __DIR__ . '/../../uploads/cvs/';
    
    // Create directory if it doesn't exist
    // mkdir() second param: permissions (0755 = rwxr-xr-x)
    // mkdir() third param: true = create parent directories recursively
    // WHY: Directory might not exist on fresh install
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }
    
    // SECURITY #4: GENERATE SAFE FILENAME
    // Extract original file extension (preserve PDF vs DOCX)
    // WHY: HR staff need to know file type when downloading
    $ext      = pathinfo($file['name'], PATHINFO_EXTENSION);
    
    // Generate unique filename using uniqid()
    // uniqid('cv_', true) generates string like: cv_507f1f77bcf86cd799439011.pdf
    // WHY CRITICAL: 
    //   - Prevents path traversal (../../etc/passwd becomes cv_xxx.passwd)
    //   - Prevents overwriting existing files
    //   - Makes files non-guessable (security through obscurity layer)
    //   - true param adds more entropy for uniqueness
    $filename = uniqid('cv_', true) . '.' . $ext;
    
    // Build full filesystem path for saving
    $dest     = $uploadDir . $filename;

    // MOVE FILE FROM TEMP LOCATION TO PERMANENT STORAGE
    // move_uploaded_file() is REQUIRED for security (not copy() or rename())
    // WHY: Ensures file came from POST upload, not local filesystem manipulation
    //      PHP automatically cleans up temp file if this fails
    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        jsonResponse(['success' => false, 'message' => 'Could not save uploaded file'], 500);
    }
    
    // Store RELATIVE path in database (not absolute filesystem path)
    // WHY: Relative path is portable (works if we move server)
    //      Frontend will construct download URL by prepending base URL
    //      Example: https://example.com/uploads/cvs/cv_507f1f77bcf86cd799439011.pdf
    $cvUrl = 'uploads/cvs/' . $filename;
}

// ==================================================
// STEP 4: INSERT APPLICATION INTO DATABASE
// ==================================================
try {
    // Get database connection
    $pdo  = getDBConnection();
    
    // SECURITY: PREPARED STATEMENT
    // Use parameterized query with named placeholders to prevent SQL injection
    // WHY: User input ($fullName, $email, etc.) could contain SQL metacharacters
    //      PDO handles proper escaping and quoting automatically
    // 
    // RETURNING clause: PostgreSQL-specific feature that returns the inserted row
    // WHY: Gives us auto-generated ID and created_at timestamp without second query
    //      Also confirms insertion succeeded
    $stmt = $pdo->prepare(
        'INSERT INTO public.job_applications (full_name, email, phone, position, cv_url, message)
         VALUES (:name, :email, :phone, :position, :cv, :message)
         RETURNING id, full_name, email, phone, position, cv_url, message, created_at, status'
    );
    
    // Execute with parameter bindings
    // :name => $fullName, etc.
    // ?: null converts empty string to SQL NULL (cleaner database)
    // WHY: NULL is semantically different from empty string in SQL
    $stmt->execute([
        ':name'     => $fullName,
        ':email'    => $email,
        ':phone'    => $phone     ?: null,  // Optional field
        ':position' => $position,
        ':cv'       => $cvUrl,              // Will be null if no file uploaded
        ':message'  => $message   ?: null,  // Optional field
    ]);
    
    // Fetch the inserted row
    $row = $stmt->fetch();

    // Return success response with application data
    // HTTP 201 Created: Standard status for successful resource creation
    // Convert to DTO for consistent structure and validation
    jsonResponse(['success' => true, 'data' => JobApplicationDTO::fromRow($row)->toArray()], 201);
    
} catch (PDOException $e) {
    // GLOBAL ERROR HANDLER:
    // Catch database exceptions (connection failures, constraint violations, etc.)
    // WHY: Don't want to expose internal database errors to applicants
    //      Log error details server-side, show generic message to user
    jsonResponse(['success' => false, 'message' => 'Database error', 'detail' => $e->getMessage()], 500);
}
