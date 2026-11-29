<?php
// =========================================================
// RECRUITER - MY JOBS
// File: recruiter/jobs.php
// =========================================================
//
// PURPOSE:
// This page displays all jobs posted by the logged-in recruiter.
//
// FEATURES:
// 1. Shows total number of jobs.
// 2. Shows all jobs posted by the recruiter.
// 3. Shows number of applications for each job.
// 4. Allows recruiter to view applications.
// 5. Allows recruiter to edit a job.
// 6. Allows recruiter to delete a job.
// 7. Provides a button to post a new job.
// =========================================================


// =========================================================
// 1. START SESSION
// =========================================================

// Start the PHP session.
// The session contains recruiter login information.
session_start();


// =========================================================
// 2. RECRUITER LOGIN CHECK
// =========================================================

// Check whether recruiter_id exists in the session.
//
// If recruiter_id does not exist,
// the recruiter is not logged in.
if (!isset($_SESSION["recruiter_id"])) {

    // Send the recruiter to the common login page.
    header("Location: ../auth/login.php");

    // Stop the script.
    exit;
}


// =========================================================
// 3. DATABASE CONNECTION
// =========================================================

// Include the database connection file.
//
// The file is located one folder above recruiter/.
require_once "../config/database.php";


// =========================================================
// 4. GET RECRUITER INFORMATION
// =========================================================

// Get the logged-in recruiter's ID.
$recruiter_id = intval($_SESSION["recruiter_id"]);


// Get recruiter's name from session.
//
// If the name does not exist,
// display "Recruiter".
$recruiter_name =
    $_SESSION["recruiter_name"] ?? "Recruiter";


// =========================================================
// 5. GET RECRUITER'S JOBS
// =========================================================
//
// We select only jobs belonging to the logged-in recruiter.
//
// COUNT(applications.id)
// counts the applications received for each job.
//
// LEFT JOIN is important because a job with
// zero applications should still appear.
//

$sql = "
    SELECT
        jobs.id AS job_id,
        jobs.job_title,
        jobs.company_name,
        jobs.description,
        jobs.required_skills,
        jobs.location,
        jobs.status,

        COUNT(applications.id) AS application_count

    FROM jobs

    LEFT JOIN applications
        ON applications.job_id = jobs.id

    WHERE jobs.recruiter_id = ?

    GROUP BY
        jobs.id,
        jobs.job_title,
        jobs.company_name,
        jobs.description,
        jobs.required_skills,
        jobs.location,
        jobs.status

    ORDER BY jobs.id DESC
";


// =========================================================
// 6. PREPARE SQL QUERY
// =========================================================

$stmt = $conn->prepare($sql);


// Check whether the query was prepared successfully.
if (!$stmt) {

    die(
        "Database query error: "
        . $conn->error
    );
}


// =========================================================
// 7. BIND RECRUITER ID
// =========================================================
//
// The ? in the SQL query is replaced by recruiter_id.
//

$stmt->bind_param(
    "i",
    $recruiter_id
);


// =========================================================
// 8. EXECUTE QUERY
// =========================================================

$stmt->execute();


// =========================================================
// 9. GET RESULT
// =========================================================

$result = $stmt->get_result();


// =========================================================
// 10. COUNT TOTAL JOBS
// =========================================================

$total_jobs = $result->num_rows;

?>

<!DOCTYPE html>

<html lang="en">

