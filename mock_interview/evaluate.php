<?php
/*
=========================================================
SMART PORTFOLIO - MOCK INTERVIEW AI EVALUATION
File: evaluate.php

Purpose:
- Takes all questions and user answers
- Sends them to Gemini AI
- Gemini evaluates EVERY answer
- Gives a percentage score for EVERY question
- Calculates the overall percentage
- Saves every evaluation in the session
- Redirects to result.php
=========================================================
*/


/* =========================================================
   1. START SESSION
   ========================================================= */
session_start();


/* =========================================================
   2. CHECK LOGIN
   ========================================================= */
if (!isset($_SESSION["user_id"])) {
    header("Location: ../auth/login.php");
    exit;
}


/* =========================================================
   3. LOAD GEMINI API CONFIGURATION
   ========================================================= */
require_once "../config/ai_config.php";


/* =========================================================
   4. CHECK INTERVIEW DATA
   ========================================================= */
if (!isset($_SESSION["mock_interview"])) {

    header("Location: index.php");
    exit;
}


/* =========================================================
   5. GET INTERVIEW DATA
   ========================================================= */

$interview = $_SESSION["mock_interview"];

$job_role = $interview["job_role"] ?? "Not specified";

$difficulty = $interview["difficulty"] ?? "Not specified";

$questions = $interview["questions"] ?? [];

$answers = $interview["answers"] ?? [];


/* =========================================================
   6. CHECK WHETHER QUESTIONS EXIST
   ========================================================= */

if (empty($questions)) {

    $_SESSION["mock_interview"]["evaluation_status"] = "failed";

    $_SESSION["mock_interview"]["evaluation_error"] =
        "No interview questions were found.";

    $_SESSION["mock_interview"]["evaluations"] = [];

    $_SESSION["mock_interview"]["overall_score"] = 0;

    header("Location: result.php");
    exit;
}


/* =========================================================
   7. PREPARE QUESTIONS AND ANSWERS
   ========================================================= */

$question_answer_data = [];


foreach ($questions as $index => $question) {

    /*
    Question number starts from 1.
    */
    $question_number = $index + 1;


    /*
    Get question text.
    */
    if (is_array($question)) {

        $question_text = $question["question"] ?? "";

    } else {

        $question_text = (string)$question;
    }


    /*
    Get user's answer.
    */
    $user_answer = $answers[$index] ?? "";


    /*
    Store question and answer.
    */
    $question_answer_data[] = [

        "question_number" => $question_number,

        "question" => $question_text,

        "answer" => $user_answer

    ];
}


/* =========================================================
   8. CONVERT QUESTIONS AND ANSWERS TO JSON
   ========================================================= */

$qa_json = json_encode(
    $question_answer_data,
    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
);


/* =========================================================
   9. CREATE GEMINI PROMPT
   ========================================================= */

$prompt = <<<PROMPT
You are an expert technical interviewer.

Evaluate the candidate's answers for a mock interview.

Job Role:
{$job_role}

Difficulty:
{$difficulty}

Here are the interview questions and candidate answers:

{$qa_json}

Evaluate EVERY question separately.

IMPORTANT RULES:

1. Evaluate EVERY question.
2. Do NOT skip any question.
3. Keep the question_number exactly the same as provided.
4. Give a score from 0 to 100 for every answer.
5. The score must be a number only.
6. The score should consider:
   - Correctness
   - Relevance
   - Completeness
   - Technical understanding
7. If an answer is empty, give score 0.
8. Use exactly one of these statuses:
   - Correct
   - Partially Correct
   - Incorrect
