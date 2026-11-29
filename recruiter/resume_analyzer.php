<?php
/* =========================================================
   RECRUITER RESUME ANALYZER

   File:
   recruiter/resume_analyzer.php

   PURPOSE:
   ---------------------------------------------------------
   This page allows a recruiter to analyze the EXACT resume
   selected by a candidate when applying for a job.

   IMPORTANT FIX:
   ---------------------------------------------------------
   The old code selected the candidate's latest uploaded
   resume.

   That was incorrect because one candidate can have:

   1. Uploaded Resume 1
   2. Uploaded Resume 2
   3. Created/Web Resume

   For each application, the applications table stores:

   - resume_type
   - resume_id

   This file now uses those two values to load the EXACT
   resume selected for this application.
========================================================= */


/* =========================================================
   1. START SESSION
========================================================= */

session_start();


/* =========================================================
   2. CHECK RECRUITER LOGIN
========================================================= */

if (!isset($_SESSION["recruiter_id"])) {

    header("Location: ../auth/login.php");
    exit;
}


/* =========================================================
   3. DATABASE CONNECTION
========================================================= */

require_once "../config/database.php";


/* =========================================================
   4. LOAD COMPOSER AUTOLOAD

   Smalot PDF Parser is used for PDF text extraction.
========================================================= */

$autoload = __DIR__ . "/../vendor/autoload.php";

if (file_exists($autoload)) {

    require_once $autoload;
}


/* =========================================================
   5. GET RECRUITER ID
========================================================= */

$recruiter_id = intval($_SESSION["recruiter_id"]);


/* =========================================================
   6. GET APPLICATION ID
========================================================= */

$application_id = intval(
    $_GET["application_id"] ?? 0
);


/* =========================================================
   7. CHECK APPLICATION ID
========================================================= */

if ($application_id <= 0) {

    die("Invalid application ID.");
}


/* =========================================================
   8. HELPER FUNCTION

   Protects HTML output.
========================================================= */

function e($value)
{
    return htmlspecialchars(
        (string)$value,
        ENT_QUOTES,
        "UTF-8"
    );
}


/* =========================================================
   9. LOAD APPLICATION INFORMATION

   IMPORTANT:
   We now also select:

   - applications.resume_type
   - applications.resume_id

   These identify the EXACT resume selected by the
   candidate for this application.
========================================================= */

$application_sql = "

    SELECT

        applications.id AS application_id,

        applications.user_id,

        applications.job_id,

        applications.resume_type,

        applications.resume_id,

        applications.status,

        applications.applied_at,

        users.name AS applicant_name,

        users.email AS applicant_email,

        jobs.job_title,

        jobs.company_name,

        jobs.description AS job_description,

        jobs.required_skills,

        jobs.location

    FROM applications

    INNER JOIN users
        ON applications.user_id = users.id

    INNER JOIN jobs
        ON applications.job_id = jobs.id

    WHERE applications.id = ?

      AND jobs.recruiter_id = ?

    LIMIT 1
";


/* =========================================================
   10. PREPARE APPLICATION QUERY
========================================================= */

$application_stmt = $conn->prepare(
    $application_sql
);


/* =========================================================
   11. CHECK QUERY PREPARATION
========================================================= */

if (!$application_stmt) {

    die(
        "Application query error: " .
        $conn->error
    );
}


/* =========================================================
   12. BIND VALUES

   i = application ID
   i = recruiter ID
========================================================= */

$application_stmt->bind_param(
    "ii",
    $application_id,
    $recruiter_id
);


/* =========================================================
   13. EXECUTE QUERY
========================================================= */

$application_stmt->execute();


/* =========================================================
   14. GET RESULT
========================================================= */

$application_result =
    $application_stmt->get_result();


/* =========================================================
   15. CHECK APPLICATION
========================================================= */

if ($application_result->num_rows === 0) {

    $application_stmt->close();

    die(
        "Application not found or you do not have permission to analyze this candidate."
    );
}


/* =========================================================
   16. STORE APPLICATION DATA
========================================================= */

$application =
    $application_result->fetch_assoc();


/* =========================================================
   17. CLOSE STATEMENT
========================================================= */

$application_stmt->close();