<head>

    <!-- =================================================
         CHARACTER ENCODING
    ================================================== -->

    <meta charset="UTF-8">


    <!-- =================================================
         RESPONSIVE DESIGN
    ================================================== -->

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >


    <!-- =================================================
         PAGE TITLE
    ================================================== -->

    <title>
        My Jobs | Smart Portfolio
    </title>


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

            background:
                #f5f7fb;

            color:
                #1f2937;

        }


        /* =================================================
           TOP HEADER
        ================================================= */

        .topbar {

            height:
                70px;

            background:
                #ffffff;

            border-bottom:
                1px solid #e5e7eb;

            display:
                flex;

            align-items:
                center;

            justify-content:
                space-between;

            padding:
                0 30px;

        }


        /* =================================================
           LOGO
        ================================================= */

        .logo {

            font-size:
                22px;

            font-weight:
                bold;

            color:
                #4f46e5;

        }


        /* =================================================
           RECRUITER INFORMATION
        ================================================= */

        .recruiter-info {

            display:
                flex;

            align-items:
                center;

            gap:
                12px;

        }


        .recruiter-name {

            font-weight:
                bold;

            color:
                #111827;

        }


        .recruiter-role {

            font-size:
                12px;

            color:
                #6b7280;

            margin-top:
                3px;

        }


        /* =================================================
           AVATAR
        ================================================= */

        .avatar {

            width:
                40px;

            height:
                40px;

            border-radius:
                50%;

            background:
                #4f46e5;

            color:
                white;

            display:
                flex;

            align-items:
                center;

            justify-content:
                center;

            font-weight:
                bold;

        }


        /* =================================================
           MAIN LAYOUT
        ================================================= */

        .layout {

            display:
                flex;

            min-height:
                calc(100vh - 70px);

        }


        /* =================================================
           SIDEBAR
        ================================================= */

        .sidebar {

            width:
                240px;

            background:
                #111827;

            padding:
                25px 15px;

        }


        .sidebar-title {

            color:
                #9ca3af;

            font-size:
                12px;

            text-transform:
                uppercase;

            margin:
                0 15px 15px;

        }


        .sidebar a {

            display:
                block;

            text-decoration:
                none;

            color:
                #d1d5db;

            padding:
                13px 15px;

            border-radius:
                8px;

            margin-bottom:
                5px;

            transition:
                0.2s;

        }


        .sidebar a:hover {

            background:
                #1f2937;

            color:
                white;

        }


        /* =================================================
           ACTIVE MENU ITEM
        ================================================= */

        .sidebar a.active {

            background:
                #4f46e5;

            color:
                white;

        }


        /* =================================================
           LOGOUT
        ================================================= */

        .logout {

            margin-top:
                25px !important;

            color:
                #fca5a5 !important;

        }


        /* =================================================
           MAIN CONTENT
        ================================================= */

        .content {

            flex:
                1;

            padding:
                35px;

        }


        /* =================================================
           PAGE TITLE
        ================================================= */

        .page-title {

            font-size:
                30px;

            margin-bottom:
                8px;

        }


        /* =================================================
           PAGE SUBTITLE
        ================================================= */

        .page-subtitle {

            color:
                #6b7280;

            margin-bottom:
                25px;

        }


        /* =================================================
           TOP ACTION AREA
        ================================================= */

        .top-actions {

            display:
                flex;

            justify-content:
                space-between;

            align-items:
                center;

            margin-bottom:
                25px;

            gap:
                15px;

            flex-wrap:
                wrap;

        }


        /* =================================================
           TOTAL JOBS BOX
        ================================================= */

        .total-box {

            background:
                white;

            border:
                1px solid #e5e7eb;

            border-radius:
                10px;

            padding:
                15px 20px;

        }


        .total-number {

            font-size:
                24px;

            font-weight:
                bold;

            color:
                #4f46e5;

        }


        .total-label {

            font-size:
                13px;

            color:
                #6b7280;

            margin-top:
                3px;

        }


        /* =================================================
           ADD JOB BUTTON
        ================================================= */

        .add-job-btn {

            display:
                inline-block;

            text-decoration:
                none;

            background:
                #4f46e5;

            color:
                white;

            padding:
                12px 18px;

            border-radius:
                8px;

            font-size:
                14px;

            font-weight:
                bold;

        }


        .add-job-btn:hover {

            background:
                #4338ca;

        }


        /* =================================================
           JOB GRID
        ================================================= */

        .jobs-grid {

            display:
                grid;

            grid-template-columns:
                repeat(
                    auto-fit,
                    minmax(330px, 1fr)
                );

            gap:
                22px;

        }


        /* =================================================
           JOB CARD
        ================================================= */

        .job-card {

            background:
                white;

            border:
                1px solid #e5e7eb;

            border-radius:
                14px;

            padding:
                24px;

            box-shadow:
                0 4px 15px
                rgba(0, 0, 0, 0.04);

            transition:
                0.2s;

        }


        .job-card:hover {

            transform:
                translateY(-2px);

            box-shadow:
                0 8px 25px
                rgba(0, 0, 0, 0.07);

        }


        /* =================================================
           JOB HEADER
        ================================================= */

        .job-header {

            display:
                flex;

            justify-content:
                space-between;

            align-items:
                flex-start;

            gap:
                10px;

            margin-bottom:
                15px;

        }


        /* =================================================
           JOB TITLE
        ================================================= */

        .job-title {

            font-size:
                20px;

            font-weight:
                bold;

            color:
                #111827;

            line-height:
                1.3;

        }


        /* =================================================
           COMPANY
        ================================================= */

        .company {

            color:
                #6b7280;

            font-size:
                14px;

            margin-top:
                6px;

        }


        /* =================================================
           JOB STATUS
        ================================================= */

        .status {

            display:
                inline-block;

            padding:
                6px 10px;

            border-radius:
                20px;

            font-size:
                11px;

            font-weight:
                bold;

            white-space:
                nowrap;

        }


        .status-active {

            background:
                #dcfce7;

            color:
                #166534;

        }


        .status-inactive {

            background:
                #f3f4f6;

            color:
                #4b5563;

        }


        /* =================================================
           JOB INFORMATION
        ================================================= */

        .job-info {

            margin-top:
                15px;

            padding-top:
                15px;

            border-top:
                1px solid #f0f0f0;

        }


        .info-row {

            margin-bottom:
                10px;

            font-size:
                14px;

        }


        .info-label {

            font-weight:
                bold;

            color:
                #374151;

        }


        .info-value {

            color:
                #6b7280;

            margin-top:
                3px;

        }


        /* =================================================
           DESCRIPTION
        ================================================= */

        .description {

            color:
                #6b7280;

            font-size:
                14px;

            line-height:
                1.6;

            margin-top:
                15px;

            display:
                -webkit-box;

            -webkit-line-clamp:
                3;

            -webkit-box-orient:
                vertical;

            overflow:
                hidden;

        }


        /* =================================================
           APPLICATION COUNT
        ================================================= */

        .application-box {

            margin-top:
                18px;

            padding:
                13px;

            background:
                #f5f3ff;

            border-radius:
                8px;

            color:
                #4f46e5;

            font-size:
                14px;

            font-weight:
                bold;

        }


        /* =================================================
           CARD ACTIONS
        ================================================= */

        .card-actions {

            display:
                flex;

            gap:
                10px;

            margin-top:
                18px;

            flex-wrap:
                wrap;

        }


        .action-btn {

            display:
                inline-block;

            text-decoration:
                none;

            padding:
                9px 13px;

            border-radius:
                7px;

            font-size:
                13px;

            font-weight:
                bold;

        }


        /* =================================================
           VIEW APPLICATIONS BUTTON
        ================================================= */

        .applications-btn {

            background:
                #4f46e5;

            color:
                white;

        }


        .applications-btn:hover {

            background:
                #4338ca;

        }


        /* =================================================
           EDIT BUTTON
        ================================================= */

        .edit-btn {

            background:
                #eff6ff;

            color:
                #1d4ed8;

        }


        .edit-btn:hover {

            background:
                #dbeafe;

        }


        /* =================================================
           DELETE BUTTON
        ================================================= */

        .delete-btn {

            background:
                #fef2f2;

            color:
                #b91c1c;

        }


        .delete-btn:hover {

            background:
                #fee2e2;

        }


        /* =================================================
           EMPTY STATE
        ================================================= */

        .empty {

            background:
                white;

            border:
                1px solid #e5e7eb;

            border-radius:
                14px;

            padding:
                70px 20px;

            text-align:
                center;

            color:
                #6b7280;

        }


        .empty-icon {

            font-size:
                50px;

            margin-bottom:
                15px;

        }


        .empty h3 {

            color:
                #111827;

            margin-bottom:
                8px;

        }


        .empty p {

            margin-bottom:
                20px;

        }


        /* =================================================
           MOBILE
        ================================================= */

        @media (max-width: 800px) {

            .sidebar {

                width:
                    190px;

            }


            .content {

                padding:
                    20px;

            }

        }


        @media (max-width: 600px) {

            .topbar {

                padding:
                    0 15px;

            }


            .logo {

                font-size:
                    17px;

            }


            .recruiter-name {

                display:
                    none;

            }


            .jobs-grid {

                grid-template-columns:
                    1fr;

            }

        }

    </style>

