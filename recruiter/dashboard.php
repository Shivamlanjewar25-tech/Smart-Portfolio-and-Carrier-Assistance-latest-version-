<?php
// =========================================================
// RECRUITER DASHBOARD
// SmartPortfolio - Recruiter Side
// =========================================================
//
// PURPOSE:
// This page is the main dashboard for the recruiter.
//
// It shows:
// 1. Total Applications
// 2. Shortlisted Candidates
// 3. Pending Applications
// 4. Total Posted Jobs
//
// It also provides links to:
// - Applications
// - Applicants
// - Resume Analyzer
// - Shortlisted Candidates
// - Jobs
// - Add Recruiter
// - Logout
// =========================================================


// =========================================================
// 1. START SESSION
// =========================================================

session_start();


// =========================================================
// 2. CHECK RECRUITER LOGIN
// =========================================================
//
// Only a logged-in recruiter can open this dashboard.
// If recruiter_id is not available in the session,
// the user is sent to the login page.
// =========================================================

if (!isset($_SESSION["recruiter_id"])) {

    header("Location: ../auth/login.php");

    exit;
}


// =========================================================
// 3. GET RECRUITER INFORMATION
// =========================================================

$recruiter_id =
    intval($_SESSION["recruiter_id"]);

$recruiter_name =
    $_SESSION["recruiter_name"] ?? "Recruiter";

$recruiter_email =
    $_SESSION["recruiter_email"] ?? "";

$recruiter_company =
    $_SESSION["recruiter_company"] ?? "";


// =========================================================
// 4. DATABASE CONNECTION
// =========================================================
//
// database.php contains the MySQL connection.
// =========================================================

require_once "../config/database.php";


// =========================================================
// 5. DEFAULT COUNTS
// =========================================================
//
// These values are displayed if there is no data
// or if a query cannot be executed.
// =========================================================

$total_applications = 0;

$shortlisted = 0;

$pending = 0;

$total_jobs = 0;


// =========================================================
// 6. TOTAL APPLICATIONS
// =========================================================
//
// We count applications belonging only to jobs
// created by the currently logged-in recruiter.
//
// applications
//       ↓
//     job_id
//       ↓
//      jobs
//       ↓
//  recruiter_id
// =========================================================

