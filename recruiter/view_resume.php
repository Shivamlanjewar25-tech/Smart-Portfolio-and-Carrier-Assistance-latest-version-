<?php
// =========================================================
// SMART PORTFOLIO - RECRUITER VIEW / DOWNLOAD RESUME
// File: recruiter/view_resume.php
//
// PURPOSE:
// ---------------------------------------------------------
// This file allows a logged-in recruiter to:
//
// 1. View a candidate's uploaded resume.
// 2. Download a candidate's uploaded resume.
//
// IMPORTANT:
// ---------------------------------------------------------
// The physical resume file is stored in:
//
// SmartPortfolio/upload/uploads/
//
// This file uses the same working file-path logic
// used by the student's my_resumes.php.
// =========================================================


// =========================================================
// 1. START SESSION
// =========================================================

session_start();


// =========================================================
// 2. CHECK RECRUITER LOGIN
// =========================================================
// Only logged-in recruiters can access this page.

if (!isset($_SESSION["recruiter_id"])) {

    header("Location: ../auth/login.php");

    exit;
}


// =========================================================
// 3. DATABASE CONNECTION
// =========================================================

require_once "../config/database.php";


// =========================================================
// 4. GET RECRUITER ID
// =========================================================

$recruiter_id =
    intval($_SESSION["recruiter_id"]);


// =========================================================
// 5. GET RESUME ID
// =========================================================
//
// Example:
//
// view_resume.php?id=5
//
// Here 5 is the ID from uploaded_resumes table.

$resume_id =
    intval($_GET["id"] ?? 0);


// Check whether a valid resume ID was provided.

if ($resume_id <= 0) {

    http_response_code(400);

    exit("Invalid resume ID.");
}


// =========================================================
// 6. FIND RESUME
// =========================================================
//
// We connect:
//
// uploaded_resumes
//        ↓
// users
//        ↓
// applications
//        ↓
// jobs
//
// The important security condition is:
//
// jobs.recruiter_id = logged-in recruiter
//
// This means a recruiter cannot simply change:
//
// view_resume.php?id=10
//
// and access a resume belonging to another recruiter's
// applicant.
// =========================================================

$sql = "
    SELECT

        uploaded_resumes.id,

        uploaded_resumes.user_id,

        uploaded_resumes.file_name,

        uploaded_resumes.stored_file_name,

        uploaded_resumes.file_type,

        uploaded_resumes.file_size,

        uploaded_resumes.uploaded_at,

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


// =========================================================
// 7. PREPARE QUERY
// =========================================================

$stmt =
    $conn->prepare($sql);


// Check whether query preparation succeeded.

if (!$stmt) {

    http_response_code(500);

    exit(
        "Database error while preparing resume query."
    );
}


// =========================================================
// 8. BIND PARAMETERS
// =========================================================
//
// First i = resume ID
// Second i = recruiter ID

$stmt->bind_param(
    "ii",
    $resume_id,
    $recruiter_id
);


// =========================================================
// 9. EXECUTE QUERY
// =========================================================

if (!$stmt->execute()) {

    $stmt->close();

    http_response_code(500);

    exit(
        "Unable to retrieve resume information."
    );
}


// =========================================================
// 10. GET RESULT
// =========================================================

$result =
    $stmt->get_result();


// =========================================================
// 11. CHECK RESUME
// =========================================================

if (!$result || $result->num_rows === 0) {

    $stmt->close();

    http_response_code(404);

    exit(
        "Resume not found or you do not have permission to access it."
    );
}


// =========================================================
// 12. GET RESUME DATA
// =========================================================

$resume =
    $result->fetch_assoc();


// =========================================================
// 13. CLOSE DATABASE STATEMENT
// =========================================================

$stmt->close();


// =========================================================
// 14. GET STORED FILE NAME
// =========================================================
//
// This is the filename/path stored in the database.
//
// Example possible values:
//
// uploads/resume.pdf
// resume.pdf
// somefolder/resume.pdf
//
// The student-side my_resumes.php already cleans this
// value, so we use the same logic here.
// =========================================================

$stored_file_name =
    str_replace(
        "\\",
        "/",
        trim(
            $resume["stored_file_name"]
        )
    );


// =========================================================
// 15. REMOVE OLD UPLOADS PREFIX
// =========================================================
//
// If database contains:
//
// uploads/f7/resume.pdf
//
// this becomes:
//
// f7/resume.pdf
//
// If database already contains:
//
// f7/resume.pdf
//
// it remains:
//
// f7/resume.pdf
// =========================================================

