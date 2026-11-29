<?php
// =========================================================
// RECRUITER - EDIT JOB
// File: recruiter/edit_job.php
// =========================================================

// Start the session.
session_start();


// =========================================================
// 1. RECRUITER LOGIN CHECK
// =========================================================

if (!isset($_SESSION["recruiter_id"])) {

    // Recruiter is not logged in.
    // Send them to the common login page.
    header("Location: ../auth/login.php");

    exit;
}


// =========================================================
// 2. DATABASE CONNECTION
// =========================================================

require_once "../config/database.php";


// =========================================================
// 3. GET RECRUITER INFORMATION
// =========================================================

$recruiter_id = intval($_SESSION["recruiter_id"]);

$recruiter_name =
    $_SESSION["recruiter_name"] ?? "Recruiter";


// =========================================================
// 4. GET JOB ID FROM URL
// =========================================================

// Example URL:
//
// edit_job.php?id=5
//
// The number 5 is the job ID.

$job_id = intval($_GET["id"] ?? 0);


// If no valid job ID was provided,
// go back to My Jobs.
if ($job_id <= 0) {

    header("Location: jobs.php");

    exit;
}


// =========================================================
// 5. VARIABLES FOR FORM
// =========================================================

$job_title = "";
$company_name = "";
$description = "";
$required_skills = "";
$location = "";
$status = "";

$message = "";
$message_type = "";


// =========================================================
// 6. LOAD JOB DETAILS
// =========================================================

// IMPORTANT:
//
// We check BOTH:
//
// jobs.id = ?
//
// AND
//
// jobs.recruiter_id = ?
//
// This prevents one recruiter from editing
// another recruiter's job.

$sql = "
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
    AND recruiter_id = ?

    LIMIT 1
";


// Prepare query.
$stmt = $conn->prepare($sql);


// Check query preparation.
if (!$stmt) {

    die("Database query error: " . $conn->error);
}


// Bind job ID and recruiter ID.
//
// Both are integers:
//
// i = integer
// i = integer

$stmt->bind_param(
    "ii",
    $job_id,
    $recruiter_id
);


// Execute query.
$stmt->execute();


// Get result.
$result = $stmt->get_result();


// If job does not exist
// or does not belong to recruiter.
if ($result->num_rows === 0) {

    $stmt->close();

    die("Job not found or you are not authorized to edit this job.");
}


// Get job data.
$job = $result->fetch_assoc();


// Close SELECT statement.
$stmt->close();


// =========================================================
// 7. PUT JOB DATA INTO FORM VARIABLES
// =========================================================

$job_title =
    $job["job_title"];

$company_name =
    $job["company_name"];

$description =
    $job["description"];

$required_skills =
    $job["required_skills"];

$location =
    $job["location"];

$status =
    $job["status"];


// =========================================================
// 8. UPDATE JOB
// =========================================================