/* =========================================================
   18. GET SELECTED RESUME

   IMPORTANT FIX:
   ---------------------------------------------------------
   DO NOT select latest resume.

   Instead use:

   applications.resume_type
   applications.resume_id

   Example:

   resume_type = uploaded
   resume_id   = 5

   means:

   SELECT uploaded_resumes WHERE id = 5

   OR:

   resume_type = created
   resume_id   = 3

   means:

   SELECT resumes WHERE id = 3
========================================================= */

$resume = null;


/* =========================================================
   19. GET STORED RESUME TYPE
========================================================= */

$resume_type = strtolower(
    trim(
        (string)($application["resume_type"] ?? "")
    )
);


/* =========================================================
   20. GET STORED RESUME ID
========================================================= */

$resume_id = intval(
    $application["resume_id"] ?? 0
);


/* =========================================================
   21. CHECK RESUME INFORMATION
========================================================= */

if ($resume_id <= 0) {

    die(
        "No resume was selected for this application."
    );
}


/* =========================================================
   22. IF SELECTED RESUME IS UPLOADED RESUME
========================================================= */

if ($resume_type === "uploaded") {

    $resume_sql = "

        SELECT

            id,

            file_name,

            stored_file_name,

            file_type,

            file_size,

            uploaded_at

        FROM uploaded_resumes

        WHERE id = ?

          AND user_id = ?

        LIMIT 1
    ";


    /* =====================================================
       PREPARE QUERY
    ===================================================== */

    $resume_stmt = $conn->prepare(
        $resume_sql
    );


    /* =====================================================
       CHECK QUERY
    ===================================================== */

    if (!$resume_stmt) {

        die(
            "Uploaded resume query error: " .
            $conn->error
        );
    }


    /* =====================================================
       BIND:

       i = selected resume ID
       i = candidate user ID
    ===================================================== */

    $resume_stmt->bind_param(
        "ii",
        $resume_id,
        $application["user_id"]
    );


    /* =====================================================
       EXECUTE
    ===================================================== */

    $resume_stmt->execute();


    /* =====================================================
       GET RESULT
    ===================================================== */

    $resume_result =
        $resume_stmt->get_result();


    /* =====================================================
       CHECK RESUME
    ===================================================== */

    if ($resume_result->num_rows === 0) {

        $resume_stmt->close();

        die(
            "The selected uploaded resume was not found."
        );
    }


    /* =====================================================
       STORE RESUME
    ===================================================== */

    $resume =
        $resume_result->fetch_assoc();


    /* =====================================================
       ADD RESUME TYPE
    ===================================================== */

    $resume["selected_resume_type"] =
        "uploaded";


    /* =====================================================
       CLOSE
    ===================================================== */

    $resume_stmt->close();
}


/* =========================================================
   23. IF SELECTED RESUME IS CREATED / WEB RESUME
========================================================= */

elseif ($resume_type === "created") {

    $resume_sql = "

        SELECT

            id,

            resume_type,

            headline,

            summary,

            skills,

            education,

            experience,

            projects,

            certifications,

            phone,

            location,

            linkedin,

            github,

            portfolio_url,

            file_path,

            original_filename,

            created_at

        FROM resumes

        WHERE id = ?

          AND user_id = ?

          AND resume_type = 'created'

        LIMIT 1
    ";


    /* =====================================================
       PREPARE QUERY
    ===================================================== */

    $resume_stmt = $conn->prepare(
        $resume_sql
    );


    /* =====================================================
       CHECK QUERY
    ===================================================== */

    if (!$resume_stmt) {

        die(
            "Created resume query error: " .
            $conn->error
        );
    }


    /* =====================================================
       BIND:

       i = selected resume ID
       i = candidate user ID
    ===================================================== */

    $resume_stmt->bind_param(
        "ii",
        $resume_id,
        $application["user_id"]
    );


    /* =====================================================
       EXECUTE
    ===================================================== */

    $resume_stmt->execute();


    /* =====================================================
       GET RESULT
    ===================================================== */

    $resume_result =
        $resume_stmt->get_result();


    /* =====================================================
       CHECK RESUME
    ===================================================== */

    if ($resume_result->num_rows === 0) {

        $resume_stmt->close();

        die(
            "The selected web resume was not found."
        );
    }


    /* =====================================================
       STORE RESUME
    ===================================================== */

    $resume =
        $resume_result->fetch_assoc();


    /* =====================================================
       ADD RESUME TYPE
    ===================================================== */

    $resume["selected_resume_type"] =
        "created";


    /* =====================================================
       CLOSE
    ===================================================== */

    $resume_stmt->close();
}


