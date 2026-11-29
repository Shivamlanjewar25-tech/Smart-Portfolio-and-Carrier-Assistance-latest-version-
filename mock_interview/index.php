<?php

// =========================================================
// SMART PORTFOLIO & CAREER ASSISTANT
// MOCK INTERVIEW - START PAGE
// =========================================================


// =========================================================
// START SESSION
// =========================================================

session_start();


// =========================================================
// START NEW INTERVIEW
// =========================================================
//
// When the user clicks "Start New Interview" from result.php,
// the URL becomes:
//
// index.php?new=1
//
// This section completely removes the previous interview
// from the PHP session before showing the new interview page.
// =========================================================

if (
    isset($_GET["new"])
    &&
    $_GET["new"] === "1"
) {

    // Remove the previous mock interview.
    unset($_SESSION["mock_interview"]);

    // Remove old interview variables if they exist.
    unset($_SESSION["mock_questions"]);
    unset($_SESSION["mock_answers"]);
    unset($_SESSION["mock_role"]);
    unset($_SESSION["mock_difficulty"]);

    // Redirect to clean index.php URL.
    header("Location: index.php");
    exit;
}


// =========================================================
// LOGIN SECURITY
// =========================================================

// Check whether the user is logged in.
if (!isset($_SESSION["user_id"])) {

    // User is not logged in.
    // Send the user to login page.
    header("Location: ../auth/login.php");

    // Stop execution.
    exit;
}


// =========================================================
// DATABASE CONNECTION
// =========================================================

// Load database connection.
require_once "../config/database.php";


// =========================================================
// GET LOGGED-IN USER
// =========================================================

// Get current user's ID.
$user_id = intval($_SESSION["user_id"]);


// =========================================================
// GET USER INFORMATION
// =========================================================

$sql = "
    SELECT
        name,
        email
    FROM users
    WHERE id = ?
    LIMIT 1
";


// Prepare SQL statement.
$stmt = $conn->prepare($sql);


// Check whether statement was prepared.
if (!$stmt) {

    die(
        "Database error: " .
        $conn->error
    );
}


// Attach user ID.
$stmt->bind_param(
    "i",
    $user_id
);


// Execute query.
$stmt->execute();


// Get result.
$result = $stmt->get_result();


// Check whether user exists.
if ($result->num_rows !== 1) {

    // Destroy invalid session.
    session_destroy();

    // Send user to login.
    header("Location: ../auth/login.php");

    exit;
}


// Get user information.
$user = $result->fetch_assoc();


// Close statement.
$stmt->close();


// Store user name.
$user_name = $user["name"];

// Store user email.
$user_email = $user["email"];

?>

<!DOCTYPE html>

<html lang="en">

<head>

    <!-- =================================================
         CHARACTER ENCODING
         ================================================= -->

    <meta charset="UTF-8">


    <!-- =================================================
         RESPONSIVE DESIGN
         ================================================= -->

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >


    <!-- =================================================
         PAGE TITLE
         ================================================= -->

    <title>
        Mock Interview | Smart Portfolio
    </title>


    <style>

        /* =================================================
           RESET
           ================================================= */

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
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
                #f5f3ff;

            color:
                #171525;

            min-height:
                100vh;
        }


        /* =================================================
           MAIN CONTAINER
           ================================================= */

        .page-container {

            width:
                100%;

            max-width:
                1100px;

            margin:
                0 auto;

            padding:
                40px 25px 60px;
        }


        /* =================================================
           BACK BUTTON
           ================================================= */

        .back-button {

            display:
                inline-block;

            margin-bottom:
                25px;

            text-decoration:
                none;

            color:
                #6d35e8;

            font-weight:
                600;
        }


        .back-button:hover {

            text-decoration:
                underline;
        }


        /* =================================================
           HERO CARD
           ================================================= */

        .hero-card {

            background:
                linear-gradient(
                    135deg,
                    #351574,
                    #7435df
                );

            color:
                white;

            border-radius:
                25px;

            padding:
                45px;

            margin-bottom:
                30px;

            box-shadow:
                0 15px 40px
                rgba(
                    61,
                    28,
                    130,
                    0.18
                );
        }


        .hero-card h1 {

            font-size:
                38px;

            margin-bottom:
                12px;
        }


        .hero-card p {

            font-size:
                17px;

            line-height:
                1.7;

            max-width:
                750px;

            opacity:
                0.92;
        }


        /* =================================================
           INTERVIEW CARD
           ================================================= */

        .interview-card {

            background:
                white;

            border-radius:
                22px;

            padding:
                35px;

            box-shadow:
                0 10px 30px
                rgba(
                    0,
                    0,
                    0,
                    0.06
                );
        }


        .interview-card h2 {

            font-size:
                25px;

            margin-bottom:
                10px;
        }


        .description {

            color:
                #73748a;

            margin-bottom:
                30px;

            line-height:
                1.6;
        }


        /* =================================================
           FORM
           ================================================= */

        .form-group {

            margin-bottom:
                22px;
        }


        .form-group label {

            display:
                block;

            font-weight:
                700;

            margin-bottom:
                9px;
        }


        .form-group select {

            width:
                100%;

            padding:
                14px 16px;

            border:
                1px solid #ddd9ed;

            border-radius:
                12px;

            font-size:
                15px;

            background:
                white;

            outline:
                none;
        }


        .form-group select:focus {

            border-color:
                #7435df;

            box-shadow:
                0 0 0 3px
                rgba(
                    116,
                    53,
                    223,
                    0.10
                );
        }


        /* =================================================
           INFO BOX
           ================================================= */

        .info-box {

            background:
                #f5f0ff;

            border-left:
                4px solid #7435df;

            padding:
                18px;

            border-radius:
                10px;

            margin:
                25px 0;

            color:
                #55516b;

            line-height:
                1.6;
        }


        /* =================================================
           START BUTTON
           ================================================= */

        .start-button {

            width:
                100%;

            border:
                none;

            border-radius:
                12px;

            padding:
                16px;

            background:
                linear-gradient(
                    135deg,
                    #6d35e8,
                    #8b4df0
                );

            color:
                white;

            font-size:
                16px;

            font-weight:
                700;

            cursor:
                pointer;
        }


        .start-button:hover {

            opacity:
                0.92;
        }


        /* =================================================
           USER INFORMATION
           ================================================= */

        .user-info {

            margin-top:
                25px;

            text-align:
                center;

            color:
                #85839a;

            font-size:
                14px;
        }


        /* =================================================
           MOBILE
           ================================================= */

        @media (max-width: 700px) {

            .page-container {

                padding:
                    25px 15px;
            }


            .hero-card {

                padding:
                    30px 22px;
            }


            .hero-card h1 {

                font-size:
                    29px;
            }


            .interview-card {

                padding:
                    25px 20px;
            }

        }

    </style>

