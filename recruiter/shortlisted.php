<?php
// =========================================================
// SHORTLISTED CANDIDATES
// File: recruiter/shortlisted.php
//
// PURPOSE:
// ---------------------------------------------------------
// This page displays all candidates who have been
// shortlisted by the currently logged-in recruiter.
//
// DATABASE TABLES USED:
// ---------------------------------------------------------
// 1. applications
// 2. jobs
// 3. users
//
// IMPORTANT:
// ---------------------------------------------------------
// We do NOT create a new table for shortlisted candidates.
//
// A candidate becomes shortlisted when:
//
// applications.status = 'Shortlisted'
//
// So this page simply reads those records.
// =========================================================


// =========================================================
// 1. START SESSION
// =========================================================

session_start();


// =========================================================
// 2. CHECK RECRUITER LOGIN
// =========================================================

if (!isset($_SESSION["recruiter_id"])) {

    // Recruiter is not logged in.
    // Redirect to login page.
    header("Location: ../auth/login.php");

    // Stop the script.
    exit;
}


// =========================================================
// 3. DATABASE CONNECTION
// =========================================================

// Use the existing database connection.
require_once "../config/database.php";


// =========================================================
// 4. GET RECRUITER INFORMATION
// =========================================================

// Get logged-in recruiter ID.
$recruiter_id = intval(
    $_SESSION["recruiter_id"]
);


// Get recruiter name from session.
// If not available, use "Recruiter".
$recruiter_name =
    $_SESSION["recruiter_name"] ?? "Recruiter";


// Get recruiter company from session.
// This variable is kept for compatibility with
// the existing recruiter session.
$recruiter_company =
    $_SESSION["recruiter_company"] ?? "";


// =========================================================
// 5. HELPER FUNCTION FOR SAFE HTML OUTPUT
// =========================================================

// This function safely displays database values.
//
// htmlspecialchars() converts special HTML characters
// into safe HTML entities before displaying them.
// This prevents database text from being interpreted
// as HTML code in the page.
function e($value)
{
    return htmlspecialchars(
        (string)$value,
        ENT_QUOTES,
        "UTF-8"
    );
}


// =========================================================
// 6. GET SHORTLISTED CANDIDATES
// =========================================================
//
// DATABASE RELATION:
//
// applications
//      |
//      | job_id
//      ↓
// jobs
//
// applications
//      |
//      | user_id
//      ↓
// users
//
// IMPORTANT:
//
// jobs.recruiter_id = ?
//
// ensures that the recruiter sees only candidates
// who applied for jobs belonging to this recruiter.
//
// applications.status = 'Shortlisted'
//
// ensures that only shortlisted candidates are shown.
// =========================================================

$sql = "

    SELECT

        /* =================================================
           APPLICATION INFORMATION
        ================================================= */

        applications.id AS application_id,

        applications.user_id,

        applications.status,

        applications.applied_at,


        /* =================================================
           JOB INFORMATION
        ================================================= */

        jobs.id AS job_id,

        jobs.job_title,

        jobs.company_name,


        /* =================================================
           CANDIDATE INFORMATION
        ================================================= */

        users.name AS applicant_name,

        users.email AS applicant_email


    FROM applications


    /* =================================================
       CONNECT APPLICATION WITH JOB
    ================================================= */

    INNER JOIN jobs

        ON applications.job_id = jobs.id


    /* =================================================
       CONNECT APPLICATION WITH CANDIDATE
    ================================================= */

    INNER JOIN users

        ON applications.user_id = users.id


    /* =================================================
       RECRUITER OWNERSHIP CHECK
    ================================================= */

    WHERE jobs.recruiter_id = ?


      /* =================================================
         ONLY SHORTLISTED APPLICATIONS
      ================================================= */

      AND applications.status = 'Shortlisted'


    /* =================================================
       LATEST APPLICATIONS FIRST
    ================================================= */

    ORDER BY applications.applied_at DESC
";


// =========================================================
// 7. PREPARE SQL QUERY
// =========================================================

