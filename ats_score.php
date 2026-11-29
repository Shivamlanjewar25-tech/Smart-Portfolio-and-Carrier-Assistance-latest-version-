<?php

// =========================================================
// SMART PORTFOLIO & CAREER ASSISTANCE
// ATS SCORE / RESUME MATCH ANALYZER
// File: ats_score.php
//
// PURPOSE:
// ---------------------------------------------------------
// This page analyzes:
// 1. Created resumes from Resume Builder
// 2. Uploaded PDF/DOC/DOCX resumes
// 3. Optional Job Description
//
// The system calculates an ATS-style score out of 100.
//
// IMPORTANT:
// This is a project-created ATS-style score.
// It is NOT the actual score of a particular employer ATS.
// =========================================================


// =========================================================
// 1. START SESSION
// =========================================================

session_start();


// =========================================================
// 2. LOGIN PROTECTION
// =========================================================

if (!isset($_SESSION["user_id"])) {

    header("Location: auth/login.php");
    exit();

}


// =========================================================
// 3. DATABASE CONNECTION
// =========================================================

require_once __DIR__ . "/config/database.php";


// =========================================================
// 4. CURRENT USER
// =========================================================

$user_id = (int) $_SESSION["user_id"];


// =========================================================
// 5. HTML ESCAPE HELPER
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
// 6. INITIAL VARIABLES
// =========================================================

$created_resumes = [];
$uploaded_resumes = [];

$analysis_done = false;

$selected_resume = "";

$score = 0;

$skills_score = 0;
$keyword_score = 0;
$section_score = 0;
$contact_score = 0;
$education_score = 0;
$experience_score = 0;
$project_score = 0;
$action_score = 0;

$suggestions = [];

$matched_keywords = [];
$missing_keywords = [];

$error_message = "";

$job_description = "";

$analysis_type = "Resume ATS Readiness";


// =========================================================
// 7. NORMALIZE TEXT
// =========================================================
//
// This function converts resume text into a clean format.
//
// Example:
//
// "Python\nDeveloper!!!"
// becomes:
//
// "python developer"
//
// This makes keyword matching more reliable.
// =========================================================

function normalizeText($text)
{
    $text = (string) $text;

    // Decode HTML entities.
    $text = html_entity_decode(
        $text,
        ENT_QUOTES,
        "UTF-8"
    );

    // Convert to lowercase.
    $text = strtolower($text);

    // Replace special separators with spaces.
    $text = preg_replace(
        '/[\r\n\t]+/',
        ' ',
        $text
    );

    // Keep letters, numbers and common symbols.
    $text = preg_replace(
        '/[^a-z0-9\+\#\.\-\/\& ]+/i',
        ' ',
        $text
    );

    // Remove repeated spaces.
    $text = preg_replace(
        '/\s+/',
        ' ',
        $text
    );

    return trim($text);
}


// =========================================================
// 8. RECURSIVELY CONVERT RESUME DATA TO TEXT
// =========================================================
//
// Resume Builder stores information as JSON.
//
// Some fields may be:
// - string
// - array
// - nested array
//
// This function converts everything into searchable text.
// =========================================================

function flattenResumeData($value)
{
    $result = [];

    if (is_array($value)) {

        foreach ($value as $item) {

            $result[] = flattenResumeData($item);

        }

    } else {

        if ($value !== null && $value !== "") {

            $result[] = (string) $value;

        }

    }

    return implode(" ", $result);
}


// =========================================================
// 9. CHECK WHETHER TEXT CONTAINS A TERM
// =========================================================

function containsTerm($text, $term)
{
    $text = normalizeText($text);
    $term = normalizeText($term);

    if ($term === "") {
        return false;
    }

    // Word-boundary matching for better accuracy.
    $pattern = '/(?<![a-z0-9])'
        . preg_quote($term, '/')
        . '(?![a-z0-9])/i';

    return preg_match(
        $pattern,
        $text
    ) === 1;
}


// =========================================================
// 10. SKILLS DATABASE
// =========================================================
//
// This is not used as the entire ATS score.
//
// It is only used to recognize common technical skills.
// =========================================================

function getKnownSkills()
{
    return [

        // Programming
        "php",
        "python",
        "java",
        "javascript",
        "typescript",
        "c",
        "c++",
        "c#",
        "sql",

        // Web
        "html",
        "css",
        "bootstrap",
        "react",
        "react.js",
        "angular",
        "vue",
        "node",
        "node.js",
        "express",
        "laravel",

        // Database
        "mysql",
        "postgresql",
        "mongodb",
        "sqlite",
        "oracle",

        // AI / ML
        "machine learning",
        "deep learning",
        "artificial intelligence",
        "natural language processing",
        "nlp",
        "tensorflow",
        "pytorch",
        "scikit-learn",
        "pandas",
        "numpy",

        // Cloud / DevOps
        "aws",
        "azure",
        "docker",
        "kubernetes",
        "git",
        "github",
        "gitlab",

        // Data
        "data analysis",
        "data analytics",
        "power bi",
        "tableau",
        "excel",

        // General
        "rest api",
        "api",
        "json",
        "ajax",
        "figma",
        "wordpress",

        // Soft skills
        "communication",
        "leadership",
        "teamwork",
        "problem solving",
        "time management"

    ];
}


