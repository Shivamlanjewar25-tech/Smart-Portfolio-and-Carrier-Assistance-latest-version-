<?php

// =========================================================
// DOWNLOAD RESUME AS PDF
// =========================================================

// Start the PHP session.
session_start();


// =========================================================
// LOGIN PROTECTION
// =========================================================

// Check whether the user is logged in.
if (!isset($_SESSION['user_id'])) {

    // Redirect the user to the login page.
    header("Location: ../auth/login.php");

    // Stop the script.
    exit();
}


// =========================================================
// LOAD REQUIRED FILES
// =========================================================

// Load the database connection.
require_once "../config/database.php";

// Load Composer's autoloader.
// Dompdf is installed through Composer.
require_once "../vendor/autoload.php";


// Import the Dompdf classes.
use Dompdf\Dompdf;
use Dompdf\Options;


// =========================================================
// GET USER INFORMATION
// =========================================================

// Get the currently logged-in user's ID.
$user_id = $_SESSION['user_id'];


// Get the resume ID from the URL.
$resume_id = intval($_GET['id'] ?? 0);


// Make sure a valid resume ID was provided.
if ($resume_id <= 0) {

    // Redirect back to the resume list.
    header("Location: my_resumes.php");

    // Stop execution.
    exit();
}


// =========================================================
// GET RESUME FROM DATABASE
// =========================================================

// Find the resume belonging to the logged-in user.
//
// Checking user_id is important because it prevents
// one user from downloading another user's resume.
$sql = "SELECT *
        FROM resumes
        WHERE id = ?
        AND user_id = ?";


// Prepare the database query.
$stmt = $conn->prepare($sql);


// Check whether the query was prepared successfully.
if (!$stmt) {

    die("Database error: " . $conn->error);
}


// Bind the resume ID and user ID.
$stmt->bind_param(
    "ii",
    $resume_id,
    $user_id
);


// Execute the query.
$stmt->execute();


// Get the query result.
$result = $stmt->get_result();


// =========================================================
// CHECK WHETHER RESUME EXISTS
// =========================================================

// If no resume was found, stop the request.
if ($result->num_rows === 0) {

    die("Resume not found.");
}


// Get the resume information.
$resume = $result->fetch_assoc();


// Close the database statement.
$stmt->close();


// =========================================================
// GET USER NAME
// =========================================================

// Get the user's name from the session.
//
// Different projects may use different session variables,
// so we support the common names.
$user_name = $_SESSION['user_name']
    ?? $_SESSION['name']
    ?? $_SESSION['username']
    ?? "Your Name";


// =========================================================
// CLEAN DATA FOR HTML
// =========================================================

// Escape the user's name before placing it inside HTML.
$safe_user_name = htmlspecialchars(
    $user_name,
    ENT_QUOTES,
    'UTF-8'
);


// Escape the professional headline.
$safe_headline = htmlspecialchars(
    $resume['headline'] ?? '',
    ENT_QUOTES,
    'UTF-8'
);


// Escape the summary.
$safe_summary = htmlspecialchars(
    $resume['summary'] ?? '',
    ENT_QUOTES,
    'UTF-8'
);


// Escape phone number.
$safe_phone = htmlspecialchars(
    $resume['phone'] ?? '',
    ENT_QUOTES,
    'UTF-8'
);


// Escape location.
$safe_location = htmlspecialchars(
    $resume['location'] ?? '',
    ENT_QUOTES,
    'UTF-8'
);


// Escape LinkedIn URL.
$safe_linkedin = htmlspecialchars(
    $resume['linkedin'] ?? '',
    ENT_QUOTES,
    'UTF-8'
);


// Escape GitHub URL.
$safe_github = htmlspecialchars(
    $resume['github'] ?? '',
    ENT_QUOTES,
    'UTF-8'
);


// Escape portfolio URL.
$safe_portfolio = htmlspecialchars(
    $resume['portfolio_url'] ?? '',
    ENT_QUOTES,
    'UTF-8'
);


// =========================================================
// BUILD CONTACT INFORMATION
// =========================================================

// Create an empty contact HTML string.
$contact_html = "";


// Add phone number if available.
if (!empty($safe_phone)) {

    $contact_html .= "<span>{$safe_phone}</span>";
}


// Add location if available.
if (!empty($safe_location)) {

    $contact_html .= "<span>{$safe_location}</span>";
}


// Add LinkedIn if available.
if (!empty($safe_linkedin)) {

    $contact_html .=
        '<a href="' . $safe_linkedin . '">LinkedIn</a>';
}


// Add GitHub if available.
if (!empty($safe_github)) {

    $contact_html .=
        '<a href="' . $safe_github . '">GitHub</a>';
}


// Add portfolio if available.
if (!empty($safe_portfolio)) {

    $contact_html .=
        '<a href="' . $safe_portfolio . '">Portfolio</a>';
}


// =========================================================
// CREATE RESUME HTML
// =========================================================

// Create the HTML document that Dompdf will convert into PDF.
$html = '

<!DOCTYPE html>

<html lang="en">

<head>

<meta charset="UTF-8">

<style>

/* =========================================================
   PDF PAGE
   ========================================================= */

@page {

    /* Use standard A4 paper. */
    size: A4;

    /* Set page margins. */
    margin: 18mm 18mm 18mm 18mm;
}


/* =========================================================
   GLOBAL STYLES
   ========================================================= */