try {

    $stmt = $conn->prepare("
        SELECT COUNT(*) AS total
        FROM applications
        INNER JOIN jobs
            ON applications.job_id = jobs.id
        WHERE jobs.recruiter_id = ?
    ");


    // Check whether the query was prepared successfully.
    if ($stmt) {

        // Send recruiter ID to the ? placeholder.
        $stmt->bind_param(
            "i",
            $recruiter_id
        );


        // Execute the SQL query.
        $stmt->execute();


        // Get the result.
        $result = $stmt->get_result();


        // Check whether result exists.
        if ($result) {

            // Get the first row.
            $row = $result->fetch_assoc();


            // Convert total into an integer.
            $total_applications =
                intval($row["total"]);
        }


        // Close the prepared statement.
        $stmt->close();
    }

} catch (Exception $e) {

    // If there is a database error,
    // keep the value as 0.
    $total_applications = 0;
}


// =========================================================
// 7. SHORTLISTED APPLICATIONS
// =========================================================
//
// Count applications whose status is Shortlisted.
// Only applications belonging to this recruiter
// are counted.
// =========================================================

try {

    $stmt = $conn->prepare("
        SELECT COUNT(*) AS total
        FROM applications
        INNER JOIN jobs
            ON applications.job_id = jobs.id
        WHERE jobs.recruiter_id = ?
        AND applications.status = 'Shortlisted'
    ");


    if ($stmt) {

        $stmt->bind_param(
            "i",
            $recruiter_id
        );


        $stmt->execute();


        $result = $stmt->get_result();


        if ($result) {

            $row = $result->fetch_assoc();


            $shortlisted =
                intval($row["total"]);
        }


        $stmt->close();
    }

} catch (Exception $e) {

    $shortlisted = 0;
}


// =========================================================
// 8. PENDING APPLICATIONS
// =========================================================
//
// Count applications whose status is Pending.
// =========================================================

try {

    $stmt = $conn->prepare("
        SELECT COUNT(*) AS total
        FROM applications
        INNER JOIN jobs
            ON applications.job_id = jobs.id
        WHERE jobs.recruiter_id = ?
        AND applications.status = 'Pending'
    ");


    if ($stmt) {

        $stmt->bind_param(
            "i",
            $recruiter_id
        );


        $stmt->execute();


        $result = $stmt->get_result();


        if ($result) {

            $row = $result->fetch_assoc();


            $pending =
                intval($row["total"]);
        }


        $stmt->close();
    }

} catch (Exception $e) {

    $pending = 0;
}


// =========================================================
// 9. TOTAL JOBS
// =========================================================
//
// Count only jobs created by the current recruiter.
// =========================================================

try {

    $stmt = $conn->prepare("
        SELECT COUNT(*) AS total
        FROM jobs
        WHERE recruiter_id = ?
    ");


    if ($stmt) {

        $stmt->bind_param(
            "i",
            $recruiter_id
        );


        $stmt->execute();


        $result = $stmt->get_result();


        if ($result) {

            $row = $result->fetch_assoc();


            $total_jobs =
                intval($row["total"]);
        }


        $stmt->close();
    }

} catch (Exception $e) {

    $total_jobs = 0;
}


// =========================================================
// 10. HELPER FUNCTION
// =========================================================
//
// This function safely displays text inside HTML.
//
// htmlspecialchars() converts special HTML characters
// so user information is not interpreted as HTML.
// =========================================================

function e($value)
{
    return htmlspecialchars(
        (string)$value,
        ENT_QUOTES,
        "UTF-8"
    );
}


// =========================================================
// 11. GET RECRUITER INITIAL
// =========================================================
//
// Example:
//
// "Shivam" → "S"
// =========================================================

$recruiter_initial =
    strtoupper(
        substr(
            trim($recruiter_name),
            0,
            1
        )
    );


// =========================================================
// END OF PHP
// =========================================================

?>

<!DOCTYPE html>

<html lang="en">

<head>

    <!-- =================================================
         CHARACTER SET
    ================================================== -->

    <meta charset="UTF-8">


    <!-- =================================================
         RESPONSIVE VIEWPORT
    ================================================== -->

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >


    <!-- =================================================
         PAGE TITLE
    ================================================== -->

    <title>
        Recruiter Dashboard | SmartPortfolio
    </title>


    <style>

        /* =================================================
           RESET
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
           MAIN LAYOUT
        ================================================= */

        .dashboard-wrapper {

            min-height:
                100vh;

            display:
                flex;

        }


        /* =================================================
           SIDEBAR
        ================================================= */

        .sidebar {

            width:
                250px;

            background:
                #111827;

            color:
                white;

            min-height:
                100vh;

            padding:
                25px 15px;

            position:
                fixed;

            left:
                0;

            top:
                0;

            bottom:
                0;

        }


        /* =================================================
           LOGO
        ================================================= */

        .logo {

            font-size:
                22px;

            font-weight:
                700;

            padding:
                0 15px 30px;

            border-bottom:
                1px solid
                rgba(255,255,255,0.1);

        }


        .logo span {

            color:
                #60a5fa;

        }


        /* =================================================
           NAVIGATION MENU
        ================================================= */

        .menu {

            margin-top:
                25px;

        }


        .menu a {

            display:
                flex;

            align-items:
                center;

            gap:
                12px;

            text-decoration:
                none;

            color:
                #d1d5db;

            padding:
                13px 15px;

            margin-bottom:
                6px;

            border-radius:
                9px;

            transition:
                0.2s;

        }


        /* =================================================
           MENU HOVER / ACTIVE
        ================================================= */

        .menu a:hover,

        .menu a.active {

            background:
                #1e40af;

            color:
                white;

        }


        /* =================================================
           MENU ICON
        ================================================= */

        .menu-icon {

            width:
                25px;

            text-align:
                center;

            font-size:
                17px;

            flex-shrink:
                0;

        }


        /* =================================================
           ADD RECRUITER BUTTON
        ================================================= */

        .add-recruiter-link {

            display:
                flex;

            align-items:
                center;

            gap:
                12px;

            text-decoration:
                none;

            color:
                #d1d5db;

            padding:
                13px 15px;

            margin-top:
                20px;

            border-radius:
                9px;

            background:
                #172554;

            border:
                1px solid #1e3a8a;

            transition:
                0.2s;

        }


        .add-recruiter-link:hover {

            background:
                #1e40af;

            color:
                white;

        }


        /* =================================================
           LOGOUT
        ================================================= */

        .logout {

            position:
                absolute;

            left:
                15px;

            right:
                15px;

            bottom:
                25px;

        }


        .logout a {

            display:
                flex;

            align-items:
                center;

            gap:
                12px;

            text-decoration:
                none;

            color:
                #fca5a5;

            padding:
                13px 15px;

            border-radius:
                9px;

        }


        .logout a:hover {

            background:
                #7f1d1d;

            color:
                white;

        }


        /* =================================================
           MAIN CONTENT
        ================================================= */

        .main-content {

            margin-left:
                250px;

            width:
                calc(100% - 250px);

            padding:
                30px;

        }


        /* =================================================
           TOP HEADER
        ================================================= */

        .top-header {

            display:
                flex;

            justify-content:
                space-between;

            align-items:
                center;

            margin-bottom:
                30px;

        }


        /* =================================================
           WELCOME
        ================================================= */

        .welcome h1 {

            font-size:
                28px;

            margin-bottom:
                7px;

        }


        .welcome p {

            color:
                #6b7280;

            font-size:
                14px;

        }


        /* =================================================
           PROFILE
        ================================================= */

        .profile-box {

            display:
                flex;

            align-items:
                center;

            gap:
                12px;

        }


        .profile-icon {

            width:
                45px;

            height:
                45px;

            border-radius:
                50%;

            background:
                #2563eb;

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

            font-size:
                18px;

        }


        .profile-info strong {

            display:
                block;

            font-size:
                14px;

        }


        .profile-info span {

            color:
                #6b7280;

            font-size:
                12px;

        }


        /* =================================================
           STATISTICS
        ================================================= */

        .stats-grid {

            display:
                grid;

            grid-template-columns:
                repeat(4, 1fr);

            gap:
                20px;

            margin-bottom:
                30px;

        }


        .stat-card {

            background:
                white;

            border-radius:
                14px;

            padding:
                22px;

            border:
                1px solid #e5e7eb;

            display:
                flex;

            justify-content:
                space-between;

            align-items:
                center;

            box-shadow:
                0 4px 15px
                rgba(0,0,0,0.04);

        }


        .stat-content h3 {

            font-size:
                30px;

            margin-bottom:
                6px;

        }


        .stat-content p {

            color:
                #6b7280;

            font-size:
                14px;

        }


        .stat-icon {

            width:
                50px;

            height:
                50px;

            border-radius:
                12px;

            display:
                flex;

            align-items:
                center;

            justify-content:
                center;

            font-size:
                23px;

            background:
                #eff6ff;

        }


        /* =================================================
           SECTION TITLE
        ================================================= */

        .section-title {

            font-size:
                20px;

            margin-bottom:
                18px;

        }


        /* =================================================
           QUICK ACTIONS
        ================================================= */

        .quick-grid {

            display:
                grid;

            grid-template-columns:
                repeat(3, 1fr);

            gap:
                20px;

            margin-bottom:
                30px;

        }


        .action-card {

            background:
                white;

            border:
                1px solid #e5e7eb;

            border-radius:
                14px;

            padding:
                25px;

            text-decoration:
                none;

            color:
                #1f2937;

            transition:
                0.2s;

            box-shadow:
                0 4px 15px
                rgba(0,0,0,0.03);

        }


        .action-card:hover {

            transform:
                translateY(-3px);

            border-color:
                #2563eb;

            box-shadow:
                0 8px 25px
                rgba(37,99,235,0.10);

        }


        /* =================================================
           ACTION ICON
        ================================================= */

        .action-icon {

            width:
                48px;

            height:
                48px;

            background:
                #eff6ff;

            border-radius:
                11px;

            display:
                flex;

            align-items:
                center;

            justify-content:
                center;

            font-size:
                22px;

            margin-bottom:
                15px;

        }


        .action-card h3 {

            font-size:
                17px;

            margin-bottom:
                7px;

        }


        .action-card p {

            color:
                #6b7280;

            font-size:
                13px;

            line-height:
                1.5;

        }


        /* =================================================
           INFORMATION SECTION
        ================================================= */

        .info-grid {

            display:
                grid;

            grid-template-columns:
                2fr 1fr;

            gap:
                20px;

        }


        .panel {

            background:
                white;

            border:
                1px solid #e5e7eb;

            border-radius:
                14px;

            padding:
                25px;

            box-shadow:
                0 4px 15px
                rgba(0,0,0,0.03);

        }


        .panel h2 {

            font-size:
                18px;

            margin-bottom:
                15px;

        }


        .panel p {

            color:
                #6b7280;

            line-height:
                1.6;

            font-size:
                14px;

        }


        /* =================================================
           FEATURE LIST
        ================================================= */

        .feature-list {

            list-style:
                none;

            margin-top:
                15px;

        }


        .feature-list li {

            padding:
                9px 0;

            border-bottom:
                1px solid #f1f5f9;

            font-size:
                14px;

        }


        .feature-list li:last-child {

            border-bottom:
                none;

        }


        /* =================================================
           RESPONSIVE DESIGN
        ================================================= */

        @media (max-width: 1000px) {

            .stats-grid {

                grid-template-columns:
                    repeat(2, 1fr);

            }


            .quick-grid {

                grid-template-columns:
                    repeat(2, 1fr);

            }


            .info-grid {

                grid-template-columns:
                    1fr;

            }

        }


        @media (max-width: 700px) {

            .sidebar {

                width:
                    70px;

                padding:
                    20px 8px;

            }


            .logo {

                font-size:
                    0;

                text-align:
                    center;

                padding:
                    0 0 25px;

            }


            .logo span {

                font-size:
                    20px;

            }


            .menu a,

            .add-recruiter-link {

                justify-content:
                    center;

                padding:
                    13px 5px;

            }


            .menu a span:not(.menu-icon),

            .add-recruiter-link span:not(.menu-icon),

            .logout a span:not(.menu-icon) {

                display:
                    none;

            }


            .main-content {

                margin-left:
                    70px;

                width:
                    calc(100% - 70px);

                padding:
                    20px;

            }


            .stats-grid,

            .quick-grid {

                grid-template-columns:
                    1fr;

            }


            .top-header {

                align-items:
                    flex-start;

                gap:
                    15px;

                flex-direction:
                    column;

            }

        }

    </style>

</head>


<body>


<!-- =====================================================
     MAIN DASHBOARD WRAPPER
====================================================== -->

<div class="dashboard-wrapper">


    <!-- =================================================
         SIDEBAR
    ================================================== -->

    <aside class="sidebar">


        <!-- =================================================
             LOGO
        ================================================== -->

        <div class="logo">

            SMART<span>PORTFOLIO</span>

        </div>


        <!-- =================================================
             RECRUITER NAVIGATION
        ================================================== -->

        <nav class="menu">


            <!-- =================================================
                 DASHBOARD
            ================================================== -->

            <a
                href="dashboard.php"
                class="active"
            >

                <span class="menu-icon">
                    🏠
                </span>

                <span>
                    Dashboard
                </span>

            </a>


            <!-- =================================================
                 APPLICATIONS
            ================================================== -->

            <a href="applications.php">

                <span class="menu-icon">
                    📋
                </span>

                <span>
                    Applications
                </span>

            </a>


            <!-- =================================================
                 APPLICANTS
        


            <!-- =================================================
                 RESUME ANALYZER
            =================================================


            <!-- =================================================
                 SHORTLISTED
            ================================================== -->

            <a href="shortlisted.php">

                <span class="menu-icon">
                    ⭐
                </span>

                <span>
                    Shortlisted
                </span>

            </a>


            <!-- =================================================
                 JOBS
            ================================================== -->

            <a href="jobs.php">

                <span class="menu-icon">
                    💼
                </span>

                <span>
                    Jobs
                </span>

            </a>


        </nav>


        <!-- =================================================
             ADD RECRUITER
        ================================================== -->

        <a
            href="add_recruiter.php"
            class="add-recruiter-link"
        >

            <span class="menu-icon">
                ➕
            </span>

            <span>
                Add Recruiter
            </span>

        </a>


        <!-- =================================================
             LOGOUT
        ================================================== -->

        <div class="logout">

            <a href="logout.php">

                <span class="menu-icon">
                    🚪
                </span>

                <span>
                    Logout
                </span>

            </a>

        </div>


    </aside>



    <!-- =================================================
         MAIN CONTENT
    ================================================== -->

    <main class="main-content">


        <!-- =================================================
             TOP HEADER
        ================================================== -->

        <header class="top-header">


            <!-- Welcome text -->

            <div class="welcome">

                <h1>
                    Recruiter Dashboard
                </h1>

                <p>
                    Manage applications and discover
                    suitable candidates.
                </p>

            </div>


            <!-- Recruiter profile -->

            <div class="profile-box">


                <!-- Recruiter initial -->

                <div class="profile-icon">

                    <?php

                    echo e(
                        $recruiter_initial
                    );

                    ?>

                </div>


                <!-- Recruiter information -->

                <div class="profile-info">

                    <strong>

                        <?php

                        echo e(
                            $recruiter_name
                        );

                        ?>

                    </strong>

                    <span>
                        Recruiter
                    </span>

                </div>


            </div>


        </header>



        <!-- =================================================
             STATISTICS
        ================================================== -->

        <section>


            <div class="stats-grid">


                <!-- =================================================
                     TOTAL APPLICATIONS
                ================================================== -->

                <div class="stat-card">

                    <div class="stat-content">

                        <h3>

                            <?php

                            echo $total_applications;

                            ?>

                        </h3>

                        <p>
                            Total Applications
                        </p>

                    </div>

                    <div class="stat-icon">
                        📋
                    </div>

                </div>


                <!-- =================================================
                     SHORTLISTED
                ================================================== -->

                <div class="stat-card">

                    <div class="stat-content">

                        <h3>

                            <?php

                            echo $shortlisted;

                            ?>

                        </h3>

                        <p>
                            Shortlisted
                        </p>

                    </div>

                    <div class="stat-icon">
                        ⭐
                    </div>

                </div>


                <!-- =================================================
                     PENDING
                ================================================== -->

                <div class="stat-card">

                    <div class="stat-content">

                        <h3>

                            <?php

                            echo $pending;

                            ?>

                        </h3>

                        <p>
                            Pending Applications
                        </p>

                    </div>

                    <div class="stat-icon">
                        ⏳
                    </div>

                </div>


                <!-- =================================================
                     TOTAL JOBS
                ================================================== -->

                <div class="stat-card">

                    <div class="stat-content">

                        <h3>

                            <?php

                            echo $total_jobs;

                            ?>

                        </h3>

                        <p>
                            Posted Jobs
                        </p>

                    </div>

                    <div class="stat-icon">
                        💼
                    </div>

                </div>


            </div>

        </section>



        <!-- =================================================
             QUICK ACTIONS
        ================================================== -->

        <section>


            <h2 class="section-title">
                Quick Actions
            </h2>


            <div class="quick-grid">


                <!-- =================================================
                     VIEW APPLICATIONS
                ================================================== -->

                <a
                    href="applications.php"
                    class="action-card"
                >

                    <div class="action-icon">
                        📋
                    </div>

                    <h3>
                        View Applications
                    </h3>

                    <p>
                        Review applications received
                        from candidates.
                    </p>

                </a>


                <!-- =================================================
                     SHORTLISTED CANDIDATES
                ================================================== -->

                <a
                    href="shortlisted.php"
                    class="action-card"
                >

                    <div class="action-icon">
                        ⭐
                    </div>

                    <h3>
                        Shortlisted Candidates
                    </h3>

                    <p>
                        View candidates selected
                        for further consideration.
                    </p>

                </a>


                <!-- =================================================
                     MANAGE JOBS
                ================================================== -->

                <a
                    href="jobs.php"
                    class="action-card"
                >

                    <div class="action-icon">
                        💼
                    </div>

                    <h3>
                        Manage Jobs
                    </h3>

                    <p>
                        Create and manage job
                        opportunities.
                    </p>

                </a>


                <!-- =================================================
                     RESUME ANALYZER
                ================================================== -->

                <a
                    
                    class="action-card"
                >

                    <div class="action-icon">
                        📊
                    </div>

                    <h3>
                        Resume Analyzer
                    </h3>

                    <p>
                        Analyze candidate resumes
                        and view ATS scores.
                    </p>

                </a>


                <!-- =================================================
                     CANDIDATE DETAILS
                ================================================== -->

                <a
                    
                    class="action-card"
                >

                    <div class="action-icon">
                        📞
                    </div>

                    <h3>
                        Candidate Details
                    </h3>

                    <p>
                        View candidate contact
                        and application information.
                    </p>

                </a>


                <!-- =================================================
                     ADD RECRUITER
                ================================================== -->

                <a
                    href="add_recruiter.php"
                    class="action-card"
                >

                    <div class="action-icon">
                        ➕
                    </div>

                    <h3>
                        Add Recruiter
                    </h3>

                    <p>
                        Create another recruiter
                        account for your organization.
                    </p>

                </a>


            </div>

        </section>



        <!-- =================================================
             INFORMATION SECTION
        ================================================== -->

        <section class="info-grid">


            <!-- =================================================
                 RECRUITER OVERVIEW
            ================================================== -->

            <div class="panel">

                <h2>
                    Recruiter Overview
                </h2>


                <p>

                    Welcome to the SmartPortfolio recruiter
                    dashboard. From here you can manage
                    candidate applications, analyze resumes,
                    review ATS scores and shortlist suitable
                    candidates.

                </p>


                <!-- Feature list -->

                <ul class="feature-list">


                    <li>
                        📋 Review candidate applications
                    </li>


                    <li>
                        👥 View applicant information
                    </li>


                    <li>
                        📄 View uploaded resumes
                    </li>


                    <li>
                        📊 Analyze resume and ATS score
                    </li>


                    <li>
                        ⭐ Shortlist suitable candidates
                    </li>


                    <li>
                        📞 Access candidate contact details
                    </li>


                    <li>
                        💼 Manage job opportunities
                    </li>


                    <li>
                        👤 Add another recruiter
                    </li>


                </ul>

            </div>



            <!-- =================================================
                 RECRUITER ACCOUNT
            ================================================== -->

            <div class="panel">

                <h2>
                    Recruiter Account
                </h2>


                <!-- Name -->

                <p>

                    <strong>
                        Name:
                    </strong>

                    <?php

                    echo e(
                        $recruiter_name
                    );

                    ?>

                </p>


                <!-- Email -->

                <p style="margin-top:10px;">

                    <strong>
                        Email:
                    </strong>

                    <?php

                    echo e(
                        $recruiter_email
                        ?: "Not available"
                    );

                    ?>

                </p>


                <!-- Company -->

                <p style="margin-top:10px;">

                    <strong>
                        Company:
                    </strong>

                    <?php

                    echo e(
                        $recruiter_company
                        ?: "Not available"
                    );

                    ?>

                </p>


                <!-- Role -->

                <p style="margin-top:10px;">

                    <strong>
                        Role:
                    </strong>

                    Recruiter

                </p>


            </div>


        </section>


    </main>


</div>


</body>

</html>