// =========================================================
// 11. EXTRACT SKILLS FROM RESUME
// =========================================================

function findSkills($resume_text)
{
    $skills = getKnownSkills();

    $found = [];

    foreach ($skills as $skill) {

        if (containsTerm($resume_text, $skill)) {

            $found[] = $skill;

        }

    }

    return array_values(
        array_unique($found)
    );
}


// =========================================================
// 12. EXTRACT KEYWORDS FROM JOB DESCRIPTION
// =========================================================
//
// The user can paste a job description.
//
// We first look for known technical skills.
//
// Then we also look for useful multi-word phrases.
// =========================================================

function extractJobKeywords($job_description)
{
    $job_description = normalizeText(
        $job_description
    );

    $keywords = [];

    // -----------------------------------------------------
    // Known technical skills
    // -----------------------------------------------------

    foreach (
        getKnownSkills()
        as $skill
    ) {

        if (
            containsTerm(
                $job_description,
                $skill
            )
        ) {

            $keywords[] = $skill;

        }

    }


    // -----------------------------------------------------
    // Common job-related phrases
    // -----------------------------------------------------

    $phrases = [

        "software development",
        "web development",
        "full stack development",
        "frontend development",
        "backend development",
        "database management",
        "data analysis",
        "data visualization",
        "machine learning",
        "deep learning",
        "natural language processing",
        "artificial intelligence",
        "problem solving",
        "team collaboration",
        "project management",
        "agile methodology",
        "object oriented programming",
        "version control",
        "rest api",
        "api development",
        "testing",
        "debugging",
        "deployment",
        "cloud computing",
        "communication skills",
        "analytical skills"

    ];

    foreach ($phrases as $phrase) {

        if (
            containsTerm(
                $job_description,
                $phrase
            )
        ) {

            $keywords[] = $phrase;

        }

    }


    // -----------------------------------------------------
    // Extract useful individual words.
    // -----------------------------------------------------

    $words = preg_split(
        '/\s+/',
        $job_description
    );

    foreach ($words as $word) {

        $word = trim(
            $word,
            ".,:;!?()[]{}<>\"'"
        );

        // Ignore very short words.
        if (
            strlen($word) < 4
        ) {
            continue;
        }

        // Ignore common English words.
        $stop_words = [

            "this",
            "that",
            "with",
            "from",
            "have",
            "will",
            "your",
            "you",
            "they",
            "their",
            "about",
            "into",
            "using",
            "should",
            "must",
            "work",
            "working",
            "years",
            "year",
            "candidate",
            "company",
            "role",
            "responsible",
            "required",
            "requirements",
            "experience",
            "skills",
            "knowledge",
            "ability"

        ];

        if (
            in_array(
                $word,
                $stop_words,
                true
            )
        ) {
            continue;
        }

        // Only add useful alphabetic words.
        if (
            preg_match(
                '/^[a-z][a-z0-9\+\#\.-]*$/i',
                $word
            )
        ) {

            $keywords[] = $word;

        }

    }


    return array_values(
        array_unique($keywords)
    );
}


// =========================================================
// 13. CHECK STANDARD RESUME SECTIONS
// =========================================================

function calculateSectionScore($text)
{
    $sections = [

        "summary" => [
            "summary",
            "professional summary",
            "profile",
            "career objective",
            "objective"
        ],

        "skills" => [
            "skills",
            "technical skills",
            "technical skill",
            "core skills"
        ],

        "education" => [
            "education",
            "academic",
            "qualification",
            "qualifications"
        ],

        "experience" => [
            "experience",
            "work experience",
            "professional experience",
            "employment",
            "internship",
            "internships"
        ],

        "projects" => [
            "projects",
            "project",
            "academic projects",
            "personal projects"
        ],

        "certifications" => [
            "certification",
            "certifications",
            "certificates"
        ],

        "achievements" => [
            "achievement",
            "achievements",
            "awards",
            "honors"
        ]

    ];


    $found = [];

    foreach ($sections as $section => $words) {

        foreach ($words as $word) {

            if (
                containsTerm(
                    $text,
                    $word
                )
            ) {

                $found[$section] = true;

                break;

            }

        }

    }


    // Seven possible sections.
    $count = count($found);

    // Maximum = 15.
    $score = min(
        15,
        (int) round(
            ($count / 7) * 15
        )
    );


    return [

        "score" => $score,

        "found" => array_keys($found),

        "total" => 7

    ];
}


