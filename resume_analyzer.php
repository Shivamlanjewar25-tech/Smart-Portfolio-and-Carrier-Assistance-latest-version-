<?php

// =========================================================
// SMART PORTFOLIO & CAREER ASSISTANT
// RESUME ANALYZER
//
// Supports:
// 1. Resume Builder resumes
// 2. Previously uploaded resumes
// 3. PDF resume from computer/device
// 4. DOCX resume from computer/device
//
// IMPORTANT FIX:
// Created Resume fields such as Email, Phone and
// Professional Summary are now checked directly from
// the decoded Resume Builder data instead of trying
// to detect them only with regular expressions.
// =========================================================

session_start();

// =========================================================
// LOGIN PROTECTION
// =========================================================

if (!isset($_SESSION["user_id"])) {

    header("Location: auth/login.php");
    exit();
}

// =========================================================
// DATABASE
// =========================================================

require_once "config/database.php";

$user_id = (int) $_SESSION["user_id"];

// =========================================================
// COMPOSER
// =========================================================

// Composer autoload is required for PDFParser.
$autoload_file = __DIR__ . "/vendor/autoload.php";

if (file_exists($autoload_file)) {

    require_once $autoload_file;
}

// =========================================================
// HELPER FUNCTION
// =========================================================

// Safely display text inside HTML.
function e($value)
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        "UTF-8"
    );
}

// =========================================================
// HELPER FUNCTION
// GET VALUE FROM CREATED RESUME DATA
// =========================================================
//
// This function searches the decoded Resume Builder
// array for a particular field.
//
// It supports:
// email
// email_address
// phone
// phone_number
// summary
// professional_summary
// profile
// objective
// etc.
//
// It also searches nested arrays.
//
// =========================================================

function find_resume_value($data, $possible_keys)
{
    // Make sure data is an array.
    if (!is_array($data)) {
        return "";
    }

    // Search current level first.
    foreach ($possible_keys as $wanted_key) {

        foreach ($data as $actual_key => $value) {

            if (
                strtolower(trim((string) $actual_key))
                ===
                strtolower(trim((string) $wanted_key))
            ) {

                // If the value is a scalar, return it.
                if (
                    is_string($value) ||
                    is_numeric($value)
                ) {

                    return trim((string) $value);
                }

                // If the value is an array, convert it
                // to readable text.
                if (is_array($value)) {

                    $flattened = [];

                    foreach ($value as $item) {

                        if (
                            is_string($item) ||
                            is_numeric($item)
                        ) {

                            $flattened[] =
                                trim((string) $item);

                        } elseif (is_array($item)) {

                            $flattened[] =
                                implode(
                                    " ",
                                    array_map(
                                        "strval",
                                        $item
                                    )
                                );
                        }
                    }

                    $result =
                        trim(
                            implode(
                                " ",
                                $flattened
                            )
                        );

                    if ($result !== "") {
                        return $result;
                    }
                }
            }
        }
    }

    // If the value was not found at the current level,
    // search nested arrays.
    foreach ($data as $value) {

        if (is_array($value)) {

            $result =
                find_resume_value(
                    $value,
                    $possible_keys
                );

            if ($result !== "") {
                return $result;
            }
        }
    }

    return "";
}

// =========================================================
// HELPER FUNCTION
// VALIDATE PHONE NUMBER
// =========================================================

function valid_phone_value($phone)
{
    if (trim((string) $phone) === "") {
        return false;
    }

    // Keep only digits.
    $digits =
        preg_replace(
            "/\D/",
            "",
            (string) $phone
        );

    // A normal phone number should have
    // at least 10 digits.
    return strlen($digits) >= 10;
}

// =========================================================
// VARIABLES
// =========================================================

$created_resumes = [];

$uploaded_resumes = [];

$selected_name = "";

$analysis = null;

$error_message = "";

// =========================================================
// GET CREATED RESUMES
// =========================================================

$created_sql = "

    SELECT
        id,
        headline,
        summary,
        resume_data,
        created_at

    FROM resumes

    WHERE user_id = ?

    ORDER BY id DESC
";

$created_stmt =
    $conn->prepare(
        $created_sql
    );

if ($created_stmt) {

    $created_stmt->bind_param(
        "i",
        $user_id
    );

    $created_stmt->execute();

    $created_result =
        $created_stmt->get_result();

    while (
        $row =
        $created_result->fetch_assoc()
    ) {

        $created_resumes[] = $row;
    }

    $created_stmt->close();
}

// =========================================================
// GET UPLOADED RESUMES
// =========================================================

$uploaded_sql = "

    SELECT *

    FROM uploaded_resumes

    WHERE user_id = ?

    ORDER BY id DESC
";

$uploaded_stmt =
    $conn->prepare(
        $uploaded_sql
    );

if ($uploaded_stmt) {

    $uploaded_stmt->bind_param(
        "i",
        $user_id
    );

    $uploaded_stmt->execute();

    $uploaded_result =
        $uploaded_stmt->get_result();

    while (
        $row =
        $uploaded_result->fetch_assoc()
    ) {

        $uploaded_resumes[] = $row;
    }

    $uploaded_stmt->close();
}

// =========================================================
// ANALYSIS FUNCTION
// USED FOR:
// Uploaded PDF
// Uploaded DOCX
// Device PDF
// Device DOCX
// =========================================================