/* =========================================================
   24. INVALID RESUME TYPE
========================================================= */

else {

    die(
        "Invalid resume type stored for this application."
    );
}


/* =========================================================
   25. RESUME TEXT ANALYZER FUNCTION

   This function analyzes extracted text.

   Maximum score = 100
========================================================= */

function analyze_resume_text($text)
{

    /* -----------------------------------------------------
       Clean extra spaces and new lines.
    ----------------------------------------------------- */

    $text = trim($text);

    $clean_text = preg_replace(
        '/\s+/',
        ' ',
        $text
    );


    /* -----------------------------------------------------
       Convert text to lowercase.
    ----------------------------------------------------- */

    $lower_text = strtolower(
        $clean_text
    );


    /* =====================================================
       SECTION 1 - SKILLS
    ===================================================== */

    $skills = preg_match(
        '/\b(skills|technical skills|core skills|key skills|technologies)\b/i',
        $clean_text
    );


    /* =====================================================
       SECTION 2 - EDUCATION
    ===================================================== */

    $education = preg_match(
        '/\b(education|academic qualification|qualifications|degree|b\.tech|bachelor|master|university|college)\b/i',
        $clean_text
    );


    /* =====================================================
       SECTION 3 - EXPERIENCE
    ===================================================== */

    $experience = preg_match(
        '/\b(experience|work experience|employment|professional experience|internship|internships)\b/i',
        $clean_text
    );


    /* =====================================================
       SECTION 4 - PROJECTS
    ===================================================== */

    $projects = preg_match(
        '/\b(projects|academic projects|personal projects|project experience)\b/i',
        $clean_text
    );


    /* =====================================================
       SECTION 5 - CERTIFICATIONS
    ===================================================== */

    $certifications = preg_match(
        '/\b(certifications|certificates|courses|training)\b/i',
        $clean_text
    );


    /* =====================================================
       SECTION 6 - ACHIEVEMENTS
    ===================================================== */

    $achievements = preg_match(
        '/\b(achievements|awards|honors|accomplishments)\b/i',
        $clean_text
    );


    /* =====================================================
       SECTION 7 - EMAIL
    ===================================================== */

    $email_found = preg_match(
        '/[A-Z0-9._%+\-]+@[A-Z0-9.\-]+\.[A-Z]{2,}/i',
        $clean_text
    );


    /* =====================================================
       SECTION 8 - PHONE NUMBER
    ===================================================== */

    $phone_found = preg_match(
        '/(\+91[\s\-]?)?[6-9]\d{9}\b/',
        $clean_text
    );


    /* =====================================================
       SECTION 9 - PROFESSIONAL SUMMARY
    ===================================================== */

    $professional_summary = preg_match(
        '/\b(summary|professional summary|profile|career objective|objective|about me)\b/i',
        $clean_text
    );


    /* =====================================================
       SECTION 10 - TEXT LENGTH
    ===================================================== */

    $text_length = strlen(
        trim($text)
    );


    $length_good =
        $text_length >= 500;


    /* =====================================================
       CREATE SCORE
    ===================================================== */

    $total_points = 0;


    if ($skills) {
        $total_points++;
    }

    if ($education) {
        $total_points++;
    }

    if ($experience) {
        $total_points++;
    }

    if ($projects) {
        $total_points++;
    }

    if ($certifications) {
        $total_points++;
    }

    if ($achievements) {
        $total_points++;
    }

    if ($email_found) {
        $total_points++;
    }

    if ($phone_found) {
        $total_points++;
    }

    if ($professional_summary) {
        $total_points++;
    }

    if ($length_good) {
        $total_points++;
    }


    /* =====================================================
       CONVERT TO PERCENTAGE
    ===================================================== */

    $percentage =
        $total_points * 10;


    /* =====================================================
       CREATE SUGGESTIONS
    ===================================================== */

    $suggestions = [];


    if (!$skills) {

        $suggestions[] =
            "Add a clear Skills or Technical Skills section.";
    }


    if (!$education) {

        $suggestions[] =
            "Add your Education or Academic Qualification section.";
    }


    if (!$experience) {

        $suggestions[] =
            "Add Work Experience or Internship details.";
    }


    if (!$projects) {

        $suggestions[] =
            "Add relevant academic or personal projects.";
    }


    if (!$certifications) {

        $suggestions[] =
            "Add relevant certifications, courses, or training.";
    }


    if (!$achievements) {

        $suggestions[] =
            "Add achievements, awards, or accomplishments.";
    }


    if (!$email_found) {

        $suggestions[] =
            "Add a valid email address.";
    }


    if (!$phone_found) {

        $suggestions[] =
            "Add a valid Indian mobile number.";
    }


    if (!$professional_summary) {

        $suggestions[] =
            "Add a professional summary or career objective.";
    }


    if (!$length_good) {

        $suggestions[] =
            "Add more relevant information to make the resume more complete.";
    }


    /* =====================================================
       RETURN ANALYSIS
    ===================================================== */

    return [

        "score" =>
            $percentage,

        "skills" =>
            (bool)$skills,

        "education" =>
            (bool)$education,

        "experience" =>
            (bool)$experience,

        "projects" =>
            (bool)$projects,

        "certifications" =>
            (bool)$certifications,

        "achievements" =>
            (bool)$achievements,

        "email" =>
            (bool)$email_found,

        "phone" =>
            (bool)$phone_found,

        "professional_summary" =>
            (bool)$professional_summary,

        "text_length" =>
            $text_length,

        "suggestions" =>
            $suggestions
    ];
}


