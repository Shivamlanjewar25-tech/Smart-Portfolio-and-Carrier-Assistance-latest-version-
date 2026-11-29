<?php

// =========================================================
// SMART PORTFOLIO
// AI MOCK INTERVIEW
// GEMINI AI
// QUESTION GENERATION + INTERVIEW ANSWERS
// =========================================================

session_start();

// =========================================================
// CHECK LOGIN
// =========================================================

if (!isset($_SESSION["user_id"])) {
    header("Location: ../auth/login.php");
    exit;
}

// =========================================================
// LOAD CONFIGURATION
// =========================================================

require_once "../config/database.php";
require_once "../config/ai_config.php";

// =========================================================
// HTML ESCAPE FUNCTION
// =========================================================

function e($value)
{
    return htmlspecialchars(
        (string)($value ?? ""),
        ENT_QUOTES,
        "UTF-8"
    );
}

// =========================================================
// CLEAN GEMINI JSON RESPONSE
// =========================================================

function cleanGeminiJson($text)
{
    $text = trim($text);

    // Remove ```json
    if (strpos($text, "```json") === 0) {
        $text = substr($text, 7);
    }

    // Remove ```
    elseif (strpos($text, "```") === 0) {
        $text = substr($text, 3);
    }

    // Remove ending ```
    if (substr($text, -3) === "```") {
        $text = substr($text, 0, -3);
    }

    $text = trim($text);

    // -----------------------------------------------------
    // Backup JSON extraction
    // -----------------------------------------------------

    $first_brace = strpos($text, "{");
    $last_brace = strrpos($text, "}");

    if (
        $first_brace !== false &&
        $last_brace !== false &&
        $last_brace > $first_brace
    ) {
        $text = substr(
            $text,
            $first_brace,
            $last_brace - $first_brace + 1
        );
    }

    return trim($text);
}

// =========================================================
// NORMALIZE QUESTION
// =========================================================

function normalizeQuestion($question)
{
    $question = strtolower(
        trim($question)
    );

    // Remove HTML
    $question = strip_tags($question);

    // Replace punctuation with spaces
    $question = preg_replace(
        '/[^a-z0-9\s]/',
        ' ',
        $question
    );

    // Remove extra spaces
    $question = preg_replace(
        '/\s+/',
        ' ',
        $question
    );

    return trim($question);
}

// =========================================================
// GET IMPORTANT WORDS FROM QUESTION
// =========================================================

function getQuestionWords($question)
{
    $normalized = normalizeQuestion($question);

    if ($normalized === "") {
        return [];
    }

    $words = preg_split(
        '/\s+/',
        $normalized
    );

    // Common words which don't help much in
    // detecting technical similarity.
    $stop_words = [
        "what",
        "is",
        "are",
        "the",
        "a",
        "an",
        "how",
        "do",
        "does",
        "can",
        "could",
        "would",
        "should",
        "you",
        "your",
        "explain",
        "describe",
        "tell",
        "me",
        "about",
        "and",
        "or",
        "of",
        "to",
        "in",
        "for",
        "with",
        "using",
        "used",
        "use",
        "when",
        "why",
        "where",
        "which",
        "from",
        "through",
        "into",
        "on",
        "by"
    ];

    $words = array_diff(
        $words,
        $stop_words
    );

    $words = array_filter(
        $words,
        function ($word) {
            return strlen($word) >= 2;
        }
    );

    return array_values(
        array_unique($words)
    );
}

// =========================================================
// CALCULATE QUESTION SIMILARITY
// =========================================================