function analyze_resume_text($text)
{
    // =====================================================
    // CLEAN TEXT
    // =====================================================

    // Convert multiple spaces/tabs into one space.
    $text =
        preg_replace(
            "/[ \t]+/",
            " ",
            $text
        );

    // Convert multiple new lines into one new line.
    $text =
        preg_replace(
            "/\n+/",
            "\n",
            $text
        );

    $lower =
        strtolower($text);

    // =====================================================
    // DETECT RESUME SECTIONS
    // =====================================================

    $skills =
        preg_match(
            "/\b(skills|technical skills|technical expertise|technologies|technical knowledge)\b/i",
            $text
        );

    $education =
        preg_match(
            "/\b(education|academic qualification|qualifications|degree|b\.?tech|bachelor|master|university|college|academic background)\b/i",
            $text
        );

    $experience =
        preg_match(
            "/\b(experience|work experience|professional experience|employment|internship|internships|work history)\b/i",
            $text
        );

    $projects =
        preg_match(
            "/\b(projects|academic projects|personal projects|project experience|project work)\b/i",
            $text
        );

    $certifications =
        preg_match(
            "/\b(certifications|certificates|certificate|certification)\b/i",
            $text
        );

    $achievements =
        preg_match(
            "/\b(achievements|awards|honors|honours|accomplishments)\b/i",
            $text
        );

    // =====================================================
    // PROFESSIONAL SUMMARY
    // =====================================================

    $professional_summary =
        preg_match(
            "/\b(summary|professional summary|profile|professional profile|objective|career objective|about me|career summary)\b/i",
            $text
        );

    // =====================================================
    // CONTACT INFORMATION
    // =====================================================

    $email_found =
        preg_match(
            "/[A-Z0-9._%+-]+@[A-Z0-9.-]+\.[A-Z]{2,}/i",
            $text
        );

    $phone_found =
        preg_match(
            "/(?:\+?\d[\d\s().-]{8,}\d)/",
            $text
        );

    // =====================================================
    // SCORE
    // =====================================================

    $score = 0;

    // Total checks:
    //
    // Skills
    // Education
    // Experience
    // Projects
    // Certifications
    // Achievements
    // Email
    // Phone
    // Professional Summary
    // Resume text length
    //
    $total = 10;

    if ($skills) {
        $score++;
    }

    if ($education) {
        $score++;
    }

    if ($experience) {
        $score++;
    }

    if ($projects) {
        $score++;
    }

    if ($certifications) {
        $score++;
    }

    if ($achievements) {
        $score++;
    }

    if ($email_found) {
        $score++;
    }

    if ($phone_found) {
        $score++;
    }

    if ($professional_summary) {
        $score++;
    }

    // Resume should contain a useful amount of text.
    if (strlen(trim($text)) >= 500) {
        $score++;
    }

    // Convert score into percentage.
    $percentage =
        (int) round(
            ($score / $total) * 100
        );

    // =====================================================
    // SUGGESTIONS
    // =====================================================

    $suggestions = [];

    if (!$skills) {

        $suggestions[] =
            "Add a clear Skills section with relevant technical and professional skills.";
    }

    if (!$education) {

        $suggestions[] =
            "Add your Education or academic qualification details.";
    }

    if (!$experience) {

        $suggestions[] =
            "Add work experience, internships, or practical experience.";
    }

    if (!$projects) {

        $suggestions[] =
            "Add projects to demonstrate your practical knowledge.";
    }

    if (!$certifications) {

        $suggestions[] =
            "Consider adding relevant certifications.";
    }

    if (!$achievements) {

        $suggestions[] =
            "Add achievements, awards, or other accomplishments if available.";
    }

    if (!$email_found) {

        $suggestions[] =
            "Add a professional email address.";
    }

    if (!$phone_found) {

        $suggestions[] =
            "Add a valid phone number.";
    }

    if (!$professional_summary) {

        $suggestions[] =
            "Add a short professional summary or career objective.";
    }

    if (strlen(trim($text)) < 500) {

        $suggestions[] =
            "Your resume contains limited text. Add more relevant details.";
    }

    if (empty($suggestions)) {

        $suggestions[] =
            "Excellent! Your resume contains the major sections expected in a professional resume.";
    }

    // =====================================================
    // RETURN ANALYSIS
    // =====================================================

    return [

        "score" =>
            $percentage,

        "skills" =>
            (bool) $skills,

        "education" =>
            (bool) $education,

        "experience" =>
            (bool) $experience,

        "projects" =>
            (bool) $projects,

        "certifications" =>
            (bool) $certifications,

        "achievements" =>
            (bool) $achievements,

        "email" =>
            (bool) $email_found,

        "phone" =>
            (bool) $phone_found,

        "professional_summary" =>
            (bool) $professional_summary,

        "suggestions" =>
            $suggestions,

        "text_length" =>
            strlen(trim($text))
    ];
}

// =========================================================
// ANALYZE CREATED RESUME
// =========================================================
//
// IMPORTANT:
// This section is the main FIX.
//
// Instead of checking Email, Phone and Summary only
// through regular expressions on json_encode(),
// we directly read those values from the decoded
// Resume Builder data.
//
// =========================================================