// =========================================================
// 14. CONTACT INFORMATION SCORE
// =========================================================

function calculateContactScore($text)
{
    $score = 0;

    // Email.
    if (
        preg_match(
            '/[A-Z0-9._%+\-]+@[A-Z0-9.\-]+\.[A-Z]{2,}/i',
            $text
        )
    ) {

        $score += 5;

    }


    // Phone.
    if (
        preg_match(
            '/(?:\+?\d[\d\s().-]{8,}\d)/',
            $text
        )
    ) {

        $score += 5;

    }

    return $score;
}


// =========================================================
// 15. EDUCATION SCORE
// =========================================================

function calculateEducationScore($text)
{
    $education_words = [

        "education",
        "b.tech",
        "btech",
        "bachelor",
        "bachelors",
        "master",
        "m.tech",
        "mtech",
        "degree",
        "university",
        "college",
        "engineering",
        "computer science",
        "information technology",
        "cgpa",
        "gpa"

    ];


    foreach ($education_words as $word) {

        if (
            containsTerm(
                $text,
                $word
            )
        ) {

            return 10;

        }

    }


    return 0;
}


// =========================================================
// 16. EXPERIENCE SCORE
// =========================================================

function calculateExperienceScore($text)
{
    $words = [

        "experience",
        "work experience",
        "professional experience",
        "internship",
        "intern",
        "employment",
        "worked",
        "developer",
        "engineer"

    ];


    foreach ($words as $word) {

        if (
            containsTerm(
                $text,
                $word
            )
        ) {

            return 5;

        }

    }


    return 0;
}


// =========================================================
// 17. PROJECT SCORE
// =========================================================

function calculateProjectScore($text)
{
    $words = [

        "project",
        "projects",
        "portfolio",
        "application",
        "website",
        "system",
        "software"

    ];


    foreach ($words as $word) {

        if (
            containsTerm(
                $text,
                $word
            )
        ) {

            return 5;

        }

    }


    return 0;
}


// =========================================================
// 18. ACTION / ACHIEVEMENT SCORE
// =========================================================
//
// Good resume bullets often describe actions.
// =========================================================

function calculateActionScore($text)
{
    $action_words = [

        "developed",
        "created",
        "built",
        "implemented",
        "designed",
        "managed",
        "improved",
        "optimized",
        "develop",
        "created",
        "analyzed",
        "tested",
        "deployed",
        "automated",
        "integrated",
        "configured",
        "maintained",
        "solved",
        "achieved"

    ];


    $found = 0;

    foreach ($action_words as $word) {

        if (
            containsTerm(
                $text,
                $word
            )
        ) {

            $found++;

        }

    }


    return min(
        5,
        (int) round(
            ($found / 5) * 5
        )
    );
}


// =========================================================
// 19. GENERAL SKILL SCORE
// =========================================================
//
// Used when no job description is supplied.
// =========================================================

function calculateGeneralSkillScore(
    $resume_text,
    &$matched
) {

    $skills = findSkills(
        $resume_text
    );

    $matched = $skills;

    $count = count($skills);

    // 8+ recognized skills = full score.
    return min(
        25,
        (int) round(
            ($count / 8) * 25
        )
    );
}


// =========================================================
// 20. JOB-SPECIFIC KEYWORD SCORE
// =========================================================

function calculateJobKeywordScore(
    $resume_text,
    $job_description,
    &$matched_keywords,
    &$missing_keywords
) {

    $keywords = extractJobKeywords(
        $job_description
    );


    // If no keywords could be extracted.
    if (empty($keywords)) {

        $matched_keywords = [];
        $missing_keywords = [];

        return 0;

    }


    $matched = [];
    $missing = [];


    foreach ($keywords as $keyword) {

        if (
            containsTerm(
                $resume_text,
                $keyword
            )
        ) {

            $matched[] = $keyword;

        } else {

            $missing[] = $keyword;

        }

    }


    $matched_keywords = array_values(
        array_unique($matched)
    );

    $missing_keywords = array_values(
        array_unique($missing)
    );


    $total_keywords = count(
        $keywords
    );

    $matched_count = count(
        $matched_keywords
    );


    if ($total_keywords === 0) {

        return 0;

    }


    // Maximum = 25.
    return min(
        25,
        (int) round(
            ($matched_count / $total_keywords) * 25
        )
    );
}


// =========================================================
// 21. MAIN ATS SCORE FUNCTION
// =========================================================
//
// TOTAL:
//
// Skills             = 25
// Job keywords       = 25
// Sections           = 15
// Contact            = 10
// Education          = 10
// Experience         = 5
// Projects           = 5
// Action words       = 5
//
// TOTAL               100
// =========================================================