9. Give short and useful feedback.
10. Return exactly one evaluation object for EVERY question.
11. Return ONLY valid JSON.
12. Do NOT return Markdown.
13. Do NOT use ```json.
14. Do NOT add any explanation outside the JSON.

Return this structure:

{
  "evaluations": [
    {
      "question_number": 1,
      "score": 80,
      "status": "Correct",
      "feedback": "The answer correctly explains the main concept."
    },
    {
      "question_number": 2,
      "score": 50,
      "status": "Partially Correct",
      "feedback": "The answer contains the basic idea but misses important details."
    }
  ]
}

There MUST be one evaluation object for EVERY question.
PROMPT;


/* =========================================================
   10. GEMINI API URL
   ========================================================= */

$api_url =
    "https://generativelanguage.googleapis.com/v1beta/models/"
    . $GEMINI_MODEL
    . ":generateContent";


/* =========================================================
   11. CREATE GEMINI REQUEST
   ========================================================= */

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

        /*
        Lower temperature gives more consistent results.
        */
        "temperature" => 0.2,

        /*
        Ask Gemini to return JSON.
        */
        "responseMimeType" => "application/json"

    ]

];


/* =========================================================
   12. CONVERT REQUEST TO JSON
   ========================================================= */

$request_json = json_encode(
    $request_data,
    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
);


/* =========================================================
   13. INITIALIZE CURL
   ========================================================= */

$ch = curl_init($api_url);


/* =========================================================
   14. CURL SETTINGS
   ========================================================= */

curl_setopt_array($ch, [

    /*
    Use POST request.
    */
    CURLOPT_POST => true,

    /*
    Send JSON request.
    */
    CURLOPT_POSTFIELDS => $request_json,

    /*
    Return Gemini response.
    */
    CURLOPT_RETURNTRANSFER => true,

    /*
    Request headers.
    */
    CURLOPT_HTTPHEADER => [

        "Content-Type: application/json",

        "x-goog-api-key: " . $GEMINI_API_KEY

    ],

    /*
    Maximum request time.
    */
    CURLOPT_TIMEOUT => 60

]);


/* =========================================================
   15. SEND REQUEST TO GEMINI
   ========================================================= */

$response = curl_exec($ch);


/* =========================================================
   16. GET CURL ERROR
   ========================================================= */

$curl_error = curl_error($ch);


/* =========================================================
   17. GET HTTP STATUS CODE
   ========================================================= */

$http_code = curl_getinfo(
    $ch,
    CURLINFO_HTTP_CODE
);


/* =========================================================
   18. CLOSE CURL
   ========================================================= */

curl_close($ch);


/* =========================================================
   19. CHECK CURL ERROR
   ========================================================= */

if ($response === false) {

    $_SESSION["mock_interview"]["evaluation_status"] =
        "failed";

    $_SESSION["mock_interview"]["evaluation_error"] =
        "Gemini connection error: " . $curl_error;

    $_SESSION["mock_interview"]["evaluations"] = [];

    $_SESSION["mock_interview"]["overall_score"] = 0;

    header("Location: result.php");
    exit;
}


/* =========================================================
   20. CHECK HTTP ERROR
   ========================================================= */

if ($http_code < 200 || $http_code >= 300) {

    $error_data = json_decode(
        $response,
        true
    );

    $error_message = "";


    if (
        is_array($error_data) &&
        isset($error_data["error"]["message"])
    ) {

        $error_message =
            $error_data["error"]["message"];

    } else {

        $error_message =
            "Gemini API returned HTTP " . $http_code;
    }


    $_SESSION["mock_interview"]["evaluation_status"] =
        "failed";

    $_SESSION["mock_interview"]["evaluation_error"] =
        $error_message;

    $_SESSION["mock_interview"]["evaluations"] = [];

    $_SESSION["mock_interview"]["overall_score"] = 0;

    header("Location: result.php");
    exit;
}


/* =========================================================
   21. DECODE GEMINI RESPONSE
   ========================================================= */

$response_data = json_decode(
    $response,
    true
);


/* =========================================================
   22. GET GEMINI TEXT RESPONSE
   ========================================================= */

$ai_text = "";


if (
    isset(
        $response_data["candidates"][0]["content"]["parts"][0]["text"]
    )
) {

    $ai_text =
        $response_data["candidates"][0]["content"]["parts"][0]["text"];
}


/* =========================================================
   23. CHECK EMPTY AI RESPONSE
   ========================================================= */

if (trim($ai_text) === "") {

    $_SESSION["mock_interview"]["evaluation_status"] =
        "failed";

    $_SESSION["mock_interview"]["evaluation_error"] =
        "Gemini returned an empty evaluation response.";

    $_SESSION["mock_interview"]["evaluations"] = [];

    $_SESSION["mock_interview"]["overall_score"] = 0;

    header("Location: result.php");
    exit;
}


/* =========================================================
   24. REMOVE MARKDOWN JSON FENCES
   =========================================================

   Gemini may sometimes return:

   ```json
   {
       ...
   }

Remove those Markdown markers.
========================================================= */

$ai_text = trim($ai_text);

/*
Remove opening json. */ $ai_text = preg_replace( '/^json\s*/i',
'',
$ai_text
);

/*
Remove opening if present. */ $ai_text = preg_replace( '/^\s*/',
'',
$ai_text
);

/*
Remove closing . */ $ai_text = preg_replace( '/\s*$/',
'',
$ai_text
);

/*
Clean whitespace.
*/
$ai_text = trim($ai_text);

/* =========================================================
25. DECODE AI JSON
========================================================= */

$evaluation_data = json_decode(
$ai_text,
true
);

/* =========================================================
26. TRY TO RECOVER JSON

If Gemini adds extra text before or after JSON,
we extract the JSON object.
========================================================= */

