<?php
// =========================================================
// RECRUITER APPLICATIONS PAGE
// =========================================================

// Start the session so we can access recruiter login details.
session_start();

// ---------------------------------------------------------
// Check whether recruiter is logged in.
// ---------------------------------------------------------
if (!isset($_SESSION["recruiter_id"])) {

    // There is no recruiter session.
    // Send the recruiter to the COMMON login page.
    header("Location: ../auth/login.php");
    exit;
}

// ---------------------------------------------------------
// Connect to the database.
// ---------------------------------------------------------
require_once "../config/database.php";

// Get logged-in recruiter's ID.
$recruiter_id = intval($_SESSION["recruiter_id"]);

// Get recruiter name for the page.
$recruiter_name = $_SESSION["recruiter_name"] ?? "Recruiter";

// ---------------------------------------------------------
// Get applications belonging to jobs of this recruiter.
//
// Relationship:
//
// recruiters
//     ↓
// jobs.recruiter_id
//     ↓
// applications.job_id
//     ↓
// applications.user_id
//     ↓
// users.id
// ---------------------------------------------------------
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

// Prepare the SQL query.
$stmt = $conn->prepare($sql);

// Stop if the query could not be prepared.
if (!$stmt) {
    die("Database query error: " . $conn->error);
}

// Send recruiter ID to the query.
$stmt->bind_param("i", $recruiter_id);

// Execute query.
$stmt->execute();

// Get the result.
$result = $stmt->get_result();