function calculateATSScore(
    $resume_text,
    $job_description = ""
) {

    $resume_text = normalizeText(
        $resume_text
    );

    $job_description = normalizeText(
        $job_description
    );


    // -----------------------------------------------------
    // SKILLS
    // -----------------------------------------------------

    $found_skills = [];

    $skills_score = calculateGeneralSkillScore(
        $resume_text,
        $found_skills
    );


    // -----------------------------------------------------
    // JOB KEYWORDS
    // -----------------------------------------------------

    $matched_keywords = [];
    $missing_keywords = [];

    $keyword_score = 0;


    if ($job_description !== "") {

        $keyword_score = calculateJobKeywordScore(
            $resume_text,
            $job_description,
            $matched_keywords,
            $missing_keywords
        );

        $analysis_type =
            "Job-Specific ATS Match";

    } else {

        // Without job description,
        // use general keyword coverage.
        $action_words = [

            "developed",
            "created",
            "built",
            "implemented",
            "designed",
            "managed",
            "improved",
            "optimized",
            "analyzed",
            "tested",
            "deployed"

        ];

        $found_actions = 0;

        foreach ($action_words as $word) {

            if (
                containsTerm(
                    $resume_text,
                    $word
                )
            ) {

                $found_actions++;

            }

        }


        $keyword_score = min(
            25,
            (int) round(
                ($found_actions / 5) * 25
            )
        );

        $analysis_type =
            "Resume ATS Readiness";

    }


    // -----------------------------------------------------
    // SECTIONS
    // -----------------------------------------------------

    $section_result =
        calculateSectionScore(
            $resume_text
        );

    $section_score =
        $section_result["score"];


    // -----------------------------------------------------
    // CONTACT
    // -----------------------------------------------------

    $contact_score =
        calculateContactScore(
            $resume_text
        );


    // -----------------------------------------------------
    // EDUCATION
    // -----------------------------------------------------

    $education_score =
        calculateEducationScore(
            $resume_text
        );


    // -----------------------------------------------------
    // EXPERIENCE
    // -----------------------------------------------------

    $experience_score =
        calculateExperienceScore(
            $resume_text
        );


    // -----------------------------------------------------
    // PROJECTS
    // -----------------------------------------------------

    $project_score =
        calculateProjectScore(
            $resume_text
        );


    // -----------------------------------------------------
    // ACTION WORDS
    // -----------------------------------------------------

    $action_score =
        calculateActionScore(
            $resume_text
        );


    // -----------------------------------------------------
    // TOTAL
    // -----------------------------------------------------

    $total =

        $skills_score +

        $keyword_score +

        $section_score +

        $contact_score +

        $education_score +

        $experience_score +

        $project_score +

        $action_score;


    $total = min(
        100,
        max(
            0,
            $total
        )
    );


    // -----------------------------------------------------
    // SUGGESTIONS
    // -----------------------------------------------------

    $suggestions = [];


    if ($skills_score < 18) {

        $suggestions[] =
            "Add relevant technical skills that you actually have and that are related to your target role.";

    }


    if (
        $job_description !== ""
        &&
        !empty($missing_keywords)
    ) {

        $important_missing =
            array_slice(
                $missing_keywords,
                0,
                10
            );

        $suggestions[] =
            "Consider adding these job-related keywords where they honestly describe your experience: "
            . implode(
                ", ",
                $important_missing
            )
            . ".";

    }


    if ($section_score < 12) {

        $suggestions[] =
            "Use standard resume sections such as Summary, Skills, Education, Experience and Projects.";

    }


    if ($contact_score < 10) {

        $suggestions[] =
            "Add both a professional email address and phone number.";

    }


    if ($education_score === 0) {

        $suggestions[] =
            "Add a clear Education section with your degree and institution.";

    }


    if ($experience_score === 0) {

        $suggestions[] =
            "Add work experience, internship, training or practical experience if applicable.";

    }


    if ($project_score === 0) {

        $suggestions[] =
            "Add relevant projects and explain what you built, the technologies used and your contribution.";

    }


    if ($action_score < 3) {

        $suggestions[] =
            "Use action-oriented statements such as Developed, Built, Implemented, Designed, Tested or Optimized where truthful.";

    }


    if (strlen($resume_text) < 500) {

        $suggestions[] =
            "Your resume contains relatively little extractable text. Add meaningful details rather than unnecessary filler.";

    }


    if (empty($suggestions)) {

        $suggestions[] =
            "Your resume has good basic ATS-readiness. Continue tailoring it to each job description.";

    }


    return [

        "total" => $total,

        "skills" => $skills_score,

        "keywords" => $keyword_score,

        "sections" => $section_score,

        "contact" => $contact_score,

        "education" => $education_score,

        "experience" => $experience_score,

        "projects" => $project_score,

        "actions" => $action_score,

        "suggestions" => $suggestions,

        "matched_keywords" => $matched_keywords,

        "missing_keywords" => $missing_keywords,

        "found_skills" => $found_skills,

        "found_sections" => $section_result["found"],

        "analysis_type" => $analysis_type

    ];
}