$stmt = $conn->prepare($sql);


// =========================================================
// 8. CHECK SQL PREPARATION
// =========================================================

if (!$stmt) {

    // Display database error if preparation fails.
    die(
        "Database query error: " .
        $conn->error
    );
}


// =========================================================
// 9. BIND RECRUITER ID
// =========================================================
//
// "i" means the recruiter ID is an integer.
// =========================================================

$stmt->bind_param(
    "i",
    $recruiter_id
);


// =========================================================
// 10. EXECUTE QUERY
// =========================================================

$stmt->execute();


// =========================================================
// 11. GET QUERY RESULT
// =========================================================

$result =
    $stmt->get_result();


// =========================================================
// 12. COUNT SHORTLISTED CANDIDATES
// =========================================================

$shortlisted_count =
    $result->num_rows;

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
        Shortlisted Candidates | Smart Portfolio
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
           SIDEBAR
        ================================================= */

        .sidebar {

            position: fixed;

            left: 0;

            top: 0;

            width: 240px;

            height: 100vh;

            background:
                #111827;

            color: white;

            padding:
                25px 15px;

        }


        /* =================================================
           LOGO
        ================================================= */

        .logo {

            font-size:
                22px;

            font-weight:
                bold;

            text-align:
                center;

            margin-bottom:
                35px;

        }


        /* =================================================
           SIDEBAR LINKS
        ================================================= */

        .sidebar a {

            display:
                block;

            text-decoration:
                none;

            color:
                #d1d5db;

            padding:
                13px 15px;

            margin-bottom:
                8px;

            border-radius:
                8px;

            transition:
                0.2s;

        }


        /* =================================================
           SIDEBAR HOVER
        ================================================= */

        .sidebar a:hover {

            background:
                #1f2937;

            color:
                white;

        }


        /* =================================================
           ACTIVE SIDEBAR LINK
        ================================================= */

        .sidebar a.active {

            background:
                #2563eb;

            color:
                white;

        }


        /* =================================================
           MAIN CONTENT
        ================================================= */

        .main {

            margin-left:
                240px;

            padding:
                35px;

        }


        /* =================================================
           PAGE HEADER
        ================================================= */

        .header {

            display:
                flex;

            justify-content:
                space-between;

            align-items:
                center;

            margin-bottom:
                30px;

        }


        .header h1 {

            font-size:
                28px;

        }


        .welcome {

            color:
                #6b7280;

            margin-top:
                5px;

        }


        /* =================================================
           STAT CARD
        ================================================= */

        .stat-card {

            background:
                white;

            border-radius:
                12px;

            padding:
                22px;

            width:
                230px;

            box-shadow:
                0 4px 15px
                rgba(0,0,0,0.06);

            margin-bottom:
                25px;

        }


        .stat-card h3 {

            color:
                #6b7280;

            font-size:
                14px;

            margin-bottom:
                8px;

        }


        .stat-card .number {

            font-size:
                30px;

            font-weight:
                bold;

            color:
                #2563eb;

        }


        /* =================================================
           TABLE CARD
        ================================================= */

        .table-card {

            background:
                white;

            border-radius:
                12px;

            padding:
                25px;

            box-shadow:
                0 4px 15px
                rgba(0,0,0,0.06);

            overflow-x:
                auto;

        }


        .table-card h2 {

            margin-bottom:
                20px;

        }


        /* =================================================
           TABLE
        ================================================= */

        table {

            width:
                100%;

            border-collapse:
                collapse;

        }


        th,
        td {

            padding:
                14px;

            text-align:
                left;

            border-bottom:
                1px solid #e5e7eb;

        }


        /* =================================================
           TABLE HEADER
        ================================================= */

        th {

            background:
                #f9fafb;

            font-size:
                14px;

            color:
                #374151;

        }


        /* =================================================
           TABLE DATA
        ================================================= */

        td {

            font-size:
                14px;

        }


        /* =================================================
           STATUS BADGE
        ================================================= */

        .status {

            display:
                inline-block;

            padding:
                6px 10px;

            border-radius:
                20px;

            background:
                #dcfce7;

            color:
                #166534;

            font-size:
                12px;

            font-weight:
                bold;

        }


        /* =================================================
           COMMON BUTTON
        ================================================= */

        .btn {

            display:
                inline-block;

            text-decoration:
                none;

            padding:
                8px 12px;

            border-radius:
                6px;

            font-size:
                13px;

            margin-right:
                5px;

            transition:
                0.2s;

        }


        /* =================================================
           VIEW BUTTON
        ================================================= */

        .btn-view {

            background:
                #2563eb;

            color:
                white;

        }


        /* =================================================
           BUTTON HOVER
        ================================================= */

        .btn:hover {

            opacity:
                0.85;

        }


        /* =================================================
           EMPTY RESULT
        ================================================= */

        .empty {

            text-align:
                center;

            padding:
                45px 20px;

            color:
                #6b7280;

        }


        /* =================================================
           EMPTY ICON
        ================================================= */

        .empty-icon {

            font-size:
                45px;

            margin-bottom:
                15px;

        }


        /* =================================================
           ADDITIONAL ACTION AREA
        ================================================= */

        .page-actions {

            margin-bottom:
                20px;

        }


        .back-btn {

            display:
                inline-block;

            text-decoration:
                none;

            background:
                #374151;

            color:
                white;

            padding:
                10px 16px;

            border-radius:
                7px;

            font-size:
                14px;

        }


        .back-btn:hover {

            opacity:
                0.85;

        }


        /* =================================================
           MOBILE RESPONSIVE DESIGN
        ================================================= */

        @media (max-width: 768px) {


            /* Sidebar becomes normal block */

            .sidebar {

                position:
                    relative;

                width:
                    100%;

                height:
                    auto;

            }


            /* Remove sidebar offset */

            .main {

                margin-left:
                    0;

                padding:
                    20px;

            }


            /* Header becomes vertical */

            .header {

                display:
                    block;

            }


            /* Full width statistic card */

            .stat-card {

                width:
                    100%;

            }

        }


    </style>

