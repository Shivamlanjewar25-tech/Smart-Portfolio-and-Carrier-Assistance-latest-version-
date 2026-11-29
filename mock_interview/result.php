<?php

// =========================================================
// SMART PORTFOLIO
// AI MOCK INTERVIEW
// RESULT PAGE
// =========================================================


// =========================================================
// START SESSION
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
// CHECK INTERVIEW DATA
// =========================================================
//
// If there is no current interview in the session,
// don't show a result page.
//
// Send the user back to the Mock Interview start page.
// =========================================================

if (
    !isset($_SESSION["mock_interview"])
    ||
    !is_array($_SESSION["mock_interview"])
) {

    header("Location: index.php");

    exit;
}


// =========================================================
// GET INTERVIEW DATA
// =========================================================

$interview = $_SESSION["mock_interview"];


// =========================================================
// GET BASIC INFORMATION
// =========================================================

$job_role =
    $interview["job_role"]
    ??
    "Not specified";


$difficulty =
    $interview["difficulty"]
    ??
    "Not specified";


$questions =
    $interview["questions"]
    ??
    [];


$answers =
    $interview["answers"]
    ??
    [];


$evaluations =
    $interview["evaluations"]
    ??
    [];


$overall_score =
    intval(
        $interview["overall_score"]
        ??
        0
    );


$evaluation_status =
    $interview["evaluation_status"]
    ??
    "pending";


$evaluation_error =
    $interview["evaluation_error"]
    ??
    "";


// =========================================================
// TOTAL QUESTIONS
// =========================================================

$total_questions =
    count($questions);


// =========================================================
// ANSWERED QUESTIONS
// =========================================================

$answered_questions = 0;


foreach (
    $answers
    as $answer
) {

    if (
        trim(
            (string)$answer
        ) !== ""
    ) {

        $answered_questions++;
    }
}


// =========================================================
// COMPLETION PERCENTAGE
// =========================================================

$completion_percentage = 0;


if (
    $total_questions > 0
) {

    $completion_percentage =
        round(
            (
                $answered_questions /
                $total_questions
            ) * 100
        );
}


// =========================================================
// ESCAPE HTML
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
// FIND EVALUATION
// =========================================================

function getEvaluation(
    $evaluations,
    $question_number
) {

    foreach (
        $evaluations
        as $evaluation
    ) {

        if (
            intval(
                $evaluation["question_number"]
                ??
                0
            )
            ===
            $question_number
        ) {

            return $evaluation;
        }
    }


    return null;
}


// =========================================================
// SCORE CSS CLASS
// =========================================================

function getScoreClass($score)
{

    $score =
        intval($score);


    if (
        $score >= 80
    ) {

        return "score-good";
    }


    if (
        $score >= 50
    ) {

        return "score-medium";
    }


    return "score-low";
}


// =========================================================
// STATUS CSS CLASS
// =========================================================