if (
!is_array($evaluation_data) ||
!isset($evaluation_data["evaluations"]) ||
!is_array($evaluation_data["evaluations"])
) {

/*
Find first opening brace.
*/
$first_brace = strpos(
    $ai_text,
    "{"
);


/*
Find last closing brace.
*/
$last_brace = strrpos(
    $ai_text,
    "}"
);


/*
Check whether valid JSON boundaries exist.
*/
if (
    $first_brace !== false &&
    $last_brace !== false &&
    $last_brace > $first_brace
) {

    /*
    Extract possible JSON.
    */
    $possible_json = substr(
        $ai_text,
        $first_brace,
        $last_brace - $first_brace + 1
    );


    /*
    Decode extracted JSON.
    */
    $evaluation_data = json_decode(
        $possible_json,
        true
    );
}

}

/* =========================================================
27. CHECK EVALUATION JSON
========================================================= */

if (
!is_array($evaluation_data) ||
!isset($evaluation_data["evaluations"]) ||
!is_array($evaluation_data["evaluations"])
) {

$_SESSION["mock_interview"]["evaluation_status"] =
    "failed";

$_SESSION["mock_interview"]["evaluation_error"] =
    "Gemini returned an invalid evaluation format.";

$_SESSION["mock_interview"]["evaluations"] = [];

$_SESSION["mock_interview"]["overall_score"] = 0;

header("Location: result.php");
exit;

}

/* =========================================================
28. GET RAW EVALUATIONS
========================================================= */

$raw_evaluations =
$evaluation_data["evaluations"];

/* =========================================================
29. CREATE CLEAN EVALUATIONS ARRAY
========================================================= */

$evaluations = [];

/* =========================================================
30. PROCESS EVERY AI EVALUATION
========================================================= */

foreach ($raw_evaluations as $evaluation) {

/*
Make sure this is an array.
*/
if (!is_array($evaluation)) {
    continue;
}


/*
Get question number.
*/
$question_number =
    intval(
        $evaluation["question_number"] ?? 0
    );


/*
Ignore invalid question numbers.
*/
if ($question_number < 1) {
    continue;
}


/*
Get score.
*/
$score =
    intval(
        $evaluation["score"] ?? 0
    );


/*
Make sure score is between 0 and 100.
*/
if ($score < 0) {
    $score = 0;
}

if ($score > 100) {
    $score = 100;
}


/*
Get status.
*/
$status =
    trim(
        $evaluation["status"] ??
        "Not Evaluated"
    );


/*
Get feedback.
*/
$feedback =
    trim(
        $evaluation["feedback"] ??
        "No feedback available."
    );


/*
Store the evaluation.
*/
$evaluations[$question_number] = [

    "question_number" =>
        $question_number,

    "score" =>
        $score,

    "status" =>
        $status,

    "feedback" =>
        $feedback

];

}

/* =========================================================
31. MAKE SURE EVERY QUESTION HAS AN EVALUATION
========================================================= */

$final_evaluations = [];

$total_questions = count($questions);

/*
Loop through every question.

This guarantees that Q1, Q2, Q3, etc.
will all have an evaluation.
*/
for (
$i = 1;
$i <= $total_questions;
$i++
) {

/*
If Gemini evaluated this question,
use the Gemini result.
*/
if (isset($evaluations[$i])) {

    $final_evaluations[] =
        $evaluations[$i];

} else {

    /*
    If Gemini missed this question,
    create a fallback evaluation.
    */
    $final_evaluations[] = [

        "question_number" => $i,

        "score" => 0,

        "status" => "Evaluation Missing",

        "feedback" =>
            "AI did not return an evaluation for this question."

    ];
}

}

/* =========================================================
32. CALCULATE OVERALL SCORE
========================================================= */

$total_score = 0;

$evaluation_count =
count($final_evaluations);

/*
Add every individual question score.
*/
foreach ($final_evaluations as $evaluation) {

$total_score +=
    intval(
        $evaluation["score"]
    );

}

/*
Calculate average percentage.
*/
if ($evaluation_count > 0) {

$overall_score =
    round(
        $total_score / $evaluation_count
    );

} else {

$overall_score = 0;

}

/* =========================================================
33. SAVE INDIVIDUAL EVALUATIONS

THIS IS THE IMPORTANT PART.

Every question's score is saved here.
========================================================= */

$_SESSION["mock_interview"]["evaluations"] =
$final_evaluations;

/* =========================================================
34. SAVE OVERALL SCORE
========================================================= */

$_SESSION["mock_interview"]["overall_score"] =
$overall_score;

/* =========================================================
35. SAVE SUCCESS STATUS
========================================================= */

$_SESSION["mock_interview"]["evaluation_status"] =
"success";

/* =========================================================
36. CLEAR PREVIOUS ERROR
========================================================= */

$_SESSION["mock_interview"]["evaluation_error"] =
"";

/* =========================================================
37. REDIRECT TO RESULT PAGE
========================================================= */

header("Location: result.php");
exit;

?>


### Important final check

In `interview.php`, the **last-answer section** must contain:

```php
header("Location: evaluate.php");
exit;

and not:

header("Location: result.php");
exit;