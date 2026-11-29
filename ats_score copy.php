<?php

// =========================================================
// SMART PORTFOLIO & CAREER ASSISTANT
// ATS SCORE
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

require_once __DIR__ . "/config/database.php";


// =========================================================
// CURRENT USER
// =========================================================

$user_id = (int) $_SESSION["user_id"];


// =========================================================
// HELPER
// =========================================================

function e($value)
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        "UTF-8"
    );
}


// =========================================================
// VARIABLES
// =========================================================

$created_resumes = [];
$uploaded_resumes = [];

$analysis_done = false;

$selected_resume = "";

$score = 0;

$skills_score = 0;
$keyword_score = 0;
$education_score = 0;
$experience_score = 0;
$project_score = 0;
$section_score = 0;

$suggestions = [];

$error_message = "";


// =========================================================
// ATS ANALYSIS FUNCTION
// =========================================================

function calculateATSScore($text)
{

    $text = strtolower(
        trim(
            preg_replace(
                '/\s+/',
                ' ',
                $text
            )
        )
    );


    // -----------------------------------------------------
    // SKILLS
    // -----------------------------------------------------

    $skills = [

        "php",
        "javascript",
        "html",
        "css",
        "mysql",
        "sql",
        "python",
        "java",
        "c++",
        "react",
        "node",
        "node.js",
        "git",
        "github",
        "excel",
        "communication",
        "leadership",
        "teamwork",
        "machine learning",
        "artificial intelligence",
        "ai",
        "data analysis",
        "figma",
        "bootstrap"

    ];


    $found_skills = 0;


    foreach ($skills as $skill) {

        if (
            strpos(
                $text,
                strtolower($skill)
            ) !== false
        ) {

            $found_skills++;

        }

    }


    $skills_score = min(
        25,
        (int) round(
            ($found_skills / 8) * 25
        )
    );


    // -----------------------------------------------------
    // KEYWORDS
    // -----------------------------------------------------

    $keywords = [

        "developed",
        "managed",
        "created",
        "implemented",
        "designed",
        "improved",
        "built",
        "develop",
        "manage",
        "project",
        "achievement",
        "experience",
        "responsible",
        "optimized",
        "solution"

    ];


    $found_keywords = 0;


    foreach ($keywords as $keyword) {

        if (
            strpos(
                $text,
                $keyword
            ) !== false
        ) {

            $found_keywords++;

        }

    }


    $keyword_score = min(
        15,
        (int) round(
            ($found_keywords / 5) * 15
        )
    );


    // -----------------------------------------------------
    // EDUCATION
    // -----------------------------------------------------

    $education_words = [

        "education",
        "degree",
        "b.tech",
        "btech",
        "bachelor",
        "master",
        "m.tech",
        "mtech",
        "university",
        "college",
        "engineering",
        "computer science",
        "information technology",
        "cgpa"

    ];


    $has_education = false;


    foreach ($education_words as $word) {

        if (
            strpos(
                $text,
                $word
            ) !== false
        ) {

            $has_education = true;
            break;

        }

    }


    $education_score =
        $has_education
            ? 15
            : 0;


    // -----------------------------------------------------
    // EXPERIENCE
    // -----------------------------------------------------

    $experience_words = [

        "experience",
        "internship",
        "intern",
        "developer",
        "employment",
        "worked",
        "work experience",
        "professional experience",
        "job"

    ];


    $has_experience = false;


    foreach ($experience_words as $word) {

        if (
            strpos(
                $text,
                $word
            ) !== false
        ) {

            $has_experience = true;
            break;

        }

    }


    $experience_score =
        $has_experience
            ? 15
            : 0;


    // -----------------------------------------------------
    // PROJECTS
    // -----------------------------------------------------

    $project_words = [

        "project",
        "projects",
        "portfolio",
        "application",
        "website",
        "system",
        "software",
        "developed application"

    ];


    $has_projects = false;


    foreach ($project_words as $word) {

        if (
            strpos(
                $text,
                $word
            ) !== false
        ) {

            $has_projects = true;
            break;

        }

    }


    $project_score =
        $has_projects
            ? 15
            : 0;


    // -----------------------------------------------------
    // STANDARD RESUME SECTIONS
    // -----------------------------------------------------

    $sections = [

        "summary",
        "objective",
        "skills",
        "education",
        "experience",
        "projects",
        "certification",
        "certifications",
        "contact",
        "achievements"

    ];


    $found_sections = 0;


    foreach ($sections as $section) {

        if (
            strpos(
                $text,
                $section
            ) !== false
        ) {

            $found_sections++;

        }

    }


    $section_score = min(
        15,
        (int) round(
            ($found_sections / 5) * 15
        )
    );


    // -----------------------------------------------------
    // TOTAL SCORE
    // -----------------------------------------------------

    $total =
        $skills_score +
        $keyword_score +
        $education_score +
        $experience_score +
        $project_score +
        $section_score;


    // -----------------------------------------------------
    // SUGGESTIONS
    // -----------------------------------------------------

    $suggestions = [];


    if ($skills_score < 18) {

        $suggestions[] =
            "Add more relevant technical and soft skills.";

    }


    if ($keyword_score < 10) {

        $suggestions[] =
            "Add more job-related keywords and action words.";

    }


    if ($education_score == 0) {

        $suggestions[] =
            "Add a clear Education section.";

    }


    if ($experience_score == 0) {

        $suggestions[] =
            "Add work experience, internship or practical experience.";

    }


    if ($project_score == 0) {

        $suggestions[] =
            "Add projects with technologies, responsibilities and achievements.";

    }


    if ($section_score < 10) {

        $suggestions[] =
            "Use standard resume sections such as Summary, Skills, Education, Experience and Projects.";

    }


    if (strlen($text) < 500) {

        $suggestions[] =
            "Your resume contains very little text. Add more detailed professional information.";

    }


    if (empty($suggestions)) {

        $suggestions[] =
            "Your resume has a good basic ATS structure. Continue improving keywords and measurable achievements.";

    }


    return [

        "total" => min(100, $total),

        "skills" => $skills_score,

        "keywords" => $keyword_score,

        "education" => $education_score,

        "experience" => $experience_score,

        "projects" => $project_score,

        "sections" => $section_score,

        "suggestions" => $suggestions

    ];

}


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

    ORDER BY created_at DESC