</head>


<body>


    <!-- =====================================================
         SIDEBAR
    ====================================================== -->

    <div class="sidebar">


        <!-- =================================================
             PROJECT LOGO
        ================================================== -->

        <div class="logo">

            SMART PORTFOLIO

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

            📋 Applications

        </a>


        <!-- =================================================
             SHORTLISTED
        ================================================== -->

        <a
            href="shortlisted.php"
            class="active"
        >

            ⭐ Shortlisted

        </a>


        <!-- =================================================
             MY JOBS
        ================================================== -->

        <a href="jobs.php">

            💼 My Jobs

        </a>


        <!-- =================================================
             ADD RECRUITER
        ================================================== -->

        <a href="add_recruiter.php">

            ➕ Add Recruiter

        </a>


        <!-- =================================================
             LOGOUT
        ================================================== -->

        <a href="logout.php">

            🚪 Logout

        </a>


    </div>


    <!-- =====================================================
         MAIN CONTENT
    ===================================================== -->

    <div class="main">


        <!-- =================================================
             PAGE HEADER
        ================================================== -->

        <div class="header">


            <div>


                <!-- Page heading -->

                <h1>

                    Shortlisted Candidates

                </h1>


                <!-- Recruiter welcome message -->

                <p class="welcome">

                    Welcome,

                    <?php

                    echo e(
                        $recruiter_name
                    );

                    ?>

                </p>


            </div>


        </div>


        <!-- =================================================
             BACK TO APPLICATIONS
        ================================================== -->

        <div class="page-actions">

            <a
                href="applications.php"
                class="back-btn"
            >

                ← Back to Applications

            </a>

        </div>


        <!-- =================================================
             SHORTLISTED COUNT
        ================================================== -->

        <div class="stat-card">


            <!-- Title -->

            <h3>

                Total Shortlisted

            </h3>


            <!-- Number -->

            <div class="number">

                <?php

                echo $shortlisted_count;

                ?>

            </div>


        </div>


        <!-- =================================================
             SHORTLISTED CANDIDATES TABLE
        ================================================== -->

        <div class="table-card">


            <!-- Table heading -->

            <h2>

                Shortlisted Candidates

            </h2>


            <?php if ($shortlisted_count > 0): ?>


                <!-- =================================================
                     TABLE START
                ================================================== -->

                <table>


                    <!-- =================================================
                         TABLE HEADER
                    ================================================== -->

                    <thead>

                        <tr>


                            <!-- Candidate name -->

                            <th>
                                Candidate
                            </th>


                            <!-- Candidate email -->

                            <th>
                                Email
                            </th>


                            <!-- Job -->

                            <th>
                                Job
                            </th>


                            <!-- Company -->

                            <th>
                                Company
                            </th>


                            <!-- Applied date -->

                            <th>
                                Applied Date
                            </th>


                            <!-- Status -->

                            <th>
                                Status
                            </th>


                            <!-- Actions -->

                            <th>
                                Action
                            </th>


                        </tr>

                    </thead>


                    <!-- =================================================
                         TABLE BODY
                    ================================================== -->

                    <tbody>


                        <?php while (
                            $row =
                            $result->fetch_assoc()
                        ): ?>


                            <tr>


                                <!-- =====================================
                                     CANDIDATE NAME
                                ====================================== -->

                                <td>

                                    <?php

                                    echo e(
                                        $row["applicant_name"]
                                    );

                                    ?>

                                </td>


                                <!-- =====================================
                                     CANDIDATE EMAIL
                                ====================================== -->

                                <td>

                                    <?php

                                    echo e(
                                        $row["applicant_email"]
                                    );

                                    ?>

                                </td>


                                <!-- =====================================
                                     JOB TITLE
                                ====================================== -->

                                <td>

                                    <?php

                                    echo e(
                                        $row["job_title"]
                                    );

                                    ?>

                                </td>


                                <!-- =====================================
                                     COMPANY
                                ====================================== -->

                                <td>

                                    <?php

                                    echo e(
                                        $row["company_name"]
                                    );

                                    ?>

                                </td>


                                <!-- =====================================
                                     APPLICATION DATE
                                ====================================== -->

                                <td>

                                    <?php

                                    echo date(
                                        "d M Y",
                                        strtotime(
                                            $row["applied_at"]
                                        )
                                    );

                                    ?>

                                </td>


                                <!-- =====================================
                                     STATUS
                                ====================================== -->

                                <td>

                                    <span class="status">

                                        ✓ Shortlisted

                                    </span>

                                </td>


                                <!-- =====================================
                                     ACTION
                                ====================================== -->

                                <td>

                                    <!-- =================================
                                         VIEW APPLICANT
                                         
                                         Opens complete applicant
                                         details page.

                                         Example:
                                         applicant.php?id=1
                                    ================================== -->

                                    <a
                                        class="btn btn-view"
                                        href="applicant.php?id=<?php echo intval($row["application_id"]); ?>"
                                    >

                                        👤 View

                                    </a>

                                </td>


                            </tr>


                        <?php endwhile; ?>


                    </tbody>


                </table>


            <?php else: ?>


                <!-- =================================================
                     NO SHORTLISTED CANDIDATES
                ================================================== -->

                <div class="empty">


                    <!-- Empty state icon -->

                    <div class="empty-icon">

                        👥

                    </div>


                    <!-- Empty state heading -->

                    <h3>

                        No Shortlisted Candidates

                    </h3>


                    <!-- Empty state explanation -->

                    <p>

                        Candidates that you shortlist will
                        appear here.

                    </p>


                </div>


            <?php endif; ?>


        </div>


    </div>


</body>

</html>


<?php

// =========================================================
// 13. CLOSE DATABASE STATEMENT
// =========================================================

$stmt->close();


// =========================================================
// 14. CLOSE DATABASE CONNECTION
// =========================================================

$conn->close();

?>