function questionSimilarity($question1, $question2)
{
    $normalized1 = normalizeQuestion($question1);
    $normalized2 = normalizeQuestion($question2);

    if (
        $normalized1 === "" ||
        $normalized2 === ""
    ) {
        return 0;
    }

    // Exact duplicate
    if ($normalized1 === $normalized2) {
        return 100;
    }

    $words1 = getQuestionWords($question1);
    $words2 = getQuestionWords($question2);

    if (
        count($words1) === 0 ||
        count($words2) === 0
    ) {
        return 0;
    }

    // -----------------------------------------------------
    // Jaccard similarity
    // -----------------------------------------------------

    $intersection = array_intersect(
        $words1,
        $words2
    );

    $union = array_unique(
        array_merge(
            $words1,
            $words2
        )
    );

    if (count($union) === 0) {
        return 0;
    }

    $jaccard = (
        count($intersection) /
        count($union)
    ) * 100;

    // -----------------------------------------------------
    // Word coverage
    // -----------------------------------------------------

    $smaller_count = min(
        count($words1),
        count($words2)
    );

    $coverage = (
        count($intersection) /
        $smaller_count
    ) * 100;

    // Return the stronger similarity measurement.
    return max(
        $jaccard,
        $coverage
    );
}

// =========================================================
// CHECK IF QUESTION IS DUPLICATE
// =========================================================

function isDuplicateQuestion(
    $new_question,
    $existing_questions
) {
    foreach (
        $existing_questions as $existing
    ) {

        $existing_text = "";

        if (
            is_array($existing) &&
            isset($existing["question"])
        ) {
            $existing_text =
                $existing["question"];
        }
        elseif (
            is_string($existing)
        ) {
            $existing_text =
                $existing;
        }

        if (
            $existing_text === ""
        ) {
            continue;
        }

        $similarity =
            questionSimilarity(
                $new_question,
                $existing_text
            );

        // 80% similarity = duplicate
        if ($similarity >= 80) {
            return true;
        }
    }

    return false;
}

// =========================================================
// CHECK GEMINI API KEY
// =========================================================

function geminiKeyValid()
{
    global $GEMINI_API_KEY;

    return (
        isset($GEMINI_API_KEY) &&
        trim($GEMINI_API_KEY) !== "" &&
        $GEMINI_API_KEY !== "YOUR_NEW_GEMINI_API_KEY"
    );
}

// =========================================================
// CALL GEMINI API
// =========================================================