// Count applications.
$total_applications = $result->num_rows;

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Applications | Smart Portfolio</title>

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
            font-family: Arial, Helvetica, sans-serif;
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


        .logo {
            font-size: 22px;
            font-weight: bold;
            color: #4f46e5;
        }


        .recruiter-info {
            display: flex;
            align-items: center;
            gap: 12px;
        }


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
            min-height: calc(100vh - 70px);
        }


        /* =================================================
           SIDEBAR
           ================================================= */

        .sidebar {
            width: 240px;

            background: #111827;

            padding: 25px 15px;
        }


        .sidebar-title {
            color: #9ca3af;

            font-size: 12px;

            text-transform: uppercase;

            margin: 0 15px 15px;
        }


        .sidebar a {
            display: block;

            text-decoration: none;

            color: #d1d5db;

            padding: 13px 15px;

            border-radius: 8px;

            margin-bottom: 5px;

            transition: 0.2s;
        }


        .sidebar a:hover {
            background: #1f2937;
            color: white;
        }


        .sidebar a.active {
            background: #4f46e5;
            color: white;
        }


        .logout {
            margin-top: 25px !important;
            color: #fca5a5 !important;
        }


        /* =================================================
           CONTENT
           ================================================= */

        .content {
            flex: 1;

            padding: 35px;
        }


        .page-title {
            font-size: 30px;

            margin-bottom: 8px;
        }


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


        .summary-number {
            font-size: 28px;

            font-weight: bold;

            color: #4f46e5;
        }


        .summary-label {
            color: #6b7280;

            margin-top: 5px;
        }


        /* =================================================
           APPLICATION TABLE
           ================================================= */

        .table-container {
            background: white;

            border-radius: 12px;

            border: 1px solid #e5e7eb;

            overflow-x: auto;
        }


        table {
            width: 100%;

            border-collapse: collapse;

            min-width: 850px;
        }


        th {
            background: #f9fafb;

            text-align: left;

            padding: 16px;

            font-size: 13px;

            color: #6b7280;

            border-bottom: 1px solid #e5e7eb;
        }


        td {
            padding: 16px;

            border-bottom: 1px solid #f0f0f0;

            vertical-align: middle;
        }


        tr:last-child td {
            border-bottom: none;
        }


        tr:hover {
            background: #fafafa;
        }


        .candidate-name {
            font-weight: bold;

            color: #111827;
        }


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


        .status-pending {
            background: #fff7ed;
            color: #c2410c;
        }


        .status-reviewed {
            background: #eff6ff;
            color: #1d4ed8;
        }


        .status-shortlisted {
            background: #ecfdf5;
            color: #047857;
        }


        .status-rejected {
            background: #fef2f2;
            color: #b91c1c;
        }


        /* =================================================
           VIEW BUTTON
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


        .empty-icon {
            font-size: 45px;

            margin-bottom: 15px;
        }


        /* =================================================
           MOBILE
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

    <div class="logo">
        SMART PORTFOLIO
    </div>


    <div class="recruiter-info">

        <div>

            <strong>
                <?php echo htmlspecialchars($recruiter_name); ?>
            </strong>

            <div style="font-size:12px;color:#6b7280;">
                Recruiter
            </div>

        </div>


        <div class="avatar">

            <?php
            // Get first letter of recruiter name.
            echo strtoupper(
                substr($recruiter_name, 0, 1)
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

        <div class="sidebar-title">
            Recruiter Menu
        </div>


        <a href="dashboard.php">
            🏠 Dashboard
        </a>


        <a href="applications.php"
           class="active">
            📄 Applications
        </a>


        <a href="applicant.php">
            👤 Applicants
        </a>


        <a href="shortlisted.php">
            ⭐ Shortlisted
        </a>


        <a href="jobs.php">
            💼 My Jobs
        </a>


        <a href="logout.php"
           class="logout">
            🚪 Logout
        </a>

    </aside>


    <!-- =================================================
         MAIN CONTENT
         ================================================= -->

    <main class="content">


        <h1 class="page-title">
            Applications
        </h1>


        <p class="page-subtitle">
            View and manage applications received for your jobs.
        </p>


        <!-- =================================================
             TOTAL APPLICATIONS
             ================================================= -->

        <div class="summary-card">

            <div class="summary-number">
                <?php echo $total_applications; ?>
            </div>

            <div class="summary-label">
                Total Applications
            </div>

        </div>


        <!-- =================================================
             APPLICATIONS TABLE
             ================================================= -->

        <div class="table-container">

            <?php if ($total_applications > 0): ?>

                <table>

                    <thead>

                        <tr>

                            <th>
                                Candidate
                            </th>

                            <th>
                                Job
                            </th>

                            <th>
                                Applied Date
                            </th>

                            <th>
                                Status
                            </th>

                            <th>
                                Action
                            </th>

                        </tr>

                    </thead>


                    <tbody>

                    <?php while ($application = $result->fetch_assoc()): ?>

                        <tr>

                            <!-- Candidate -->
                            <td>

                                <div class="candidate-name">

                                    <?php
                                    echo htmlspecialchars(
                                        $application["applicant_name"]
                                    );
                                    ?>

                                </div>


                                <div class="candidate-email">

                                    <?php
                                    echo htmlspecialchars(
                                        $application["applicant_email"]
                                    );
                                    ?>

                                </div>

                            </td>


                            <!-- Job -->
                            <td>

                                <?php
                                echo htmlspecialchars(
                                    $application["job_title"]
                                );
                                ?>

                                <br>

                                <small style="color:#6b7280;">

                                    <?php
                                    echo htmlspecialchars(
                                        $application["company_name"]
                                    );
                                    ?>

                                </small>

                            </td>


                            <!-- Date -->
                            <td>

                                <?php
                                echo date(
                                    "d M Y",
                                    strtotime(
                                        $application["applied_at"]
                                    )
                                );
                                ?>

                            </td>


                            <!-- Status -->
                            <td>

                                <?php

                                $status = $application["status"];

                                $status_class = "status-pending";

                                if ($status === "Reviewed") {
                                    $status_class = "status-reviewed";
                                }

                                elseif ($status === "Shortlisted") {
                                    $status_class = "status-shortlisted";
                                }

                                elseif ($status === "Rejected") {
                                    $status_class = "status-rejected";
                                }

                                ?>


                                <span class="status <?php echo $status_class; ?>">

                                    <?php
                                    echo htmlspecialchars($status);
                                    ?>

                                </span>

                            </td>


                            <!-- Action -->
                            <td>

                                <a
                                    href="applicant.php?id=<?php echo intval($application["application_id"]); ?>"
                                    class="view-btn"
                                >
                                    View Applicant
                                </a>

                            </td>

                        </tr>

                    <?php endwhile; ?>

                    </tbody>

                </table>


            <?php else: ?>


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

                    <p style="margin-top:8px;">
                        Applications submitted by students
                        will appear here.
                    </p>

                </div>


            <?php endif; ?>

        </div>

    </main>

</div>


</body>

</html>

<?php

// Close the database statement.
$stmt->close();

?>