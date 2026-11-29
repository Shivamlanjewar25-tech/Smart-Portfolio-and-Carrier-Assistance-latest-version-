<?php
// =========================================================
// SMART PORTFOLIO - RECRUITER ATS SCORE
// File: recruiter/ats_score.php
//
// PURPOSE:
// ---------------------------------------------------------
// This page calculates an ATS-style match score between:
//
// 1. Candidate resume
// 2. Job requirements
//
// The score is calculated out of 100.
//
// FEATURES:
// ---------------------------------------------------------
// ✓ Recruiter login protection
// ✓ Application ownership verification
// ✓ Job description comparison
// ✓ Required skills comparison
// ✓ Matched skills
// ✓ Missing skills
// ✓ Resume section checks
// ✓ ATS score out of 100
// ✓ Professional result interface
//
// IMPORTANT:
// ---------------------------------------------------------
// This is SmartPortfolio's own ATS matching algorithm.
// It is NOT a simulation of one particular company's ATS.
// =========================================================


// =========================================================
// 1. START SESSION
// =========================================================

session_start();


// =========================================================
// 2. RECRUITER LOGIN CHECK
// =========================================================

if (!isset($_SESSION["recruiter_id"])) {

    header("Location: ../auth/login.php");
    exit;
}


// =========================================================
// 3. DATABASE CONNECTION
// =========================================================

require_once "../config/database.php";


// =========================================================
// 4. RECRUITER INFORMATION
// =========================================================

$recruiter_id = intval($_SESSION["recruiter_id"]);

$recruiter_name =
    $_SESSION["recruiter_name"] ?? "Recruiter";


// =========================================================
// 5. HELPER FUNCTION
// =========================================================

function e($value)
{
    return htmlspecialchars(
        (string)$value,
        ENT_QUOTES,
        "UTF-8"
    );
}


// =========================================================
// 6. GET APPLICATION ID
// =========================================================
//
// Example:
//
// ats_score.php?application_id=5
// =========================================================

$application_id =
    intval($_GET["application_id"] ?? 0);


// =========================================================
// 7. VALIDATE APPLICATION ID
// =========================================================

if ($application_id <= 0) {

    die("Invalid application ID.");
}


// =========================================================
// 8. GET APPLICATION + JOB + CANDIDATE
// =========================================================
//
// IMPORTANT:
//
// jobs.recruiter_id = recruiter_id
//
// This prevents one recruiter from analyzing
// another recruiter's candidates.
// =========================================================

$sql = "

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

$stmt = $conn->prepare($sql);


if (!$stmt) {

    die(
        "Database error: " .
        $conn->error
    );
}


$stmt->bind_param(
    "ii",
    $application_id,
    $recruiter_id
);


$stmt->execute();


$result =
    $stmt->get_result();


if ($result->num_rows === 0) {

    die(
        "Application not found or you do not have permission to view it."
    );
}


$application =
    $result->fetch_assoc();


$stmt->close();


// =========================================================
// 9. BASIC APPLICATION INFORMATION
// =========================================================

$applicant_name =
    $application["applicant_name"];

$applicant_email =
    $application["applicant_email"];

$job_title =
    $application["job_title"];

$company_name =
    $application["company_name"];

$job_description =
    $application["job_description"] ?? "";

$required_skills =
    $application["required_skills"] ?? "";


// =========================================================
// 10. RESUME TEXT VARIABLE
// =========================================================

$resume_text = "";

$resume_name = "";

$resume_source = "";


// =========================================================
// 11. GET RESUME TYPE AND ID
// =========================================================

$resume_type =
    $application["resume_type"] ?? "";

$resume_id =
    intval($application["resume_id"] ?? 0);


// =========================================================
// 12. CREATED RESUME
// =========================================================
//
// If the student created a resume inside SmartPortfolio,
// read the resume information from the resumes table.
// =========================================================