function callGemini($prompt)
{
    global $GEMINI_API_KEY;
    global $GEMINI_MODEL;

    // -----------------------------------------------------
    // API KEY CHECK
    // -----------------------------------------------------

    if (!geminiKeyValid()) {
        return [
            "success" => false,
            "message" =>
                "Gemini API key is not configured."
        ];
    }

    // -----------------------------------------------------
    // API URL
    // -----------------------------------------------------

    $api_url =
        "https://generativelanguage.googleapis.com/v1beta/models/"
        .
        urlencode($GEMINI_MODEL)
        .
        ":generateContent";

    // -----------------------------------------------------
    // REQUEST DATA
    // -----------------------------------------------------

    $request_data = [

        "contents" => [

            [
                "parts" => [

                    [
                        "text" => $prompt
                    ]

                ]
            ]

        ],

        "generationConfig" => [

            // Higher randomness helps create different
            // questions between different interviews.
            "temperature" => 1.0,

            "responseMimeType" =>
                "application/json"
        ]
    ];

    // -----------------------------------------------------
    // JSON ENCODE
    // -----------------------------------------------------

    $json_data = json_encode(
        $request_data
    );

    if ($json_data === false) {
        return [
            "success" => false,
            "message" =>
                "Failed to prepare Gemini request."
        ];
    }

    // -----------------------------------------------------
    // CURL
    // -----------------------------------------------------

    $ch = curl_init(
        $api_url
    );

    curl_setopt_array(
        $ch,
        [

            CURLOPT_RETURNTRANSFER =>
                true,

            CURLOPT_POST =>
                true,

            CURLOPT_POSTFIELDS =>
                $json_data,

            CURLOPT_HTTPHEADER => [

                "Content-Type: application/json",

                "x-goog-api-key: " .
                $GEMINI_API_KEY
            ],

            CURLOPT_TIMEOUT =>
                90
        ]
    );

    // -----------------------------------------------------
    // SEND REQUEST
    // -----------------------------------------------------

    $api_response = curl_exec(
        $ch
    );

    // -----------------------------------------------------
    // CURL ERROR
    // -----------------------------------------------------

    if ($api_response === false) {

        $curl_error =
            curl_error($ch);

        curl_close($ch);

        return [
            "success" => false,
            "message" =>
                "Gemini connection error: " .
                $curl_error
        ];
    }

    // -----------------------------------------------------
    // HTTP STATUS
    // -----------------------------------------------------

    $http_status =
        curl_getinfo(
            $ch,
            CURLINFO_HTTP_CODE
        );

    curl_close($ch);

    // -----------------------------------------------------
    // DECODE API RESPONSE
    // -----------------------------------------------------

    $response_data =
        json_decode(
            $api_response,
            true
        );

    // -----------------------------------------------------
    // API ERROR
    // -----------------------------------------------------

    if (
        isset(
            $response_data["error"]
        )
    ) {

        return [
            "success" => false,
            "message" =>
                $response_data["error"]["message"]
                ??
                "Unknown Gemini API error."
        ];
    }

    // -----------------------------------------------------
    // HTTP ERROR
    // -----------------------------------------------------

    if (
        $http_status < 200 ||
        $http_status >= 300
    ) {

        return [
            "success" => false,
            "message" =>
                "Gemini API request failed. HTTP Status: "
                .
                $http_status
        ];
    }

    // -----------------------------------------------------
    // GET AI TEXT
    // -----------------------------------------------------

    $ai_text = "";

    if (
        isset(
            $response_data["candidates"][0]
            ["content"]["parts"]
        )
    ) {

        foreach (
            $response_data["candidates"][0]
            ["content"]["parts"]
            as $part
        ) {

            if (
                isset($part["text"])
            ) {

                $ai_text .=
                    $part["text"];
            }
        }
    }

    // -----------------------------------------------------
    // EMPTY RESPONSE
    // -----------------------------------------------------

    if (
        trim($ai_text) === ""
    ) {

        return [
            "success" => false,
            "message" =>
                "Gemini did not return any response."
        ];
    }

    // -----------------------------------------------------
    // CLEAN JSON
    // -----------------------------------------------------

    $ai_text =
        cleanGeminiJson(
            $ai_text
        );

    // -----------------------------------------------------
    // DECODE JSON
    // -----------------------------------------------------

    $decoded =
        json_decode(
            $ai_text,
            true
        );

    if (
        !is_array($decoded)
    ) {

        return [
            "success" => false,
            "message" =>
                "Gemini returned invalid JSON."
        ];
    }

    return [
        "success" => true,
        "data" => $decoded
    ];
}

// =========================================================
// CREATE UNIQUE INTERVIEW QUESTIONS
// =========================================================

