<?php
/**
 * LEGACY: JOB APPLICATION SUBMISSION WITH FILE STORAGE
 * ====================================================
 * 
 * ⚠️ DEPRECATED: This is a legacy endpoint using JSON file storage.
 * ⚠️ MIGRATION: Use php/careers/apply.php which uses database storage
 * 
 * PURPOSE:
 * --------
 * Similar to php/careers/apply.php but stores applications in JSON file
 * instead of database. This was likely the original implementation.
 * 
 * KEY DIFFERENCES FROM careers/apply.php:
 * ---------------------------------------
 * 1. Storage: JSON file (data/career_applications.json) vs database
 * 2. Security: Uses finfo_file() for MIME detection (more thorough)
 * 3. ID Generation: Uses uniqid() vs database auto-increment
 * 4. Language: Error messages in Romanian vs English
 * 5. Permissions: Creates dirs with 0777 (too permissive!)
 * 
 * SECURITY CONCERNS:
 * ------------------
 * 1. FILE PERMISSIONS: 0777 allows anyone to write (should be 0755)
 * 2. RACE CONDITIONS: Concurrent submissions could corrupt JSON
 * 3. NO AUTHENTICATION: Anyone can submit unlimited applications (spam risk)
 * 4. HTMLSPECIALCHARS: Applied to output but data still contains HTML
 * 
 * RECOMMENDATION:
 * ---------------
 * Migrate to database-backed php/careers/apply.php for:
 * - Better concurrency handling
 * - Audit trails (who submitted when)
 * - Query capabilities (search, filter, paginate)
 * - Referential integrity
 */

// Return JSON response header
header('Content-Type: application/json');

// Create uploads directory if it doesn't exist
$uploadDir = '../uploads/cvs/';
if (!file_exists($uploadDir)) {
    mkdir($uploadDir, 0777, true);
}

// Create applications data directory if it doesn't exist
$dataDir = '../data/';
if (!file_exists($dataDir)) {
    mkdir($dataDir, 0777, true);
}

$response = ['success' => false, 'message' => ''];

try {
    // Validate form data
    if (empty($_POST['name']) || empty($_POST['email']) || empty($_POST['phone']) || empty($_POST['position'])) {
        throw new Exception('Toate câmpurile obligatorii trebuie completate.');
    }

    // Validate email
    if (!filter_var($_POST['email'], FILTER_VALIDATE_EMAIL)) {
        throw new Exception('Adresa de email nu este validă.');
    }

    // Validate file upload
    if (!isset($_FILES['cv']) || $_FILES['cv']['error'] !== UPLOAD_ERR_OK) {
        throw new Exception('Te rugăm să încarci un CV valid.');
    }

    $file = $_FILES['cv'];
    $allowedTypes = ['application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'];
    $maxFileSize = 5 * 1024 * 1024; // 5MB

    // Check file type
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);

    if (!in_array($mimeType, $allowedTypes) && !in_array($file['type'], $allowedTypes)) {
        throw new Exception('Tipul de fișier nu este permis. Te rugăm să încarci un fișier PDF sau DOC.');
    }

    // Check file size
    if ($file['size'] > $maxFileSize) {
        throw new Exception('Fișierul este prea mare. Dimensiunea maximă permisă este 5MB.');
    }

    // Generate unique filename
    $fileExtension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $timestamp = time();
    $sanitizedName = preg_replace('/[^a-zA-Z0-9_-]/', '_', $_POST['name']);
    $newFileName = $sanitizedName . '_' . $timestamp . '.' . $fileExtension;
    $uploadPath = $uploadDir . $newFileName;

    // Move uploaded file
    if (!move_uploaded_file($file['tmp_name'], $uploadPath)) {
        throw new Exception('Eroare la încărcarea fișierului. Te rugăm să încerci din nou.');
    }

    // Save application data
    $applicationData = [
        'id' => uniqid(),
        'name' => htmlspecialchars($_POST['name']),
        'email' => htmlspecialchars($_POST['email']),
        'phone' => htmlspecialchars($_POST['phone']),
        'position' => htmlspecialchars($_POST['position']),
        'experience' => isset($_POST['experience']) ? intval($_POST['experience']) : 0,
        'message' => isset($_POST['message']) ? htmlspecialchars($_POST['message']) : '',
        'cv_file' => $newFileName,
        'cv_original_name' => $file['name'],
        'cv_path' => $uploadPath,
        'submitted_date' => date('Y-m-d H:i:s'),
        'status' => 'new'
    ];

    // Load existing applications
    $applicationsFile = $dataDir . 'career_applications.json';
    $applications = [];
    if (file_exists($applicationsFile)) {
        $applications = json_decode(file_get_contents($applicationsFile), true) ?: [];
    }

    // Add new application
    $applications[] = $applicationData;

    // Save to JSON file
    if (!file_put_contents($applicationsFile, json_encode($applications, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE))) {
        throw new Exception('Eroare la salvarea datelor. Te rugăm să încerci din nou.');
    }

    // Send email notification (optional - configure your email settings)
    $to = 'hr@pclab.com'; // Change this to your HR email
    $subject = 'Aplicație nouă pentru poziția: ' . $applicationData['position'];
    $emailMessage = "Aplicație nouă primită:\n\n";
    $emailMessage .= "Nume: " . $applicationData['name'] . "\n";
    $emailMessage .= "Email: " . $applicationData['email'] . "\n";
    $emailMessage .= "Telefon: " . $applicationData['phone'] . "\n";
    $emailMessage .= "Poziție: " . $applicationData['position'] . "\n";
    $emailMessage .= "Experiență: " . $applicationData['experience'] . " ani\n\n";
    $emailMessage .= "Mesaj:\n" . $applicationData['message'] . "\n\n";
    $emailMessage .= "CV: " . $applicationData['cv_original_name'] . "\n";
    $emailMessage .= "Data aplicării: " . $applicationData['submitted_date'];

    $headers = "From: noreply@pclab.com\r\n";
    $headers .= "Reply-To: " . $applicationData['email'] . "\r\n";

    // Uncomment to enable email notifications
    // mail($to, $subject, $emailMessage, $headers);

    $response['success'] = true;
    $response['message'] = 'Aplicația ta a fost trimisă cu succes!';

} catch (Exception $e) {
    $response['success'] = false;
    $response['message'] = $e->getMessage();
}

echo json_encode($response);
?>