";


$created_stmt =
    $conn->prepare($created_sql);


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

        $row["display_title"] =
            "Professional Resume";


        if (
            !empty(
                $row["resume_data"]
            )
        ) {

            $data =
                json_decode(
                    $row["resume_data"],
                    true
                );


            if (
                is_array($data)
                &&
                !empty(
                    $data["resume_title"]
                )
            ) {

                $row["display_title"] =
                    $data["resume_title"];

            }

        }


        $created_resumes[] =
            $row;

    }


    $created_stmt->close();

}


// =========================================================
// GET UPLOADED RESUMES
// =========================================================
//
// This part supports the column names used by your
// resume upload system.
// =========================================================

$uploaded_resumes = [];


$uploaded_sql = "

    SELECT *

    FROM uploaded_resumes

    WHERE user_id = ?

    ORDER BY id DESC

";


$uploaded_stmt =
    $conn->prepare($uploaded_sql);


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

        $uploaded_resumes[] =
            $row;

    }


    $uploaded_stmt->close();

}


// =========================================================
// ANALYZE CREATED RESUME
// =========================================================

if (
    isset($_GET["created_id"])
    &&
    is_numeric($_GET["created_id"])
) {

    $created_id =
        (int) $_GET["created_id"];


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


        if ($resume) {

            $resume_data =
                json_decode(
                    $resume["resume_data"] ?? "{}",
                    true
                );


            if (
                !is_array($resume_data)
            ) {

                $resume_data = [];

            }


            // Build searchable text from
            // every important resume field.

            $text_parts = [];


            $text_parts[] =
                $resume["headline"] ?? "";


            $text_parts[] =
                $resume["summary"] ?? "";


            foreach (
                [
                    "resume_title",
                    "professional_title",
                    "website",
                    "skills",
                    "education",
                    "experience",
                    "projects",
                    "certifications",
                    "achievements"
                ]
                as $key
            ) {

                if (
                    isset(
                        $resume_data[$key]
                    )
                ) {

                    if (
                        is_array(
                            $resume_data[$key]
                        )
                    ) {

                        $text_parts[] =
                            json_encode(
                                $resume_data[$key]
                            );

                    } else {

                        $text_parts[] =
                            (string)
                            $resume_data[$key];

                    }

                }

            }


            $resume_text =
                implode(
                    " ",
                    $text_parts
                );


            $result =
                calculateATSScore(
                    $resume_text
                );


            $score =
                $result["total"];


            $skills_score =
                $result["skills"];


            $keyword_score =
                $result["keywords"];


            $education_score =
                $result["education"];


            $experience_score =
                $result["experience"];


            $project_score =
                $result["projects"];


            $section_score =
                $result["sections"];


            $suggestions =
                $result["suggestions"];


            $selected_resume =
                $resume_data["resume_title"]
                ??
                "Professional Resume";


            $analysis_done = true;

        } else {

            $error_message =
                "Created resume not found.";

        }

    }

}


