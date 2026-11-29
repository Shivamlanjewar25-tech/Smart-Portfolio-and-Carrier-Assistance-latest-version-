<?php
// =========================================================
// RECRUITER - ADD JOB
// =========================================================

// Start the session
session_start();

// ---------------------------------------------------------
// Check whether recruiter is logged in
// ---------------------------------------------------------
if (!isset($_SESSION["recruiter_id"])) {

    // If recruiter is not logged in,
    // send them to the common login page.
    header("Location: ../auth/login.php");
    exit;
}

// ---------------------------------------------------------
// Include database connection
// ---------------------------------------------------------
require_once "../config/database.php";

// ---------------------------------------------------------
// Get logged-in recruiter ID from session
// ---------------------------------------------------------
$recruiter_id = intval($_SESSION["recruiter_id"]);

// ---------------------------------------------------------
// Get recruiter information from session
// ---------------------------------------------------------
$recruiter_name = $_SESSION["recruiter_name"] ?? "Recruiter";
$recruiter_company = $_SESSION["recruiter_company"] ?? "";

// ---------------------------------------------------------
// Variable for success/error messages
// ---------------------------------------------------------
$message = "";
$message_type = "";

// =========================================================
// FORM SUBMISSION
// =========================================================

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // -----------------------------------------------------
    // Get form values
    // -----------------------------------------------------
    $job_title = trim($_POST["job_title"] ?? "");
    $company_name = trim($_POST["company_name"] ?? "");
    $description = trim($_POST["description"] ?? "");
    $required_skills = trim($_POST["required_skills"] ?? "");
    $location = trim($_POST["location"] ?? "");

    // -----------------------------------------------------
    // Basic validation
    // -----------------------------------------------------
    if (
        $job_title === "" ||
        $company_name === "" ||
        $description === "" ||
        $required_skills === "" ||
        $location === ""
    ) {

        $message = "Please fill all fields.";
        $message_type = "error";

    } else {

        // -------------------------------------------------
        // Insert job into jobs table
        // -------------------------------------------------
        $sql = "
            INSERT INTO jobs
            (
                recruiter_id,
                job_title,
                company_name,
                description,
                required_skills,
                location,
                status
            )
            VALUES (?, ?, ?, ?, ?, ?, 'Active')
        ";

        // Prepare SQL statement
        $stmt = mysqli_prepare($conn, $sql);

        if ($stmt) {

            // Bind the values
            mysqli_stmt_bind_param(
                $stmt,
                "isssss",
                $recruiter_id,
                $job_title,
                $company_name,
                $description,
                $required_skills,
                $location
            );

            // Execute query
            if (mysqli_stmt_execute($stmt)) {

                $message = "Job posted successfully!";
                $message_type = "success";

                // Clear form fields after successful insertion
                $job_title = "";
                $company_name = "";
                $description = "";
                $required_skills = "";
                $location = "";

            } else {

                $message = "Unable to post the job. Please try again.";
                $message_type = "error";
            }

            // Close statement
            mysqli_stmt_close($stmt);

        } else {

            $message = "Database error while preparing the query.";
            $message_type = "error";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Post Job | Smart Portfolio</title>

    <style>

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: Arial, sans-serif;
            background: #f4f7fb;
            color: #1f2937;
        }

        .header {
            background: #ffffff;
            border-bottom: 1px solid #e5e7eb;
            padding: 18px 35px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .logo {
            font-size: 22px;
            font-weight: 700;
        }

        .logo span {
            color: #2563eb;
        }

        .back-btn {
            text-decoration: none;
            color: #2563eb;
            font-weight: 600;
        }

        .container {
            max-width: 850px;
            margin: 45px auto;
            padding: 0 20px;
        }

        .card {
            background: #ffffff;
            border-radius: 16px;
            padding: 35px;
            box-shadow: 0 8px 30px rgba(0, 0, 0, 0.07);
        }

        h1 {
            margin-bottom: 8px;
            font-size: 28px;
        }

        .subtitle {
            color: #6b7280;
            margin-bottom: 30px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
        }

        input,
        textarea {
            width: 100%;
            padding: 13px 14px;
            border: 1px solid #d1d5db;
            border-radius: 9px;
            font-size: 15px;
            outline: none;
        }

        input:focus,
        textarea:focus {
            border-color: #2563eb;
        }

        textarea {
            min-height: 130px;
            resize: vertical;
        }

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

        .submit-btn {
            width: 100%;
            border: none;
            background: #2563eb;
            color: white;
            padding: 14px;
            border-radius: 9px;
            font-size: 16px;
            font-weight: 700;
            cursor: pointer;
        }

        .submit-btn:hover {
            background: #1d4ed8;
        }

    </style>

</head>

<body>

    <!-- =====================================================
         HEADER
         ===================================================== -->

    <header class="header">

        <div class="logo">
            SMART <span>PORTFOLIO</span>
        </div>

        <a href="dashboard.php" class="back-btn">
            ← Back to Dashboard
        </a>

    </header>


    <!-- =====================================================
         MAIN CONTAINER
         ===================================================== -->

    <main class="container">

        <div class="card">

            <h1>Post a New Job</h1>

            <p class="subtitle">
                Create a job opening for students and applicants.
            </p>


            <!-- =================================================
                 SUCCESS / ERROR MESSAGE
                 ================================================= -->

            <?php if ($message !== ""): ?>

                <div class="message <?php echo $message_type; ?>">

                    <?php echo htmlspecialchars($message); ?>

                </div>

            <?php endif; ?>


            <!-- =================================================
                 JOB FORM
                 ================================================= -->

            <form method="POST" action="">

                <!-- Job Title -->
                <div class="form-group">

                    <label for="job_title">
                        Job Title
                    </label>

                    <input
                        type="text"
                        id="job_title"
                        name="job_title"
                        placeholder="Example: PHP Developer"
                        value="<?php echo htmlspecialchars($job_title ?? ""); ?>"
                        required
                    >

                </div>


                <!-- Company Name -->
                <div class="form-group">

                    <label for="company_name">
                        Company Name
                    </label>

                    <input
                        type="text"
                        id="company_name"
                        name="company_name"
                        placeholder="Example: ABC Technologies"
                        value="<?php echo htmlspecialchars($company_name ?: $recruiter_company); ?>"
                        required
                    >

                </div>


                <!-- Job Description -->
                <div class="form-group">

                    <label for="description">
                        Job Description
                    </label>

                    <textarea
                        id="description"
                        name="description"
                        placeholder="Describe the job responsibilities..."
                        required
                    ><?php echo htmlspecialchars($description ?? ""); ?></textarea>

                </div>


                <!-- Required Skills -->
                <div class="form-group">

                    <label for="required_skills">
                        Required Skills
                    </label>

                    <input
                        type="text"
                        id="required_skills"
                        name="required_skills"
                        placeholder="Example: PHP, MySQL, HTML, CSS, JavaScript"
                        value="<?php echo htmlspecialchars($required_skills ?? ""); ?>"
                        required
                    >

                </div>


                <!-- Location -->
                <div class="form-group">

                    <label for="location">
                        Location
                    </label>

                    <input
                        type="text"
                        id="location"
                        name="location"
                        placeholder="Example: Nagpur / Remote"
                        value="<?php echo htmlspecialchars($location ?? ""); ?>"
                        required
                    >

                </div>


                <!-- Submit -->
                <button
                    type="submit"
                    class="submit-btn"
                >
                    Post Job
                </button>

            </form>

        </div>

    </main>

</body>

</html>