if (
    isset($_GET["created_id"]) &&
    is_numeric($_GET["created_id"])
) {

    $created_id =
        (int) $_GET["created_id"];

    // =====================================================
    // LOAD CREATED RESUME
    // =====================================================

    $sql = "

        SELECT
            id,
            headline,
            summary,
            resume_data,
            created_at

        FROM resumes

        WHERE id = ?

        AND user_id = ?

        LIMIT 1
    ";

    $stmt =
        $conn->prepare($sql);

    if ($stmt) {

        $stmt->bind_param(
            "ii",
            $created_id,
            $user_id
        );

        $stmt->execute();

        $result =
            $stmt->get_result();

        $resume =
            $result->fetch_assoc();

        $stmt->close();

        // =================================================
        // RESUME FOUND
        // =================================================

        if ($resume) {

            $selected_name =
                "Created Resume";

            // =================================================
            // DECODE RESUME JSON DATA
            // =================================================

            $data =
                json_decode(
                    $resume["resume_data"] ?? "{}",
                    true
                );

            if (!is_array($data)) {
                $data = [];
            }

            // =================================================
            // GET ACTUAL CREATED RESUME FIELDS
            // =================================================

            // -------------------------------------------------
            // EMAIL
            // -------------------------------------------------
            //
            // Search multiple possible names so the analyzer
            // can work even if the Resume Builder uses a
            // slightly different field name.
            //
            $created_email =
                find_resume_value(
                    $data,
                    [
                        "email",
                        "email_address",
                        "emailAddress",
                        "user_email",
                        "contact_email"
                    ]
                );

            // -------------------------------------------------
            // PHONE
            // -------------------------------------------------

            $created_phone =
                find_resume_value(
                    $data,
                    [
                        "phone",
                        "phone_number",
                        "phoneNumber",
                        "mobile",
                        "mobile_number",
                        "mobileNumber",
                        "contact_number",
                        "contact_phone"
                    ]
                );

            // -------------------------------------------------
            // PROFESSIONAL SUMMARY
            // -------------------------------------------------

            $created_summary =
                find_resume_value(
                    $data,
                    [
                        "summary",
                        "professional_summary",
                        "professionalSummary",
                        "profile",
                        "professional_profile",
                        "professionalProfile",
                        "objective",
                        "career_objective",
                        "careerObjective",
                        "career_summary",
                        "careerSummary",
                        "about_me",
                        "aboutMe"
                    ]
                );

            // =================================================
            // FALLBACK TO DATABASE SUMMARY COLUMN
            // =================================================

            if (
                $created_summary === "" &&
                !empty($resume["summary"])
            ) {

                $created_summary =
                    trim(
                        (string)
                        $resume["summary"]
                    );
            }

            // =================================================
            // BUILD RESUME TEXT
            // =================================================

            $parts = [];

            // Add headline.
            if (!empty($resume["headline"])) {

                $parts[] =
                    $resume["headline"];
            }

            // Add database summary.
            if (!empty($resume["summary"])) {

                $parts[] =
                    $resume["summary"];
            }

            // Add JSON resume data.
            //
            // This is still useful for detecting:
            // Skills
            // Education
            // Experience
            // Projects
            // Certifications
            // Achievements
            //
            // We are NOT using this JSON text alone
            // for Email / Phone / Summary anymore.
            //
            $parts[] =
                json_encode(
                    $data,
                    JSON_UNESCAPED_UNICODE
                );

            $resume_text =
                implode(
                    "\n",
                    $parts
                );

            // =================================================
            // ANALYZE GENERAL RESUME CONTENT
            // =================================================

            $analysis =
                analyze_resume_text(
                    $resume_text
                );

            // =================================================
            // OVERRIDE CREATED RESUME CONTACT RESULTS
            // =================================================
            //
            // THIS IS THE IMPORTANT FIX.
            //
            // Email is checked directly from resume_data.
            //
            // Phone is checked directly from resume_data.
            //
            // Professional Summary is checked directly
            // from resume_data or the database summary column.
            //
            // =================================================

            // -------------------------------------------------
            // EMAIL
            // -------------------------------------------------

            $created_email_valid = false;

            if ($created_email !== "") {

                // Validate that it looks like an email.
                $created_email_valid =
                    filter_var(
                        $created_email,
                        FILTER_VALIDATE_EMAIL
                    ) !== false;
            }

            // -------------------------------------------------
            // PHONE
            // -------------------------------------------------

            $created_phone_valid =
                valid_phone_value(
                    $created_phone
                );

            // -------------------------------------------------
            // PROFESSIONAL SUMMARY
            // -------------------------------------------------

            $created_summary_valid =
                trim(
                    $created_summary
                ) !== "";

            // =================================================
            // UPDATE ANALYSIS STATUS
            // =================================================

            $analysis["email"] =
                $created_email_valid;

            $analysis["phone"] =
                $created_phone_valid;

            $analysis["professional_summary"] =
                $created_summary_valid;

            // =================================================
            // REBUILD SUGGESTIONS
            // =================================================

            $suggestions = [];

            if (!$analysis["skills"]) {

                $suggestions[] =
                    "Add a clear Skills section with relevant technical and professional skills.";
            }

            if (!$analysis["education"]) {

                $suggestions[] =
                    "Add your Education or academic qualification details.";
            }

            if (!$analysis["experience"]) {

                $suggestions[] =
                    "Add work experience, internships, or practical experience.";
            }

            if (!$analysis["projects"]) {

                $suggestions[] =
                    "Add projects to demonstrate your practical knowledge.";
            }

            if (!$analysis["certifications"]) {

                $suggestions[] =
                    "Consider adding relevant certifications.";
            }

            if (!$analysis["achievements"]) {

                $suggestions[] =
                    "Add achievements, awards, or other accomplishments if available.";
            }

            if (!$analysis["email"]) {

                $suggestions[] =
                    "Add a professional email address.";
            }

            if (!$analysis["phone"]) {

                $suggestions[] =
                    "Add a valid phone number.";
            }

            if (!$analysis["professional_summary"]) {

                $suggestions[] =
                    "Add a short professional summary or career objective.";
            }

            if (
                strlen(
                    trim($resume_text)
                ) < 500
            ) {

                $suggestions[] =
                    "Your resume contains limited text. Add more relevant details.";
            }

            if (empty($suggestions)) {

                $suggestions[] =
                    "Excellent! Your resume contains the major sections expected in a professional resume.";
            }

            // Save updated suggestions.
            $analysis["suggestions"] =
                $suggestions;

            // =================================================
            // RECALCULATE CREATED RESUME SCORE
            // =================================================

            $score = 0;

            $total = 10;

            if ($analysis["skills"]) {
                $score++;
            }

            if ($analysis["education"]) {
                $score++;
            }

            if ($analysis["experience"]) {
                $score++;
            }

            if ($analysis["projects"]) {
                $score++;
            }

            if ($analysis["certifications"]) {
                $score++;
            }

            if ($analysis["achievements"]) {
                $score++;
            }

            if ($analysis["email"]) {
                $score++;
            }

            if ($analysis["phone"]) {
                $score++;
            }

            if ($analysis["professional_summary"]) {
                $score++;
            }

            if (
                strlen(
                    trim($resume_text)
                ) >= 500
            ) {
                $score++;
            }

            $analysis["score"] =
                (int) round(
                    ($score / $total) * 100
                );

            // Mark analysis type.
            $analysis["type"] =
                "created";
        }
    }
}

