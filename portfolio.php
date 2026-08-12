<?php

// ======================================================
// SMART PORTFOLIO & CAREER ASSISTANT
// CREATE PORTFOLIO
// ======================================================


// Start the PHP session.
session_start();


// ======================================================
// LOGIN PROTECTION
// ======================================================

// Check whether the user is logged in.
if (!isset($_SESSION["user_id"]) || empty($_SESSION["user_id"])) {

    // If the user is not logged in,
    // send them to the login page.
    header("Location: auth/login.php");

    // Stop the page.
    exit();
}


// ======================================================
// DATABASE CONNECTION
// ======================================================

// Connect to the database.
require_once "config/database.php";


// Get the logged-in user's ID.
$user_id = $_SESSION["user_id"];


// Get the user's name from the session.
$user_name = $_SESSION["user_name"] ?? "Student";


// ======================================================
// VARIABLES
// ======================================================

// Create empty variables for form values.
$phone = "";
$career_objective = "";
$education = "";
$skills = "";
$projects = "";
$certifications = "";
$github = "";
$linkedin = "";


// Message shown after saving.
$message = "";


// Message type.
$message_type = "";


// ======================================================
// CHECK EXISTING PORTFOLIO
// ======================================================

// Search for a portfolio belonging to this user.
$check_sql = "
    SELECT *
    FROM portfolio
    WHERE user_id = ?
";


// Prepare the query.
$check_stmt = $conn->prepare($check_sql);


// Attach the logged-in user ID.
$check_stmt->bind_param("i", $user_id);


// Execute the query.
$check_stmt->execute();


// Get the result.
$check_result = $check_stmt->get_result();


// Check whether the user already has a portfolio.
if ($check_result->num_rows === 1) {

    // Get the existing portfolio data.
    $portfolio = $check_result->fetch_assoc();


    // Put the saved values into the form.
    $phone = $portfolio["phone"] ?? "";

    $career_objective = $portfolio["career_objective"] ?? "";

    $education = $portfolio["education"] ?? "";

    $skills = $portfolio["skills"] ?? "";

    $projects = $portfolio["projects"] ?? "";

    $certifications = $portfolio["certifications"] ?? "";

    $github = $portfolio["github"] ?? "";

    $linkedin = $portfolio["linkedin"] ?? "";
}


// Close the query.
$check_stmt->close();


// ======================================================
// SAVE PORTFOLIO
// ======================================================

// Check whether the form was submitted.
if ($_SERVER["REQUEST_METHOD"] === "POST") {


    // Get phone number from the form.
    $phone = trim($_POST["phone"] ?? "");


    // Get career objective.
    $career_objective = trim($_POST["career_objective"] ?? "");


    // Get education information.
    $education = trim($_POST["education"] ?? "");


    // Get skills.
    $skills = trim($_POST["skills"] ?? "");


    // Get projects.
    $projects = trim($_POST["projects"] ?? "");


    // Get certifications.
    $certifications = trim($_POST["certifications"] ?? "");


    // Get GitHub URL.
    $github = trim($_POST["github"] ?? "");


    // Get LinkedIn URL.
    $linkedin = trim($_POST["linkedin"] ?? "");


    // ==================================================
    // CHECK WHETHER PORTFOLIO ALREADY EXISTS
    // ==================================================

    $check_sql = "
        SELECT id
        FROM portfolio
        WHERE user_id = ?
    ";


    // Prepare the query.
    $check_stmt = $conn->prepare($check_sql);


    // Attach user ID.
    $check_stmt->bind_param("i", $user_id);


    // Execute the query.
    $check_stmt->execute();


    // Get result.
    $check_result = $check_stmt->get_result();


    // ==================================================
    // UPDATE EXISTING PORTFOLIO
    // ==================================================

    if ($check_result->num_rows === 1) {


        // Get existing portfolio ID.
        $existing = $check_result->fetch_assoc();

        $portfolio_id = $existing["id"];


        // SQL query for updating the portfolio.
        $update_sql = "
            UPDATE portfolio
            SET
                phone = ?,
                career_objective = ?,
                education = ?,
                skills = ?,
                projects = ?,
                certifications = ?,
                github = ?,
                linkedin = ?
            WHERE id = ?
            AND user_id = ?
        ";


        // Prepare update query.
        $update_stmt = $conn->prepare($update_sql);


        // Attach form values.
        $update_stmt->bind_param(
            "ssssssssii",
            $phone,
            $career_objective,
            $education,
            $skills,
            $projects,
            $certifications,
            $github,
            $linkedin,
            $portfolio_id,
            $user_id
        );


        // Execute update.
        if ($update_stmt->execute()) {

            // Show success message.
            $message = "Portfolio updated successfully!";

            // Set message type.
            $message_type = "success";

        } else {

            // Show database error.
            $message = "Unable to update portfolio.";

            // Set error type.
            $message_type = "error";
        }


        // Close update statement.
        $update_stmt->close();


    } else {


        // ==================================================
        // CREATE NEW PORTFOLIO
        // ==================================================


        // SQL query for inserting a new portfolio.
        $insert_sql = "
            INSERT INTO portfolio
            (
                user_id,
                phone,
                career_objective,
                education,
                skills,
                projects,
                certifications,
                github,
                linkedin
            )
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ";


        // Prepare insert query.
        $insert_stmt = $conn->prepare($insert_sql);


        // Attach form values.
        $insert_stmt->bind_param(
            "issssssss",
            $user_id,
            $phone,
            $career_objective,
            $education,
            $skills,
            $projects,
            $certifications,
            $github,
            $linkedin
        );


        // Execute insert query.
        if ($insert_stmt->execute()) {

            // Show success message.
            $message = "Portfolio created successfully!";

            // Set success type.
            $message_type = "success";

        } else {

            // Show error message.
            $message = "Unable to create portfolio.";

            // Set error type.
            $message_type = "error";
        }


        // Close insert statement.
        $insert_stmt->close();
    }


    // Close checking statement.
    $check_stmt->close();
}

