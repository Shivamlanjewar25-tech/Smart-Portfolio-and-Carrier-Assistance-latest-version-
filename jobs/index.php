<?php
// =========================================================
// SMART PORTFOLIO - JOB LIST
// =========================================================

// Start the session.
session_start();

// ---------------------------------------------------------
// Check whether a student is logged in.
// ---------------------------------------------------------
if (!isset($_SESSION["user_id"])) {

    // If the student is not logged in,
    // send them to the common login page.
    header("Location: ../auth/login.php");
    exit;
}

// ---------------------------------------------------------
// Include database connection.
// ---------------------------------------------------------
require_once "../config/database.php";

// ---------------------------------------------------------
// Get the currently logged-in student's ID.
// ---------------------------------------------------------
$user_id = intval($_SESSION["user_id"]);

// ---------------------------------------------------------
// Get student name from session.
// ---------------------------------------------------------
$user_name = $_SESSION["user_name"] ?? "Student";

// ---------------------------------------------------------
// Get all active jobs.
// ---------------------------------------------------------
$sql = "
    SELECT
        id,
        recruiter_id,
        job_title,
        company_name,
        description,
        required_skills,
        location,
        status,
        created_at
    FROM jobs
    WHERE status = 'Active'
    ORDER BY created_at DESC
";

// Execute the query.
$result = mysqli_query($conn, $sql);

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Find Jobs | Smart Portfolio</title>

    <style>

        /* =====================================================
           BASIC RESET
           ===================================================== */

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }


        /* =====================================================
           BODY
           ===================================================== */

        body {
            font-family: Arial, sans-serif;
            background: #f4f7fb;
            color: #1f2937;
        }


        /* =====================================================
           HEADER
           ===================================================== */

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


        .welcome {
            color: #6b7280;
        }


        .dashboard-link {
            text-decoration: none;
            color: #2563eb;
            font-weight: 600;
            margin-left: 20px;
        }


        /* =====================================================
           MAIN CONTAINER
           ===================================================== */

        .container {
            max-width: 1100px;
            margin: 40px auto;
            padding: 0 20px;
        }


        .page-title {
            margin-bottom: 8px;
            font-size: 30px;
        }


        .page-subtitle {
            color: #6b7280;
            margin-bottom: 30px;
        }


        /* =====================================================
           JOB GRID
           ===================================================== */

        .jobs-grid {
            display: grid;

            grid-template-columns:
                repeat(auto-fit, minmax(300px, 1fr));

            gap: 25px;
        }


        /* =====================================================
           JOB CARD
           ===================================================== */

        .job-card {
            background: #ffffff;

            border-radius: 16px;

            padding: 25px;

            box-shadow:
                0 8px 25px rgba(0, 0, 0, 0.06);

            border: 1px solid #e5e7eb;
        }


        .job-title {
            font-size: 21px;
            font-weight: 700;
            margin-bottom: 8px;
        }


        .company {
            color: #2563eb;
            font-weight: 600;
            margin-bottom: 15px;
        }


        .job-description {
            color: #4b5563;
            line-height: 1.6;
            margin-bottom: 18px;
        }


        /* =====================================================
           JOB INFORMATION
           ===================================================== */

        .job-info {
            margin-bottom: 20px;
        }


        .info-row {
            margin-bottom: 8px;
            color: #4b5563;
        }


        .info-label {
            font-weight: 700;
            color: #1f2937;
        }


        /* =====================================================
           SKILLS
           ===================================================== */

        .skills {
            margin-bottom: 22px;
        }


        .skill-title {
            font-weight: 700;
            margin-bottom: 8px;
        }


        .skill-text {
            color: #4b5563;
        }


        /* =====================================================
           APPLY BUTTON
           ===================================================== */

        .apply-btn {
            display: block;

            width: 100%;

            text-align: center;

            text-decoration: none;

            background: #2563eb;

            color: #ffffff;

            padding: 13px;

            border-radius: 9px;

            font-weight: 700;
        }


        .apply-btn:hover {
            background: #1d4ed8;
        }


        /* =====================================================
           NO JOB MESSAGE
           ===================================================== */

        .no-jobs {
            background: #ffffff;

            padding: 40px;

            text-align: center;

            border-radius: 15px;

            color: #6b7280;
        }

    </style>

</head>


<body>


    <!-- =====================================================
         HEADER
         ===================================================== -->

    <header class="header">

        <div>

            <div class="logo">
                SMART <span>PORTFOLIO</span>
            </div>

        </div>


        <div>

            <span class="welcome">
                Welcome, <?php echo htmlspecialchars($user_name); ?>
            </span>

            <a
                href="../dashboard.php"
                class="dashboard-link"
            >
                Dashboard
            </a>

        </div>

    </header>



    <!-- =====================================================
         MAIN CONTENT
         ===================================================== -->

    <main class="container">

        <h1 class="page-title">
            Find Jobs
        </h1>

        <p class="page-subtitle">
            Explore job opportunities and apply for positions
            that match your skills.
        </p>


        <!-- =================================================
             JOBS
             ================================================= -->

        <?php if ($result && mysqli_num_rows($result) > 0): ?>

            <div class="jobs-grid">

                <?php while ($job = mysqli_fetch_assoc($result)): ?>

                    <div class="job-card">

                        <!-- Job title -->
                        <h2 class="job-title">

                            <?php
                            echo htmlspecialchars(
                                $job["job_title"]
                            );
                            ?>

                        </h2>


                        <!-- Company -->
                        <div class="company">

                            <?php
                            echo htmlspecialchars(
                                $job["company_name"]
                            );
                            ?>

                        </div>


                        <!-- Description -->
                        <p class="job-description">

                            <?php
                            echo nl2br(
                                htmlspecialchars(
                                    $job["description"]
                                )
                            );
                            ?>

                        </p>


                        <!-- Job information -->
                        <div class="job-info">

                            <div class="info-row">

                                <span class="info-label">
                                    Location:
                                </span>

                                <?php
                                echo htmlspecialchars(
                                    $job["location"]
                                );
                                ?>

                            </div>

                        </div>


                        <!-- Required skills -->
                        <div class="skills">

                            <div class="skill-title">
                                Required Skills
                            </div>

                            <div class="skill-text">

                                <?php
                                echo htmlspecialchars(
                                    $job["required_skills"]
                                );
                                ?>

                            </div>

                        </div>


                        <!-- =================================================
                             APPLY BUTTON

                             IMPORTANT:
                             We pass the JOB ID here.

                             Example:
                             apply.php?job_id=1
                             ================================================= -->

                        <a
                            href="apply.php?job_id=<?php echo intval($job["id"]); ?>"
                            class="apply-btn"
                        >
                            Apply Now
                        </a>

                    </div>

                <?php endwhile; ?>

            </div>

        <?php else: ?>

            <div class="no-jobs">

                <h2>
                    No Jobs Available
                </h2>

                <p>
                    There are currently no active job openings.
                </p>

            </div>

        <?php endif; ?>

    </main>

</body>

</html>