if (
    $_SERVER["REQUEST_METHOD"] === "POST" &&
    !isset($_SESSION["mock_interview"]) &&
    isset($_POST["job_role"])
) {

    // =====================================================
    // GET FORM DATA
    // =====================================================

    $job_role =
        trim(
            $_POST["job_role"] ?? ""
        );

    $difficulty =
        trim(
            $_POST["difficulty"] ?? ""
        );

    $question_count =
        intval(
            $_POST["question_count"] ?? 5
        );

    // =====================================================
    // ALLOWED ROLES
    // =====================================================

    $allowed_roles = [

        "Software Developer",
        "Web Developer",
        "Python Developer",
        "Java Developer",
        "Data Analyst",
        "Data Scientist",
        "AI Engineer",
        "Machine Learning Engineer",
        "Frontend Developer",
        "Backend Developer",
        "Full Stack Developer"
    ];

    if (
        !in_array(
            $job_role,
            $allowed_roles,
            true
        )
    ) {

        die(
            "Invalid job role selected."
        );
    }

    // =====================================================
    // ALLOWED DIFFICULTIES
    // =====================================================

    $allowed_difficulties = [

        "Beginner",
        "Intermediate",
        "Advanced"
    ];

    if (
        !in_array(
            $difficulty,
            $allowed_difficulties,
            true
        )
    ) {

        die(
            "Invalid difficulty selected."
        );
    }

    // =====================================================
    // ALLOWED QUESTION COUNTS
    // =====================================================

    $allowed_counts = [
        5,
        10,
        15
    ];

    if (
        !in_array(
            $question_count,
            $allowed_counts,
            true
        )
    ) {

        $question_count = 5;
    }

    // =====================================================
    // API KEY
    // =====================================================

    if (!geminiKeyValid()) {

        die(
            "Gemini API key is not configured. " .
            "Please check config/ai_config.php."
        );
    }

    // =====================================================
    // RANDOM SEED
    // =====================================================

    try {

        $random_seed =
            bin2hex(
                random_bytes(16)
            );

    }
    catch (Exception $e) {

        $random_seed =
            uniqid(
                "",
                true
            );
    }

    // =====================================================
    // QUESTION STORAGE
    // =====================================================

    $questions = [];

    $last_gemini_error = "";

    // =====================================================
    // GENERATION ATTEMPTS
    // =====================================================

    // We make several API calls if Gemini produces
    // duplicate questions.

    $max_attempts = 5;

    for (
        $attempt = 1;
        $attempt <= $max_attempts;
        $attempt++
    ) {

        // -------------------------------------------------
        // HOW MANY MORE QUESTIONS ARE REQUIRED?
        // -------------------------------------------------

        $remaining =
            $question_count -
            count($questions);

        if ($remaining <= 0) {
            break;
        }

        // -------------------------------------------------
        // CREATE EXCLUSION LIST
        // -------------------------------------------------

        $excluded_text = "";

        if (
            count($questions) > 0
        ) {

            foreach (
                $questions as $index => $old_question
            ) {

                $excluded_text .=
                    ($index + 1) .
                    ". " .
                    $old_question["question"] .
                    "\n";
            }

        }
        else {

            $excluded_text =
                "No previous questions. " .
                "This is the first generation.";
        }

        // -------------------------------------------------
        // CREATE RANDOM ATTEMPT SEED
        // -------------------------------------------------

        try {

            $attempt_seed =
                bin2hex(
                    random_bytes(12)
                );

        }
        catch (Exception $e) {

            $attempt_seed =
                uniqid(
                    "",
                    true
                );
        }

        // -------------------------------------------------
        // GEMINI PROMPT
        // -------------------------------------------------

        $prompt = "

You are a professional technical interviewer.

You are generating questions for the SmartPortfolio
AI Mock Interview system.

JOB ROLE:
$job_role

DIFFICULTY:
$difficulty

QUESTIONS STILL REQUIRED:
$remaining

INTERVIEW RANDOM SEED:
$random_seed

CURRENT GENERATION ATTEMPT:
$attempt

ATTEMPT RANDOM SEED:
$attempt_seed


========================================================
VERY IMPORTANT
========================================================

Generate ONLY NEW questions.

The questions listed below have ALREADY been used in
this interview.

You MUST NOT:

- repeat them
- paraphrase them
- ask the same concept in different words
- ask a question that has the same expected answer
- ask another question testing essentially the same topic


ALREADY USED QUESTIONS:

$excluded_text


========================================================
QUESTION DIVERSITY RULES
========================================================

Each question should test a DIFFERENT technical topic.

For example, for a Python Developer interview, use
different topics such as:

- Python data types
- lists and tuples
- dictionaries
- functions
- lambda functions
- exception handling
- file handling
- OOP
- inheritance
- modules
- packages
- decorators
- generators
- iterators
- database connectivity
- APIs
- testing
- debugging
- memory management
- virtual environments


Do NOT ask several questions about the same topic.

For example, these are NOT acceptable together:

Question A:
What is a Python list?

Question B:
How do you create and use a list in Python?

Question C:
What are the advantages of Python lists?

These all test the same topic.

Instead, use completely different concepts.


========================================================
QUESTION REQUIREMENTS
========================================================

1. Generate exactly $remaining new questions.

2. Every question must be unique.

3. Every question must test a different concept.

4. Do not repeat or paraphrase the already used
   questions.

5. Do not ask the same concept again.

6. Questions must match the job role.

7. Questions must match the difficulty.

8. Mix conceptual and practical questions.

9. Do not provide answers.

10. Do not provide explanations.

11. Do not number questions inside the question text.

12. Return ONLY valid JSON.

13. Before returning the response, compare every new
    question with all already used questions.

14. Remove any duplicate or near-duplicate question
    before returning the response.

15. Prefer different technical topics over different
    wording of the same topic.


========================================================
REQUIRED JSON FORMAT
========================================================

{
    \"questions\": [
        {
            \"question\": \"Question text\"
        }
    ]
}

Return exactly $remaining NEW questions.
";

        // -------------------------------------------------
        // CALL GEMINI
        // -------------------------------------------------

        $gemini_result =
            callGemini(
                $prompt
            );

        // -------------------------------------------------
        // API FAILURE
        // -------------------------------------------------

        if (
            !$gemini_result["success"]
        ) {

            $last_gemini_error =
                $gemini_result["message"];

            continue;
        }

        // -------------------------------------------------
        // GET DATA
        // -------------------------------------------------

        $questions_data =
            $gemini_result["data"];

        if (
            !isset(
                $questions_data["questions"]
            ) ||
            !is_array(
                $questions_data["questions"]
            )
        ) {

            $last_gemini_error =
                "Gemini returned an invalid question format.";

            continue;
        }

        // -------------------------------------------------
        // PROCESS EACH QUESTION
        // -------------------------------------------------

        foreach (
            $questions_data["questions"]
            as $question_item
        ) {

            // ---------------------------------------------
            // ARRAY FORMAT
            // ---------------------------------------------

            if (
                is_array($question_item) &&
                isset(
                    $question_item["question"]
                )
            ) {

                $question_text =
                    trim(
                        (string)
                        $question_item["question"]
                    );
            }

            // ---------------------------------------------
            // STRING FORMAT
            // ---------------------------------------------

            elseif (
                is_string($question_item)
            ) {

                $question_text =
                    trim(
                        $question_item
                    );
            }

            else {

                continue;
            }

            // ---------------------------------------------
            // EMPTY QUESTION
            // ---------------------------------------------

            if (
                $question_text === ""
            ) {
                continue;
            }

            // ---------------------------------------------
            // CHECK AGAINST ALL QUESTIONS ALREADY SAVED
            // ---------------------------------------------

            if (
                isDuplicateQuestion(
                    $question_text,
                    $questions
                )
            ) {

                // Duplicate detected.
                // Do not add it.
                continue;
            }

            // ---------------------------------------------
            // ADD UNIQUE QUESTION
            // ---------------------------------------------

            $questions[] = [

                "question" =>
                    $question_text
            ];

            // ---------------------------------------------
            // STOP WHEN WE HAVE ENOUGH
            // ---------------------------------------------

            if (
                count($questions) >=
                $question_count
            ) {
                break;
            }
        }

        // -------------------------------------------------
        // CHECK IF ENOUGH QUESTIONS
        // -------------------------------------------------

        if (
            count($questions) >=
            $question_count
        ) {

            break;
        }

        // -------------------------------------------------
        // GEMINI DID NOT PROVIDE ENOUGH UNIQUE QUESTIONS
        // -------------------------------------------------

        $last_gemini_error =
            "Gemini generated repeated or insufficient " .
            "unique questions. Trying another generation.";
    }

    // =====================================================
    // FINAL VALIDATION
    // =====================================================

    if (
        count($questions) <
        $question_count
    ) {

        echo "<!DOCTYPE html>";
        echo "<html>";
        echo "<head>";
        echo "<title>Interview Generation Error</title>";
        echo "<style>";
        echo "
            body {
                font-family: Arial, sans-serif;
                background: #f8fafc;
                padding: 50px;
            }

            .error-box {
                max-width: 700px;
                margin: auto;
                background: white;
                padding: 30px;
                border-radius: 15px;
                box-shadow: 0 10px 30px rgba(0,0,0,0.08);
            }

            h2 {
                color: #dc2626;
            }

            a {
                display: inline-block;
                margin-top: 20px;
                padding: 12px 20px;
                background: #4f46e5;
                color: white;
                text-decoration: none;
                border-radius: 8px;
            }
        ";
        echo "</style>";
        echo "</head>";
        echo "<body>";

        echo "<div class='error-box'>";

        echo "<h2>Unable to create a unique interview</h2>";

        echo "<p>";
        echo "Gemini could not generate ";
        echo e($question_count);
        echo " sufficiently different questions.";
        echo "</p>";

        if (
            $last_gemini_error !== ""
        ) {

            echo "<p>";
            echo "<strong>Details:</strong><br>";
            echo e(
                $last_gemini_error
            );
            echo "</p>";
        }

        echo "<a href='index.php?new=1'>";
        echo "Start New Interview";
        echo "</a>";

        echo "</div>";

        echo "</body>";
        echo "</html>";

        exit;
    }

    // =====================================================
    // SAVE INTERVIEW
    // =====================================================

    $_SESSION["mock_interview"] = [

        "job_role" =>
            $job_role,

        "difficulty" =>
            $difficulty,

        "question_count" =>
            count($questions),

        "questions" =>
            $questions,

        "current_question" =>
            0,

        "answers" =>
            [],

        "evaluations" =>
            [],

        "overall_score" =>
            0,

        "evaluation_status" =>
            "pending",

        "evaluation_error" =>
            "",

        "started_at" =>
            date(
                "Y-m-d H:i:s"
            )
    ];

    // =====================================================
    // REDIRECT AFTER GENERATION
    // =====================================================

    header(
        "Location: interview.php"
    );

    exit;
}