// =========================================================
// ANALYZE UPLOADED RESUME
// =========================================================
//
// This section is intentionally kept separate from
// Resume Builder analysis.
//
// Uploaded PDF/DOCX resumes continue to use extracted
// text and the original regex-based analyzer.
// =========================================================

if (
    isset($_GET["uploaded_id"]) &&
    is_numeric($_GET["uploaded_id"])
) {

    $uploaded_id =
        (int) $_GET["uploaded_id"];

    $sql = "

        SELECT *

        FROM uploaded_resumes

        WHERE id = ?

        AND user_id = ?

        LIMIT 1
    ";

    $stmt =
        $conn->prepare($sql);

    if ($stmt) {

        $stmt->bind_param(
            "ii",
            $uploaded_id,
            $user_id
        );

        $stmt->execute();

        $result =
            $stmt->get_result();

        $resume =
            $result->fetch_assoc();

        $stmt->close();

        if ($resume) {

            // =================================================
            // ORIGINAL FILE NAME
            // =================================================

            $selected_name =
                $resume["original_name"]
                ??
                $resume["file_name"]
                ??
                "Uploaded Resume";

            // =================================================
            // STORED FILE NAME
            // =================================================

            $stored_name =
                $resume["stored_name"]
                ??
                $resume["stored_file_name"]
                ??
                "";

            if ($stored_name === "") {

                $error_message =
                    "Stored resume filename was not found in the database.";

            } else {

                // =================================================
                // POSSIBLE UPLOAD LOCATIONS
                // =================================================

                $possible_files = [

                    __DIR__
                    . "/upload/uploads/"
                    . $stored_name,

                    __DIR__
                    . "/upload/resume/uploads/"
                    . $stored_name,

                    __DIR__
                    . "/uploads/"
                    . $stored_name,

                    __DIR__
                    . "/upload/resume/"
                    . $stored_name
                ];

                $real_file = "";

                // Find the physical file.
                foreach (
                    $possible_files
                    as $possible
                ) {

                    if (
                        file_exists($possible)
                    ) {

                        $real_file =
                            $possible;

                        break;
                    }
                }

                if ($real_file === "") {

                    $error_message =
                        "The resume record exists, but the physical file could not be found.";

                } else {

                    // =================================================
                    // GET FILE EXTENSION
                    // =================================================

                    $extension =
                        strtolower(
                            pathinfo(
                                $real_file,
                                PATHINFO_EXTENSION
                            )
                        );

                    // =================================================
                    // PDF
                    // =================================================

                    if (
                        $extension === "pdf"
                    ) {

                        if (
                            class_exists(
                                "\\Smalot\\PdfParser\\Parser"
                            )
                        ) {

                            try {

                                $parser =
                                    new \Smalot\PdfParser\Parser();

                                $pdf =
                                    $parser->parseFile(
                                        $real_file
                                    );

                                $resume_text =
                                    $pdf->getText();

                                if (
                                    trim($resume_text) === ""
                                ) {

                                    $error_message =
                                        "The PDF was opened, but no readable text was found.";

                                } else {

                                    $analysis =
                                        analyze_resume_text(
                                            $resume_text
                                        );

                                    $analysis["type"] =
                                        "uploaded";
                                }

                            } catch (
                                Exception $ex
                            ) {

                                $error_message =
                                    "Unable to read the PDF: "
                                    . $ex->getMessage();
                            }

                        } else {

                            $error_message =
                                "PDFParser is not loaded. Check Composer installation.";
                        }

                    // =================================================
                    // DOCX
                    // =================================================

                    } elseif (
                        $extension === "docx"
                    ) {

                        $resume_text = "";

                        $zip =
                            new ZipArchive();

                        if (
                            $zip->open(
                                $real_file
                            ) === true
                        ) {

                            $xml =
                                $zip->getFromName(
                                    "word/document.xml"
                                );

                            $zip->close();

                            if ($xml !== false) {

                                $resume_text =
                                    strip_tags(
                                        str_replace(
                                            [
                                                "</w:p>",
                                                "</w:tr>"
                                            ],
                                            "\n",
                                            $xml
                                        )
                                    );
                            }
                        }

                        if (
                            trim($resume_text) === ""
                        ) {

                            $error_message =
                                "The DOCX file could not be read.";

                        } else {

                            $analysis =
                                analyze_resume_text(
                                    $resume_text
                                );

                            $analysis["type"] =
                                "uploaded";
                        }

                    } else {

                        $error_message =
                            "Only PDF and DOCX files can currently be analyzed.";
                    }
                }
            }
        }
    }
}

// =========================================================
// DEVICE RESUME ANALYSIS
// =========================================================