?>


<!DOCTYPE html>

<html lang="en">

<head>

    <!-- Character encoding. -->
    <meta charset="UTF-8">

    <!-- Responsive design. -->
    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <!-- Page title. -->
    <title>
        Create Portfolio | Smart Portfolio
    </title>


    <style>

        /* ==================================================
           BASIC SETTINGS
           ================================================== */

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

            background: #f5f7fb;

            color: #172033;
        }


        /* ==================================================
           MAIN CONTAINER
           ================================================== */

        .container {

            max-width: 1100px;

            margin: auto;

            padding: 35px 20px;
        }


        /* ==================================================
           TOP BAR
           ================================================== */

        .topbar {

            display: flex;

            justify-content: space-between;

            align-items: center;

            margin-bottom: 25px;
        }


        .back {

            text-decoration: none;

            color: #6d35e8;

            font-weight: bold;

            font-size: 14px;
        }


        .topbar h1 {

            font-size: 26px;
        }


        .topbar p {

            color: #7b8397;

            margin-top: 5px;

            font-size: 13px;
        }


        /* ==================================================
           FORM CARD
           ================================================== */

        .form-card {

            background: white;

            border-radius: 18px;

            padding: 30px;

            box-shadow:
                0 8px 30px rgba(0,0,0,0.06);
        }


        /* ==================================================
           SECTION
           ================================================== */

        .section {

            margin-bottom: 30px;
        }


        .section-title {

            font-size: 18px;

            margin-bottom: 18px;

            color: #1d2440;

            border-bottom: 1px solid #eceef3;

            padding-bottom: 12px;
        }


        /* ==================================================
           FORM GRID
           ================================================== */

        .form-grid {

            display: grid;

            grid-template-columns:
                repeat(2, 1fr);

            gap: 18px;
        }


        .full {

            grid-column: 1 / -1;
        }


        /* ==================================================
           FORM ELEMENTS
           ================================================== */

        label {

            display: block;

            font-size: 13px;

            font-weight: bold;

            margin-bottom: 7px;
        }


        input,
        textarea {

            width: 100%;

            border: 1px solid #dfe3eb;

            border-radius: 10px;

            padding: 12px 13px;

            font-size: 13px;

            outline: none;

            transition: 0.2s;

            font-family: inherit;
        }


        input:focus,
        textarea:focus {

            border-color: #7040ff;

            box-shadow:
                0 0 0 3px rgba(112,64,255,0.08);
        }


        textarea {

            min-height: 120px;

            resize: vertical;
        }


        .help {

            color: #8a93a6;

            font-size: 11px;

            margin-top: 5px;
        }


        /* ==================================================
           MESSAGE
           ================================================== */

        .message {

            padding: 13px 15px;

            border-radius: 10px;

            margin-bottom: 20px;

            font-size: 13px;

            font-weight: bold;
        }


        .success {

            background: #e9f9ef;

            color: #19713b;
        }


        .error {

            background: #fff0f0;

            color: #b42318;
        }


        /* ==================================================
           BUTTON
           ================================================== */

        .button-area {

            display: flex;

            justify-content: flex-end;

            margin-top: 10px;
        }


        .save-button {

            border: none;

            background:
                linear-gradient(
                    135deg,
                    #5b2cff,
                    #8b5cf6
                );

            color: white;

            padding: 14px 28px;

            border-radius: 10px;

            font-size: 14px;

            font-weight: bold;

            cursor: pointer;

            transition: 0.2s;
        }


        .save-button:hover {

            transform: translateY(-2px);

            box-shadow:
                0 8px 20px rgba(91,44,255,0.25);
        }


        /* ==================================================
           MOBILE
           ================================================== */

        @media (max-width: 700px) {

            .form-grid {

                grid-template-columns: 1fr;
            }


            .full {

                grid-column: auto;
            }


            .topbar {

                display: block;
            }


            .back {

                display: inline-block;

                margin-bottom: 15px;
            }


            .form-card {

                padding: 20px;
            }

        }

    </style>

</head>


<body>