// =========================================================
// FIND UPLOADED FILE PATH
// =========================================================

function findUploadedFilePath($resume)
{

    $possible_paths = [];


    // -----------------------------------------------------
    // FILE PATH
    // -----------------------------------------------------

    if (
        !empty(
            $resume["file_path"]
        )
    ) {

        $possible_paths[] =
            $resume["file_path"];

    }


    // -----------------------------------------------------
    // STORED NAME
    // -----------------------------------------------------

    $stored_name = "";


    if (
        !empty(
            $resume["stored_name"]
        )
    ) {

        $stored_name =
            $resume["stored_name"];

    }


    if (
        !empty(
            $resume["stored_file_name"]
        )
    ) {

        $stored_name =
            $resume["stored_file_name"];

    }


    // -----------------------------------------------------
    // POSSIBLE UPLOAD LOCATIONS
    // -----------------------------------------------------

    if (
        $stored_name !== ""
    ) {

        $possible_paths[] =
            __DIR__
            . "/upload/resume/uploads/"
            . $stored_name;


        $possible_paths[] =
            __DIR__
            . "/upload/uploads/"
            . $stored_name;


        $possible_paths[] =
            __DIR__
            . "/uploads/"
            . $stored_name;

    }


    // -----------------------------------------------------
    // CHECK PATHS
    // -----------------------------------------------------

    foreach (
        $possible_paths
        as $path
    ) {

        if (
            file_exists($path)
        ) {

            return $path;

        }

    }


    return "";

}


// =========================================================
// ANALYZE UPLOADED RESUME
// =========================================================

if (
    isset($_GET["uploaded_id"])
    &&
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

            $extension = "";


            if (
                !empty(
                    $resume["file_name"]
                )
            ) {

                $extension =
                    strtolower(
                        pathinfo(
                            $resume["file_name"],
                            PATHINFO_EXTENSION
                        )
                    );

            }


            if (
                !empty(
                    $resume["original_name"]
                )
            ) {

                $extension =
                    strtolower(
                        pathinfo(
                            $resume["original_name"],
                            PATHINFO_EXTENSION
                        )
                    );

            }


            if (
                $extension !== "pdf"
            ) {

                $error_message =
                    "This uploaded resume is not a PDF. Currently ATS analysis supports PDF files.";

            } else {

                $file_path =
                    findUploadedFilePath(
                        $resume
                    );


                if (
                    $file_path === ""
                ) {

                    $error_message =
                        "The uploaded PDF file could not be found on the server.";

                } else {

                    $autoload =
                        __DIR__
                        . "/vendor/autoload.php";


                    if (
                        !file_exists(
                            $autoload
                        )
                    ) {

                        $error_message =
                            "Composer PDF parser was not found.";

                    } else {

                        require_once $autoload;


                        try {

                            $parser =
                                new \Smalot\PdfParser\Parser();


                            $pdf =
                                $parser->parseFile(
                                    $file_path
                                );


                            $text =
                                $pdf->getText();


                            if (
                                trim($text) === ""
                            ) {

                                $error_message =
                                    "No readable text could be extracted from this PDF.";

                            } else {

                                $result =
                                    calculateATSScore(
                                        $text
                                    );


                                $score =
                                    $result["total"];


                                $skills_score =
                                    $result["skills"];


                                $keyword_score =
                                    $result["keywords"];


                                $education_score =
                                    $result["education"];


                                $experience_score =
                                    $result["experience"];


                                $project_score =
                                    $result["projects"];


                                $section_score =
                                    $result["sections"];


                                $suggestions =
                                    $result["suggestions"];


                                $selected_resume =
                                    $resume["original_name"]
                                    ??
                                    $resume["file_name"]
                                    ??
                                    "Uploaded Resume";


                                $analysis_done =
                                    true;

                            }

                        } catch (
                            Throwable $e
                        ) {

                            $error_message =
                                "Unable to read this PDF: "
                                . $e->getMessage();

                        }

                    }

                }

            }

        } else {

            $error_message =
                "Uploaded resume not found.";

        }

    }

}