function getStatusClass($status)
{

    $status =
        strtolower(
            trim($status)
        );


    // Correct
    if (
        strpos(
            $status,
            "correct"
        ) !== false
        &&
        strpos(
            $status,
            "partial"
        ) === false
        &&
        strpos(
            $status,
            "mostly"
        ) === false
    ) {

        return "status-correct";
    }


    // Partially correct
    if (
        strpos(
            $status,
            "partial"
        ) !== false
        ||
        strpos(
            $status,
            "mostly"
        ) !== false
    ) {

        return "status-partial";
    }


    // Incorrect
    return "status-incorrect";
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

        Interview Result | Smart Portfolio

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

            min-height:
                100vh;

            color:
                #1e293b;
        }


        .container {

            width:
                92%;

            max-width:
                1100px;

            margin:
                40px auto 60px;
        }


        .header {

            background:
                white;

            border-radius:
                22px;

            padding:
                32px;

            box-shadow:
                0 10px 35px
                rgba(0,0,0,0.08);

            margin-bottom:
                25px;
        }


        .header h1 {

            font-size:
                32px;

            margin-bottom:
                10px;
        }


        .header p {

            color:
                #64748b;

            line-height:
                1.6;
        }


        .details {

            display:
                flex;

            gap:
                12px;

            flex-wrap:
                wrap;

            margin-top:
                20px;
        }


        .badge {

            background:
                #eef2ff;

            color:
                #4338ca;

            padding:
                9px 15px;

            border-radius:
                20px;

            font-size:
                14px;

            font-weight:
                bold;
        }


        .score-section {

            background:
                white;

            border-radius:
                22px;

            padding:
                35px;

            box-shadow:
                0 10px 35px
                rgba(0,0,0,0.08);

            margin-bottom:
                25px;

            text-align:
                center;
        }


        .score-section h2 {

            font-size:
                22px;

            margin-bottom:
                25px;
        }


        .score-circle {

            width:
                180px;

            height:
                180px;

            border-radius:
                50%;

            margin:
                0 auto 20px;

            display:
                flex;

            flex-direction:
                column;

            justify-content:
                center;

            align-items:
                center;

            background:
                #eef2ff;

            border:
                12px solid
                #4f46e5;
        }


        .score-number {

            font-size:
                48px;

            font-weight:
                bold;

            color:
                #4338ca;
        }


        .score-label {

            color:
                #64748b;

            font-size:
                14px;
        }


        .score-description {

            color:
                #64748b;

            line-height:
                1.6;

            max-width:
                650px;

            margin:
                auto;
        }


        .completion-box {

            background:
                #f8fafc;

            border:
                1px solid
                #e2e8f0;

            border-radius:
                15px;

            padding:
                20px;

            margin-top:
                25px;
        }


        .completion-box strong {

            color:
                #1e293b;
        }


        .evaluation-warning {

            background:
                #fff7ed;

            border:
                1px solid
                #fed7aa;

            color:
                #9a3412;

            padding:
                18px 20px;

            border-radius:
                12px;

            margin-bottom:
                25px;

            line-height:
                1.6;
        }


        .evaluation-warning-title {

            font-size:
                18px;

            font-weight:
                bold;

            margin-bottom:
                10px;
        }


        .technical-error {

            background:
                #ffffff;

            border:
                1px solid
                #fdba74;

            border-radius:
                10px;

            padding:
                12px;

            margin-top:
                12px;

            font-family:
                Consolas,
                "Courier New",
                monospace;

            font-size:
                13px;

            word-break:
                break-word;

            color:
                #7c2d12;
        }


        .evaluation-success {

            background:
                #ecfdf5;

            border:
                1px solid
                #a7f3d0;

            color:
                #065f46;

            padding:
                16px 18px;

            border-radius:
                12px;

            margin-bottom:
                25px;

            line-height:
                1.5;
        }


        .answers-section h2 {

            font-size:
                25px;

            margin-bottom:
                20px;
        }


        .answer-card {

            background:
                white;

            border-radius:
                20px;

            padding:
                28px;

            margin-bottom:
                20px;

            box-shadow:
                0 8px 25px
                rgba(0,0,0,0.07);
        }


        .question-number {

            color:
                #4f46e5;

            font-weight:
                bold;

            font-size:
                14px;

            margin-bottom:
                10px;

            text-transform:
                uppercase;
        }


        .question-text {

            font-size:
                20px;

            font-weight:
                bold;

            line-height:
                1.5;

            margin-bottom:
                20px;
        }


        .answer-title {

            font-size:
                14px;

            color:
                #64748b;

            font-weight:
                bold;

            margin-bottom:
                8px;
        }


        .user-answer {

            background:
                #f8fafc;

            border:
                1px solid
                #e2e8f0;

            border-radius:
                12px;

            padding:
                16px;

            line-height:
                1.6;

            white-space:
                pre-wrap;

            margin-bottom:
                20px;
        }


        .evaluation-box {

            border-top:
                1px solid
                #e2e8f0;

            padding-top:
                20px;
        }


        .evaluation-header {

            display:
                flex;

            justify-content:
                space-between;

            align-items:
                center;

            gap:
                15px;

            flex-wrap:
                wrap;

            margin-bottom:
                15px;
        }


        .evaluation-title {

            font-weight:
                bold;

            color:
                #334155;
        }


        .evaluation-score {

            font-size:
                25px;

            font-weight:
                bold;

            padding:
                8px 14px;

            border-radius:
                10px;
        }


        .score-good {

            color:
                #166534;

            background:
                #dcfce7;
        }


        .score-medium {

            color:
                #92400e;

            background:
                #fef3c7;
        }


        .score-low {

            color:
                #991b1b;

            background:
                #fee2e2;
        }


        .status {

            display:
                inline-block;

            padding:
                7px 12px;

            border-radius:
                20px;

            font-size:
                13px;

            font-weight:
                bold;

            margin-bottom:
                12px;
        }


        .status-correct {

            color:
                #166534;

            background:
                #dcfce7;
        }


        .status-partial {

            color:
                #92400e;

            background:
                #fef3c7;
        }


        .status-incorrect {

            color:
                #991b1b;

            background:
                #fee2e2;
        }


        .feedback {

            background:
                #f8fafc;

            border-left:
                4px solid
                #4f46e5;

            padding:
                15px;

            line-height:
                1.6;

            color:
                #475569;

            border-radius:
                0 10px 10px 0;
        }


        .not-evaluated {

            color:
                #64748b;

            background:
                #f8fafc;

            padding:
                15px;

            border-radius:
                10px;

            line-height:
                1.5;
        }


        .actions {

            display:
                flex;

            justify-content:
                center;

            gap:
                15px;

            flex-wrap:
                wrap;

            margin-top:
                30px;
        }


        .button {

            text-decoration:
                none;

            padding:
                14px 24px;

            border-radius:
                10px;

            font-weight:
                bold;

            display:
                inline-block;

            transition:
                0.2s ease;
        }


        .primary-button {

            background:
                #4f46e5;

            color:
                white;
        }


        .primary-button:hover {

            background:
                #4338ca;

            transform:
                translateY(-2px);
        }


        .secondary-button {

            background:
                white;

            color:
                #475569;

            border:
                1px solid
                #cbd5e1;
        }


        .secondary-button:hover {

            background:
                #f8fafc;

            transform:
                translateY(-2px);
        }


        @media (max-width: 600px) {

            .container {

                width:
                    94%;

                margin:
                    25px auto 40px;
            }


            .header,
            .score-section,
            .answer-card {

                padding:
                    22px;
            }


            .header h1 {

                font-size:
                    26px;
            }


            .score-circle {

                width:
                    150px;

                height:
                    150px;
            }


            .score-number {

                font-size:
                    40px;
            }


            .question-text {

                font-size:
                    18px;
            }


            .button {

                width:
                    100%;

                text-align:
                    center;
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

            🎉 Interview Completed

        </h1>


        <p>

            Your AI mock interview has been completed.

            Gemini AI evaluates your answers based on
            correctness, relevance and understanding.

        </p>


        <div class="details">


            <span class="badge">

                💼

                <?php

                echo e($job_role);

                ?>

            </span>


            <span class="badge">

                📊

                <?php

                echo e($difficulty);

                ?>

            </span>


            <span class="badge">

                📝

                <?php

                echo $total_questions;

                ?>

                Questions

            </span>


            <span class="badge">

                🤖 Gemini AI

            </span>


        </div>

    </div>


    <!-- =================================================
         OVERALL SCORE
         ================================================= -->

    <div class="score-section">


        <h2>

            Overall AI Evaluation

        </h2>


        <div class="score-circle">


            <div class="score-number">

                <?php

                echo $overall_score;

                ?>%

            </div>


            <div class="score-label">

                AI Score

            </div>

        </div>


        <p class="score-description">

            This percentage represents the AI evaluation
            of your interview answers.

        </p>


        <div class="completion-box">

            You answered

            <strong>

                <?php

                echo $answered_questions;

                ?>

            </strong>

            out of

            <strong>

                <?php

                echo $total_questions;

                ?>

            </strong>

            questions.


            <br>


            Interview completion:

            <strong>

                <?php

                echo $completion_percentage;

                ?>%

            </strong>

        </div>

    </div>


    <!-- =================================================
         EVALUATION STATUS
         ================================================= -->

    <?php if ($evaluation_status === "success"): ?>


        <div class="evaluation-success">

            <strong>

                ✅ AI Evaluation Completed

            </strong>

            <br>

            Gemini AI successfully evaluated your
            interview answers.

        </div>


    <?php elseif ($evaluation_status === "failed"): ?>


        <div class="evaluation-warning">


            <div class="evaluation-warning-title">

                ⚠ AI Evaluation Unavailable

            </div>


            <div>

                The interview itself was completed successfully,
                but Gemini AI could not evaluate your answers.

            </div>


            <?php if ($evaluation_error !== ""): ?>


                <div class="technical-error">

                    <strong>

                        Technical Error:

                    </strong>

                    <br><br>

                    <?php

                    echo e(
                        $evaluation_error
                    );

                    ?>

                </div>


            <?php endif; ?>


        </div>


    <?php endif; ?>


    <!-- =================================================
         ANSWERS SECTION
         ================================================= -->

    <div class="answers-section">


        <h2>

            📋 Your Interview Answers

        </h2>


        <?php


        // =================================================
        // LOOP THROUGH QUESTIONS
        // =================================================

        for (
            $i = 0;
            $i < $total_questions;
            $i++
        ):


            // Get question.
            $question_item =
                $questions[$i]
                ??
                "";


            // Handle array question.
            if (
                is_array($question_item)
                &&
                isset(
                    $question_item["question"]
                )
            ) {

                $question_text =
                    $question_item["question"];

            } else {

                $question_text =
                    (string)$question_item;
            }


            // Get user answer.
            $user_answer =
                $answers[$i]
                ??
                "No answer provided.";


            // Get AI evaluation.
            $evaluation =
                getEvaluation(
                    $evaluations,
                    $i + 1
                );

        ?>


            <div class="answer-card">


                <!-- QUESTION NUMBER -->

                <div class="question-number">

                    QUESTION

                    <?php

                    echo $i + 1;

                    ?>

                </div>


                <!-- QUESTION -->

                <div class="question-text">

                    <?php

                    echo e(
                        $question_text
                    );

                    ?>

                </div>


                <!-- ANSWER TITLE -->

                <div class="answer-title">

                    YOUR ANSWER

                </div>


                <!-- USER ANSWER -->

                <div class="user-answer">

                    <?php

                    echo e(
                        $user_answer
                    );

                    ?>

                </div>


                <!-- AI EVALUATION -->

                <div class="evaluation-box">


                    <?php if ($evaluation !== null): ?>


                        <?php

                        $score =
                            intval(
                                $evaluation["score"]
                                ??
                                0
                            );


                        if ($score < 0) {

                            $score = 0;
                        }


                        if ($score > 100) {

                            $score = 100;
                        }


                        $status =
                            $evaluation["status"]
                            ??
                            "Not Evaluated";


                        $feedback =
                            $evaluation["feedback"]
                            ??
                            "No feedback available.";

                        ?>


                        <div class="evaluation-header">


                            <div class="evaluation-title">

                                🤖 AI Evaluation

                            </div>


                            <div
                                class="
                                    evaluation-score
                                    <?php

                                    echo e(
                                        getScoreClass(
                                            $score
                                        )
                                    );

                                    ?>
                                "
                            >

                                <?php

                                echo $score;

                                ?>%

                            </div>

                        </div>


                        <div
                            class="
                                status
                                <?php

                                echo e(
                                    getStatusClass(
                                        $status
                                    )
                                );

                                ?>
                            "
                        >

                            <?php

                            echo e(
                                $status
                            );

                            ?>

                        </div>


                        <div class="feedback">

                            <strong>

                                AI Feedback:

                            </strong>


                            <br><br>


                            <?php

                            echo e(
                                $feedback
                            );

                            ?>

                        </div>


                    <?php else: ?>


                        <div class="not-evaluated">

                            🤖 AI evaluation is not available
                            for this answer.

                        </div>


                    <?php endif; ?>


                </div>


            </div>


        <?php

        endfor;

        ?>

    </div>


    <!-- =================================================
         ACTION BUTTONS
         ================================================= -->

    <div class="actions">


        <!-- =================================================
             START NEW INTERVIEW
             ================================================= -->

        <a
            href="index.php?new=1"
            class="
                button
                primary-button
            "
        >

            🎤 Start New Interview

        </a>


        <!-- =================================================
             DASHBOARD
             ================================================= -->

        <a
            href="../dashboard.php"
            class="
                button
                secondary-button
            "
        >

            🏠 Back to Dashboard

        </a>


    </div>


</div>


</body>

</html>