if (
    $_SERVER["REQUEST_METHOD"] === "POST" &&
    isset($_FILES["device_resume"])
) {

    $file =
        $_FILES["device_resume"];

    // =====================================================
    // CHECK UPLOAD ERROR
    // =====================================================

    if (
        $file["error"] !== UPLOAD_ERR_OK
    ) {

        $error_message =
            "There was a problem uploading the selected file.";

    } else {

        // =====================================================
        // FILE EXTENSION
        // =====================================================

        $extension =
            strtolower(
                pathinfo(
                    $file["name"],
                    PATHINFO_EXTENSION
                )
            );

        // =====================================================
        // ALLOWED FILE TYPES
        // =====================================================

        if (
            !in_array(
                $extension,
                [
                    "pdf",
                    "docx"
                ],
                true
            )
        ) {

            $error_message =
                "Please select a PDF or DOCX resume.";

        } else {

            // =================================================
            // PDF FROM DEVICE
            // =================================================

            if (
                $extension === "pdf"
            ) {

                if (
                    !class_exists(
                        "\\Smalot\\PdfParser\\Parser"
                    )
                ) {

                    $error_message =
                        "PDFParser is not loaded. Make sure Composer was installed inside SmartPortfolio.";

                } else {

                    try {

                        $parser =
                            new \Smalot\PdfParser\Parser();

                        $pdf =
                            $parser->parseFile(
                                $file["tmp_name"]
                            );

                        $resume_text =
                            $pdf->getText();

                        if (
                            trim($resume_text) === ""
                        ) {

                            $error_message =
                                "No readable text was found in this PDF.";

                        } else {

                            $analysis =
                                analyze_resume_text(
                                    $resume_text
                                );

                            $analysis["type"] =
                                "device";

                            $selected_name =
                                $file["name"];
                        }

                    } catch (
                        Exception $ex
                    ) {

                        $error_message =
                            "Could not analyze the PDF: "
                            . $ex->getMessage();
                    }
                }
            }

            // =================================================
            // DOCX FROM DEVICE
            // =================================================

            if (
                $extension === "docx"
            ) {

                $resume_text = "";

                $zip =
                    new ZipArchive();

                if (
                    $zip->open(
                        $file["tmp_name"]
                    ) === true
                ) {

                    $xml =
                        $zip->getFromName(
                            "word/document.xml"
                        );

                    $zip->close();

                    if ($xml !== false) {

                        $resume_text =
                            strip_tags(
                                str_replace(
                                    [
                                        "</w:p>",
                                        "</w:tr>"
                                    ],
                                    "\n",
                                    $xml
                                )
                            );

                        if (
                            trim($resume_text) !== ""
                        ) {

                            $analysis =
                                analyze_resume_text(
                                    $resume_text
                                );

                            $analysis["type"] =
                                "device";

                            $selected_name =
                                $file["name"];

                        } else {

                            $error_message =
                                "No readable text was found in this DOCX file.";
                        }

                    } else {

                        $error_message =
                            "Unable to read the DOCX document.";
                    }

                } else {

                    $error_message =
                        "Unable to open the DOCX document.";
                }
            }
        }
    }
}

?>

<!DOCTYPE html>

<html lang="en">

<head>

<meta charset="UTF-8">

<meta
    name="viewport"
    content="width=device-width, initial-scale=1.0"
>

<title>
    Resume Analyzer | Smart Portfolio
</title>

<style>

/* =========================================================
   GLOBAL
   ========================================================= */

* {
    box-sizing: border-box;
}

body {

    margin: 0;

    font-family:
        Arial,
        Helvetica,
        sans-serif;

    background: #f7f6fc;

    color: #17152b;
}

a {
    text-decoration: none;
}

/* =========================================================
   PAGE
   ========================================================= */

.analyzer-page {

    max-width: 1250px;

    margin: 0 auto;

    padding:
        55px
        35px
        80px;
}

/* =========================================================
   BRAND
   ========================================================= */

.analyzer-brand {

    display: flex;

    align-items: center;

    gap: 14px;

    margin-bottom: 45px;
}

.brand-logo {

    width: 48px;

    height: 48px;

    border-radius: 14px;

    display: flex;

    align-items: center;

    justify-content: center;

    background:
        linear-gradient(
            135deg,
            #6336dc,
            #8659f0
        );

    color: white;

    font-weight: 800;
}

.brand-title {

    font-size: 17px;

    font-weight: 800;
}

.brand-subtitle {

    margin-top: 4px;

    font-size: 10px;

    letter-spacing: 2px;

    color: #8a859c;

    font-weight: 800;
}

/* =========================================================
   INTRO
   ========================================================= */

.eyebrow {

    display: block;

    margin-bottom: 10px;

    font-size: 11px;

    font-weight: 800;

    letter-spacing: 2px;

    color: #7555d1;
}

h1 {

    margin:
        0
        0
        12px;

    font-size: 44px;

    letter-spacing: -1.5px;
}

.description {

    max-width: 700px;

    margin:
        0
        0
        35px;

    color: #77728a;

    line-height: 1.7;

    font-size: 15px;
}

/* =========================================================
   GRID
   ========================================================= */

.main-grid {

    display: grid;

    grid-template-columns:
        1fr
        1fr;

    gap: 25px;
}

/* =========================================================
   CARD
   ========================================================= */

.card {

    background: white;

    border:
        1px solid
        #e8e4f0;

    border-radius: 20px;

    padding: 25px;

    box-shadow:
        0 10px 30px
        rgba(43,28,85,.05);
}

.card h2 {

    margin:
        0
        0
        8px;

    font-size: 23px;
}

.card-description {

    margin:
        0
        0
        25px;

    color: #858096;

    font-size: 13px;
}

/* =========================================================
   SECTION TITLE
   ========================================================= */

.section-title {

    display: flex;

    align-items: center;

    gap: 12px;

    margin:
        25px
        0
        14px;
}

.section-number {

    width: 34px;

    height: 34px;

    border-radius: 10px;

    display: flex;

    align-items: center;

    justify-content: center;

    background: #eee9ff;

    color: #7043db;

    font-size: 11px;

    font-weight: 900;
}