/* =========================================================
   26. CHECK THAT THE SELECTED RESUME IS UPLOADED

   The existing PDF/DOCX analyzer works with uploaded files.

   Created/Web Resume is stored as database information,
   not necessarily as an uploaded PDF/DOCX file.

   Therefore this analyzer currently analyzes uploaded
   resumes only.
========================================================= */

if (
    ($resume["selected_resume_type"] ?? "") !== "uploaded"
) {

    die(
        "The selected resume is a Web Resume created using Resume Builder. The current recruiter analyzer analyzes uploaded PDF/DOCX resumes. Please select an uploaded PDF/DOCX resume for Resume Analyzer."
    );
}


/* =========================================================
   27. FIND ACTUAL RESUME FILE
========================================================= */

$stored_name =
    basename(
        $resume["stored_file_name"]
    );


/* =========================================================
   28. POSSIBLE RESUME LOCATIONS

   Current working location:

   SmartPortfolio/upload/uploads/

   Other locations are kept as fallback.
========================================================= */

$possible_files = [

    __DIR__ .
    "/../upload/uploads/" .
    $stored_name,

    __DIR__ .
    "/../upload/resume/uploads/" .
    $stored_name,

    __DIR__ .
    "/../uploads/" .
    $stored_name,

    __DIR__ .
    "/../upload/resume/" .
    $stored_name
];


/* =========================================================
   29. FIND EXISTING FILE
========================================================= */

$resume_path = "";


foreach ($possible_files as $file) {

    if (file_exists($file)) {

        $resume_path = $file;

        break;
    }
}


/* =========================================================
   30. CHECK FILE
========================================================= */

if ($resume_path === "") {

    die(
        "Resume file was not found on the server."
    );
}


/* =========================================================
   31. EXTRACT TEXT FROM RESUME
========================================================= */

$extracted_text = "";


/* =========================================================
   32. GET FILE TYPE
========================================================= */

$file_type =
    strtolower(
        $resume["file_type"]
    );


/* =========================================================
   33. GET FILE EXTENSION
========================================================= */

$file_extension =
    strtolower(
        pathinfo(
            $resume["file_name"],
            PATHINFO_EXTENSION
        )
    );


/* =========================================================
   34. PDF PROCESSING
========================================================= */

if (

    $file_extension === "pdf" ||

    $file_type === "application/pdf"

) {

    /* -----------------------------------------------------
       Check PDF Parser
    ----------------------------------------------------- */

    if (
        class_exists(
            "\Smalot\PdfParser\Parser"
        )
    ) {

        try {

            /* Create parser */

            $parser =
                new \Smalot\PdfParser\Parser();


            /* Parse PDF */

            $pdf =
                $parser->parseFile(
                    $resume_path
                );


            /* Extract text */

            $extracted_text =
                $pdf->getText();

        } catch (Throwable $e) {

            die(
                "Unable to read PDF file: " .
                e($e->getMessage())
            );
        }

    } else {

        die(
            "PDF parser library is not installed. Please install Smalot PDF Parser using Composer."
        );
    }
}