if (
    $resume_type === "created"
    &&
    $resume_id > 0
) {

    $resume_sql = "

        SELECT

            id,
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
            original_filename,
            file_path,
            created_at

        FROM resumes

        WHERE id = ?
          AND user_id = ?
          AND resume_type = 'created'

        LIMIT 1
    ";


    $resume_stmt =
        $conn->prepare($resume_sql);


    if ($resume_stmt) {

        $resume_stmt->bind_param(
            "ii",
            $resume_id,
            $application["user_id"]
        );


        $resume_stmt->execute();


        $resume_result =
            $resume_stmt->get_result();


        if ($resume_result->num_rows > 0) {

            $created_resume =
                $resume_result->fetch_assoc();


            // Combine all important resume information.
            $resume_text = implode(
                "\n",
                [

                    $created_resume["headline"] ?? "",

                    $created_resume["summary"] ?? "",

                    $created_resume["skills"] ?? "",

                    $created_resume["education"] ?? "",

                    $created_resume["experience"] ?? "",

                    $created_resume["projects"] ?? "",

                    $created_resume["certifications"] ?? "",

                    $created_resume["phone"] ?? "",

                    $created_resume["location"] ?? "",

                    $created_resume["linkedin"] ?? "",

                    $created_resume["github"] ?? "",

                    $created_resume["portfolio_url"] ?? ""

                ]
            );


            $resume_name =
                $created_resume["original_filename"]
                ??
                "Created Resume";


            $resume_source =
                "Created Resume";
        }


        $resume_stmt->close();
    }
}


// =========================================================
// 13. UPLOADED RESUME
// =========================================================
//
// Different versions of the project may use slightly
// different column names.
//
// Therefore we use SELECT * and detect the available
// filename/path fields.
// =========================================================