.section-title h3 {

    margin: 0;

    font-size: 15px;
}

/* =========================================================
   RESUME ROW
   ========================================================= */

.resume-row {

    display: flex;

    align-items: center;

    justify-content: space-between;

    gap: 15px;

    padding: 15px;

    margin-bottom: 10px;

    border:
        1px solid
        #eeeaf3;

    border-radius: 13px;

    background: #fcfbff;
}

.resume-info {
    min-width: 0;
}

.resume-name {

    font-size: 14px;

    font-weight: 800;

    word-break: break-word;
}

.resume-date {

    margin-top: 4px;

    font-size: 11px;

    color: #8c8798;
}

.resume-type {

    margin-top: 4px;

    font-size: 10px;

    color: #7555d1;

    font-weight: 800;

    letter-spacing: .5px;
}

/* =========================================================
   BUTTON
   ========================================================= */

.analyze-button {

    display: inline-block;

    padding:
        10px
        15px;

    border: 0;

    border-radius: 10px;

    background:
        linear-gradient(
            135deg,
            #6438dc,
            #8457ed
        );

    color: white;

    font-size: 12px;

    font-weight: 800;

    cursor: pointer;

    white-space: nowrap;
}

.analyze-button:hover {
    opacity: .9;
}

/* =========================================================
   DEVICE UPLOAD
   ========================================================= */

.device-upload {

    margin-top: 30px;

    padding-top: 25px;

    border-top:
        1px solid
        #eeeaf3;
}

.device-upload h3 {

    margin:
        0
        0
        8px;
}

.device-upload p {

    color: #817995;

    line-height: 1.5;

    font-size: 13px;
}

.upload-box {

    border:
        2px dashed
        #dcd3ed;

    border-radius: 16px;

    padding: 25px;

    text-align: center;

    background: #fcfbff;
}

.upload-box input {

    margin-top: 15px;

    max-width: 100%;
}

.device-analyze {
    margin-top: 15px;
}

/* =========================================================
   NOTICE / ERROR
   ========================================================= */

.notice {

    margin-top: 15px;

    padding: 12px;

    background: #f5f1ff;

    border-radius: 10px;

    color: #6046ac;

    font-size: 13px;

    line-height: 1.5;
}

.error {

    margin-bottom: 20px;

    padding:
        14px
        16px;

    border-radius: 12px;

    background: #fee2e2;

    border:
        1px solid
        #fecaca;

    color: #b91c1c;

    font-size: 13px;

    font-weight: 700;
}

/* =========================================================
   ANALYSIS
   ========================================================= */

.score-box {

    text-align: center;

    padding:
        20px
        0
        30px;
}

.score-circle {

    width: 145px;

    height: 145px;

    margin: 0 auto;

    border-radius: 50%;

    display: flex;

    align-items: center;

    justify-content: center;

    background:
        conic-gradient(
            #7043db
            <?php
            echo $analysis
                ? (int) $analysis["score"]
                : 0;
            ?>%,
            #eeeaf5 0
        );
}

.score-inner {

    width: 115px;

    height: 115px;

    border-radius: 50%;

    display: flex;

    align-items: center;

    justify-content: center;

    background: white;

    font-size: 28px;

    font-weight: 900;

    color: #4d318d;
}

.score-label {

    margin-top: 12px;

    color: #77728a;

    font-size: 13px;

    font-weight: 700;
}

/* =========================================================
   METRIC
   ========================================================= */

.metric {

    display: flex;

    align-items: center;

    justify-content: space-between;

    padding: 13px 0;

    border-bottom:
        1px solid
        #eeeaf3;

    font-size: 13px;
}

.metric:last-of-type {
    border-bottom: none;
}

/* =========================================================
   STATUS
   ========================================================= */

.status {

    font-weight: 900;

    padding:
        5px
        10px;

    border-radius: 8px;

    font-size: 11px;
}

/* PRESENT = GREEN */

.status.present {

    color: #15803d;

    background: #dcfce7;

    border:
        1px solid
        #bbf7d0;
}

/* MISSING = RED */

.status.missing {

    color: #dc2626;

    background: #fee2e2;

    border:
        1px solid
        #fecaca;
}

/* =========================================================
   SUGGESTIONS
   ========================================================= */

.suggestions {

    margin-top: 25px;
}

.suggestions h3 {
    margin-bottom: 12px;
}

.suggestion {

    padding: 12px;

    margin-bottom: 8px;

    border-radius: 10px;

    background: #f5f1ff;

    color: #59477f;

    font-size: 12px;

    line-height: 1.5;
}

/* =========================================================
   BACK BUTTON
   ========================================================= */

.back-button {

    display: inline-block;

    margin-top: 20px;

    padding:
        11px
        18px;

    border-radius: 10px;

    background: #eeeafd;

    color: #6046ac;

    font-size: 12px;

    font-weight: 800;

    border:
        1px solid
        #ddd5f5;

    transition: .2s;
}

.back-button:hover {

    background: #e5defb;

    transform: translateY(-1px);
}

/* =========================================================
   GO BACK BUTTON
   ========================================================= */

.go-back-wrapper {

    width: 100%;

    margin-top: 35px;

    padding-top: 25px;

    border-top:
        1px solid
        #e8e4f0;

    text-align: center;
}

.go-back-button {

    display: inline-flex;

    align-items: center;

    justify-content: center;

    gap: 8px;

    padding:
        13px
        24px;

    border-radius: 12px;

    background:
        linear-gradient(
            135deg,
            #17152b,
            #302950
        );

    color: white;

    font-size: 13px;

    font-weight: 800;

    transition: .2s;

    box-shadow:
        0 8px 20px
        rgba(23,21,43,.12);
}