// =========================================================
// CHECK INTERVIEW SESSION
// =========================================================

if (
    !isset(
        $_SESSION["mock_interview"]
    )
) {

    header(
        "Location: index.php"
    );

    exit;
}

// =========================================================
// HANDLE ANSWER SUBMISSION
// =========================================================

if (
    $_SERVER["REQUEST_METHOD"] === "POST" &&
    isset($_POST["answer"])
) {

    // -----------------------------------------------------
    // GET CURRENT QUESTION
    // -----------------------------------------------------

    $current_question =
        intval(
            $_SESSION["mock_interview"]
            ["current_question"]
        );

    // -----------------------------------------------------
    // TOTAL QUESTIONS
    // -----------------------------------------------------

    $total_questions =
        count(
            $_SESSION["mock_interview"]
            ["questions"]
        );

    // -----------------------------------------------------
    // PROTECTION AGAINST EXTRA SUBMISSION
    // -----------------------------------------------------

    if (
        $current_question >=
        $total_questions
    ) {

        header(
            "Location: evaluate.php"
        );

        exit;
    }

    // -----------------------------------------------------
    // GET ANSWER
    // -----------------------------------------------------

    $answer =
        trim(
            $_POST["answer"] ?? ""
        );

    // -----------------------------------------------------
    // EMPTY ANSWER
    // -----------------------------------------------------

    if (
        $answer === ""
    ) {

        $_SESSION[
            "mock_interview_error"
        ] =
            "Please write your answer before continuing.";

    }

    else {

        // -------------------------------------------------
        // SAVE ANSWER
        // -------------------------------------------------

        $_SESSION[
            "mock_interview"
        ]["answers"][
            $current_question
        ] = $answer;

        // -------------------------------------------------
        // LAST QUESTION
        // -------------------------------------------------

        if (
            $current_question >=
            ($total_questions - 1)
        ) {

            $_SESSION[
                "mock_interview"
            ]["current_question"] =
                $total_questions;

            // -------------------------------------------------
            // SEND TO AI EVALUATION
            // -------------------------------------------------

            header(
                "Location: evaluate.php"
            );

            exit;
        }

        // -------------------------------------------------
        // MOVE TO NEXT QUESTION
        // -------------------------------------------------

        $_SESSION[
            "mock_interview"
        ]["current_question"] =
            $current_question + 1;

        // -------------------------------------------------
        // PRG REDIRECT
        //
        // This prevents browser refresh from submitting
        // the same answer again.
        // -------------------------------------------------

        header(
            "Location: interview.php"
        );

        exit;
    }
}

