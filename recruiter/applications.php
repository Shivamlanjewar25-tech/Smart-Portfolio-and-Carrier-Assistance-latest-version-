<?php
// =========================================================
// RECRUITER APPLICATIONS PAGE
// File: recruiter/applications.php
// =========================================================


// =========================================================
// 1. START SESSION
// =========================================================

// Start the PHP session.
// This allows us to access recruiter login information.
session_start();


// =========================================================
// 2. CHECK RECRUITER LOGIN
// =========================================================

// Check whether recruiter_id exists in the session.

if (!isset($_SESSION["recruiter_id"])) {

    // If recruiter is not logged in,
    // send them to the common login page.
    header("Location: ../auth/login.php");

    // Stop executing this page.
    exit;
}


// =========================================================
// 3. CONNECT TO DATABASE
// =========================================================

// Include the database connection file.
require_once "../config/database.php";


// =========================================================
// 4. GET RECRUITER INFORMATION
// =========================================================

// Get the logged-in recruiter's ID.
$recruiter_id = intval($_SESSION["recruiter_id"]);


// Get recruiter name from session.
// If name does not exist, use "Recruiter".
$recruiter_name = $_SESSION["recruiter_name"] ?? "Recruiter";


// =========================================================
// 5. GET APPLICATIONS
// =========================================================
//
// Relationship:
//
// recruiters
//      ↓
// jobs.recruiter_id
//      ↓
// applications.job_id
//      ↓
// applications.user_id
//      ↓
// users.id
//
// This query gets only applications
// belonging to the logged-in recruiter's jobs.
// =========================================================

$sql = "

    SELECT

        applications.id AS application_id,

        applications.user_id,

        applications.job_id,

        applications.status,

        applications.applied_at,

        jobs.job_title,

        jobs.company_name,

        users.name AS applicant_name,

        users.email AS applicant_email

    FROM applications

    INNER JOIN jobs
        ON applications.job_id = jobs.id

    INNER JOIN users
        ON applications.user_id = users.id

    WHERE jobs.recruiter_id = ?

    ORDER BY applications.applied_at DESC
";


// =========================================================
// 6. PREPARE SQL QUERY
// =========================================================

// Prepare the SQL statement.
$stmt = $conn->prepare($sql);


// Check whether the query was prepared successfully.
if (!$stmt) {

    // Show database error if preparation fails.
    die("Database query error: " . $conn->error);
}


// =========================================================
// 7. BIND RECRUITER ID
// =========================================================

// "i" means the value is an integer.
//
// The recruiter_id will replace the ?
// in the SQL query.
$stmt->bind_param("i", $recruiter_id);


// =========================================================
// 8. EXECUTE QUERY
// =========================================================

// Execute the prepared SQL query.
$stmt->execute();


// =========================================================
// 9. GET QUERY RESULT
// =========================================================

// Get all returned application records.
$result = $stmt->get_result();


// Count the number of applications.
$total_applications = $result->num_rows;

?>

<!DOCTYPE html>

<html lang="en">