</head>


<body>


<!-- =====================================================
     TOP HEADER
====================================================== -->

<div class="topbar">


    <!-- =================================================
         PROJECT LOGO
    ================================================== -->

    <div class="logo">

        SMART PORTFOLIO

    </div>


    <!-- =================================================
         RECRUITER INFORMATION
    ================================================== -->

    <div class="recruiter-info">


        <div>

            <!-- Recruiter name -->

            <div class="recruiter-name">

                <?php

                echo htmlspecialchars(
                    $recruiter_name
                );

                ?>

            </div>


            <!-- Recruiter role -->

            <div class="recruiter-role">

                Recruiter

            </div>

        </div>


        <!-- =================================================
             RECRUITER AVATAR
        ================================================== -->

        <div class="avatar">

            <?php

            // Get the first character of recruiter name.
            echo strtoupper(
                substr(
                    $recruiter_name,
                    0,
                    1
                )
            );

            ?>

        </div>

    </div>

</div>



<!-- =====================================================
     MAIN LAYOUT
====================================================== -->

<div class="layout">


    <!-- =================================================
         SIDEBAR
    ================================================== -->

    <aside class="sidebar">


        <!-- Sidebar title -->

        <div class="sidebar-title">

            Recruiter Menu

        </div>


        <!-- =================================================
             DASHBOARD
        ================================================== -->

        <a href="dashboard.php">

            🏠 Dashboard

        </a>


        <!-- =================================================
             APPLICATIONS
        ================================================== -->

        <a href="applications.php">

            📄 Applications

        </a>


        <!-- =================================================
             APPLICANTS
        ================================================== -->

        <a href="applicants.php">

            👤 Applicants

        </a>


        <!-- =================================================
             RESUME ANALYZER
        ================================================== -->

        <a href="resume_analyzer.php">

            📊 Resume Analyzer

        </a>


        <!-- =================================================
             SHORTLISTED
        ================================================== -->

        <a href="shortlisted.php">

            ⭐ Shortlisted

        </a>


        <!-- =================================================
             MY JOBS
        ================================================== -->

        <a
            href="jobs.php"
            class="active"
        >

            💼 My Jobs

        </a>


        <!-- =================================================
             POST NEW JOB
        ================================================== -->
        <!--
             IMPORTANT:
             The correct file name is add_job.php.

             NOT add_jobs.php.
        -->

        <a href="add_job.php">

            ➕ Post New Job

        </a>


        <!-- =================================================
             LOGOUT
        ================================================== -->

        <a
            href="logout.php"
            class="logout"
        >

            🚪 Logout

        </a>

    </aside>



    <!-- =====================================================
         MAIN CONTENT
    ===================================================== -->

    <main class="content">


        <!-- =================================================
             PAGE TITLE
        ================================================== -->

        <h1 class="page-title">

            My Jobs

        </h1>


        <!-- =================================================
             PAGE SUBTITLE
        ================================================== -->

        <p class="page-subtitle">

            Manage the job openings posted by your company.

        </p>



        <!-- =================================================
             TOP ACTIONS
        ================================================== -->

        <div class="top-actions">


            <!-- =================================================
                 TOTAL JOBS
            ================================================== -->

            <div class="total-box">

                <div class="total-number">

                    <?php

                    echo $total_jobs;

                    ?>

                </div>


                <div class="total-label">

                    Total Jobs

                </div>

            </div>


            <!-- =================================================
                 POST NEW JOB
            ================================================== -->

            <a
                href="add_job.php"
                class="add-job-btn"
            >

                + Post New Job

            </a>

        </div>



        <!-- =================================================
             JOB LIST
        ================================================== -->

        <?php if ($total_jobs > 0): ?>


            <div class="jobs-grid">


                <?php while ($job = $result->fetch_assoc()): ?>


                    <!-- =================================================
                         SINGLE JOB CARD
                    ================================================== -->

                    <div class="job-card">


                        <!-- =================================================
                             JOB HEADER
                        ================================================== -->

                        <div class="job-header">


                            <div>


                                <!-- Job title -->

                                <div class="job-title">

                                    <?php

                                    echo htmlspecialchars(
                                        $job["job_title"]
                                    );

                                    ?>

                                </div>


                                <!-- Company -->

                                <div class="company">

                                    <?php

                                    echo htmlspecialchars(
                                        $job["company_name"]
                                    );

                                    ?>

                                </div>

                            </div>



                            <!-- =================================================
                                 JOB STATUS
                            ================================================== -->

                            <?php

                            // Default status class.
                            $job_status_class =
                                "status-inactive";


                            // If job status is Active,
                            // use green status style.
                            if (
                                strtolower(
                                    $job["status"]
                                ) === "active"
                            ) {

                                $job_status_class =
                                    "status-active";

                            }

                            ?>


                            <span
                                class="status <?php echo $job_status_class; ?>"
                            >

                                <?php

                                echo htmlspecialchars(
                                    $job["status"]
                                );

                                ?>

                            </span>

                        </div>



                        <!-- =================================================
                             JOB INFORMATION
                        ================================================== -->

                        <div class="job-info">


                            <!-- Location -->

                            <div class="info-row">

                                <div class="info-label">

                                    📍 Location

                                </div>


                                <div class="info-value">

                                    <?php

                                    echo htmlspecialchars(
                                        $job["location"]
                                    );

                                    ?>

                                </div>

                            </div>


                            <!-- Required skills -->

                            <div class="info-row">

                                <div class="info-label">

                                    🛠 Required Skills

                                </div>


                                <div class="info-value">

                                    <?php

                                    echo htmlspecialchars(
                                        $job["required_skills"]
                                    );

                                    ?>

                                </div>

                            </div>


                            <!-- Job description -->

                            <div class="description">

                                <?php

                                echo htmlspecialchars(
                                    $job["description"]
                                );

                                ?>

                            </div>

                        </div>



                        <!-- =================================================
                             APPLICATION COUNT
                        ================================================== -->

                        <div class="application-box">

                            📄

                            <?php

                            echo intval(
                                $job["application_count"]
                            );

                            ?>

                            Application(s)

                        </div>



                        <!-- =================================================
                             ACTION BUTTONS
                        ================================================== -->

                        <div class="card-actions">


                            <!-- =================================================
                                 VIEW APPLICATIONS
                            ================================================== -->

                            <a
                                href="applications.php"
                                class="action-btn applications-btn"
                            >

                                View Applications

                            </a>


                            <!-- =================================================
                                 EDIT JOB
                            ================================================== -->

                            <a
                                href="edit_job.php?id=<?php echo intval($job["job_id"]); ?>"
                                class="action-btn edit-btn"
                            >

                                Edit Job

                            </a>


                            <!-- =================================================
                                 DELETE JOB
                            ================================================== -->

                            <a
                                href="delete_job.php?id=<?php echo intval($job["job_id"]); ?>"
                                class="action-btn delete-btn"
                                onclick="return confirm('Are you sure you want to delete this job?');"
                            >

                                Delete Job

                            </a>

                        </div>


                    </div>


                <?php endwhile; ?>


            </div>


        <?php else: ?>


            <!-- =================================================
                 EMPTY STATE
            ================================================== -->

            <div class="empty">


                <div class="empty-icon">

                    💼

                </div>


                <h3>

                    No Jobs Posted Yet

                </h3>


                <p>

                    You have not created any job openings yet.

                </p>


                <!-- =================================================
                     FIRST JOB BUTTON
                ================================================== -->

                <a
                    href="add_job.php"
                    class="add-job-btn"
                >

                    + Post Your First Job

                </a>


            </div>


        <?php endif; ?>


    </main>

</div>



<?php

// =========================================================
// CLOSE DATABASE STATEMENT
// =========================================================

$stmt->close();

?>

</body>

</html>