// =========================================================
// GET INTERVIEW DATA
// =========================================================

$interview =
    $_SESSION["mock_interview"];

$current_question =
    intval(
        $interview["current_question"]
    );

$questions =
    $interview["questions"];

$total_questions =
    count($questions);

$job_role =
    $interview["job_role"];

$difficulty =
    $interview["difficulty"];

// =========================================================
// SAFETY CHECK
// =========================================================

if (
    $current_question < 0 ||
    $current_question >= $total_questions
) {

    header(
        "Location: evaluate.php"
    );

    exit;
}

// =========================================================
// GET CURRENT QUESTION
// =========================================================

$current_question_item =
    $questions[
        $current_question
    ];

if (
    is_array(
        $current_question_item
    ) &&
    isset(
        $current_question_item["question"]
    )
) {

    $current_question_text =
        $current_question_item["question"];
}

else {

    $current_question_text =
        (string)
        $current_question_item;
}

// =========================================================
// QUESTION NUMBER
// =========================================================

$question_number =
    $current_question + 1;

// =========================================================
// PROGRESS
// =========================================================

$progress =
    (
        $question_number /
        $total_questions
    ) * 100;

// =========================================================
// ERROR MESSAGE
// =========================================================

$error_message =
    $_SESSION[
        "mock_interview_error"
    ] ?? "";