// =========================================================
// 22. GET CREATED RESUMES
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
// 23. GET UPLOADED RESUMES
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

        $uploaded_resumes[] =
            $row;

    }


    $uploaded_stmt->close();

}


// =========================================================
// 24. HELPER:
// FIND UPLOADED FILE
// =========================================================

function findUploadedFilePath(
    $resume
) {

    $possible_paths = [];


    // -----------------------------------------------------
    // Stored database path.
    // -----------------------------------------------------

    if (
        !empty(
            $resume["file_path"]
        )
    ) {

        $db_path =
            $resume["file_path"];

        // Absolute path.
        if (
            file_exists(
                $db_path
            )
        ) {

            $possible_paths[] =
                $db_path;

        }

        // Relative to project.
        $possible_paths[] =
            __DIR__
            . "/"
            . ltrim(
                $db_path,
                "/\\"
            );

    }


    // -----------------------------------------------------
    // Stored filename.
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
    // Possible folders.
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
    // Return first existing file.
    // -----------------------------------------------------

    foreach (
        $possible_paths
        as $path
    ) {

        if (
            file_exists($path)
            &&
            is_file($path)
        ) {

            return $path;

        }

    }


    return "";

}


// =========================================================
// 25. EXTRACT DOCX TEXT
// =========================================================
//
// DOCX is basically a ZIP archive containing XML files.
// This function extracts the readable document text.
// =========================================================

function extractDocxText(
    $file_path
) {

    if (
        !class_exists(
            "ZipArchive"
        )
    ) {

        return "";

    }


    $zip =
        new ZipArchive();


    if (
        $zip->open(
            $file_path
        ) !== true
    ) {

        return "";

    }


    $content =
        $zip->getFromName(
            "word/document.xml"
        );


    $zip->close();


    if (
        $content === false
    ) {

        return "";

    }


    // Convert XML tags into spaces.
    $content =
        str_replace(
            [
                "</w:p>",
                "</w:tr>",
                "</w:tab>"
            ],
            " ",
            $content
        );


    // Remove XML tags.
    $text =
        strip_tags(
            $content
        );


    // Decode XML entities.
    $text =
        html_entity_decode(
            $text,
            ENT_QUOTES,
            "UTF-8"
        );


    return trim($text);
}


// =========================================================
// 26. EXTRACT DOCX/DOC FILE
// =========================================================
//
// Real .doc binary files are difficult to parse without
// a dedicated library.
//
// DOCX is supported directly.
// PDF is supported through Smalot.
// =========================================================

function extractResumeFileText(
    $file_path,
    $extension
) {

    $extension =
        strtolower(
            $extension
        );


    // -----------------------------------------------------
    // PDF
    // -----------------------------------------------------

    if (
        $extension === "pdf"
    ) {

        $autoload =
            __DIR__
            . "/vendor/autoload.php";


        if (
            !file_exists(
                $autoload
            )
        ) {

            return [
                "success" => false,
                "text" => "",
                "error" =>
                    "Composer PDF parser was not found."
            ];

        }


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

                return [
                    "success" => false,
                    "text" => "",
                    "error" =>
                        "No readable text could be extracted from this PDF."
                ];

            }


            return [
                "success" => true,
                "text" => $text,
                "error" => ""
            ];


        } catch (
            Throwable $e
        ) {

            return [
                "success" => false,
                "text" => "",
                "error" =>
                    "Unable to read PDF: "
                    . $e->getMessage()
            ];

        }

    }


    // -----------------------------------------------------
    // DOCX
    // -----------------------------------------------------

    if (
        $extension === "docx"
    ) {

        $text =
            extractDocxText(
                $file_path
            );


        if (
            trim($text) === ""
        ) {

            return [
                "success" => false,
                "text" => "",
                "error" =>
                    "No readable text could be extracted from this DOCX file."
            ];

        }


        return [
            "success" => true,
            "text" => $text,
            "error" => ""
        ];

    }


    // -----------------------------------------------------
    // DOC
    // -----------------------------------------------------

    if (
        $extension === "doc"
    ) {

        return [
            "success" => false,
            "text" => "",
            "error" =>
                "Old .doc files are not currently supported. Please convert the resume to PDF or DOCX."
        ];

    }


    return [
        "success" => false,
        "text" => "",
        "error" =>
            "Unsupported resume format."
    ];

}


// =========================================================
// 27. RUN ANALYSIS HELPER
// =========================================================

