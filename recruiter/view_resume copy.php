<?php
// =========================================================
// SMART PORTFOLIO - RECRUITER VIEW / DOWNLOAD RESUME
// =========================================================

// Start session.
session_start();


// =========================================================
// 1. CHECK RECRUITER LOGIN
// =========================================================

if (!isset($_SESSION["recruiter_id"])) {

    // Send user to common login page.
    header("Location: ../auth/login.php");
    exit;
}


// =========================================================
// 2. DATABASE CONNECTION
// =========================================================

require_once "../config/database.php";


// =========================================================
// 3. GET RECRUITER ID
// =========================================================

$recruiter_id = intval($_SESSION["recruiter_id"]);


// =========================================================
// 4. GET RESUME ID
// =========================================================

// Example:
//
// view_resume.php?id=1
//
// The id is the id from uploaded_resumes table.

$resume_id = intval($_GET["id"] ?? 0);


// Check resume ID.
if ($resume_id <= 0) {

    die("Invalid resume ID.");
}


// =========================================================
// 5. GET RESUME INFORMATION
// =========================================================

// We verify that this resume belongs to a student
// who applied to a job belonging to this recruiter.
//
// Tables:
//
// uploaded_resumes
//       ↓
// users
//       ↓
// applications
//       ↓
// jobs
//
// This prevents one recruiter from accessing
// another recruiter's applicant resume.

$sql = "
    SELECT
        uploaded_resumes.id,
        uploaded_resumes.user_id,
        uploaded_resumes.file_name,
        uploaded_resumes.stored_file_name,
        uploaded_resumes.file_type,
        uploaded_resumes.file_size,

        users.name AS applicant_name

    FROM uploaded_resumes

    INNER JOIN users
        ON uploaded_resumes.user_id = users.id

    INNER JOIN applications
        ON applications.user_id = users.id

    INNER JOIN jobs
        ON applications.job_id = jobs.id

    WHERE uploaded_resumes.id = ?
    AND jobs.recruiter_id = ?

    LIMIT 1
";


// Prepare query.
$stmt = mysqli_prepare($conn, $sql);


// Check query preparation.
if (!$stmt) {

    die("Database error while preparing resume query.");
}


// Bind:
//
// i = resume ID
// i = recruiter ID

mysqli_stmt_bind_param(
    $stmt,
    "ii",
    $resume_id,
    $recruiter_id
);


// Execute query.
mysqli_stmt_execute($stmt);


// Get result.
$result = mysqli_stmt_get_result($stmt);


// Check whether resume exists.
if (!$result || mysqli_num_rows($result) === 0) {

    mysqli_stmt_close($stmt);

    die("Resume not found or you do not have permission to access it.");
}


// Get resume information.
$resume = mysqli_fetch_assoc($result);


// Close statement.
mysqli_stmt_close($stmt);


// =========================================================
// 6. GET STORED FILE NAME
// =========================================================

// This is the actual file name saved inside the uploads folder.

$stored_file_name = basename(
    $resume["stored_file_name"]
);


// =========================================================
// 7. BUILD THE CORRECT FILE PATH
// =========================================================

// Current file:
//
// SmartPortfolio/recruiter/view_resume.php
//
// We need to go:
//
// recruiter
//    ↓
// ..
//    ↓
// SmartPortfolio
//    ↓
// upload
//    ↓
// resume
//    ↓
// uploads
//    ↓
// actual resume file

$file_path =
    dirname(__DIR__) .
    DIRECTORY_SEPARATOR .
    "upload" .
    DIRECTORY_SEPARATOR .
    "resume" .
    DIRECTORY_SEPARATOR .
    "uploads" .
    DIRECTORY_SEPARATOR .
    $stored_file_name;


// =========================================================
// 8. CHECK WHETHER FILE EXISTS
// =========================================================

if (!is_file($file_path)) {

    die(
        "Resume file was not found on the server.<br><br>" .
        "Expected file location:<br>" .
        htmlspecialchars(
            $file_path,
            ENT_QUOTES,
            "UTF-8"
        )
    );
}


// =========================================================
// 9. GET FILE INFORMATION
// =========================================================

$file_size = filesize($file_path);


// Use the MIME type stored in the database.
$file_type = $resume["file_type"];


// If MIME type is empty, detect it automatically.
if (empty($file_type)) {

    if (function_exists("mime_content_type")) {

        $detected_type =
            mime_content_type($file_path);

        if ($detected_type) {

            $file_type = $detected_type;
        }
    }
}


// Final fallback.
if (empty($file_type)) {

    $file_type =
        "application/octet-stream";
}


// =========================================================
// 10. GET DOWNLOAD OPTION
// =========================================================

// If URL contains:
//
// ?download=1
//
// then download the file.
//
// Otherwise open/view it.

$download =
    isset($_GET["download"]) &&
    $_GET["download"] == "1";


// =========================================================
// 11. CLEAR OUTPUT BUFFER
// =========================================================

// Prevent unwanted HTML/text from being sent
// before the PDF file.

while (ob_get_level()) {

    ob_end_clean();
}


// =========================================================
// 12. SEND FILE HEADERS
// =========================================================

header(
    "Content-Type: " . $file_type
);

header(
    "Content-Length: " . $file_size
);


// =========================================================
// 13. VIEW OR DOWNLOAD
// =========================================================

if ($download) {

    // Force download.
    header(
        'Content-Disposition: attachment; filename="' .
        basename($resume["file_name"]) .
        '"'
    );

} else {

    // Open the file in browser.
    header(
        'Content-Disposition: inline; filename="' .
        basename($resume["file_name"]) .
        '"'
    );
}


// =========================================================
// 14. SEND FILE TO BROWSER
// =========================================================

readfile($file_path);

exit;
?>