$stored_file_name =
    preg_replace(
        '#^.*?/uploads/#i',
        '',
        $stored_file_name
    );


// =========================================================
// 16. REMOVE PATH TRAVERSAL
// =========================================================
//
// Prevent values such as:
//
// ../../somefile
//
// from being used as a file path.
// =========================================================

$stored_file_name =
    str_replace(
        "..",
        "",
        $stored_file_name
    );


// =========================================================
// 17. BUILD PHYSICAL FILE PATH
// =========================================================
//
// IMPORTANT:
//
// Your working student-side my_resumes.php uses:
//
// SmartPortfolio/
//     upload/
//         uploads/
//
// Therefore we use the SAME path here.
//
// Current file:
//
// SmartPortfolio/recruiter/view_resume.php
//
// dirname(__DIR__) gives:
//
// SmartPortfolio/
//
// Then:
//
// upload/
// uploads/
// actual file
// =========================================================

$file_path =
    dirname(__DIR__)
    . DIRECTORY_SEPARATOR
    . "upload"
    . DIRECTORY_SEPARATOR
    . "uploads"
    . DIRECTORY_SEPARATOR
    . str_replace(
        "/",
        DIRECTORY_SEPARATOR,
        $stored_file_name
    );


// =========================================================
// 18. CHECK WHETHER PHYSICAL FILE EXISTS
// =========================================================

if (!is_file($file_path)) {

    http_response_code(404);

    echo "<h1>Resume file not found</h1>";

    echo "<p>";
    echo "The resume database record exists, ";
    echo "but the actual uploaded file could not be found.";
    echo "</p>";

    echo "<p><strong>Expected file location:</strong></p>";

    echo "<pre>";

    echo htmlspecialchars(
        $file_path,
        ENT_QUOTES,
        "UTF-8"
    );

    echo "</pre>";

    exit;
}


// =========================================================
// 19. GET FILE SIZE
// =========================================================

$file_size =
    filesize($file_path);


// =========================================================
// 20. GET FILE TYPE
// =========================================================
//
// First use the MIME type stored in database.

$file_type =
    trim(
        $resume["file_type"] ?? ""
    );


// =========================================================
// 21. DETECT MIME TYPE IF DATABASE VALUE IS EMPTY
// =========================================================

if (
    empty($file_type)
    &&
    function_exists("mime_content_type")
) {

    $detected_type =
        mime_content_type($file_path);

    if ($detected_type) {

        $file_type =
            $detected_type;
    }
}


// =========================================================
// 22. FINAL MIME TYPE FALLBACK
// =========================================================

if (empty($file_type)) {

    $file_type =
        "application/octet-stream";
}


// =========================================================
// 23. CHECK DOWNLOAD OPTION
// =========================================================
//
// Normal URL:
//
// view_resume.php?id=5
//
// → View in browser
//
// Download URL:
//
// view_resume.php?id=5&download=1
//
// → Download file
// =========================================================

$download =
    isset($_GET["download"])
    &&
    $_GET["download"] === "1";


// =========================================================
// 24. CLEAR OUTPUT BUFFER
// =========================================================
//
// We are sending a PDF/DOC/DOCX file.
// We don't want unwanted HTML/text before the file.

while (ob_get_level()) {

    ob_end_clean();
}


// =========================================================
// 25. SEND CONTENT TYPE
// =========================================================

header(
    "Content-Type: " . $file_type
);


// =========================================================
// 26. SEND FILE SIZE
// =========================================================

header(
    "Content-Length: " . $file_size
);


// =========================================================
// 27. PREVENT MIME TYPE SNIFFING
// =========================================================

header(
    "X-Content-Type-Options: nosniff"
);


// =========================================================
// 28. VIEW OR DOWNLOAD
// =========================================================

if ($download) {

    // -----------------------------------------------------
    // DOWNLOAD FILE
    // -----------------------------------------------------

    header(
        'Content-Disposition: attachment; filename="' .
        basename(
            $resume["file_name"]
        ) .
        '"'
    );

} else {

    // -----------------------------------------------------
    // VIEW FILE IN BROWSER
    // -----------------------------------------------------

    header(
        'Content-Disposition: inline; filename="' .
        basename(
            $resume["file_name"]
        ) .
        '"'
    );
}


// =========================================================
// 29. SEND FILE TO BROWSER
// =========================================================
//
// readfile() reads the physical file and sends its
// contents to the browser.
// =========================================================

readfile(
    $file_path
);


// =========================================================
// 30. STOP SCRIPT
// =========================================================

exit;

?>