if (
    $resume_type === "uploaded"
    &&
    $resume_id > 0
    &&
    $resume_text === ""
) {

    $upload_sql = "

        SELECT *

        FROM uploaded_resumes

        WHERE id = ?
          AND user_id = ?

        LIMIT 1
    ";


    $upload_stmt =
        $conn->prepare($upload_sql);


    if ($upload_stmt) {

        $upload_stmt->bind_param(
            "ii",
            $resume_id,
            $application["user_id"]
        );


        $upload_stmt->execute();


        $upload_result =
            $upload_stmt->get_result();


        if ($upload_result->num_rows > 0) {

            $uploaded_resume =
                $upload_result->fetch_assoc();


            // -------------------------------------------------
            // Find original filename.
            // -------------------------------------------------

            $possible_name_fields = [

                "original_name",
                "file_name",
                "original_filename"

            ];


            foreach (
                $possible_name_fields
                as $field
            ) {

                if (
                    isset($uploaded_resume[$field])
                    &&
                    $uploaded_resume[$field] !== ""
                ) {

                    $resume_name =
                        $uploaded_resume[$field];

                    break;
                }
            }


            // -------------------------------------------------
            // Find stored filename.
            // -------------------------------------------------

            $stored_name = "";


            $possible_stored_fields = [

                "stored_name",
                "stored_file_name",
                "filename",
                "stored_filename"

            ];


            foreach (
                $possible_stored_fields
                as $field
            ) {

                if (
                    isset($uploaded_resume[$field])
                    &&
                    $uploaded_resume[$field] !== ""
                ) {

                    $stored_name =
                        $uploaded_resume[$field];

                    break;
                }
            }


            // -------------------------------------------------
            // Find database file path.
            // -------------------------------------------------

            $database_path = "";


            if (
                isset(
                    $uploaded_resume["file_path"]
                )
            ) {

                $database_path =
                    $uploaded_resume["file_path"];
            }


            // -------------------------------------------------
            // Possible physical locations.
            // -------------------------------------------------

            $possible_paths = [];


            if ($database_path !== "") {

                $possible_paths[] =
                    "../" . ltrim(
                        $database_path,
                        "/\\"
                    );
            }


            if ($stored_name !== "") {

                $possible_paths[] =
                    "../upload/resume/uploads/"
                    . $stored_name;


                $possible_paths[] =
                    "../upload/uploads/"
                    . $stored_name;


                $possible_paths[] =
                    "../uploads/"
                    . $stored_name;


                $possible_paths[] =
                    "../upload/resume/"
                    . $stored_name;
            }


            // -------------------------------------------------
            // Remove duplicate paths.
            // -------------------------------------------------

            $possible_paths =
                array_unique(
                    $possible_paths
                );


            // -------------------------------------------------
            // Find the first existing resume file.
            // -------------------------------------------------

            $actual_resume_path = "";


            foreach (
                $possible_paths
                as $path
            ) {

                if (
                    is_file($path)
                ) {

                    $actual_resume_path =
                        $path;

                    break;
                }
            }


            // -------------------------------------------------
            // Extract text from PDF.
            // -------------------------------------------------

            if (
                $actual_resume_path !== ""
                &&
                strtolower(
                    pathinfo(
                        $actual_resume_path,
                        PATHINFO_EXTENSION
                    )
                ) === "pdf"
            ) {

                $autoload =
                    "../vendor/autoload.php";


                if (
                    file_exists($autoload)
                ) {

                    require_once $autoload;


                    try {

                        $parser =
                            new \Smalot\PdfParser\Parser();


                        $pdf =
                            $parser->parseFile(
                                $actual_resume_path
                            );


                        $resume_text =
                            $pdf->getText();

                    }
                    catch (
                        Throwable $e
                    ) {

                        $resume_text = "";
                    }
                }
            }


            // -------------------------------------------------
            // Extract text from DOCX.
            // -------------------------------------------------

            elseif (
                $actual_resume_path !== ""
                &&
                strtolower(
                    pathinfo(
                        $actual_resume_path,
                        PATHINFO_EXTENSION
                    )
                ) === "docx"
            ) {

                if (
                    class_exists("ZipArchive")
                ) {

                    $zip =
                        new ZipArchive();


                    if (
                        $zip->open(
                            $actual_resume_path
                        ) === true
                    ) {

                        $document_xml =
                            $zip->getFromName(
                                "word/document.xml"
                            );


                        if (
                            $document_xml !== false
                        ) {

                            $resume_text =
                                strip_tags(
                                    str_replace(
                                        "</w:p>",
                                        "\n",
                                        $document_xml
                                    )
                                );
                        }


                        $zip->close();
                    }
                }
            }


            // -------------------------------------------------
            // TXT file support.
            // -------------------------------------------------

            elseif (
                $actual_resume_path !== ""
                &&
                strtolower(
                    pathinfo(
                        $actual_resume_path,
                        PATHINFO_EXTENSION
                    )
                ) === "txt"
            ) {

                $resume_text =
                    file_get_contents(
                        $actual_resume_path
                    );
            }


            $resume_source =
                "Uploaded Resume";
        }


        $upload_stmt->close();
    }
}


// =========================================================
// 14. NORMALIZE RESUME TEXT
// =========================================================

$resume_text =
    strtolower(
        trim(
            preg_replace(
                "/\s+/",
                " ",
                $resume_text
            )
        )
    );


// =========================================================
// 15. NORMALIZE JOB INFORMATION
// =========================================================

$job_text =
    strtolower(
        trim(
            $job_description
            . " "
            . $required_skills
        )
    );


// =========================================================
// 16. EXTRACT IMPORTANT KEYWORDS
// =========================================================
//
// We first use the required_skills field.
//
// Example:
//
// PHP, MySQL, JavaScript, HTML, CSS
//
// We also support comma, semicolon and line-separated
// skills.
// =========================================================

$skill_text =
    str_replace(
        [
            ",",
            ";",
            "|",
            "\r",
            "\n"
        ],
        ",",
        strtolower(
            $required_skills
        )
    );


$skill_parts =
    explode(
        ",",
        $skill_text
    );


// =========================================================
// 17. CLEAN SKILLS
// =========================================================

$skills = [];


foreach (
    $skill_parts
    as $skill
) {

    $skill =
        trim($skill);


    // Remove unnecessary symbols.
    $skill =
        preg_replace(
            "/[^a-z0-9+#.\- ]/i",
            "",
            $skill
        );


    // Ignore very short values.
    if (
        strlen($skill) < 2
    ) {

        continue;
    }


    $skills[] =
        $skill;
}