<head>

    <!-- =====================================================
         BASIC HTML SETTINGS
         ===================================================== -->

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>
        Applications | Smart Portfolio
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

            background: #f5f7fb;

            color: #1f2937;
        }


        /* =================================================
           TOP HEADER
           ================================================= */

        .topbar {

            height: 70px;

            background: #ffffff;

            border-bottom: 1px solid #e5e7eb;

            display: flex;

            align-items: center;

            justify-content: space-between;

            padding: 0 30px;
        }


        /* =================================================
           LOGO
           ================================================= */

        .logo {

            font-size: 22px;

            font-weight: bold;

            color: #4f46e5;
        }


        /* =================================================
           RECRUITER INFORMATION
           ================================================= */

        .recruiter-info {

            display: flex;

            align-items: center;

            gap: 12px;
        }


        /* =================================================
           RECRUITER AVATAR
           ================================================= */

        .avatar {

            width: 40px;

            height: 40px;

            border-radius: 50%;

            background: #4f46e5;

            color: white;

            display: flex;

            align-items: center;

            justify-content: center;

            font-weight: bold;
        }


        /* =================================================
           MAIN LAYOUT
           ================================================= */

        .layout {

            display: flex;

            min-height:
                calc(100vh - 70px);
        }


        /* =================================================
           SIDEBAR
           ================================================= */

        .sidebar {

            width: 240px;

            background: #111827;

            padding: 25px 15px;
        }


        /* =================================================
           SIDEBAR TITLE
           ================================================= */

        .sidebar-title {

            color: #9ca3af;

            font-size: 12px;

            text-transform: uppercase;

            margin:
                0 15px 15px;
        }


        /* =================================================
           SIDEBAR LINKS
           ================================================= */

        .sidebar a {

            display: block;

            text-decoration: none;

            color: #d1d5db;

            padding: 13px 15px;

            border-radius: 8px;

            margin-bottom: 5px;

            transition: 0.2s;
        }


        /* =================================================
           SIDEBAR HOVER
           ================================================= */

        .sidebar a:hover {

            background: #1f2937;

            color: white;
        }


        /* =================================================
           ACTIVE SIDEBAR LINK
           ================================================= */

        .sidebar a.active {

            background: #4f46e5;

            color: white;
        }


        /* =================================================
           LOGOUT LINK
           ================================================= */

        .logout {

            margin-top: 25px !important;

            color: #fca5a5 !important;
        }


        /* =================================================
           MAIN CONTENT
           ================================================= */

        .content {

            flex: 1;

            padding: 35px;
        }


        /* =================================================
           PAGE TITLE
           ================================================= */

        .page-title {

            font-size: 30px;

            margin-bottom: 8px;
        }


        /* =================================================
           PAGE SUBTITLE
           ================================================= */

        .page-subtitle {

            color: #6b7280;

            margin-bottom: 25px;
        }


        /* =================================================
           SUMMARY CARD
           ================================================= */

        .summary-card {

            background: white;

            border-radius: 12px;

            padding: 22px;

            margin-bottom: 25px;

            border: 1px solid #e5e7eb;
        }


        /* =================================================
           SUMMARY NUMBER
           ================================================= */

        .summary-number {

            font-size: 28px;

            font-weight: bold;

            color: #4f46e5;
        }


        /* =================================================
           SUMMARY LABEL
           ================================================= */

        .summary-label {

            color: #6b7280;

            margin-top: 5px;
        }


        /* =================================================
           TABLE CONTAINER
           ================================================= */

        .table-container {

            background: white;

            border-radius: 12px;

            border: 1px solid #e5e7eb;

            overflow-x: auto;
        }


        /* =================================================
           APPLICATION TABLE
           ================================================= */

        table {

            width: 100%;

            border-collapse: collapse;

            min-width: 850px;
        }


        /* =================================================
           TABLE HEADER
           ================================================= */

        th {

            background: #f9fafb;

            text-align: left;

            padding: 16px;

            font-size: 13px;

            color: #6b7280;

            border-bottom:
                1px solid #e5e7eb;
        }


        /* =================================================
           TABLE DATA
           ================================================= */

        td {

            padding: 16px;

            border-bottom:
                1px solid #f0f0f0;

            vertical-align: middle;
        }


        /* Remove border from last row. */

        tr:last-child td {

            border-bottom: none;
        }


        /* =================================================
           TABLE HOVER
           ================================================= */

        tr:hover {

            background: #fafafa;
        }


        /* =================================================
           CANDIDATE NAME
           ================================================= */

        .candidate-name {

            font-weight: bold;

            color: #111827;
        }


        /* =================================================
           CANDIDATE EMAIL
           ================================================= */

        .candidate-email {

            font-size: 13px;

            color: #6b7280;

            margin-top: 4px;
        }


        /* =================================================
           STATUS
           ================================================= */

        .status {

            display: inline-block;

            padding: 6px 11px;

            border-radius: 20px;

            font-size: 12px;

            font-weight: bold;
        }


        /* =================================================
           PENDING STATUS
           ================================================= */

        .status-pending {

            background: #fff7ed;

            color: #c2410c;
        }


        /* =================================================
           REVIEWED STATUS
           ================================================= */

        .status-reviewed {

            background: #eff6ff;

            color: #1d4ed8;
        }


        /* =================================================
           SHORTLISTED STATUS
           ================================================= */

        .status-shortlisted {

            background: #ecfdf5;

            color: #047857;
        }


        /* =================================================
           REJECTED STATUS
           ================================================= */

        .status-rejected {

            background: #fef2f2;

            color: #b91c1c;
        }


        /* =================================================
           VIEW APPLICANT BUTTON
           ================================================= */

        .view-btn {

            display: inline-block;

            padding: 8px 14px;

            background: #4f46e5;

            color: white;

            text-decoration: none;

            border-radius: 7px;

            font-size: 13px;

            font-weight: bold;
        }


        /* =================================================
           VIEW BUTTON HOVER
           ================================================= */

        .view-btn:hover {

            background: #4338ca;
        }


        /* =================================================
           EMPTY STATE
           ================================================= */

        .empty {

            text-align: center;

            padding: 60px 20px;

            color: #6b7280;
        }


        /* =================================================
           EMPTY ICON
           ================================================= */

        .empty-icon {

            font-size: 45px;

            margin-bottom: 15px;
        }


        /* =================================================
           MOBILE RESPONSIVE
           ================================================= */

        @media (max-width: 800px) {

            .sidebar {

                width: 190px;
            }


            .content {

                padding: 20px;
            }

        }

    </style>