/* =========================================================
   35. DOCX PROCESSING
========================================================= */

elseif (

    $file_extension === "docx" ||

    $file_type ===
    "application/vnd.openxmlformats-officedocument.wordprocessingml.document"

) {

    /* -----------------------------------------------------
       Check ZipArchive
    ----------------------------------------------------- */

    if (!class_exists("ZipArchive")) {

        die(
            "ZipArchive extension is not enabled in PHP."
        );
    }


    /* -----------------------------------------------------
       Create ZIP object
    ----------------------------------------------------- */

    $zip =
        new ZipArchive();


    /* -----------------------------------------------------
       Open DOCX
    ----------------------------------------------------- */

    if (
        $zip->open($resume_path) === true
    ) {

        /* -----------------------------------------------
           Get document XML
        ----------------------------------------------- */

        $xml =
            $zip->getFromName(
                "word/document.xml"
            );


        /* Close ZIP */

        $zip->close();


        /* -----------------------------------------------
           Convert XML to text
        ----------------------------------------------- */

        if ($xml !== false) {

            $xml =
                str_replace(
                    "</w:p>",
                    "\n",
                    $xml
                );


            $xml =
                str_replace(
                    "</w:tr>",
                    "\n",
                    $xml
                );


            /* Remove XML tags */

            $extracted_text =
                strip_tags($xml);


            /* Decode entities */

            $extracted_text =
                html_entity_decode(
                    $extracted_text,
                    ENT_QUOTES | ENT_XML1,
                    "UTF-8"
                );
        }

    } else {

        die(
            "Unable to open DOCX file."
        );
    }
}


/* =========================================================
   36. UNSUPPORTED FILE
========================================================= */

else {

    die(
        "Unsupported resume format. Only PDF and DOCX are supported."
    );
}


/* =========================================================
   37. CHECK EXTRACTED TEXT
========================================================= */

if (
    trim($extracted_text) === ""
) {

    die(
        "No readable text could be extracted from this resume."
    );
}


/* =========================================================
   38. ANALYZE EXTRACTED RESUME
========================================================= */

$analysis =
    analyze_resume_text(
        $extracted_text
    );


/* =========================================================
   39. GET SCORE
========================================================= */

$score =
    intval(
        $analysis["score"]
    );


/* =========================================================
   40. SCORE MESSAGE
========================================================= */

if ($score >= 80) {

    $score_message =
        "Most of the checked resume sections are present.";

} elseif ($score >= 60) {

    $score_message =
        "Several important resume sections are present, but some can be improved.";

} elseif ($score >= 40) {

    $score_message =
        "The resume is missing several sections that can be improved.";

} else {

    $score_message =
        "The resume has many missing or incomplete sections.";
}


/* =========================================================
   41. CHECK ICON
========================================================= */

function check_icon($value)
{
    return $value
        ? "✓"
        : "✗";
}


/* =========================================================
   42. CHECK TEXT
========================================================= */

function check_text($value)
{
    return $value
        ? "Found"
        : "Missing";
}

?>


<!DOCTYPE html>

<html lang="en">