if ($_SERVER["REQUEST_METHOD"] === "POST") {


    // -----------------------------------------------------
    // Get updated values from form.
    // -----------------------------------------------------

    $job_title =
        trim($_POST["job_title"] ?? "");

    $company_name =
        trim($_POST["company_name"] ?? "");

    $description =
        trim($_POST["description"] ?? "");

    $required_skills =
        trim($_POST["required_skills"] ?? "");

    $location =
        trim($_POST["location"] ?? "");

    $status =
        trim($_POST["status"] ?? "Active");


    // -----------------------------------------------------
    // Allowed job statuses.
    // -----------------------------------------------------

    $allowed_statuses = [
        "Active",
        "Inactive"
    ];


    // If invalid status is submitted,
    // use Active.
    if (!in_array($status, $allowed_statuses, true)) {

        $status = "Active";
    }


    // -----------------------------------------------------
    // Basic validation.
    // -----------------------------------------------------

    if (
        $job_title === "" ||
        $company_name === "" ||
        $description === "" ||
        $required_skills === "" ||
        $location === ""
    ) {

        $message =
            "Please fill all required fields.";

        $message_type =
            "error";

    } else {


        // =================================================
        // UPDATE QUERY
        // =================================================

        $update_sql = "
            UPDATE jobs

            SET
                job_title = ?,
                company_name = ?,
                description = ?,
                required_skills = ?,
                location = ?,
                status = ?

            WHERE id = ?
            AND recruiter_id = ?
        ";


        // Prepare UPDATE query.
        $update_stmt =
            $conn->prepare($update_sql);


        // Check preparation.
        if (!$update_stmt) {

            $message =
                "Database error while preparing update.";

            $message_type =
                "error";

        } else {


            // -------------------------------------------------
            // Bind values.
            //
            // Six strings + two integers:
            //
            // s = string
            // i = integer
            // -------------------------------------------------

            $update_stmt->bind_param(
                "ssssssii",
                $job_title,
                $company_name,
                $description,
                $required_skills,
                $location,
                $status,
                $job_id,
                $recruiter_id
            );


            // Execute UPDATE query.
            if ($update_stmt->execute()) {

                $message =
                    "Job updated successfully!";

                $message_type =
                    "success";

            } else {

                $message =
                    "Unable to update the job. Please try again.";

                $message_type =
                    "error";
            }


            // Close update statement.
            $update_stmt->close();
        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <!-- Character encoding -->
    <meta charset="UTF-8">

    <!-- Responsive design -->
    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <!-- Browser title -->
    <title>Edit Job | Smart Portfolio</title>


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

            background: #f4f7fb;

            color: #1f2937;
        }


        /* =================================================
           HEADER
           ================================================= */

        .header {

            background: #ffffff;

            border-bottom:
                1px solid #e5e7eb;

            padding:
                18px 35px;

            display: flex;

            justify-content:
                space-between;

            align-items: center;
        }


        /* Logo */

        .logo {

            font-size: 22px;

            font-weight: 700;
        }


        .logo span {

            color: #2563eb;
        }


        /* Back button */

        .back-btn {

            text-decoration: none;

            color: #2563eb;

            font-weight: 600;
        }


        .back-btn:hover {

            text-decoration: underline;
        }


        /* =================================================
           MAIN CONTAINER
           ================================================= */

        .container {

            max-width: 850px;

            margin:
                45px auto;

            padding:
                0 20px;
        }


        /* =================================================
           CARD
           ================================================= */

        .card {

            background: #ffffff;

            border-radius: 16px;

            padding: 35px;

            box-shadow:
                0 8px 30px
                rgba(0, 0, 0, 0.07);
        }


        /* Heading */

        h1 {

            margin-bottom: 8px;

            font-size: 28px;
        }


        /* Subtitle */

        .subtitle {

            color: #6b7280;

            margin-bottom: 30px;
        }


        /* =================================================
           MESSAGE
           ================================================= */

        .message {

            padding: 14px;

            border-radius: 8px;

            margin-bottom: 20px;

            font-weight: 600;
        }


        .success {

            background: #dcfce7;

            color: #166534;
        }


        .error {

            background: #fee2e2;

            color: #991b1b;
        }


        /* =================================================
           FORM
           ================================================= */

        .form-group {

            margin-bottom: 20px;
        }


        label {

            display: block;

            margin-bottom: 8px;

            font-weight: 600;
        }


        input,
        textarea,
        select {

            width: 100%;

            padding: 13px 14px;

            border:
                1px solid #d1d5db;

            border-radius: 9px;

            font-size: 15px;

            outline: none;

            background: #ffffff;
        }


        input:focus,
        textarea:focus,
        select:focus {

            border-color: #2563eb;

            box-shadow:
                0 0 0 3px
                rgba(37, 99, 235, 0.08);
        }


        textarea {

            min-height: 150px;

            resize: vertical;
        }


        /* Small helper text */

        .helper {

            margin-top: 6px;

            font-size: 12px;

            color: #6b7280;
        }


        /* =================================================
           BUTTON AREA
           ================================================= */

        .button-row {

            display: flex;

            gap: 12px;

            margin-top: 25px;

            flex-wrap: wrap;
        }


        /* Update button */

        .update-btn {

            border: none;

            background: #2563eb;

            color: white;

            padding:
                13px 22px;

            border-radius: 9px;

            font-size: 15px;

            font-weight: 700;

            cursor: pointer;
        }


        .update-btn:hover {

            background: #1d4ed8;
        }


        /* Cancel button */

        .cancel-btn {

            display: inline-block;

            text-decoration: none;

            background: #f3f4f6;

            color: #374151;

            padding:
                13px 22px;

            border-radius: 9px;

            font-size: 15px;

            font-weight: 700;
        }


        .cancel-btn:hover {

            background: #e5e7eb;
        }


        /* =================================================
           MOBILE
           ================================================= */

        @media (max-width: 600px) {

            .header {

                padding:
                    16px 20px;
            }


            .logo {

                font-size: 18px;
            }


            .card {

                padding: 25px 20px;
            }


            .container {

                margin-top: 25px;
            }

        }

    </style>

</head>


<body>


<!-- =====================================================
     HEADER
     ===================================================== -->

<header class="header">


    <!-- Project logo -->

    <div class="logo">

        SMART
        <span>PORTFOLIO</span>

    </div>


    <!-- Back to jobs -->

    <a
        href="jobs.php"
        class="back-btn"
    >

        ← Back to My Jobs

    </a>

</header>



<!-- =====================================================
     MAIN CONTENT
     ===================================================== -->

<main class="container">


    <div class="card">


        <!-- Page heading -->

        <h1>

            Edit Job

        </h1>


        <!-- Page description -->

        <p class="subtitle">

            Update the details of your job opening.

        </p>



        <!-- =================================================
             SUCCESS / ERROR MESSAGE
             ================================================= -->

        <?php if ($message !== ""): ?>

            <div
                class="message
                <?php echo htmlspecialchars($message_type); ?>"
            >

                <?php
                echo htmlspecialchars($message);
                ?>

            </div>

        <?php endif; ?>



        <!-- =================================================
             EDIT FORM
             ================================================= -->

        <form
            method="POST"
            action=""
        >


            <!-- =================================================
                 JOB TITLE
                 ================================================= -->

            <div class="form-group">

                <label for="job_title">

                    Job Title

                </label>


                <input
                    type="text"
                    id="job_title"
                    name="job_title"
                    value="<?php
                        echo htmlspecialchars($job_title);
                    ?>"
                    placeholder="Example: PHP Developer"
                    required
                >

            </div>



            <!-- =================================================
                 COMPANY
                 ================================================= -->

            <div class="form-group">

                <label for="company_name">

                    Company Name

                </label>


                <input
                    type="text"
                    id="company_name"
                    name="company_name"
                    value="<?php
                        echo htmlspecialchars($company_name);
                    ?>"
                    placeholder="Example: ABC Technologies"
                    required
                >

            </div>



            <!-- =================================================
                 DESCRIPTION
                 ================================================= -->

            <div class="form-group">

                <label for="description">

                    Job Description

                </label>


                <textarea
                    id="description"
                    name="description"
                    placeholder="Describe the job responsibilities..."
                    required
                ><?php
                    echo htmlspecialchars($description);
                ?></textarea>


                <div class="helper">

                    Explain the responsibilities,
                    requirements and role.

                </div>

            </div>



            <!-- =================================================
                 REQUIRED SKILLS
                 ================================================= -->

            <div class="form-group">

                <label for="required_skills">

                    Required Skills

                </label>


                <input
                    type="text"
                    id="required_skills"
                    name="required_skills"
                    value="<?php
                        echo htmlspecialchars(
                            $required_skills
                        );
                    ?>"
                    placeholder="Example: PHP, MySQL, HTML, CSS, JavaScript"
                    required
                >


                <div class="helper">

                    Separate multiple skills using commas.

                </div>

            </div>



            <!-- =================================================
                 LOCATION
                 ================================================= -->

            <div class="form-group">

                <label for="location">

                    Location

                </label>


                <input
                    type="text"
                    id="location"
                    name="location"
                    value="<?php
                        echo htmlspecialchars($location);
                    ?>"
                    placeholder="Example: Nagpur / Remote"
                    required
                >

            </div>



            <!-- =================================================
                 JOB STATUS
                 ================================================= -->

            <div class="form-group">

                <label for="status">

                    Job Status

                </label>


                <select
                    id="status"
                    name="status"
                >

                    <option
                        value="Active"
                        <?php
                        echo (
                            $status === "Active"
                        )
                            ? "selected"
                            : "";
                        ?>
                    >

                        Active

                    </option>


                    <option
                        value="Inactive"
                        <?php
                        echo (
                            $status === "Inactive"
                        )
                            ? "selected"
                            : "";
                        ?>
                    >

                        Inactive

                    </option>

                </select>


                <div class="helper">

                    Inactive jobs can remain in the database
                    but are no longer treated as active openings.

                </div>

            </div>



            <!-- =================================================
                 BUTTONS
                 ================================================= -->

            <div class="button-row">


                <!-- Save changes -->

                <button
                    type="submit"
                    class="update-btn"
                >

                    Save Changes

                </button>


                <!-- Cancel -->

                <a
                    href="jobs.php"
                    class="cancel-btn"
                >

                    Cancel

                </a>

            </div>


        </form>


    </div>


</main>


</body>

</html>