// =========================================================
// 18. REMOVE DUPLICATE SKILLS
// =========================================================

$skills =
    array_values(
        array_unique($skills)
    );


// =========================================================
// 19. IF NO REQUIRED SKILLS EXIST
// =========================================================
//
// We use some common technical keywords from the
// job description as a fallback.
// =========================================================

if (
    count($skills) === 0
) {

    $common_keywords = [

        "php",
        "mysql",
        "javascript",
        "html",
        "css",
        "python",
        "java",
        "c++",
        "c#",
        "react",
        "angular",
        "node.js",
        "node",
        "laravel",
        "sql",
        "mongodb",
        "git",
        "github",
        "api",
        "rest",
        "machine learning",
        "artificial intelligence",
        "data science",
        "tensorflow",
        "pytorch",
        "excel",
        "communication",
        "leadership"

    ];


    foreach (
        $common_keywords
        as $keyword
    ) {

        if (
            strpos(
                $job_text,
                strtolower($keyword)
            ) !== false
        ) {

            $skills[] =
                strtolower($keyword);
        }
    }
}


// =========================================================
// 20. MATCH SKILLS
// =========================================================

$matched_skills = [];

$missing_skills = [];


foreach (
    $skills
    as $skill
) {

    // Escape skill before creating regex.
    $escaped_skill =
        preg_quote(
            $skill,
            "/"
        );


    // Word/phrase matching.
    $pattern =
        "/(?<![a-z0-9])"
        . $escaped_skill
        . "(?![a-z0-9])/i";


    if (
        preg_match(
            $pattern,
            $resume_text
        )
    ) {

        $matched_skills[] =
            $skill;

    }
    else {

        $missing_skills[] =
            $skill;
    }
}


// =========================================================
// 21. CALCULATE SKILL SCORE
// =========================================================
//
// Skills = 60 points.
//
// Example:
//
// 6 required skills
// 5 matched
//
// 5 / 6 * 60 = 50 points
// =========================================================

$skill_score = 0;


if (
    count($skills) > 0
) {

    $skill_score =
        (
            count($matched_skills)
            /
            count($skills)
        )
        * 60;
}


// =========================================================
// 22. CHECK RESUME SECTIONS
// =========================================================
//
// The remaining 40 points are divided into common
// resume sections.
//
// Each section = 5 points.
// =========================================================

$section_checks = [

    "Professional Summary" =>
        [
            "summary",
            "profile",
            "objective",
            "about me"
        ],

    "Skills" =>
        [
            "skills",
            "technical skills",
            "technical skill"
        ],

    "Education" =>
        [
            "education",
            "academic",
            "qualification"
        ],

    "Experience" =>
        [
            "experience",
            "work experience",
            "employment"
        ],

    "Projects" =>
        [
            "projects",
            "project"
        ],

    "Certifications" =>
        [
            "certifications",
            "certificate",
            "certification"
        ],

    "Contact Information" =>
        [
            "email",
            "phone",
            "contact"
        ],

    "Achievements" =>
        [
            "achievements",
            "achievement",
            "awards"
        ]

];


$section_score = 0;

$section_results = [];


foreach (
    $section_checks
    as $section_name =>
    $keywords
) {

    $found = false;


    foreach (
        $keywords
        as $keyword
    ) {

        if (
            strpos(
                $resume_text,
                strtolower($keyword)
            ) !== false
        ) {

            $found = true;

            break;
        }
    }


    if ($found) {

        $section_score += 5;

        $section_results[$section_name] =
            true;

    }
    else {

        $section_results[$section_name] =
            false;
    }
}


// =========================================================
// 23. FINAL ATS SCORE
// =========================================================

$ats_score =
    round(
        $skill_score
        +
        $section_score
    );


// =========================================================
// 24. KEEP SCORE BETWEEN 0 AND 100
// =========================================================

$ats_score =
    max(
        0,
        min(
            100,
            $ats_score
        )
    );