<head>

    <!-- Page character encoding -->
    <meta charset="UTF-8">

    <!-- Responsive design -->
    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <!-- Browser title -->
    <title>
        Resume Analyzer | Smart Portfolio
    </title>


    <style>

        /* =================================================
           BASIC RESET
        ================================================= */

        * {

            margin: 0;

            padding: 0;

            box-sizing: border-box;
        }


        /* =================================================
           BODY
        ================================================= */

        body {

            font-family:
                Arial,
                Helvetica,
                sans-serif;

            background:
                #f4f7fb;

            color:
                #222;
        }


        /* =================================================
           MAIN CONTAINER
        ================================================= */

        .container {

            width:
                92%;

            max-width:
                1150px;

            margin:
                35px auto;
        }


        /* =================================================
           HEADER
        ================================================= */

        .header {

            background:
                white;

            padding:
                25px;

            border-radius:
                12px;

            margin-bottom:
                20px;

            box-shadow:
                0 4px 15px
                rgba(0,0,0,0.08);
        }


        .header h1 {

            margin-bottom:
                8px;
        }


        .header p {

            color:
                #666;
        }


        /* =================================================
           TOP INFORMATION
        ================================================= */

        .candidate-info {

            display:
                grid;

            grid-template-columns:
                repeat(
                    4,
                    1fr
                );

            gap:
                15px;

            margin-bottom:
                20px;
        }


        .info-box {

            background:
                white;

            padding:
                20px;

            border-radius:
                10px;

            box-shadow:
                0 4px 15px
                rgba(0,0,0,0.06);
        }


        .info-box small {

            display:
                block;

            color:
                #777;

            margin-bottom:
                7px;
        }


        .info-box strong {

            font-size:
                15px;
        }


        /* =================================================
           SCORE CARD
        ================================================= */

        .score-card {

            background:
                white;

            padding:
                30px;

            border-radius:
                12px;

            text-align:
                center;

            margin-bottom:
                20px;

            box-shadow:
                0 4px 15px
                rgba(0,0,0,0.08);
        }


        .score-circle {

            width:
                150px;

            height:
                150px;

            border-radius:
                50%;

            margin:
                0 auto 20px;

            display:
                flex;

            align-items:
                center;

            justify-content:
                center;

            background:
                #e8f0ff;

            border:
                12px solid #2563eb;
        }


        .score-circle span {

            font-size:
                36px;

            font-weight:
                bold;

            color:
                #2563eb;
        }


        .score-card h2 {

            margin-bottom:
                10px;
        }


        .score-card p {

            color:
                #666;
        }


        /* =================================================
           ANALYSIS GRID
        ================================================= */

        .analysis-grid {

            display:
                grid;

            grid-template-columns:
                repeat(
                    2,
                    1fr
                );

            gap:
                20px;
        }


        /* =================================================
           CARD
        ================================================= */

        .card {

            background:
                white;

            padding:
                25px;

            border-radius:
                12px;

            box-shadow:
                0 4px 15px
                rgba(0,0,0,0.08);
        }


        .card h2 {

            margin-bottom:
                20px;
        }


        /* =================================================
           CHECK ROW
        ================================================= */

        .check-row {

            display:
                flex;

            align-items:
                center;

            justify-content:
                space-between;

            padding:
                13px 0;

            border-bottom:
                1px solid #eeeeee;
        }


        .check-row:last-child {

            border-bottom:
                none;
        }


        .check-name {

            font-weight:
                600;
        }


        .found {

            color:
                #15803d;

            font-weight:
                bold;
        }


        .missing {

            color:
                #dc2626;

            font-weight:
                bold;
        }


        /* =================================================
           SUGGESTIONS
        ================================================= */

        .suggestion {

            background:
                #fff8e6;

            border-left:
                4px solid #f59e0b;

            padding:
                12px;

            margin-bottom:
                10px;

            border-radius:
                5px;

            color:
                #684d00;
        }


        .no-suggestions {

            background:
                #e8f7ee;

            border-left:
                4px solid #16a34a;

            padding:
                14px;

            border-radius:
                5px;

            color:
                #176b36;
        }


        /* =================================================
           RESUME INFORMATION
        ================================================= */

        .resume-info {

            margin-bottom:
                15px;
        }


        .resume-info strong {

            display:
                block;

            margin-bottom:
                5px;
        }


        .resume-info span {

            color:
                #666;
        }


        /* =================================================
           BUTTONS
        ================================================= */

        .buttons {

            display:
                flex;

            flex-wrap:
                wrap;

            gap:
                12px;

            margin-top:
                20px;
        }


        .btn {

            display:
                inline-block;

            padding:
                11px 18px;

            border-radius:
                7px;

            text-decoration:
                none;

            font-weight:
                bold;

            font-size:
                14px;
        }


        .btn-primary {

            background:
                #2563eb;

            color:
                white;
        }


        .btn-secondary {

            background:
                #64748b;

            color:
                white;
        }


        .btn:hover {

            opacity:
                0.88;
        }


        /* =================================================
           RESPONSIVE DESIGN
        ================================================= */

        @media (max-width: 850px) {

            .candidate-info {

                grid-template-columns:
                    repeat(
                        2,
                        1fr
                    );
            }


            .analysis-grid {

                grid-template-columns:
                    1fr;
            }
        }


        @media (max-width: 550px) {

            .candidate-info {

                grid-template-columns:
                    1fr;
            }
        }

    </style>

</head>


<body>