</head>


<body>


<div class="page-container">


    <!-- =================================================
         BACK TO DASHBOARD
         ================================================= -->

    <a
        href="../dashboard.php"
        class="back-button"
    >

        ← Back to Dashboard

    </a>


    <!-- =================================================
         HERO
         ================================================= -->

    <section class="hero-card">

        <h1>

            🎤 Mock Interview

        </h1>


        <p>

            Practice for your real interview with
            AI-generated questions based on your
            selected job role and difficulty level.

        </p>

    </section>


    <!-- =================================================
         INTERVIEW SETUP
         ================================================= -->

    <section class="interview-card">

        <h2>

            Start Your Mock Interview

        </h2>


        <p class="description">

            Select your interview preferences.
            Questions will be generated dynamically
            for your selected role.

        </p>


        <!-- =================================================
             INTERVIEW FORM
             ================================================= -->

        <form
            action="interview.php"
            method="POST"
        >


            <!-- =================================================
                 JOB ROLE
                 ================================================= -->

            <div class="form-group">

                <label for="job_role">

                    Select Job Role

                </label>


                <select
                    name="job_role"
                    id="job_role"
                    required
                >

                    <option value="">

                        -- Select Job Role --

                    </option>


                    <option value="Software Developer">

                        Software Developer

                    </option>


                    <option value="Web Developer">

                        Web Developer

                    </option>


                    <option value="Python Developer">

                        Python Developer

                    </option>


                    <option value="Java Developer">

                        Java Developer

                    </option>


                    <option value="Data Analyst">

                        Data Analyst

                    </option>


                    <option value="Data Scientist">

                        Data Scientist

                    </option>


                    <option value="AI Engineer">

                        AI Engineer

                    </option>


                    <option value="Machine Learning Engineer">

                        Machine Learning Engineer

                    </option>


                    <option value="Frontend Developer">

                        Frontend Developer

                    </option>


                    <option value="Backend Developer">

                        Backend Developer

                    </option>


                    <option value="Full Stack Developer">

                        Full Stack Developer

                    </option>

                </select>

            </div>


            <!-- =================================================
                 DIFFICULTY
                 ================================================= -->

            <div class="form-group">

                <label for="difficulty">

                    Interview Difficulty

                </label>


                <select
                    name="difficulty"
                    id="difficulty"
                    required
                >

                    <option value="">

                        -- Select Difficulty --

                    </option>


                    <option value="Beginner">

                        Beginner

                    </option>


                    <option value="Intermediate">

                        Intermediate

                    </option>


                    <option value="Advanced">

                        Advanced

                    </option>

                </select>

            </div>


            <!-- =================================================
                 QUESTION COUNT
                 ================================================= -->

            <div class="form-group">

                <label for="question_count">

                    Number of Questions

                </label>


                <select
                    name="question_count"
                    id="question_count"
                    required
                >

                    <option value="5">

                        5 Questions

                    </option>


                    <option value="10">

                        10 Questions

                    </option>


                    <option value="15">

                        15 Questions

                    </option>

                </select>

            </div>


            <!-- =================================================
                 INFORMATION
                 ================================================= -->

            <div class="info-box">

                <strong>

                    🤖 AI-Powered Interview

                </strong>


                <br>


                The questions will be generated
                dynamically based on your selected
                job role and difficulty. They will
                not come from a fixed question list.

            </div>


            <!-- =================================================
                 START BUTTON
                 ================================================= -->

            <button
                type="submit"
                class="start-button"
            >

                Start AI Mock Interview →

            </button>


        </form>


        <!-- =================================================
             USER INFORMATION
             ================================================= -->

        <div class="user-info">

            Logged in as:

            <strong>

                <?php

                echo htmlspecialchars(
                    $user_name,
                    ENT_QUOTES,
                    "UTF-8"
                );

                ?>

            </strong>

        </div>


    </section>


</div>


</body>

</html>