</head>


<body>


<!-- =====================================================
     TOP HEADER
     ===================================================== -->

<div class="topbar">


    <!-- SMART PORTFOLIO LOGO -->

    <div class="logo">

        SMART PORTFOLIO

    </div>


    <!-- RECRUITER INFORMATION -->

    <div class="recruiter-info">


        <div>

            <strong>

                <?php

                // Display recruiter name safely.

                echo htmlspecialchars(
                    $recruiter_name
                );

                ?>

            </strong>


            <div
                style="
                    font-size:12px;
                    color:#6b7280;
                "
            >

                Recruiter

            </div>

        </div>


        <!-- RECRUITER AVATAR -->

        <div class="avatar">

            <?php

            // Get the first letter
            // of the recruiter name.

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
     ===================================================== -->

<div class="layout">


    <!-- =================================================
         SIDEBAR
         ================================================= -->

    <aside class="sidebar">


        <!-- SIDEBAR TITLE -->

        <div class="sidebar-title">

            Recruiter Menu

        </div>


        <!-- DASHBOARD -->

        <a href="dashboard.php">

            🏠 Dashboard

        </a>


        <!-- APPLICATIONS -->

        <a
            href="applications.php"
            class="active"
        >

            📄 Applications

        </a>


        <!--
        =================================================
        APPLICANTS LINK REMOVED
        =================================================

        We are NOT showing Applicants in the sidebar.

        The applicant.php file still exists.

        It is opened from the
        "View Applicant" button below.

        =================================================
        -->


        <!-- SHORTLISTED -->

        <a href="shortlisted.php">

            ⭐ Shortlisted

        </a>


        <!-- MY JOBS -->

        <a href="jobs.php">

            💼 My Jobs

        </a>


        <!-- LOGOUT -->

        <a
            href="logout.php"
            class="logout"
        >

            🚪 Logout

        </a>

    </aside>


    <!-- =================================================
         MAIN CONTENT
         ================================================= -->

    <main class="content">


        <!-- PAGE TITLE -->

        <h1 class="page-title">

            Applications

        </h1>


        <!-- PAGE DESCRIPTION -->

        <p class="page-subtitle">

            View and manage applications received
            for your jobs.

        </p>


        <!-- =================================================
             TOTAL APPLICATIONS
             ================================================= -->

        <div class="summary-card">


            <!-- NUMBER -->

            <div class="summary-number">

                <?php

                echo $total_applications;

                ?>

            </div>


            <!-- LABEL -->

            <div class="summary-label">

                Total Applications

            </div>

        </div>


        <!-- =================================================
             APPLICATION TABLE
             ================================================= -->

        <div class="table-container">


            <?php

            // Check whether applications exist.

            if ($total_applications > 0):

            ?>


                <!-- =================================================
                     TABLE
                     ================================================= -->

                <table>


                    <!-- TABLE HEADER -->

                    <thead>

                        <tr>


                            <!-- Candidate -->

                            <th>

                                Candidate

                            </th>


                            <!-- Job -->

                            <th>

                                Job

                            </th>


                            <!-- Applied Date -->

                            <th>

                                Applied Date

                            </th>


                            <!-- Status -->

                            <th>

                                Status

                            </th>


                            <!-- Action -->

                            <th>

                                Action

                            </th>


                        </tr>

                    </thead>


                    <!-- =================================================
                         TABLE BODY
                         ================================================= -->

                    <tbody>


                    <?php

                    // Loop through every application.

                    while (
                        $application =
                        $result->fetch_assoc()
                    ):

                    ?>


                        <tr>


                            <!-- =================================================
                                 CANDIDATE
                                 ================================================= -->

                            <td>


                                <div class="candidate-name">

                                    <?php

                                    // Display candidate name safely.

                                    echo htmlspecialchars(
                                        $application[
                                            "applicant_name"
                                        ]
                                    );

                                    ?>

                                </div>


                                <div class="candidate-email">

                                    <?php

                                    // Display candidate email safely.

                                    echo htmlspecialchars(
                                        $application[
                                            "applicant_email"
                                        ]
                                    );

                                    ?>

                                </div>

                            </td>


                            <!-- =================================================
                                 JOB
                                 ================================================= -->

                            <td>


                                <?php

                                // Display job title.

                                echo htmlspecialchars(
                                    $application[
                                        "job_title"
                                    ]
                                );

                                ?>


                                <br>


                                <small
                                    style="
                                        color:#6b7280;
                                    "
                                >

                                    <?php

                                    // Display company name.

                                    echo htmlspecialchars(
                                        $application[
                                            "company_name"
                                        ]
                                    );

                                    ?>

                                </small>

                            </td>


                            <!-- =================================================
                                 APPLIED DATE
                                 ================================================= -->

                            <td>

                                <?php

                                // Convert database date
                                // into a readable format.

                                echo date(
                                    "d M Y",
                                    strtotime(
                                        $application[
                                            "applied_at"
                                        ]
                                    )
                                );

                                ?>

                            </td>


                            <!-- =================================================
                                 STATUS
                                 ================================================= -->

                            <td>


                                <?php

                                // Get application status.

                                $status =
                                    $application["status"];


                                // Default status style.

                                $status_class =
                                    "status-pending";


                                // Reviewed status.

                                if (
                                    $status ===
                                    "Reviewed"
                                ) {

                                    $status_class =
                                        "status-reviewed";

                                }


                                // Shortlisted status.

                                elseif (
                                    $status ===
                                    "Shortlisted"
                                ) {

                                    $status_class =
                                        "status-shortlisted";

                                }


                                // Rejected status.

                                elseif (
                                    $status ===
                                    "Rejected"
                                ) {

                                    $status_class =
                                        "status-rejected";

                                }

                                ?>


                                <!-- STATUS BADGE -->

                                <span
                                    class="
                                        status
                                        <?php
                                        echo $status_class;
                                        ?>
                                    "
                                >

                                    <?php

                                    // Display status safely.

                                    echo htmlspecialchars(
                                        $status
                                    );

                                    ?>

                                </span>

                            </td>


                            <!-- =================================================
                                 ACTION
                                 ================================================= -->

                            <td>


                                <!--
                                This opens applicant.php.

                                IMPORTANT:
                                We are NOT deleting applicant.php.

                                applicant.php is the detailed
                                applicant page.
                                -->

                                <a
                                    href="
                                        applicant.php?id=<?php
                                        echo intval(
                                            $application[
                                                "application_id"
                                            ]
                                        );
                                        ?>
                                    "
                                    class="view-btn"
                                >

                                    View Applicant

                                </a>

                            </td>


                        </tr>


                    <?php

                    // End application loop.

                    endwhile;

                    ?>


                    </tbody>

                </table>


            <?php

            else:

            ?>


                <!-- =================================================
                     NO APPLICATIONS
                     ================================================= -->

                <div class="empty">


                    <div class="empty-icon">

                        📄

                    </div>


                    <h3>

                        No Applications Yet

                    </h3>


                    <p
                        style="
                            margin-top:8px;
                        "
                    >

                        Applications submitted by students
                        will appear here.

                    </p>


                </div>


            <?php

            endif;

            ?>


        </div>


    </main>


</div>


</body>

</html>


<?php

// =========================================================
// 10. CLOSE DATABASE STATEMENT
// =========================================================

// Close the prepared statement
// after finishing the database work.

$stmt->close();

?>