unset(
    $_SESSION[
        "mock_interview_error"
    ]
);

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
        Mock Interview | Smart Portfolio
    </title>

    <style>

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {

            font-family:
                Arial,
                Helvetica,
                sans-serif;

            background:
                linear-gradient(
                    135deg,
                    #eef2ff,
                    #f8fafc
                );

            min-height: 100vh;

            color:
                #1e293b;
        }

        .container {

            width: 90%;

            max-width: 950px;

            margin:
                50px auto;
        }

        .header {

            background:
                white;

            border-radius:
                20px;

            padding:
                30px;

            box-shadow:
                0 10px 30px
                rgba(0,0,0,0.08);

            margin-bottom:
                25px;
        }

        .header h1 {

            font-size:
                30px;

            margin-bottom:
                10px;
        }

        .header p {

            color:
                #64748b;

            margin-bottom:
                15px;
        }

        .details {

            display:
                flex;

            gap:
                12px;

            flex-wrap:
                wrap;
        }

        .badge {

            background:
                #eef2ff;

            color:
                #4338ca;

            padding:
                8px 14px;

            border-radius:
                20px;

            font-size:
                14px;

            font-weight:
                bold;
        }

        .progress-container {

            margin-top:
                20px;
        }

        .progress-text {

            display:
                flex;

            justify-content:
                space-between;

            margin-bottom:
                8px;

            font-size:
                14px;

            color:
                #64748b;
        }

        .progress-bar {

            width:
                100%;

            height:
                10px;

            background:
                #e2e8f0;

            border-radius:
                10px;

            overflow:
                hidden;
        }

        .progress-fill {

            height:
                100%;

            width:
                <?php echo $progress; ?>%;

            background:
                #4f46e5;

            border-radius:
                10px;
        }

        .question-card {

            background:
                white;

            border-radius:
                20px;

            padding:
                35px;

            box-shadow:
                0 10px 30px
                rgba(0,0,0,0.08);
        }

        .question-label {

            color:
                #4f46e5;

            font-weight:
                bold;

            margin-bottom:
                15px;

            font-size:
                15px;
        }

        .question {

            font-size:
                25px;

            line-height:
                1.5;

            margin-bottom:
                25px;
        }

        textarea {

            width:
                100%;

            min-height:
                180px;

            resize:
                vertical;

            padding:
                18px;

            border:
                1px solid #cbd5e1;

            border-radius:
                12px;

            font-size:
                16px;

            line-height:
                1.6;

            outline:
                none;
        }

        textarea:focus {

            border-color:
                #4f46e5;

            box-shadow:
                0 0 0 3px
                rgba(79,70,229,0.12);
        }

        .error {

            background:
                #fee2e2;

            color:
                #b91c1c;

            padding:
                12px 15px;

            border-radius:
                10px;

            margin-bottom:
                20px;
        }

        .actions {

            display:
                flex;

            justify-content:
                space-between;

            align-items:
                center;

            margin-top:
                20px;

            gap:
                15px;
        }

        .back-button {

            text-decoration:
                none;

            color:
                #475569;

            font-weight:
                bold;
        }

        .next-button {

            border:
                none;

            background:
                #4f46e5;

            color:
                white;

            padding:
                14px 25px;

            border-radius:
                10px;

            font-size:
                16px;

            font-weight:
                bold;

            cursor:
                pointer;
        }

        .next-button:hover {

            background:
                #4338ca;
        }

        @media (max-width: 600px) {

            .container {

                width:
                    94%;

                margin:
                    25px auto;
            }

            .header,
            .question-card {

                padding:
                    22px;
            }

            .question {

                font-size:
                    21px;
            }

            .actions {

                flex-direction:
                    column;

                align-items:
                    stretch;
            }

            .next-button {

                width:
                    100%;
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
            🎤 Mock Interview
        </h1>

        <p>
            Answer the AI-generated interview questions
            as if you are attending a real interview.
        </p>

        <div class="details">

            <span class="badge">

                💼

                <?php
                echo e(
                    $job_role
                );
                ?>

            </span>

            <span class="badge">

                📊

                <?php
                echo e(
                    $difficulty
                );
                ?>

            </span>

            <span class="badge">

                🤖 Gemini AI

            </span>

        </div>

        <div class="progress-container">

            <div class="progress-text">

                <span>

                    Question

                    <?php
                    echo $question_number;
                    ?>

                    of

                    <?php
                    echo $total_questions;
                    ?>

                </span>

                <span>

                    <?php
                    echo round(
                        $progress
                    );
                    ?>%

                </span>

            </div>

            <div class="progress-bar">

                <div
                    class="progress-fill"
                ></div>

            </div>

        </div>

    </div>

    <!-- =================================================
         QUESTION CARD
         ================================================= -->

    <div class="question-card">

        <?php
        if (
            $error_message !== ""
        ):
        ?>

            <div class="error">

                <?php
                echo e(
                    $error_message
                );
                ?>

            </div>

        <?php
        endif;
        ?>

        <div class="question-label">

            QUESTION

            <?php
            echo $question_number;
            ?>

        </div>

        <div class="question">

            <?php
            echo e(
                $current_question_text
            );
            ?>

        </div>

        <form
            method="POST"
            action="interview.php"
        >

            <textarea
                name="answer"
                placeholder="Type your answer here..."
                required
            ></textarea>

            <div class="actions">

                <a
                    href="../dashboard.php"
                    class="back-button"
                >
                    ← Exit Interview
                </a>

                <button
                    type="submit"
                    class="next-button"
                >

                    <?php

                    if (
                        $question_number >=
                        $total_questions
                    ) {

                        echo
                            "Finish Interview →";

                    }
                    else {

                        echo
                            "Next Question →";

                    }

                    ?>

                </button>

            </div>

        </form>

    </div>

</div>

</body>

</html>