function applyAnalysisResult(
    $result,
    &$score,
    &$skills_score,
    &$keyword_score,
    &$section_score,
    &$contact_score,
    &$education_score,
    &$experience_score,
    &$project_score,
    &$action_score,
    &$suggestions,
    &$matched_keywords,
    &$missing_keywords,
    &$analysis_type,
    &$analysis_done
) {

    $score =
        $result["total"];

    $skills_score =
        $result["skills"];

    $keyword_score =
        $result["keywords"];

    $section_score =
        $result["sections"];

    $contact_score =
        $result["contact"];

    $education_score =
        $result["education"];

    $experience_score =
        $result["experience"];

    $project_score =
        $result["projects"];

    $action_score =
        $result["actions"];

    $suggestions =
        $result["suggestions"];

    $matched_keywords =
        $result["matched_keywords"];

    $missing_keywords =
        $result["missing_keywords"];

    $analysis_type =
        $result["analysis_type"];

    $analysis_done =
        true;

}


// =========================================================
// 28. GET JOB DESCRIPTION
// =========================================================
//
// The Job Description is optional.
//
// It can be submitted through POST.
// =========================================================

if (
    isset(
        $_POST["job_description"]
    )
) {

    $job_description =
        trim(
            (string)
            $_POST["job_description"]
        );

}


// =========================================================
// 29. ANALYZE CREATED RESUME
// =========================================================

if (
    isset(
        $_GET["created_id"]
    )
    &&
    is_numeric(
        $_GET["created_id"]
    )
) {

    $created_id =
        (int)
        $_GET["created_id"];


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
        $conn->prepare(
            $sql
        );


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
                !is_array(
                    $resume_data
                )
            ) {

                $resume_data = [];

            }


            // -------------------------------------------------
            // IMPORTANT:
            // Add ALL JSON fields.
            // This fixes the problem where fields such as
            // email/phone/summary were missed.
            // -------------------------------------------------

            $text_parts = [];


            $text_parts[] =
                $resume["headline"]
                ?? "";


            $text_parts[] =
                $resume["summary"]
                ?? "";


            $text_parts[] =
                flattenResumeData(
                    $resume_data
                );


            $resume_text =
                implode(
                    " ",
                    $text_parts
                );


            // -------------------------------------------------
            // Calculate score.
            // -------------------------------------------------

            $analysis =
                calculateATSScore(
                    $resume_text,
                    $job_description
                );


            applyAnalysisResult(
                $analysis,
                $score,
                $skills_score,
                $keyword_score,
                $section_score,
                $contact_score,
                $education_score,
                $experience_score,
                $project_score,
                $action_score,
                $suggestions,
                $matched_keywords,
                $missing_keywords,
                $analysis_type,
                $analysis_done
            );


            $selected_resume =
                $resume_data["resume_title"]
                ??
                "Professional Resume";


        } else {

            $error_message =
                "Created resume not found.";

        }

    }

}


// =========================================================
// 30. ANALYZE STORED UPLOADED RESUME
// =========================================================

if (
    isset(
        $_GET["uploaded_id"]
    )
    &&
    is_numeric(
        $_GET["uploaded_id"]
    )
) {

    $uploaded_id =
        (int)
        $_GET["uploaded_id"];


    $sql = "

        SELECT *

        FROM uploaded_resumes

        WHERE id = ?

        AND user_id = ?

        LIMIT 1

    ";


    $stmt =
        $conn->prepare(
            $sql
        );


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

            $file_name = "";


            if (
                !empty(
                    $resume["original_name"]
                )
            ) {

                $file_name =
                    $resume["original_name"];

            } elseif (
                !empty(
                    $resume["file_name"]
                )
            ) {

                $file_name =
                    $resume["file_name"];

            } else {

                $file_name =
                    $resume["stored_name"]
                    ??
                    "";

            }


            $extension =
                strtolower(
                    pathinfo(
                        $file_name,
                        PATHINFO_EXTENSION
                    )
                );


            $file_path =
                findUploadedFilePath(
                    $resume
                );


            if (
                $file_path === ""
            ) {

                $error_message =
                    "The uploaded resume file could not be found on the server.";

            } else {

                $file_result =
                    extractResumeFileText(
                        $file_path,
                        $extension
                    );


                if (
                    !$file_result["success"]
                ) {

                    $error_message =
                        $file_result["error"];

                } else {

                    $analysis =
                        calculateATSScore(
                            $file_result["text"],
                            $job_description
                        );


                    applyAnalysisResult(
                        $analysis,
                        $score,
                        $skills_score,
                        $keyword_score,
                        $section_score,
                        $contact_score,
                        $education_score,
                        $experience_score,
                        $project_score,
                        $action_score,
                        $suggestions,
                        $matched_keywords,
                        $missing_keywords,
                        $analysis_type,
                        $analysis_done
                    );


                    $selected_resume =
                        $file_name;

                }

            }


        } else {

            $error_message =
                "Uploaded resume not found.";

        }

    }

}


// =========================================================
// 31. ANALYZE RESUME DIRECTLY FROM DEVICE
// =========================================================