<div class="container">


    <!-- =================================================
         HEADER
    ================================================= -->

    <div class="header">

        <h1>
            📊 Resume Analyzer
        </h1>

        <p>
            Analyze the candidate's resume and identify
            important sections and improvement areas.
        </p>

    </div>


    <!-- =================================================
         CANDIDATE INFORMATION
    ================================================= -->

    <div class="candidate-info">


        <!-- Candidate Name -->

        <div class="info-box">

            <small>
                Candidate
            </small>

            <strong>

                <?php

                echo e(
                    $application["applicant_name"]
                );

                ?>

            </strong>

        </div>


        <!-- Candidate Email -->

        <div class="info-box">

            <small>
                Email
            </small>

            <strong>

                <?php

                echo e(
                    $application["applicant_email"]
                );

                ?>

            </strong>

        </div>


        <!-- Job -->

        <div class="info-box">

            <small>
                Applied For
            </small>

            <strong>

                <?php

                echo e(
                    $application["job_title"]
                );

                ?>

            </strong>

        </div>


        <!-- Company -->

        <div class="info-box">

            <small>
                Company
            </small>

            <strong>

                <?php

                echo e(
                    $application["company_name"]
                );

                ?>

            </strong>

        </div>


    </div>


    <!-- =================================================
         SCORE
    ================================================= -->

    <div class="score-card">


        <!-- Score Circle -->

        <div class="score-circle">

            <span>

                <?php

                echo $score;

                ?>%

            </span>

        </div>


        <h2>
            Resume Analysis Score
        </h2>


        <p>

            <?php

            echo e(
                $score_message
            );

            ?>

        </p>


    </div>


    <!-- =================================================
         ANALYSIS GRID
    ================================================= -->

    <div class="analysis-grid">


        <!-- =================================================
             CHECKED SECTIONS
        ================================================= -->

        <div class="card">

            <h2>
                🔍 Resume Checks
            </h2>


            <!-- Skills -->

            <div class="check-row">

                <span class="check-name">
                    Skills
                </span>

                <span
                    class="<?php echo $analysis["skills"] ? "found" : "missing"; ?>"
                >

                    <?php

                    echo check_icon(
                        $analysis["skills"]
                    );

                    ?>

                    <?php

                    echo check_text(
                        $analysis["skills"]
                    );

                    ?>

                </span>

            </div>


            <!-- Education -->

            <div class="check-row">

                <span class="check-name">
                    Education
                </span>

                <span
                    class="<?php echo $analysis["education"] ? "found" : "missing"; ?>"
                >

                    <?php

                    echo check_icon(
                        $analysis["education"]
                    );

                    ?>

                    <?php

                    echo check_text(
                        $analysis["education"]
                    );

                    ?>

                </span>

            </div>


            <!-- Experience -->

            <div class="check-row">

                <span class="check-name">
                    Experience
                </span>

                <span
                    class="<?php echo $analysis["experience"] ? "found" : "missing"; ?>"
                >

                    <?php

                    echo check_icon(
                        $analysis["experience"]
                    );

                    ?>

                    <?php

                    echo check_text(
                        $analysis["experience"]
                    );

                    ?>

                </span>

            </div>


            <!-- Projects -->

            <div class="check-row">

                <span class="check-name">
                    Projects
                </span>

                <span
                    class="<?php echo $analysis["projects"] ? "found" : "missing"; ?>"
                >

                    <?php

                    echo check_icon(
                        $analysis["projects"]
                    );

                    ?>

                    <?php

                    echo check_text(
                        $analysis["projects"]
                    );

                    ?>

                </span>

            </div>


            <!-- Certifications -->

            <div class="check-row">

                <span class="check-name">
                    Certifications
                </span>

                <span
                    class="<?php echo $analysis["certifications"] ? "found" : "missing"; ?>"
                >

                    <?php

                    echo check_icon(
                        $analysis["certifications"]
                    );

                    ?>

                    <?php

                    echo check_text(
                        $analysis["certifications"]
                    );

                    ?>

                </span>

            </div>


            <!-- Achievements -->

            <div class="check-row">

                <span class="check-name">
                    Achievements
                </span>

                <span
                    class="<?php echo $analysis["achievements"] ? "found" : "missing"; ?>"
                >

                    <?php

                    echo check_icon(
                        $analysis["achievements"]
                    );

                    ?>

                    <?php

                    echo check_text(
                        $analysis["achievements"]
                    );

                    ?>

                </span>

            </div>


            <!-- Professional Summary -->

            <div class="check-row">

                <span class="check-name">
                    Professional Summary
                </span>

                <span
                    class="<?php echo $analysis["professional_summary"] ? "found" : "missing"; ?>"
                >

                    <?php

                    echo check_icon(
                        $analysis["professional_summary"]
                    );

                    ?>

                    <?php

                    echo check_text(
                        $analysis["professional_summary"]
                    );

                    ?>

                </span>

            </div>


            <!-- Email -->

            <div class="check-row">

                <span class="check-name">
                    Email
                </span>

                <span
                    class="<?php echo $analysis["email"] ? "found" : "missing"; ?>"
                >

                    <?php

                    echo check_icon(
                        $analysis["email"]
                    );

                    ?>

                    <?php

                    echo check_text(
                        $analysis["email"]
                    );

                    ?>

                </span>

            </div>


            <!-- Phone -->

            <div class="check-row">

                <span class="check-name">
                    Phone
                </span>

                <span
                    class="<?php echo $analysis["phone"] ? "found" : "missing"; ?>"
                >

                    <?php

                    echo check_icon(
                        $analysis["phone"]
                    );

                    ?>

                    <?php

                    echo check_text(
                        $analysis["phone"]
                    );

                    ?>

                </span>

            </div>


            <!-- Text Length -->

            <div class="check-row">

                <span class="check-name">
                    Resume Content Length
                </span>

                <span
                    class="<?php echo $analysis["text_length"] >= 500 ? "found" : "missing"; ?>"
                >

                    <?php

                    echo $analysis["text_length"];

                    ?>

                    characters

                </span>

            </div>


        </div>


        <!-- =================================================
             SUGGESTIONS
        ================================================= -->

        <div class="card">

            <h2>
                💡 Suggestions
            </h2>


            <?php if (count($analysis["suggestions"]) > 0): ?>


                <!-- Loop through suggestions -->

                <?php foreach (
                    $analysis["suggestions"]
                    as $suggestion
                ): ?>


                    <div class="suggestion">

                        <?php

                        echo e(
                            $suggestion
                        );

                        ?>

                    </div>


                <?php endforeach; ?>


            <?php else: ?>


                <!-- No missing sections -->

                <div class="no-suggestions">

                    ✓ No major missing sections were detected
                    by the current checks.

                </div>


            <?php endif; ?>


        </div>


    </div>


    <!-- =================================================
         RESUME INFORMATION
    ================================================= -->

    <div
        class="card"
        style="margin-top:20px;"
    >


        <h2>
            📄 Resume Information
        </h2>


        <!-- File Name -->

        <div class="resume-info">

            <strong>
                File Name
            </strong>

            <span>

                <?php

                echo e(
                    $resume["file_name"]
                );

                ?>

            </span>

        </div>


        <!-- File Type -->

        <div class="resume-info">

            <strong>
                File Type
            </strong>

            <span>

                <?php

                echo e(
                    $resume["file_type"]
                );

                ?>

            </span>

        </div>


        <!-- File Size -->

        <div class="resume-info">

            <strong>
                File Size
            </strong>

            <span>

                <?php

                echo number_format(
                    $resume["file_size"] / 1024,
                    2
                );

                ?>

                KB

            </span>

        </div>


        <!-- Uploaded At -->

        <div class="resume-info">

            <strong>
                Uploaded At
            </strong>

            <span>

                <?php

                echo e(
                    $resume["uploaded_at"]
                );

                ?>

            </span>

        </div>


        <!-- =================================================
             ACTION BUTTONS
        ================================================= -->

        <div class="buttons">


            <!-- View Resume -->

            <a
                href="view_resume.php?id=<?php echo intval($resume["id"]); ?>"
                target="_blank"
                class="btn btn-primary"
            >

                👁 View Resume

            </a>


            <!-- Download Resume -->

            <a
                href="view_resume.php?id=<?php echo intval($resume["id"]); ?>&download=1"
                class="btn btn-secondary"
            >

                ⬇ Download Resume

            </a>


            <!-- Back to applicant -->

            <a
                href="applicant.php?id=<?php echo intval($application_id); ?>"
                class="btn btn-secondary"
            >

                ← Back to Applicant

            </a>


            <!-- Back to applications -->

            <a
                href="applications.php"
                class="btn btn-secondary"
            >

                ← Applications

            </a>


        </div>


    </div>


</div>


</body>

</html>