// =========================================================
// 25. SCORE LABEL
// =========================================================

if (
    $ats_score >= 80
) {

    $score_label =
        "Strong Match";

    $score_class =
        "strong";

}
elseif (
    $ats_score >= 60
) {

    $score_label =
        "Good Match";

    $score_class =
        "good";

}
elseif (
    $ats_score >= 40
) {

    $score_label =
        "Partial Match";

    $score_class =
        "average";

}
else {

    $score_label =
        "Low Match";

    $score_class =
        "low";
}


// =========================================================
// 26. GENERATE SUGGESTIONS
// =========================================================

$suggestions = [];


if (
    count($missing_skills) > 0
) {

    $suggestions[] =
        "Review the missing job skills and include the ones the candidate genuinely possesses.";
}


if (
    !$section_results["Professional Summary"]
) {

    $suggestions[] =
        "Add a clear professional summary.";
}


if (
    !$section_results["Skills"]
) {

    $suggestions[] =
        "Add a dedicated Skills section.";
}


if (
    !$section_results["Experience"]
) {

    $suggestions[] =
        "Add relevant work or internship experience.";
}


if (
    !$section_results["Projects"]
) {

    $suggestions[] =
        "Add relevant projects with technologies used.";
}


if (
    !$section_results["Education"]
) {

    $suggestions[] =
        "Add an Education section.";
}


if (
    count($suggestions) === 0
) {

    $suggestions[] =
        "The resume contains the main sections checked by SmartPortfolio.";
}


// =========================================================
// 27. CLOSE DATABASE
// =========================================================