<div class="container">


    <!-- ==================================================
         TOP BAR
         ================================================== -->

    <div class="topbar">

        <div>

            <h1>
                Create Your Portfolio
            </h1>

            <p>
                Build your professional profile and showcase your skills.
            </p>

        </div>


        <!-- Back to dashboard. -->
        <a
            href="dashboard.php"
            class="back"
        >
            ← Back to Dashboard
        </a>

    </div>


    <!-- ==================================================
         FORM CARD
         ================================================== -->

    <div class="form-card">


        <!-- Display success or error message. -->
        <?php if (!empty($message)): ?>

            <div
                class="message <?php echo htmlspecialchars($message_type); ?>"
            >

                <?php echo htmlspecialchars($message); ?>

            </div>

        <?php endif; ?>


        <form
            method="POST"
            action=""
        >


            <!-- ==================================================
                 PERSONAL INFORMATION
                 ================================================== -->

            <div class="section">

                <h2 class="section-title">
                    Personal Information
                </h2>


                <div class="form-grid">


                    <!-- Name. -->
                    <div>

                        <label>
                            Full Name
                        </label>

                        <input
                            type="text"
                            value="<?php echo htmlspecialchars($user_name); ?>"
                            disabled
                        >

                        <div class="help">
                            Your name comes from your registered account.
                        </div>

                    </div>


                    <!-- Phone. -->
                    <div>

                        <label for="phone">
                            Phone Number
                        </label>

                        <input
                            type="text"
                            id="phone"
                            name="phone"
                            value="<?php echo htmlspecialchars($phone); ?>"
                            placeholder="Enter your phone number"
                        >

                    </div>


                    <!-- Career objective. -->
                    <div class="full">

                        <label for="career_objective">
                            Career Objective
                        </label>

                        <textarea
                            id="career_objective"
                            name="career_objective"
                            placeholder="Write a short professional career objective..."
                        ><?php echo htmlspecialchars($career_objective); ?></textarea>

                    </div>

                </div>

            </div>


            <!-- ==================================================
                 EDUCATION
                 ================================================== -->

            <div class="section">

                <h2 class="section-title">
                    Education
                </h2>


                <label for="education">
                    Education Details
                </label>

                <textarea
                    id="education"
                    name="education"
                    placeholder="Example: B.Tech in Artificial Intelligence, XYZ College, 2023 - 2027"
                ><?php echo htmlspecialchars($education); ?></textarea>

                <div class="help">
                    You can add your degree, college, year and academic details.
                </div>

            </div>


            <!-- ==================================================
                 SKILLS
                 ================================================== -->

            <div class="section">

                <h2 class="section-title">
                    Skills
                </h2>


                <label for="skills">
                    Technical & Professional Skills
                </label>

                <textarea
                    id="skills"
                    name="skills"
                    placeholder="Example: Python, PHP, JavaScript, SQL, Machine Learning, HTML, CSS"
                ><?php echo htmlspecialchars($skills); ?></textarea>

            </div>


            <!-- ==================================================
                 PROJECTS
                 ================================================== -->

            <div class="section">

                <h2 class="section-title">
                    Projects
                </h2>


                <label for="projects">
                    Project Details
                </label>

                <textarea
                    id="projects"
                    name="projects"
                    placeholder="Enter your projects, technologies used and a short description..."
                ><?php echo htmlspecialchars($projects); ?></textarea>

            </div>


            <!-- ==================================================
                 CERTIFICATIONS
                 ================================================== -->

            <div class="section">

                <h2 class="section-title">
                    Certifications
                </h2>


                <label for="certifications">
                    Certifications & Achievements
                </label>

                <textarea
                    id="certifications"
                    name="certifications"
                    placeholder="Example: Python Certification - Coursera, AWS Cloud Practitioner..."
                ><?php echo htmlspecialchars($certifications); ?></textarea>

            </div>


            <!-- ==================================================
                 PROFESSIONAL LINKS
                 ================================================== -->

            <div class="section">

                <h2 class="section-title">
                    Professional Links
                </h2>


                <div class="form-grid">


                    <!-- GitHub. -->
                    <div>

                        <label for="github">
                            GitHub Profile
                        </label>

                        <input
                            type="url"
                            id="github"
                            name="github"
                            value="<?php echo htmlspecialchars($github); ?>"
                            placeholder="https://github.com/username"
                        >

                    </div>


                    <!-- LinkedIn. -->
                    <div>

                        <label for="linkedin">
                            LinkedIn Profile
                        </label>

                        <input
                            type="url"
                            id="linkedin"
                            name="linkedin"
                            value="<?php echo htmlspecialchars($linkedin); ?>"
                            placeholder="https://linkedin.com/in/username"
                        >

                    </div>

                </div>

            </div>


            <!-- ==================================================
                 SAVE BUTTON
                 ================================================== -->

            <div class="button-area">

                <button
                    type="submit"
                    class="save-button"
                >
                    Save Portfolio
                </button>

            </div>


        </form>

    </div>

</div>


</body>

</html>