// =========================================================
// DEVICE PDF ANALYSIS
// =========================================================

if (
    $_SERVER["REQUEST_METHOD"] === "POST"
    &&
    isset(
        $_FILES["device_resume"]
    )
) {

    if (
        $_FILES["device_resume"]["error"]
        !== UPLOAD_ERR_OK
    ) {

        $error_message =
            "Please select a valid PDF resume.";

    } else {

        $extension =
            strtolower(
                pathinfo(
                    $_FILES["device_resume"]["name"],
                    PATHINFO_EXTENSION
                )
            );


        if (
            $extension !== "pdf"
        ) {

            $error_message =
                "Please upload a PDF file.";

        } else {

            $autoload =
                __DIR__
                . "/vendor/autoload.php";


            if (
                !file_exists(
                    $autoload
                )
            ) {

                $error_message =
                    "Composer PDF parser was not found.";

            } else {

                require_once $autoload;


                try {

                    $parser =
                        new \Smalot\PdfParser\Parser();


                    $pdf =
                        $parser->parseFile(
                            $_FILES["device_resume"]["tmp_name"]
                        );


                    $text =
                        $pdf->getText();


                    if (
                        trim($text) === ""
                    ) {

                        $error_message =
                            "Could not extract readable text from this PDF.";

                    } else {

                        $result =
                            calculateATSScore(
                                $text
                            );


                        $score =
                            $result["total"];


                        $skills_score =
                            $result["skills"];


                        $keyword_score =
                            $result["keywords"];


                        $education_score =
                            $result["education"];


                        $experience_score =
                            $result["experience"];


                        $project_score =
                            $result["projects"];


                        $section_score =
                            $result["sections"];


                        $suggestions =
                            $result["suggestions"];


                        $selected_resume =
                            $_FILES["device_resume"]["name"];


                        $analysis_done =
                            true;

                    }

                } catch (
                    Throwable $e
                ) {

                    $error_message =
                        "Unable to analyze this PDF: "
                        . $e->getMessage();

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
    ATS Score | Smart Portfolio
</title>


<style>

/* =========================================================
   BASIC RESET
   ========================================================= */

* {

    box-sizing: border-box;

}


/* =========================================================
   BODY
   ========================================================= */

body {

    margin: 0;

    font-family:
        Inter,
        Arial,
        Helvetica,
        sans-serif;

    background: #f6f5fb;

    color: #19172b;

}


/* =========================================================
   MAIN PAGE
   ========================================================= */

.ats-page {

    min-height: 100vh;

    padding: 45px 6%;

}


/* =========================================================
   HEADER
   ========================================================= */

.ats-header {

    display: flex;

    align-items: center;

    justify-content: space-between;

    margin-bottom: 40px;

}


.brand {

    display: flex;

    align-items: center;

    gap: 13px;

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


.brand small {

    display: block;

    color: #8a859c;

    font-size: 10px;

    letter-spacing: 2px;

    font-weight: 800;

}


.brand strong {

    display: block;

    margin-top: 4px;

}


.back-button {

    padding: 11px 18px;

    border-radius: 11px;

    background: #ece8fa;

    color: #5f49a9;

    text-decoration: none;

    font-weight: 700;

    font-size: 13px;

}


/* =========================================================
   INTRO
   ========================================================= */

.intro {

    margin-bottom: 30px;

}


.intro span {

    color: #7555d1;

    font-size: 11px;

    letter-spacing: 2px;

    font-weight: 800;

}


.intro h1 {

    margin: 10px 0;

    font-size: 42px;

    letter-spacing: -1px;

}


.intro p {

    color: #77728a;

    max-width: 700px;

    line-height: 1.7;

}


/* =========================================================
   PANEL
   ========================================================= */

.panel {

    background: white;

    border: 1px solid #e8e4f0;

    border-radius: 20px;

    padding: 28px;

    margin-bottom: 25px;

    box-shadow:
        0 10px 30px
        rgba(43, 28, 85, .05);

}


.panel h2 {

    margin-top: 0;

    font-size: 22px;

}


/* =========================================================
   RESUME LIST
   ========================================================= */

.resume-list {

    display: grid;

    grid-template-columns:
        repeat(
            auto-fit,
            minmax(280px, 1fr)
        );

    gap: 15px;

}


.resume-option {

    border: 1px solid #e7e2f0;

    border-radius: 15px;

    padding: 18px;

    background: #faf9fd;

}


.resume-option h3 {

    margin: 0 0 8px;

    font-size: 16px;

}


.resume-option p {

    margin: 0 0 15px;

    color: #858096;

    font-size: 12px;

}


.analyze-button {

    display: inline-block;

    border: 0;

    padding: 10px 16px;

    border-radius: 10px;

    background: #6740dc;

    color: white;

    font-weight: 750;

    cursor: pointer;

    text-decoration: none;

}


.analyze-button:hover {

    opacity: .9;

}


/* =========================================================
   DEVICE FORM
   ========================================================= */

.device-form {

    display: flex;

    gap: 12px;

    align-items: center;

    flex-wrap: wrap;

}


.device-form input {

    padding: 12px;

    border: 1px solid #ddd7e9;

    border-radius: 10px;

    background: white;

}


/* =========================================================
   ERROR
   ========================================================= */

.error {

    background: #fee2e2;

    color: #b91c1c;

    padding: 14px;

    border-radius: 12px;

    margin-bottom: 20px;

}


/* =========================================================
   SCORE
   ========================================================= */

.score-box {

    text-align: center;

    padding: 30px;

}


.score-number {

    font-size: 72px;

    font-weight: 850;

    color: #6740dc;

}


.score-label {

    color: #858096;

    font-weight: 700;

}


/* =========================================================
   RESULTS
   ========================================================= */

.results-grid {

    display: grid;

    grid-template-columns:
        repeat(
            auto-fit,
            minmax(180px, 1fr)
        );

    gap: 15px;

}


.result-card {

    background: #faf9fd;

    border: 1px solid #e7e2f0;

    border-radius: 15px;

    padding: 20px;

}


.result-card strong {

    display: block;

    font-size: 25px;

    color: #6740dc;

    margin-bottom: 6px;

}


.result-card span {

    color: #77728a;

    font-size: 13px;

}


/* =========================================================
   SUGGESTIONS
   ========================================================= */

.suggestions {

    margin: 0;

    padding-left: 20px;

    color: #666174;

    line-height: 2;

}


/* =========================================================
   EMPTY
   ========================================================= */

.empty {

    padding: 20px;

    background: #faf9fd;

    border-radius: 12px;

    color: #77728a;

}


/* =========================================================
   MOBILE
   ========================================================= */

@media (max-width: 700px) {

    .ats-page {

        padding: 25px 18px;

    }


    .ats-header {

        align-items: flex-start;

        gap: 15px;

        flex-direction: column;

    }


    .intro h1 {

        font-size: 34px;

    }


    .score-number {

        font-size: 58px;

    }

}

</style>

</head>


<body>


<div class="ats-page">


<!-- =====================================================
     HEADER
     ===================================================== -->

<header class="ats-header">


    <div class="brand">

        <div class="brand-logo">
            SP
        </div>

        <div>

            <small>
                SMART PORTFOLIO
            </small>

            <strong>
                ATS Score
            </strong>

        </div>

    </div>


    <a
        href="dashboard.php"
        class="back-button"
    >
        ← Dashboard
    </a>


</header>


<!-- =====================================================
     INTRO
     ===================================================== -->

<section class="intro">

    <span>
        RESUME OPTIMIZATION
    </span>

    <h1>
        ATS Score
    </h1>

    <p>

        Check how well your resume is prepared
        for Applicant Tracking Systems and
        discover areas that can be improved.

    </p>

</section>


<!-- =====================================================
     ERROR
     ===================================================== -->

<?php if ($error_message !== ""): ?>

<div class="error">

    <?php echo e($error_message); ?>

</div>

<?php endif; ?>


<!-- =====================================================
     DEVICE RESUME
     ===================================================== -->

<div class="panel">

    <h2>
        Analyze Resume From Your Device
    </h2>

    <p>
        Select a PDF resume from your computer.
    </p>


    <form
        method="POST"
        enctype="multipart/form-data"
        class="device-form"
    >

        <input
            type="file"
            name="device_resume"
            accept=".pdf,application/pdf"
            required
        >


        <button
            type="submit"
            class="analyze-button"
        >
            Analyze Resume
        </button>

    </form>

</div>


<!-- =====================================================
     CREATED RESUMES
     ===================================================== -->

<div class="panel">

    <h2>
        Your Created Resumes
    </h2>


    <?php if (!empty($created_resumes)): ?>

        <div class="resume-list">


        <?php foreach (
            $created_resumes
            as $resume
        ): ?>


            <div class="resume-option">


                <h3>

                    <?php echo e(
                        $resume["display_title"]
                    ); ?>

                </h3>


                <p>
                    Created with Resume Builder
                </p>


                <a
                    href="ats_score.php?created_id=<?php echo (int)$resume["id"]; ?>"
                    class="analyze-button"
                >
                    Analyze
                </a>


            </div>


        <?php endforeach; ?>


        </div>


    <?php else: ?>

        <div class="empty">

            No created resumes found.

        </div>

    <?php endif; ?>


</div>


<!-- =====================================================
     UPLOADED RESUMES
     ===================================================== -->

<div class="panel">

    <h2>
        Your Uploaded Resumes
    </h2>


    <?php if (!empty($uploaded_resumes)): ?>

        <div class="resume-list">


        <?php foreach (
            $uploaded_resumes
            as $resume
        ): ?>


            <?php

            $display_name =
                $resume["original_name"]
                ??
                $resume["file_name"]
                ??
                "Uploaded Resume";

            ?>


            <div class="resume-option">


                <h3>

                    <?php echo e(
                        $display_name
                    ); ?>

                </h3>


                <p>
                    Uploaded Resume
                </p>


                <a
                    href="ats_score.php?uploaded_id=<?php echo (int)$resume["id"]; ?>"
                    class="analyze-button"
                >
                    Analyze
                </a>


            </div>


        <?php endforeach; ?>


        </div>


    <?php else: ?>

        <div class="empty">

            No uploaded resumes found.

        </div>

    <?php endif; ?>


</div>


<!-- =====================================================
     ATS RESULTS
     ===================================================== -->

<?php if ($analysis_done): ?>


<div class="panel">


    <div class="score-box">


        <div class="score-number">

            <?php echo (int)$score; ?>

        </div>


        <div class="score-label">

            ATS SCORE / 100

        </div>


        <p>

            Analyzed:

            <strong>

                <?php echo e(
                    $selected_resume
                ); ?>

            </strong>

        </p>


    </div>


    <!-- =================================================
         SCORE BREAKDOWN
         ================================================= -->

    <div class="results-grid">


        <div class="result-card">

            <strong>
                <?php echo $skills_score; ?>/25
            </strong>

            <span>
                Skills
            </span>

        </div>


        <div class="result-card">

            <strong>
                <?php echo $keyword_score; ?>/15
            </strong>

            <span>
                Keywords
            </span>

        </div>


        <div class="result-card">

            <strong>
                <?php echo $education_score; ?>/15
            </strong>

            <span>
                Education
            </span>

        </div>


        <div class="result-card">

            <strong>
                <?php echo $experience_score; ?>/15
            </strong>

            <span>
                Experience
            </span>

        </div>


        <div class="result-card">

            <strong>
                <?php echo $project_score; ?>/15
            </strong>

            <span>
                Projects
            </span>

        </div>


        <div class="result-card">

            <strong>
                <?php echo $section_score; ?>/15
            </strong>

            <span>
                Resume Sections
            </span>

        </div>


    </div>


</div>


<!-- =====================================================
     SUGGESTIONS
     ===================================================== -->

<div class="panel">

    <h2>
        Improvement Suggestions
    </h2>


    <ul class="suggestions">


        <?php foreach (
            $suggestions
            as $suggestion
        ): ?>


            <li>

                <?php echo e(
                    $suggestion
                ); ?>

            </li>


        <?php endforeach; ?>


    </ul>


</div>


<?php endif; ?>


</div>


</body>

</html>