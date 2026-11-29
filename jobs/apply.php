<?php

// =========================================================
// SMART PORTFOLIO - APPLY FOR JOB
// File: jobs/apply.php
// =========================================================

// ---------------------------------------------------------
// 1. START SESSION
// ---------------------------------------------------------

session_start();


// ---------------------------------------------------------
// 2. CHECK STUDENT LOGIN
// ---------------------------------------------------------

// Student must be logged in to apply for a job.
if (!isset($_SESSION["user_id"])) {

    header("Location: ../auth/login.php");
    exit;
}


// ---------------------------------------------------------
// 3. DATABASE CONNECTION
// ---------------------------------------------------------

require_once "../config/database.php";

// Load the existing PHPMailer helper.
// This file already contains the Gmail SMTP configuration and
// the sendCandidateEmail() function used by the recruiter side.
require_once "../config/mailer.php";


// ---------------------------------------------------------
// 4. GET LOGGED-IN STUDENT ID
// ---------------------------------------------------------

$user_id = intval($_SESSION["user_id"]);


// ---------------------------------------------------------
// 5. GET JOB ID
// ---------------------------------------------------------

$job_id = intval($_GET["job_id"] ?? $_POST["job_id"] ?? 0);


// If job ID is invalid.
if ($job_id <= 0) {

    die("Invalid job selected.");
}


// ---------------------------------------------------------
// 6. GET JOB DETAILS
// ---------------------------------------------------------

$job_sql = "
    SELECT
        id,
        job_title,
        company_name,
        description,
        required_skills,
        location,
        status
    FROM jobs
    WHERE id = ?
    LIMIT 1
";

$job_stmt = mysqli_prepare($conn, $job_sql);

if (!$job_stmt) {

    die("Database error while loading job.");
}

mysqli_stmt_bind_param(
    $job_stmt,
    "i",
    $job_id
);

mysqli_stmt_execute($job_stmt);

$job_result = mysqli_stmt_get_result($job_stmt);

if (!$job_result || mysqli_num_rows($job_result) === 0) {

    mysqli_stmt_close($job_stmt);

    die("Job not found.");
}

$job = mysqli_fetch_assoc($job_result);

mysqli_stmt_close($job_stmt);


// ---------------------------------------------------------
// 7. CHECK WHETHER JOB IS ACTIVE
// ---------------------------------------------------------

// Your jobs/index.php shows active jobs.
// Therefore we check for lowercase "active".
if (strtolower($job["status"]) !== "active") {

    die("This job is no longer accepting applications.");
}


// ---------------------------------------------------------
// 8. CHECK WHETHER STUDENT ALREADY APPLIED
// ---------------------------------------------------------

$check_sql = "
    SELECT
        id
    FROM applications
    WHERE user_id = ?
    AND job_id = ?
    LIMIT 1
";

$check_stmt = mysqli_prepare($conn, $check_sql);

if (!$check_stmt) {

    die("Database error while checking application.");
}

mysqli_stmt_bind_param(
    $check_stmt,
    "ii",
    $user_id,
    $job_id
);

mysqli_stmt_execute($check_stmt);

$check_result = mysqli_stmt_get_result($check_stmt);

$already_applied = false;

if ($check_result && mysqli_num_rows($check_result) > 0) {

    $already_applied = true;
}

mysqli_stmt_close($check_stmt);


// ---------------------------------------------------------
// 9. LOAD CREATED / WEB RESUMES
// ---------------------------------------------------------

$created_resumes = [];

$created_sql = "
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
        original_filename,
        created_at
    FROM resumes
    WHERE user_id = ?
    AND resume_type = 'created'
    ORDER BY created_at DESC
";

$created_stmt = mysqli_prepare($conn, $created_sql);

if ($created_stmt) {

    mysqli_stmt_bind_param(
        $created_stmt,
        "i",
        $user_id
    );

    mysqli_stmt_execute($created_stmt);

    $created_result = mysqli_stmt_get_result($created_stmt);

    if ($created_result) {

        while ($row = mysqli_fetch_assoc($created_result)) {

            $created_resumes[] = $row;
        }
    }

    mysqli_stmt_close($created_stmt);
}


// ---------------------------------------------------------
// 10. LOAD UPLOADED RESUMES
// ---------------------------------------------------------

$uploaded_resumes = [];

$uploaded_sql = "
    SELECT
        id,
        file_name,
        stored_file_name,
        file_type,
        file_size,
        uploaded_at
    FROM uploaded_resumes
    WHERE user_id = ?
    ORDER BY uploaded_at DESC