$conn->close();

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
        ATS Score | Smart Portfolio
    </title>


    <style>

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }


        body {

            font-family:
                Arial,
                Helvetica,
                sans-serif;

            background:
                #f5f7fb;

            color:
                #1f2937;
        }


        /* =============================================
           SIDEBAR
        ============================================== */

        .sidebar {

            position: fixed;

            left: 0;
            top: 0;

            width: 240px;

            height: 100vh;

            background:
                #111827;

            color: white;

            padding:
                25px 15px;
        }


        .logo {

            text-align: center;

            font-size: 21px;

            font-weight: bold;

            margin-bottom: 35px;
        }


        .sidebar a {

            display: block;

            text-decoration: none;

            color:
                #d1d5db;

            padding:
                13px 15px;

            margin-bottom: 8px;

            border-radius: 8px;

            transition: 0.2s;
        }


        .sidebar a:hover {

            background:
                #1f2937;

            color:
                white;
        }


        .sidebar a.active {

            background:
                #2563eb;

            color:
                white;
        }


        /* =============================================
           MAIN CONTENT
        ============================================== */

        .main {

            margin-left: 240px;

            padding: 35px;
        }


        .header {

            margin-bottom: 25px;
        }


        .header h1 {

            font-size: 28px;

            margin-bottom: 7px;
        }


        .welcome {

            color:
                #6b7280;
        }


        /* =============================================
           TOP INFORMATION CARD
        ============================================== */

        .candidate-card {

            background:
                white;

            padding: 22px;

            border-radius: 14px;

            box-shadow:
                0 4px 15px
                rgba(0,0,0,0.06);

            margin-bottom: 25px;
        }


        .candidate-card h2 {

            margin-bottom: 10px;
        }


        .candidate-info {

            display: flex;

            flex-wrap: wrap;

            gap: 20px;

            color:
                #6b7280;
        }


        /* =============================================
           SCORE AREA
        ============================================== */

        .score-card {

            background:
                white;

            border-radius: 14px;

            padding: 35px;

            box-shadow:
                0 4px 15px
                rgba(0,0,0,0.06);

            text-align: center;

            margin-bottom: 25px;
        }


        .score-title {

            font-size: 18px;

            color:
                #6b7280;

            margin-bottom: 15px;
        }


        .score {

            font-size: 72px;

            font-weight: bold;

            margin-bottom: 8px;
        }


        .score span {

            font-size: 28px;

            color:
                #6b7280;
        }


        .score.strong {

            color:
                #15803d;
        }


        .score.good {

            color:
                #2563eb;
        }


        .score.average {

            color:
                #d97706;
        }


        .score.low {

            color:
                #dc2626;
        }


        .score-label {

            display: inline-block;

            padding:
                8px 15px;

            border-radius:
                20px;

            background:
                #f3f4f6;

            font-weight: bold;
        }


        /* =============================================
           TWO COLUMN AREA
        ============================================== */

        .grid {

            display: grid;

            grid-template-columns:
                1fr 1fr;

            gap: 25px;

            margin-bottom: 25px;
        }


        .card {

            background:
                white;

            border-radius:
                14px;

            padding: 25px;

            box-shadow:
                0 4px 15px
                rgba(0,0,0,0.06);
        }


        .card h2 {

            margin-bottom: 20px;

            font-size: 19px;
        }


        /* =============================================
           SKILL LIST
        ============================================== */

        .skill-list {

            display: flex;

            flex-wrap: wrap;

            gap: 9px;
        }


        .skill {

            padding:
                7px 11px;

            border-radius:
                20px;

            font-size:
                13px;

            font-weight:
                bold;
        }


        .matched {

            background:
                #dcfce7;

            color:
                #166534;
        }


        .missing {

            background:
                #fee2e2;

            color:
                #991b1b;
        }


        .no-data {

            color:
                #6b7280;
        }


        /* =============================================
           SECTION CHECKS
        ============================================== */

        .section-row {

            display: flex;

            justify-content:
                space-between;

            align-items:
                center;

            padding:
                12px 0;

            border-bottom:
                1px solid #e5e7eb;
        }


        .section-row:last-child {

            border-bottom:
                none;
        }


        .check {

            color:
                #15803d;

            font-weight:
                bold;
        }


        .cross {

            color:
                #dc2626;

            font-weight:
                bold;
        }


        /* =============================================
           SUGGESTIONS
        ============================================== */

        .suggestion {

            padding:
                13px;

            background:
                #f9fafb;

            border-left:
                4px solid #2563eb;

            margin-bottom:
                10px;

            border-radius:
                5px;

            line-height:
                1.5;
        }


        /* =============================================
           BUTTONS
        ============================================== */

        .actions {

            display: flex;

            gap: 10px;

            flex-wrap: wrap;

            margin-top: 25px;
        }


        .btn {

            display: inline-block;

            text-decoration: none;

            padding:
                11px 17px;

            border-radius:
                7px;

            font-size:
                14px;

            font-weight:
                bold;
        }


        .btn-blue {

            background:
                #2563eb;

            color:
                white;
        }


        .btn-dark {

            background:
                #111827;

            color:
                white;
        }


        .btn:hover {

            opacity:
                0.85;
        }


        /* =============================================
           RESPONSIVE
        ============================================== */

        @media (
            max-width: 768px
        ) {

            .sidebar {

                position:
                    relative;

                width:
                    100%;

                height:
                    auto;
            }


            .main {

                margin-left:
                    0;

                padding:
                    20px;
            }


            .grid {

                grid-template-columns:
                    1fr;
            }


            .score {

                font-size:
                    55px;
            }
        }

    </style>

</head>