if (
    $_SERVER["REQUEST_METHOD"] === "POST"
    &&
    isset(
        $_FILES["device_resume"]
    )
) {

    $file =
        $_FILES["device_resume"];


    if (
        $file["error"] !== UPLOAD_ERR_OK
    ) {

        $error_message =
            "Please select a valid resume file.";

    } else {

        $extension =
            strtolower(
                pathinfo(
                    $file["name"],
                    PATHINFO_EXTENSION
                )
            );


        $allowed_extensions = [

            "pdf",
            "docx"

        ];


        if (
            !in_array(
                $extension,
                $allowed_extensions,
                true
            )
        ) {

            $error_message =
                "Please upload a PDF or DOCX resume.";

        } else {

            $file_result =
                extractResumeFileText(
                    $file["tmp_name"],
                    $extension
                );


            if (
                !$file_result["success"]
            ) {

                $error_message =
                    $file_result["error"];

            } else {

                $analysis =
                    calculateATSScore(
                        $file_result["text"],
                        $job_description
                    );


                applyAnalysisResult(
                    $analysis,
                    $score,
                    $skills_score,
                    $keyword_score,
                    $section_score,
                    $contact_score,
                    $education_score,
                    $experience_score,
                    $project_score,
                    $action_score,
                    $suggestions,
                    $matched_keywords,
                    $missing_keywords,
                    $analysis_type,
                    $analysis_done
                );


                $selected_resume =
                    $file["name"];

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
   RESET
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
   PAGE
   ========================================================= */

.ats-page {

    min-height: 100vh;

    padding:
        45px 6%;

}


/* =========================================================
   HEADER
   ========================================================= */

.ats-header {

    display: flex;

    align-items: center;

    justify-content: space-between;

    margin-bottom: 35px;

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

    padding:
        11px 18px;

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

    margin-bottom: 28px;

}


.intro span {

    color: #7555d1;

    font-size: 11px;

    letter-spacing: 2px;

    font-weight: 800;

}


.intro h1 {

    margin:
        10px 0;

    font-size: 42px;

    letter-spacing: -1px;

}


.intro p {

    color: #77728a;

    max-width: 760px;

    line-height: 1.7;

}


/* =========================================================
   PANEL
   ========================================================= */

.panel {

    background: white;

    border:
        1px solid #e8e4f0;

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
   JOB DESCRIPTION
   ========================================================= */

.job-description {

    width: 100%;

    min-height: 170px;

    resize: vertical;

    border:
        1px solid #ddd7e9;

    border-radius: 14px;

    padding: 15px;

    font-family:
        inherit;

    font-size: 14px;

    line-height: 1.6;

    outline: none;

}


.job-description:focus {

    border-color: #6740dc;

    box-shadow:
        0 0 0 3px
        rgba(103, 64, 220, .10);

}


.help-text {

    color: #77728a;

    font-size: 13px;

    line-height: 1.6;

    margin-top: 10px;

}


/* =========================================================
   BUTTON
   ========================================================= */

.analyze-button {

    display: inline-block;

    border: 0;

    padding:
        11px 18px;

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

    border:
        1px solid #ddd7e9;

    border-radius: 10px;

    background: white;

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

    border:
        1px solid #e7e2f0;

    border-radius: 15px;

    padding: 18px;

    background: #faf9fd;

}


.resume-option h3 {

    margin:
        0 0 8px;

    font-size: 16px;

}


.resume-option p {

    margin:
        0 0 15px;

    color: #858096;

    font-size: 12px;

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

    padding: 25px;

}


.score-number {

    font-size: 78px;

    font-weight: 850;

    color: #6740dc;

}


.score-label {

    color: #858096;

    font-weight: 700;

    letter-spacing: .5px;

}


.analysis-type {

    display: inline-block;

    margin-top: 12px;

    padding:
        7px 12px;

    border-radius: 20px;

    background: #eeeafd;

    color: #6740dc;

    font-size: 12px;

    font-weight: 700;

}


/* =========================================================
   SCORE BREAKDOWN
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

    border:
        1px solid #e7e2f0;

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
   KEYWORDS
   ========================================================= */

.keyword-grid {

    display: grid;

    grid-template-columns:
        repeat(
            auto-fit,
            minmax(280px, 1fr)
        );

    gap: 20px;

}


.keyword-box {

    border:
        1px solid #e7e2f0;

    border-radius: 15px;

    padding: 20px;

    background: #faf9fd;

}


.keyword-box h3 {

    margin-top: 0;

}


.keyword-list {

    display: flex;

    flex-wrap: wrap;

    gap: 8px;

}


.keyword {

    padding:
        7px 10px;

    border-radius: 20px;

    font-size: 12px;

    font-weight: 700;

}


.keyword.match {

    background: #dcfce7;

    color: #166534;

}


.keyword.missing {

    background: #fee2e2;

    color: #991b1b;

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

        padding:
            25px 18px;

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

        Analyze your resume for ATS-style
        readability, skills, standard sections,
        contact information and job-specific
        keyword matching.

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
     JOB DESCRIPTION
     ===================================================== -->

<div class="panel">

    <h2>
        🎯 Match Resume With a Job Description
    </h2>

    <p class="help-text">

        Paste the job description below if you want
        a job-specific keyword match. If you leave it
        empty, the system will calculate general
        Resume ATS Readiness.

    </p>


    <form method="POST">

        <textarea
            name="job_description"
            class="job-description"
            placeholder="Example: We are looking for a Python Developer with experience in Python, SQL, Django, REST API, Git and MySQL..."
        ><?php echo e($job_description); ?></textarea>


        <br><br>


        <button
            type="submit"
            class="analyze-button"
        >
            Save Job Description
        </button>

    </form>

</div>


<!-- =====================================================
     DEVICE RESUME
     ===================================================== -->

<div class="panel">

    <h2>
        📄 Analyze Resume From Your Device
    </h2>

    <p class="help-text">

        Supported formats:
        PDF and DOCX.

    </p>


    <form
        method="POST"
        enctype="multipart/form-data"
        class="device-form"
    >

        <!-- Preserve Job Description -->
        <input
            type="hidden"
            name="job_description"
            value="<?php echo e($job_description); ?>"
        >


        <input
            type="file"
            name="device_resume"
            accept=".pdf,.docx,application/pdf,application/vnd.openxmlformats-officedocument.wordprocessingml.document"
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
        📝 Your Created Resumes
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
                    href="ats_score.php?created_id=<?php echo (int) $resume["id"]; ?>&job_description=<?php echo urlencode($job_description); ?>"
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
        📂 Your Uploaded Resumes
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
                $resume["stored_name"]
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
                    href="ats_score.php?uploaded_id=<?php echo (int) $resume["id"]; ?>&job_description=<?php echo urlencode($job_description); ?>"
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

            <?php echo (int) $score; ?>

        </div>


        <div class="score-label">

            ATS-STYLE SCORE / 100

        </div>


        <div class="analysis-type">

            <?php echo e(
                $analysis_type
            ); ?>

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
                Skills Coverage
            </span>

        </div>


        <div class="result-card">

            <strong>
                <?php echo $keyword_score; ?>/25
            </strong>

            <span>

                <?php
                echo $job_description !== ""
                    ? "Job Keywords"
                    : "Keyword Coverage";
                ?>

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


        <div class="result-card">

            <strong>
                <?php echo $contact_score; ?>/10
            </strong>

            <span>
                Contact Information
            </span>

        </div>


        <div class="result-card">

            <strong>
                <?php echo $education_score; ?>/10
            </strong>

            <span>
                Education
            </span>

        </div>


        <div class="result-card">

            <strong>
                <?php echo $experience_score; ?>/5
            </strong>

            <span>
                Experience
            </span>

        </div>


        <div class="result-card">

            <strong>
                <?php echo $project_score; ?>/5
            </strong>

            <span>
                Projects
            </span>

        </div>


        <div class="result-card">

            <strong>
                <?php echo $action_score; ?>/5
            </strong>

            <span>
                Action / Achievement Language
            </span>

        </div>


    </div>


</div>


<!-- =====================================================
     KEYWORD MATCH RESULTS
     ===================================================== -->

<?php if ($job_description !== ""): ?>


<div class="panel">

    <h2>
        🔎 Job Keyword Analysis
    </h2>


    <div class="keyword-grid">


        <!-- MATCHED -->

        <div class="keyword-box">

            <h3>
                ✅ Matched Keywords
            </h3>


            <?php if (!empty($matched_keywords)): ?>


                <div class="keyword-list">


                    <?php foreach (
                        $matched_keywords
                        as $keyword
                    ): ?>


                        <span class="keyword match">

                            <?php echo e(
                                $keyword
                            ); ?>

                        </span>


                    <?php endforeach; ?>


                </div>


            <?php else: ?>


                <p>
                    No job keywords were detected in the resume.
                </p>


            <?php endif; ?>


        </div>


        <!-- MISSING -->

        <div class="keyword-box">

            <h3>
                ⚠️ Missing Keywords
            </h3>


            <?php if (!empty($missing_keywords)): ?>


                <div class="keyword-list">


                    <?php foreach (
                        array_slice(
                            $missing_keywords,
                            0,
                            30
                        )
                        as $keyword
                    ): ?>


                        <span class="keyword missing">

                            <?php echo e(
                                $keyword
                            ); ?>

                        </span>


                    <?php endforeach; ?>


                </div>


            <?php else: ?>


                <p>
                    No missing keywords detected.
                </p>


            <?php endif; ?>


        </div>


    </div>

</div>


<?php endif; ?>


<!-- =====================================================
     SUGGESTIONS
     ===================================================== -->

<div class="panel">

    <h2>
        💡 Improvement Suggestions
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