";

$uploaded_stmt = mysqli_prepare($conn, $uploaded_sql);

if ($uploaded_stmt) {

    mysqli_stmt_bind_param(
        $uploaded_stmt,
        "i",
        $user_id
    );

    mysqli_stmt_execute($uploaded_stmt);

    $uploaded_result = mysqli_stmt_get_result($uploaded_stmt);

    if ($uploaded_result) {

        while ($row = mysqli_fetch_assoc($uploaded_result)) {

            $uploaded_resumes[] = $row;
        }
    }

    mysqli_stmt_close($uploaded_stmt);
}


// ---------------------------------------------------------
// 11. HANDLE FORM SUBMISSION
// ---------------------------------------------------------

$error_message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST" && !$already_applied) {

    // Get selected resume type.
    $resume_type = trim($_POST["resume_type"] ?? "");

    // Get selected resume ID.
    $resume_id = intval($_POST["resume_id"] ?? 0);


    // -----------------------------------------------------
    // VALIDATE RESUME TYPE
    // -----------------------------------------------------

    if (
        $resume_type !== "created" &&
        $resume_type !== "uploaded"
    ) {

        $error_message = "Please select a valid resume.";
    }


    // -----------------------------------------------------
    // VALIDATE RESUME ID
    // -----------------------------------------------------

    elseif ($resume_id <= 0) {

        $error_message = "Please select a resume.";
    }


    // -----------------------------------------------------
    // VERIFY SELECTED CREATED RESUME
    // -----------------------------------------------------

    elseif ($resume_type === "created") {

        $verify_sql = "
            SELECT
                id
            FROM resumes
            WHERE id = ?
            AND user_id = ?
            AND resume_type = 'created'
            LIMIT 1
        ";

        $verify_stmt = mysqli_prepare(
            $conn,
            $verify_sql
        );

        if (!$verify_stmt) {

            $error_message = "Unable to verify selected resume.";

        } else {

            mysqli_stmt_bind_param(
                $verify_stmt,
                "ii",
                $resume_id,
                $user_id
            );

            mysqli_stmt_execute($verify_stmt);

            $verify_result = mysqli_stmt_get_result(
                $verify_stmt
            );

            if (
                !$verify_result ||
                mysqli_num_rows($verify_result) === 0
            ) {

                $error_message =
                    "The selected web resume is invalid.";
            }

            mysqli_stmt_close($verify_stmt);
        }
    }


    // -----------------------------------------------------
    // VERIFY SELECTED UPLOADED RESUME
    // -----------------------------------------------------

    elseif ($resume_type === "uploaded") {

        $verify_sql = "
            SELECT
                id
            FROM uploaded_resumes
            WHERE id = ?
            AND user_id = ?
            LIMIT 1
        ";

        $verify_stmt = mysqli_prepare(
            $conn,
            $verify_sql
        );

        if (!$verify_stmt) {

            $error_message =
                "Unable to verify selected resume.";

        } else {

            mysqli_stmt_bind_param(
                $verify_stmt,
                "ii",
                $resume_id,
                $user_id
            );

            mysqli_stmt_execute($verify_stmt);

            $verify_result = mysqli_stmt_get_result(
                $verify_stmt
            );

            if (
                !$verify_result ||
                mysqli_num_rows($verify_result) === 0
            ) {

                $error_message =
                    "The selected uploaded resume is invalid.";
            }

            mysqli_stmt_close($verify_stmt);
        }
    }


    // -----------------------------------------------------
    // INSERT APPLICATION
    // -----------------------------------------------------

    if ($error_message === "") {

        $insert_sql = "
            INSERT INTO applications
            (
                user_id,
                job_id,
                resume_type,
                resume_id,
                status
            )
            VALUES
            (
                ?,
                ?,
                ?,
                ?,
                'Pending'
            )
        ";

        $insert_stmt = mysqli_prepare(
            $conn,
            $insert_sql
        );

        if (!$insert_stmt) {

            $error_message =
                "Unable to prepare application.";
        } else {

            mysqli_stmt_bind_param(
                $insert_stmt,
                "iisi",
                $user_id,
                $job_id,
                $resume_type,
                $resume_id
            );


            // Execute application insert.
            if (mysqli_stmt_execute($insert_stmt)) {

                // Close the INSERT statement after the application is saved.
                mysqli_stmt_close($insert_stmt);

                // -------------------------------------------------
                // SEND APPLICATION CONFIRMATION EMAIL TO THE STUDENT
                // -------------------------------------------------
                // Send the email only after the database insert succeeds.
                // If sending the email fails, the application remains saved.
                $student_name = "";
                $student_email = "";

                $student_sql = "
                    SELECT name, email
                    FROM users
                    WHERE id = ?
                    LIMIT 1
                ";

                $student_stmt = mysqli_prepare($conn, $student_sql);

                if ($student_stmt) {

                    mysqli_stmt_bind_param(
                        $student_stmt,
                        "i",
                        $user_id
                    );

                    mysqli_stmt_execute($student_stmt);
                    $student_result = mysqli_stmt_get_result($student_stmt);

                    if ($student_result && mysqli_num_rows($student_result) > 0) {
                        $student_data = mysqli_fetch_assoc($student_result);
                        $student_name = $student_data["name"];
                        $student_email = $student_data["email"];
                    }

                    mysqli_stmt_close($student_stmt);
                }

                // Prepare and send the confirmation email.
                // The existing helper expects six arguments:
                // recipient email, recipient name, subject, message,
                // sender/recruiter name, and company name.
                if (
                    $student_email !== "" &&
                    filter_var($student_email, FILTER_VALIDATE_EMAIL) &&
                    function_exists("sendCandidateEmail")
                ) {
                    $email_subject = "Application Submitted Successfully - Smart Portfolio";

                    $application_date = date("d M Y, h:i A");

                    $email_message = "
                        <p>Dear " . htmlspecialchars($student_name, ENT_QUOTES, "UTF-8") . ",</p>

                        <p>Your job application has been submitted successfully through
                        <strong>Smart Portfolio and Career Assistant</strong>.</p>

                        <p><strong>Application Details</strong></p>

                        <ul>
                            <li><strong>Job Title:</strong> " .
                                htmlspecialchars($job["job_title"], ENT_QUOTES, "UTF-8") . "</li>
                            <li><strong>Company:</strong> " .
                                htmlspecialchars($job["company_name"], ENT_QUOTES, "UTF-8") . "</li>
                            <li><strong>Application Date:</strong> " .
                                htmlspecialchars($application_date, ENT_QUOTES, "UTF-8") . "</li>
                            <li><strong>Status:</strong> Pending</li>
                        </ul>

                        <p>Your application is now recorded in our system. The recruiter will
                        review it and update its status when appropriate.</p>

                        <p>Thank you for using Smart Portfolio and Career Assistant.</p>

                        <p>Regards,<br><strong>Smart Portfolio Team</strong></p>
                    ";

                    // Existing mailer helper sends the email using configured Gmail SMTP.
                    // Email failure must not undo the successful job application.
                    try {
                        sendCandidateEmail(
                            $student_email,
                            $student_name,
                            $email_subject,
                            $email_message,
                            "Smart Portfolio Team",
                            $job["company_name"]
                        );
                    } catch (Throwable $mail_error) {
                        // Keep the application successful even if email sending fails.
                        error_log(
                            "Application confirmation email failed for application user ID " .
                            $user_id . ": " . $mail_error->getMessage()
                        );
                    }
                } else {
                    // Log missing student email or mail helper for troubleshooting.
                    error_log(
                        "Application saved, but confirmation email could not be attempted. User ID: " .
                        $user_id
                    );
                }

                // Redirect after successful application.
                header(
                    "Location: index.php?applied=1"
                );

                exit;

            } else {

                $error_message =
                    "Unable to submit application. Please try again.";

                mysqli_stmt_close($insert_stmt);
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
        Apply for Job | Smart Portfolio
    </title>


    <style>

        /* -------------------------------------------------
           BASIC RESET
        ------------------------------------------------- */

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }


        /* -------------------------------------------------
           PAGE
        ------------------------------------------------- */

        body {

            font-family:
                Arial,
                Helvetica,
                sans-serif;

            background:
                #f4f7fb;

            min-height: 100vh;

            padding: 40px 20px;

            color: #111827;
        }


        /* -------------------------------------------------
           MAIN CONTAINER
        ------------------------------------------------- */

        .container {

            width: 100%;

            max-width: 900px;

            margin: 0 auto;
        }


        /* -------------------------------------------------
           JOB CARD
        ------------------------------------------------- */

        .job-card {

            background: #ffffff;

            border-radius: 18px;

            padding: 30px;

            margin-bottom: 25px;

            box-shadow:
                0 8px 30px
                rgba(0, 0, 0, 0.08);
        }


        .job-title {

            font-size: 28px;

            font-weight: 700;

            color: #111827;

            margin-bottom: 8px;
        }


        .company {

            font-size: 17px;

            color: #2563eb;

            font-weight: 600;

            margin-bottom: 15px;
        }


        .location {

            color: #6b7280;

            margin-bottom: 20px;
        }


        .job-description {

            color: #4b5563;

            line-height: 1.7;

            margin-bottom: 15px;
        }


        .skills {

            color: #374151;

            line-height: 1.6;
        }


        /* -------------------------------------------------
           APPLICATION CARD
        ------------------------------------------------- */

        .apply-card {

            background: #ffffff;

            border-radius: 18px;

            padding: 30px;

            box-shadow:
                0 8px 30px
                rgba(0, 0, 0, 0.08);
        }


        .apply-card h2 {

            font-size: 23px;

            margin-bottom: 8px;
        }


        .subtitle {

            color: #6b7280;

            margin-bottom: 25px;

            line-height: 1.6;
        }


        /* -------------------------------------------------
           ERROR MESSAGE
        ------------------------------------------------- */

        .error {

            background: #fee2e2;

            color: #991b1b;

            padding: 14px 16px;

            border-radius: 10px;

            margin-bottom: 20px;

            font-weight: 600;
        }


        /* -------------------------------------------------
           RESUME SECTION
        ------------------------------------------------- */

        .section-title {

            font-size: 18px;

            font-weight: 700;

            margin-bottom: 15px;
        }


        .resume-list {

            display: grid;

            gap: 15px;
        }


        /* -------------------------------------------------
           RESUME OPTION
        ------------------------------------------------- */

        .resume-option {

            position: relative;
        }


        .resume-option input {

            position: absolute;

            opacity: 0;
        }


        .resume-label {

            display: block;

            border: 2px solid #e5e7eb;

            border-radius: 14px;

            padding: 20px;

            cursor: pointer;

            transition: 0.2s ease;

            background: #ffffff;
        }


        .resume-label:hover {

            border-color: #93c5fd;

            background: #f8fbff;
        }


        .resume-option input:checked
        + .resume-label {

            border-color: #2563eb;

            background: #eff6ff;

            box-shadow:
                0 0 0 3px
                rgba(37, 99, 235, 0.10);
        }


        .resume-heading {

            display: flex;

            align-items: center;

            gap: 10px;

            margin-bottom: 8px;
        }


        .resume-icon {

            font-size: 25px;
        }


        .resume-name {

            font-size: 17px;

            font-weight: 700;

            color: #111827;
        }


        .resume-type {

            display: inline-block;

            font-size: 12px;

            font-weight: 700;

            padding: 4px 8px;

            border-radius: 20px;

            background: #dbeafe;

            color: #1d4ed8;

            margin-left: 5px;
        }


        .resume-info {

            color: #6b7280;

            font-size: 14px;

            line-height: 1.6;

            margin-left: 35px;
        }


        /* -------------------------------------------------
           NO RESUME
        ------------------------------------------------- */

        .no-resume {

            background: #f9fafb;

            border: 1px dashed #d1d5db;

            border-radius: 12px;

            padding: 20px;

            color: #6b7280;

            line-height: 1.6;

            margin-bottom: 20px;
        }


        /* -------------------------------------------------
           BUTTONS
        ------------------------------------------------- */

        .buttons {

            display: flex;

            gap: 12px;

            flex-wrap: wrap;

            margin-top: 25px;
        }


        .btn {

            display: inline-block;

            padding: 13px 22px;

            border-radius: 9px;

            text-decoration: none;

            border: none;

            cursor: pointer;

            font-size: 15px;

            font-weight: 700;
        }


        .primary {

            background: #2563eb;

            color: #ffffff;
        }


        .primary:hover {

            background: #1d4ed8;
        }


        .secondary {

            background: #e5e7eb;

            color: #374151;
        }


        .secondary:hover {

            background: #d1d5db;
        }


        /* -------------------------------------------------
           DISABLED BUTTON
        ------------------------------------------------- */

        .submit-btn:disabled {

            background: #9ca3af;

            cursor: not-allowed;
        }


        /* -------------------------------------------------
           ALREADY APPLIED
        ------------------------------------------------- */

        .already {

            text-align: center;

            padding: 30px;

            background: #ecfdf5;

            border: 1px solid #bbf7d0;

            border-radius: 14px;

            color: #166534;

            line-height: 1.7;
        }


        .already-icon {

            font-size: 45px;

            margin-bottom: 10px;
        }


        /* -------------------------------------------------
           RESPONSIVE
        ------------------------------------------------- */

        @media (max-width: 600px) {

            body {

                padding: 20px 12px;
            }


            .job-card,
            .apply-card {

                padding: 22px;
            }


            .job-title {

                font-size: 23px;
            }

        }

    </style>

</head>


<body>


<div class="container">


    <!-- =================================================
         JOB INFORMATION
    ================================================== -->

    <div class="job-card">

        <div class="job-title">

            <?php
            echo htmlspecialchars(
                $job["job_title"]
            );
            ?>

        </div>


        <div class="company">

            <?php
            echo htmlspecialchars(
                $job["company_name"]
            );
            ?>

        </div>


        <?php if (!empty($job["location"])): ?>

            <div class="location">

                📍
                <?php
                echo htmlspecialchars(
                    $job["location"]
                );
                ?>

            </div>

        <?php endif; ?>


        <?php if (!empty($job["description"])): ?>

            <div class="job-description">

                <strong>
                    Job Description
                </strong>

                <br><br>

                <?php
                echo nl2br(
                    htmlspecialchars(
                        $job["description"]
                    )
                );
                ?>

            </div>

        <?php endif; ?>


        <?php if (!empty($job["required_skills"])): ?>

            <div class="skills">

                <strong>
                    Required Skills:
                </strong>

                <?php
                echo htmlspecialchars(
                    $job["required_skills"]
                );
                ?>

            </div>

        <?php endif; ?>

    </div>



    <!-- =================================================
         APPLY SECTION
    ================================================== -->

    <div class="apply-card">


        <?php if ($already_applied): ?>

            <!-- -----------------------------------------
                 ALREADY APPLIED MESSAGE
            ------------------------------------------ -->

            <div class="already">

                <div class="already-icon">
                    ✓
                </div>

                <h2>
                    Already Applied
                </h2>

                <br>

                <p>
                    You have already applied for this job.
                </p>

                <div class="buttons">

                    <a
                        href="index.php"
                        class="btn primary"
                    >
                        Back to Jobs
                    </a>

                </div>

            </div>


        <?php else: ?>


            <!-- -----------------------------------------
                 APPLICATION HEADING
            ------------------------------------------ -->

            <h2>
                Select Your Resume
            </h2>


            <p class="subtitle">

                Choose the resume you want to submit
                with this job application.

            </p>


            <!-- -----------------------------------------
                 ERROR
            ------------------------------------------ -->

            <?php if ($error_message !== ""): ?>

                <div class="error">

                    <?php
                    echo htmlspecialchars(
                        $error_message
                    );
                    ?>

                </div>

            <?php endif; ?>


            <!-- -----------------------------------------
                 APPLICATION FORM
            ------------------------------------------ -->

            <form
                method="POST"
                action="apply.php?job_id=<?php echo $job_id; ?>"
                id="applicationForm"
            >


                <!-- Hidden job ID -->

                <input
                    type="hidden"
                    name="job_id"
                    value="<?php echo $job_id; ?>"
                >


                <div class="section-title">

                    📄 Uploaded Resume

                </div>


                <div class="resume-list">


                    <?php if (count($uploaded_resumes) > 0): ?>


                        <?php foreach (
                            $uploaded_resumes
                            as $resume
                        ): ?>

                            <div class="resume-option">

                                <input
                                    type="radio"
                                    name="resume_id"
                                    value="<?php echo intval($resume["id"]); ?>"
                                    id="uploaded_<?php echo intval($resume["id"]); ?>"
                                    data-resume-type="uploaded"
                                >


                                <label
                                    class="resume-label"
                                    for="uploaded_<?php echo intval($resume["id"]); ?>"
                                >

                                    <div class="resume-heading">

                                        <span class="resume-icon">
                                            📄
                                        </span>

                                        <span class="resume-name">

                                            <?php
                                            echo htmlspecialchars(
                                                $resume["file_name"]
                                            );
                                            ?>

                                        </span>

                                        <span class="resume-type">
                                            Uploaded
                                        </span>

                                    </div>


                                    <div class="resume-info">

                                        File type:
                                        <?php
                                        echo htmlspecialchars(
                                            $resume["file_type"]
                                        );
                                        ?>

                                        <br>

                                        Uploaded:
                                        <?php
                                        echo htmlspecialchars(
                                            $resume["uploaded_at"]
                                        );
                                        ?>

                                    </div>

                                </label>

                            </div>

                        <?php endforeach; ?>


                    <?php else: ?>


                        <div class="no-resume">

                            You don't have any uploaded resume yet.

                            <br>

                            You can still select your
                            <strong>Web Resume</strong> below.

                        </div>


                    <?php endif; ?>

                </div>



                <br><br>


                <!-- -----------------------------------------
                     CREATED / WEB RESUMES
                ------------------------------------------ -->

                <div class="section-title">

                    🌐 Web Resume / Resume Builder

                </div>


                <div class="resume-list">


                    <?php if (count($created_resumes) > 0): ?>


                        <?php foreach (
                            $created_resumes
                            as $resume
                        ): ?>

                            <div class="resume-option">

                                <input
                                    type="radio"
                                    name="resume_id"
                                    value="<?php echo intval($resume["id"]); ?>"
                                    id="created_<?php echo intval($resume["id"]); ?>"
                                    data-resume-type="created"
                                >


                                <label
                                    class="resume-label"
                                    for="created_<?php echo intval($resume["id"]); ?>"
                                >

                                    <div class="resume-heading">

                                        <span class="resume-icon">
                                            🌐
                                        </span>


                                        <span class="resume-name">

                                            <?php

                                            if (
                                                !empty(
                                                    $resume["headline"]
                                                )
                                            ) {

                                                echo htmlspecialchars(
                                                    $resume["headline"]
                                                );

                                            } else {

                                                echo "My Web Resume";
                                            }

                                            ?>

                                        </span>


                                        <span class="resume-type">
                                            Web Resume
                                        </span>

                                    </div>


                                    <div class="resume-info">

                                        <?php if (
                                            !empty(
                                                $resume["summary"]
                                            )
                                        ): ?>

                                            <?php

                                            $summary =
                                                $resume["summary"];

                                            if (
                                                strlen($summary) > 150
                                            ) {

                                                $summary =
                                                    substr(
                                                        $summary,
                                                        0,
                                                        150
                                                    ) . "...";
                                            }

                                            echo htmlspecialchars(
                                                $summary
                                            );

                                            ?>

                                            <br>

                                        <?php endif; ?>


                                        Created:
                                        <?php
                                        echo htmlspecialchars(
                                            $resume["created_at"]
                                        );
                                        ?>

                                    </div>

                                </label>

                            </div>

                        <?php endforeach; ?>


                    <?php else: ?>


                        <div class="no-resume">

                            You don't have a Web Resume yet.

                            <br><br>

                            Create one using your
                            <strong>Resume Builder</strong>
                            before applying.

                        </div>


                    <?php endif; ?>

                </div>



                <!-- -----------------------------------------
                     BUTTONS
                ------------------------------------------ -->

                <div class="buttons">

                    <button
                        type="submit"
                        class="btn primary submit-btn"
                        id="submitButton"
                    >
                        Submit Application
                    </button>


                    <a
                        href="index.php"
                        class="btn secondary"
                    >
                        Cancel
                    </a>

                </div>


            </form>

        <?php endif; ?>


    </div>


</div>



<script>

// =========================================================
// RESUME SELECTION JAVASCRIPT
// =========================================================

// Get the application form.
const applicationForm =
    document.getElementById("applicationForm");


// Get submit button.
const submitButton =
    document.getElementById("submitButton");


// If form exists.
if (applicationForm) {

    applicationForm.addEventListener(
        "submit",
        function(event) {

            // Find selected resume.
            const selectedResume =
                document.querySelector(
                    'input[name="resume_id"]:checked'
                );


            // If no resume was selected.
            if (!selectedResume) {

                event.preventDefault();

                alert(
                    "Please select a resume before submitting your application."
                );

                return;
            }


            // Get selected resume type.
            const resumeType =
                selectedResume.dataset.resumeType;


            // Create hidden input for resume type.
            let typeInput =
                document.querySelector(
                    'input[name="resume_type"]'
                );


            // If hidden input doesn't exist,
            // create it.
            if (!typeInput) {

                typeInput =
                    document.createElement("input");

                typeInput.type = "hidden";

                typeInput.name = "resume_type";

                applicationForm.appendChild(
                    typeInput
                );
            }


            // Store selected resume type.
            typeInput.value = resumeType;


            // Prevent double clicking.
            submitButton.disabled = true;

            submitButton.textContent =
                "Submitting...";

        }
    );
}

</script>


</body>

</html>