.go-back-button:hover {

    transform: translateY(-2px);

    box-shadow:
        0 12px 25px
        rgba(23,21,43,.18);
}

/* =========================================================
   EMPTY
   ========================================================= */

.empty {

    padding: 25px;

    text-align: center;

    border:
        1px dashed
        #d7d0e6;

    border-radius: 14px;

    color: #858096;

    font-size: 13px;

    line-height: 1.6;
}

/* =========================================================
   RESPONSIVE
   ========================================================= */

@media (max-width: 850px) {

    .main-grid {

        grid-template-columns: 1fr;
    }
}

@media (max-width: 550px) {

    .analyzer-page {

        padding:
            30px
            18px
            60px;
    }

    h1 {
        font-size: 36px;
    }

    .resume-row {

        flex-direction: column;

        align-items: stretch;
    }

    .analyze-button {

        text-align: center;
    }
}

</style>

</head>

<body>

<div class="analyzer-page">

    <!-- =====================================================
         BRAND
         ===================================================== -->

    <div class="analyzer-brand">

        <div class="brand-logo">
            SP
        </div>

        <div>

            <div class="brand-title">
                Smart Portfolio
            </div>

            <div class="brand-subtitle">
                RESUME ANALYZER
            </div>

        </div>

    </div>

    <!-- =====================================================
         INTRO
         ===================================================== -->

    <div class="eyebrow">
        RESUME ANALYSIS
    </div>

    <h1>
        Resume Analyzer
    </h1>

    <p class="description">

        Select a resume created inside Smart Portfolio,
        an uploaded resume, or analyze a resume directly
        from your computer.

    </p>

    <!-- =====================================================
         ERROR
         ===================================================== -->

    <?php if ($error_message !== ""): ?>

        <div class="error">

            <?php
            echo e($error_message);
            ?>

        </div>

    <?php endif; ?>

    <!-- =====================================================
         MAIN GRID
         ===================================================== -->

    <div class="main-grid">

        <!-- =================================================
             LEFT CARD
             ================================================= -->

        <div class="card">

            <h2>
                Select Resume
            </h2>

            <p class="card-description">

                Choose an existing resume or upload one
                from your device.

            </p>

            <!-- =============================================
                 CREATED RESUMES
                 ============================================= -->

            <div class="section-title">

                <div class="section-number">
                    01
                </div>

                <h3>
                    Your Created Resumes
                </h3>

            </div>

            <?php if (!empty($created_resumes)): ?>

                <?php foreach (
                    $created_resumes
                    as $resume
                ): ?>

                    <?php

                    $data =
                        json_decode(
                            $resume["resume_data"] ?? "{}",
                            true
                        );

                    $title =
                        is_array($data)
                        &&
                        !empty($data["resume_title"])
                        ?
                        $data["resume_title"]
                        :
                        "Professional Resume";

                    ?>

                    <div class="resume-row">

                        <div class="resume-info">

                            <div class="resume-name">

                                <?php
                                echo e($title);
                                ?>

                            </div>

                            <div class="resume-date">

                                Created:

                                <?php

                                echo e(
                                    date(
                                        "M d, Y",
                                        strtotime(
                                            $resume["created_at"]
                                        )
                                    )
                                );

                                ?>

                            </div>

                            <div class="resume-type">
                                RESUME BUILDER
                            </div>

                        </div>

                        <a
                            href="?created_id=<?php echo (int) $resume["id"]; ?>"
                            class="analyze-button"
                        >
                            Analyze
                        </a>

                    </div>

                <?php endforeach; ?>

            <?php else: ?>

                <div class="empty">

                    No resumes created yet.

                </div>

            <?php endif; ?>

            <!-- =============================================
                 UPLOADED RESUMES
                 ============================================= -->

            <div class="section-title">

                <div class="section-number">
                    02
                </div>

                <h3>
                    Uploaded Resumes
                </h3>

            </div>

            <?php if (!empty($uploaded_resumes)): ?>

                <?php foreach (
                    $uploaded_resumes
                    as $resume
                ): ?>

                    <?php

                    $file_name =
                        $resume["original_name"]
                        ??
                        $resume["file_name"]
                        ??
                        "Uploaded Resume";

                    ?>

                    <div class="resume-row">

                        <div class="resume-info">

                            <div class="resume-name">

                                <?php
                                echo e($file_name);
                                ?>

                            </div>

                            <div class="resume-date">

                                Uploaded:

                                <?php

                                $date_value =
                                    $resume["uploaded_at"]
                                    ??
                                    $resume["created_at"]
                                    ??
                                    "";

                                if (
                                    $date_value !== ""
                                ) {

                                    echo e(
                                        date(
                                            "M d, Y",
                                            strtotime(
                                                $date_value
                                            )
                                        )
                                    );

                                } else {

                                    echo "Recently";
                                }

                                ?>

                            </div>

                            <div class="resume-type">
                                UPLOADED RESUME
                            </div>

                        </div>

                        <a
                            href="?uploaded_id=<?php echo (int) $resume["id"]; ?>"
                            class="analyze-button"
                        >
                            Analyze
                        </a>

                    </div>

                <?php endforeach; ?>

            <?php else: ?>

                <div class="empty">

                    No uploaded resumes yet.

                </div>

            <?php endif; ?>

            <!-- =============================================
                 DEVICE UPLOAD
                 ============================================= -->

            <div class="device-upload">

                <h3>
                    Analyze Resume From Your Device
                </h3>

                <p>

                    Select a PDF or DOCX resume from your computer.

                </p>

                <form
                    method="POST"
                    enctype="multipart/form-data"
                >

                    <div class="upload-box">

                        <strong>
                            Choose Resume File
                        </strong>

                        <br>

                        <input
                            type="file"
                            name="device_resume"
                            accept=".pdf,.docx"
                            required
                        >

                        <br>

                        <button
                            type="submit"
                            class="analyze-button device-analyze"
                        >

                            Analyze Device Resume

                        </button>

                        <div class="notice">

                            Supported formats:
                            PDF and DOCX.

                        </div>

                    </div>

                </form>

            </div>

        </div>

        <!-- =================================================
             RIGHT CARD
             ================================================= -->

        <div class="card">

            <h2>
                Analysis
            </h2>

            <?php if ($analysis): ?>

                <p class="card-description">

                    Analysis for:

                    <strong>

                        <?php
                        echo e($selected_name);
                        ?>

                    </strong>

                </p>

                <!-- =========================================
                     SCORE
                     ========================================= -->

                <div class="score-box">

                    <div class="score-circle">

                        <div class="score-inner">

                            <?php
                            echo (int) $analysis["score"];
                            ?>%

                        </div>

                    </div>

                    <div class="score-label">

                        Resume Readiness / ATS Score

                    </div>

                </div>

                <!-- =========================================
                     SKILLS
                     ========================================= -->

                <div class="metric">

                    <span>
                        Skills
                    </span>

                    <?php if ($analysis["skills"]): ?>

                        <span class="status present">
                            Present
                        </span>

                    <?php else: ?>

                        <span class="status missing">
                            Missing
                        </span>

                    <?php endif; ?>

                </div>

                <!-- =========================================
                     EDUCATION
                     ========================================= -->

                <div class="metric">

                    <span>
                        Education
                    </span>

                    <?php if ($analysis["education"]): ?>

                        <span class="status present">
                            Present
                        </span>

                    <?php else: ?>

                        <span class="status missing">
                            Missing
                        </span>

                    <?php endif; ?>

                </div>

                <!-- =========================================
                     EXPERIENCE
                     ========================================= -->

                <div class="metric">

                    <span>
                        Experience
                    </span>

                    <?php if ($analysis["experience"]): ?>

                        <span class="status present">
                            Present
                        </span>

                    <?php else: ?>

                        <span class="status missing">
                            Missing
                        </span>

                    <?php endif; ?>

                </div>

                <!-- =========================================
                     PROJECTS
                     ========================================= -->

                <div class="metric">

                    <span>
                        Projects
                    </span>

                    <?php if ($analysis["projects"]): ?>

                        <span class="status present">
                            Present
                        </span>

                    <?php else: ?>

                        <span class="status missing">
                            Missing
                        </span>

                    <?php endif; ?>

                </div>

                <!-- =========================================
                     CERTIFICATIONS
                     ========================================= -->

                <div class="metric">

                    <span>
                        Certifications
                    </span>

                    <?php if ($analysis["certifications"]): ?>

                        <span class="status present">
                            Present
                        </span>

                    <?php else: ?>

                        <span class="status missing">
                            Missing
                        </span>

                    <?php endif; ?>

                </div>

                <!-- =========================================
                     ACHIEVEMENTS
                     ========================================= -->

                <div class="metric">

                    <span>
                        Achievements
                    </span>

                    <?php if ($analysis["achievements"]): ?>

                        <span class="status present">
                            Present
                        </span>

                    <?php else: ?>

                        <span class="status missing">
                            Missing
                        </span>

                    <?php endif; ?>

                </div>

                <!-- =========================================
                     EMAIL
                     ========================================= -->

                <div class="metric">

                    <span>
                        Email
                    </span>

                    <?php if ($analysis["email"]): ?>

                        <span class="status present">
                            Present
                        </span>

                    <?php else: ?>

                        <span class="status missing">
                            Missing
                        </span>

                    <?php endif; ?>

                </div>

                <!-- =========================================
                     PHONE
                     ========================================= -->

                <div class="metric">

                    <span>
                        Phone
                    </span>

                    <?php if ($analysis["phone"]): ?>

                        <span class="status present">
                            Present
                        </span>

                    <?php else: ?>

                        <span class="status missing">
                            Missing
                        </span>

                    <?php endif; ?>

                </div>

                <!-- =========================================
                     PROFESSIONAL SUMMARY
                     ========================================= -->

                <div class="metric">

                    <span>
                        Professional Summary
                    </span>

                    <?php if (
                        $analysis["professional_summary"]
                    ): ?>

                        <span class="status present">
                            Present
                        </span>

                    <?php else: ?>

                        <span class="status missing">
                            Missing
                        </span>

                    <?php endif; ?>

                </div>

                <!-- =========================================
                     SUGGESTIONS
                     ========================================= -->

                <div class="suggestions">

                    <h3>
                        Improvement Suggestions
                    </h3>

                    <?php foreach (
                        $analysis["suggestions"]
                        as $suggestion
                    ): ?>

                        <div class="suggestion">

                            <?php
                            echo e($suggestion);
                            ?>

                        </div>

                    <?php endforeach; ?>

                </div>

                <!-- =========================================
                     ANALYZE ANOTHER
                     ========================================= -->

                <a
                    href="resume_analyzer.php"
                    class="back-button"
                >

                    ← Analyze Another Resume

                </a>

            <?php else: ?>

                <div class="empty">

                    <strong>
                        No resume selected.
                    </strong>

                    <br>
                    <br>

                    Click

                    <b>
                        Analyze
                    </b>

                    beside a resume
                    or upload a resume from your device.

                </div>

            <?php endif; ?>

        </div>

    </div>

    <!-- =====================================================
         GO BACK BUTTON
         ===================================================== -->

    <div class="go-back-wrapper">

        <a
            href="dashboard.php"
            class="go-back-button"
        >

            ← Go Back to Dashboard

        </a>

    </div>

</div>

</body>

</html>