body {

    /* Remove browser default margin. */
    margin: 0;

    /* Use a professional resume font. */
    font-family: Arial, Helvetica, sans-serif;

    /* Main text color. */
    color: #1f2937;

    /* White background for the resume. */
    background: #ffffff;

}


/* =========================================================
   RESUME HEADER
   ========================================================= */

.resume-header {

    /* Space below the header. */
    padding-bottom: 16px;

    /* Purple separator line. */
    border-bottom: 2px solid #6d28d9;

    /* Space below separator. */
    margin-bottom: 24px;

}


/* User name. */
.resume-header h1 {

    /* Remove default margin. */
    margin: 0;

    /* Large professional name. */
    font-size: 28px;

    /* Strong name weight. */
    font-weight: bold;

    /* Dark name color. */
    color: #111827;

}


/* Professional headline. */
.resume-header h2 {

    /* Space above headline. */
    margin: 6px 0 12px;

    /* Headline size. */
    font-size: 14px;

    /* Purple headline. */
    color: #6d28d9;

    /* Normal headline weight. */
    font-weight: normal;

}


/* Contact information. */
.contact-line {

    /* Small contact text. */
    font-size: 9.5px;

    /* Contact text color. */
    color: #6b7280;

}


/* Contact items. */
.contact-line span,
.contact-line a {

    /* Add spacing between contact items. */
    margin-right: 14px;

}


/* Links. */
.contact-line a {

    /* Purple link color. */
    color: #6d28d9;

    /* Remove underline. */
    text-decoration: none;

}


/* =========================================================
   RESUME SECTIONS
   ========================================================= */

.resume-section {

    /* Space below each section. */
    margin-bottom: 20px;

}


/* Section heading. */
.resume-section h3 {

    /* Remove default margin. */
    margin: 0 0 8px;

    /* Section heading size. */
    font-size: 11px;

    /* Purple section heading. */
    color: #6d28d9;

    /* Uppercase section heading. */
    text-transform: uppercase;

    /* Letter spacing. */
    letter-spacing: 1px;

    /* Bottom separator. */
    border-bottom: 1px solid #e5e7eb;

    /* Space below heading. */
    padding-bottom: 5px;

}


/* Section paragraph. */
.resume-section p {

    /* Remove default margin. */
    margin: 0;

    /* Resume body text size. */
    font-size: 10px;

    /* Comfortable line spacing. */
    line-height: 1.7;

    /* Body text color. */
    color: #374151;

}


/* =========================================================
   PROFILE BOX
   ========================================================= */

.profile-box {

    /* Light purple background. */
    background: #faf8ff;

    /* Left accent border. */
    border-left: 3px solid #6d28d9;

    /* Inner spacing. */
    padding: 10px 12px;

}


/* =========================================================
   FOOTER
   ========================================================= */

.resume-footer {

    /* Space above footer. */
    margin-top: 30px;

    /* Footer top border. */
    border-top: 1px solid #e5e7eb;

    /* Space above footer text. */
    padding-top: 8px;

    /* Small footer text. */
    font-size: 8px;

    /* Footer color. */
    color: #9ca3af;

    /* Center footer. */
    text-align: center;

}

</style>

</head>


<body>


<!-- =====================================================
     RESUME HEADER
     ===================================================== -->

<div class="resume-header">

    <h1>
        ' . $safe_user_name . '
    </h1>

    <h2>
        ' . $safe_headline . '
    </h2>

    <div class="contact-line">

        ' . $contact_html . '

    </div>

</div>


<!-- =====================================================
     PROFESSIONAL SUMMARY
     ===================================================== -->

';


// Only show the summary section when the user entered one.
if (!empty($safe_summary)) {

    $html .= '

    <div class="resume-section">

        <h3>
            Professional Summary
        </h3>

        <p>
            ' . nl2br($safe_summary) . '
        </p>

    </div>

    ';
}


// =========================================================
// PROFILE SECTION
// =========================================================

// Add a small profile section.
$html .= '

<div class="resume-section">

    <h3>
        Profile
    </h3>

    <div class="profile-box">

        <p>
            Professional profile created using
            Smart Portfolio & Career Assistant.
        </p>

    </div>

</div>


<!-- =====================================================
     FOOTER
     ===================================================== -->

<div class="resume-footer">

    Smart Portfolio & Career Assistant

</div>


</body>

</html>

';


// =========================================================
// CONFIGURE DOMPDF
// =========================================================

// Create Dompdf options.
$options = new Options();


// Enable the HTML5 parser.
$options->set(
    'isHtml5ParserEnabled',
    true
);


// Enable PHP execution inside HTML if ever required.
$options->set(
    'isPhpEnabled',
    false
);


// Create the Dompdf object.
$dompdf = new Dompdf($options);


// =========================================================
// LOAD HTML INTO DOMPDF
// =========================================================

// Give Dompdf our generated resume HTML.
$dompdf->loadHtml($html);


// Set the paper size to A4.
$dompdf->setPaper(
    'A4',
    'portrait'
);


// Render the HTML into a PDF.
$dompdf->render();


// =========================================================
// DOWNLOAD PDF
// =========================================================

// Create a safe filename.
//
// Example:
// Shivam_Lanjewar_Resume.pdf
$file_name = preg_replace(
    '/[^A-Za-z0-9_-]/',
    '_',
    $user_name
);

$file_name .= "_Resume.pdf";


// Send the PDF to the browser as a download.
//
// Attachment = true means the browser downloads the file
// instead of opening it inside the browser.
$dompdf->stream(
    $file_name,
    [
        "Attachment" => true
    ]
);


// Stop the script.
exit();

?>