<body>


    <!-- =================================================
         SIDEBAR
    ================================================== -->

    <div class="sidebar">

        <div class="logo">

            SMART PORTFOLIO

        </div>


        <a href="dashboard.php">

            🏠 Dashboard

        </a>


        <a href="applications.php">

            📋 Applications

        </a>


        <a href="shortlisted.php">

            ⭐ Shortlisted

        </a>


        <a
            href="jobs.php"
            class="active"
        >

            💼 My Jobs

        </a>


        <a href="logout.php">

            🚪 Logout

        </a>

    </div>


    <!-- =================================================
         MAIN CONTENT
    ================================================== -->

    <div class="main">


        <div class="header">

            <h1>

                🎯 ATS Resume Score

            </h1>


            <p class="welcome">

                Welcome,
                <?php echo e($recruiter_name); ?>

            </p>

        </div>


        <!-- =================================================
             CANDIDATE INFORMATION
        ================================================== -->

        <div class="candidate-card">

            <h2>

                <?php echo e($applicant_name); ?>

            </h2>


            <div class="candidate-info">

                <span>

                    📧
                    <?php echo e($applicant_email); ?>

                </span>


                <span>

                    💼
                    <?php echo e($job_title); ?>

                </span>


                <span>

                    🏢
                    <?php echo e($company_name); ?>

                </span>


                <span>

                    📄
                    <?php echo e(
                        $resume_source !== ""
                            ? $resume_source
                            : "Resume"
                    ); ?>

                </span>

            </div>

        </div>


        <!-- =================================================
             ATS SCORE
        ================================================== -->

        <div class="score-card">

            <div class="score-title">

                SmartPortfolio ATS Match Score

            </div>


            <div class="score <?php echo e($score_class); ?>">

                <?php echo $ats_score; ?>

                <span>/100</span>

            </div>


            <div class="score-label">

                <?php echo e($score_label); ?>

            </div>

        </div>


        <!-- =================================================
             MATCHED + MISSING SKILLS
        ================================================== -->

        <div class="grid">


            <!-- MATCHED -->

            <div class="card">

                <h2>

                    ✅ Matched Skills

                </h2>


                <?php if (
                    count($matched_skills) > 0
                ): ?>

                    <div class="skill-list">

                        <?php foreach (
                            $matched_skills
                            as $skill
                        ): ?>

                            <span class="skill matched">

                                ✓
                                <?php echo e($skill); ?>

                            </span>

                        <?php endforeach; ?>

                    </div>

                <?php else: ?>

                    <p class="no-data">

                        No required skills were matched.

                    </p>

                <?php endif; ?>

            </div>


            <!-- MISSING -->

            <div class="card">

                <h2>

                    ❌ Missing Skills

                </h2>


                <?php if (
                    count($missing_skills) > 0
                ): ?>

                    <div class="skill-list">

                        <?php foreach (
                            $missing_skills
                            as $skill
                        ): ?>

                            <span class="skill missing">

                                ✗
                                <?php echo e($skill); ?>

                            </span>

                        <?php endforeach; ?>

                    </div>

                <?php else: ?>

                    <p class="no-data">

                        All listed required skills
                        were found in the resume.

                    </p>

                <?php endif; ?>

            </div>

        </div>


        <!-- =================================================
             RESUME SECTION CHECK
        ================================================== -->

        <div class="card">

            <h2>

                📋 Resume Section Analysis

            </h2>


            <?php foreach (
                $section_results
                as $section_name =>
                $section_found
            ): ?>

                <div class="section-row">


                    <span>

                        <?php echo e(
                            $section_name
                        ); ?>

                    </span>


                    <?php if (
                        $section_found
                    ): ?>

                        <span class="check">

                            ✓ Present

                        </span>

                    <?php else: ?>

                        <span class="cross">

                            ✗ Missing

                        </span>

                    <?php endif; ?>


                </div>

            <?php endforeach; ?>

        </div>


        <!-- =================================================
             SUGGESTIONS
        ================================================== -->

        <div
            class="card"
            style="margin-top:25px;"
        >

            <h2>

                💡 ATS Suggestions

            </h2>


            <?php foreach (
                $suggestions
                as $suggestion
            ): ?>

                <div class="suggestion">

                    <?php echo e(
                        $suggestion
                    ); ?>

                </div>

            <?php endforeach; ?>

        </div>


        <!-- =================================================
             ACTION BUTTONS
        ================================================== -->

        <div class="actions">


            <a
                href="applicant.php?id=<?php echo intval($application_id); ?>"
                class="btn btn-dark"
            >

                ← Back to Applicant

            </a>


            <a
                href="applications.php"
                class="btn btn-blue"
            >

                📋 Applications

            </a>


            <a
                href="shortlisted.php"
                class="btn btn-blue"
            >

                ⭐ Shortlisted

            </a>


        </div>


    </div>


</body>

</html>