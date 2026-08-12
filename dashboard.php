<?php

// =========================================================
// SMART PORTFOLIO & CAREER ASSISTANT
// PROFESSIONAL DASHBOARD
// =========================================================


// =========================================================
// START SESSION
// =========================================================

// Start the PHP session.
session_start();


// =========================================================
// LOGIN SECURITY
// =========================================================

// Check whether the user is logged in.
if (!isset($_SESSION["user_id"])) {

    // If the user is not logged in,
    // send them to the login page.
    header("Location: auth/login.php");

    // Stop the script.
    exit();

}


// =========================================================
// DATABASE CONNECTION
// =========================================================

// Load the database connection.
require_once "config/database.php";


// =========================================================
// GET USER ID
// =========================================================

// Get the logged-in user's ID.
$user_id = $_SESSION["user_id"];


// =========================================================
// GET USER INFORMATION
// =========================================================

// SQL query to get the logged-in user.
$sql = "
    SELECT
        id,
        name,
        email
    FROM users
    WHERE id = ?
";


// Prepare the SQL query.
$stmt = $conn->prepare($sql);


// Attach the user ID to the query.
$stmt->bind_param("i", $user_id);


// Execute the query.
$stmt->execute();


// Get the query result.
$result = $stmt->get_result();


// =========================================================
// CHECK USER
// =========================================================

// Make sure the user exists.
if ($result->num_rows === 1) {

    // Convert the database row into an array.
    $user = $result->fetch_assoc();

} else {

    // Destroy invalid session.
    session_destroy();

    // Return to login.
    header("Location: auth/login.php");

    // Stop execution.
    exit();

}


// Close the statement.
$stmt->close();


// =========================================================
// USER DATA
// =========================================================

// Store user's name.
$user_name = $user["name"];


// Store user's email.
$user_email = $user["email"];


// =========================================================
// CREATE USER INITIALS
// =========================================================

// Split user's name into parts.
$name_parts = explode(
    " ",
    trim($user_name)
);


// Get first initial.
$first_initial = strtoupper(
    substr(
        $name_parts[0],
        0,
        1
    )
);


// Create empty second initial.
$second_initial = "";


// Check whether there is another name.
if (count($name_parts) > 1) {

    // Get last name initial.
    $second_initial = strtoupper(
        substr(
            $name_parts[count($name_parts) - 1],
            0,
            1
        )
    );

}


// Combine initials.
$user_initials =
    $first_initial . $second_initial;


// =========================================================
// PORTFOLIO DEFAULT VALUES
// =========================================================

// Default portfolio status.
$portfolio_exists = false;


// Create empty portfolio fields.
$phone = "";
$career_objective = "";
$education = "";
$skills = "";
$projects = "";
$certifications = "";
$github = "";
$linkedin = "";


// =========================================================
// GET PORTFOLIO DATA
// =========================================================

// Query portfolio information for this user.
$portfolio_sql = "
    SELECT
        phone,
        career_objective,
        education,
        skills,
        projects,
        certifications,
        github,
        linkedin
    FROM portfolio
    WHERE user_id = ?
";


// Prepare portfolio query.
$portfolio_stmt =
    $conn->prepare($portfolio_sql);


// Attach user ID.
$portfolio_stmt->bind_param(
    "i",
    $user_id
);


// Execute query.
$portfolio_stmt->execute();


// Get portfolio result.
$portfolio_result =
    $portfolio_stmt->get_result();


// =========================================================
// CHECK PORTFOLIO
// =========================================================

// Check whether portfolio exists.
if ($portfolio_result->num_rows === 1) {

    // Get portfolio row.
    $portfolio =
        $portfolio_result->fetch_assoc();


    // Mark portfolio as available.
    $portfolio_exists = true;


    // Get phone number.
    $phone =
        $portfolio["phone"] ?? "";


    // Get career objective.
    $career_objective =
        $portfolio["career_objective"] ?? "";


    // Get education.
    $education =
        $portfolio["education"] ?? "";


    // Get skills.
    $skills =
        $portfolio["skills"] ?? "";


    // Get projects.
    $projects =
        $portfolio["projects"] ?? "";


    // Get certifications.
    $certifications =
        $portfolio["certifications"] ?? "";


    // Get GitHub URL.
    $github =
        $portfolio["github"] ?? "";


    // Get LinkedIn URL.
    $linkedin =
        $portfolio["linkedin"] ?? "";

}


// Close portfolio statement.
$portfolio_stmt->close();


// =========================================================
// PROFILE COMPLETION
// =========================================================

// Store portfolio fields in an array.
$profile_fields = [

    $phone,

    $career_objective,

    $education,

    $skills,

    $projects,

    $certifications,

    $github,

    $linkedin

];


// Count total portfolio fields.
$total_fields =
    count($profile_fields);


// Start completed field count.
$completed_fields = 0;


// Check each field.
foreach ($profile_fields as $field) {

    // Count the field if it contains data.
    if (!empty(trim($field))) {

        $completed_fields++;

    }

}


// Calculate profile completion percentage.
$profile_completion = round(

    (
        $completed_fields
        /
        $total_fields
    )
    *
    100

);


// =========================================================
// COUNT SKILLS
// =========================================================

// Start skill counter.
$skills_count = 0;


// Check whether skills exist.
if (!empty(trim($skills))) {

    // Split skills by comma, semicolon or line break.
    $skill_list = preg_split(
        "/[,;\n]+/",
        $skills
    );


    // Count each non-empty skill.
    foreach ($skill_list as $skill) {

        if (!empty(trim($skill))) {

            $skills_count++;

        }

    }

}


// =========================================================
// FUTURE FEATURE VALUES
// =========================================================

// ATS score will be connected later.
$ats_score = "---";


// Career activity count will be connected later.
$career_activities = 0;


// =========================================================
// PAGE SETTINGS
// =========================================================

// Set page title.
$page_title =
    "Dashboard | Smart Portfolio & Career Assistant";


// Load common header.
require_once "includes/header.php";


// Open dashboard layout.
?>

<div class="dashboard-layout">


    <?php

    // Load the sidebar.
    require_once "includes/sidebar.php";

    ?>


    <!-- =========================================================
         SIDEBAR TOGGLE BUTTON
         ========================================================= -->

    <!--
        This button stays exactly on the boundary between
        the sidebar and the main content area.
        Clicking it collapses or expands the sidebar.
    -->
    <button
        type="button"
        id="sidebarToggle"
        class="spca-sidebar-toggle"
        aria-label="Toggle sidebar"
        aria-expanded="true"
    >
        <span class="spca-toggle-icon" aria-hidden="true">☰</span>
    </button>


    <!-- =========================================================
         SIDEBAR TOGGLE STYLES
         ========================================================= -->

    <style>

        /*
         * Keep the toggle attached to the sidebar boundary.
         * The value 265px matches the sidebar width used by
         * the Smart Portfolio sidebar CSS.
         */
        :root {
            --spca-sidebar-width: 265px;
            --spca-collapsed-width: 76px;
        }


        /* Hide the old sidebar toggle from sidebar.php.
         * The dashboard now uses only the new toggle below.
         */
        .sidebar-toggle {
            display: none !important;
        }


        /* Increase sidebar navigation readability. */
        .sidebar .nav-item {
            font-size: 14px !important;
        }


        /* Make sidebar icons slightly easier to see. */
        .sidebar .nav-icon {
            font-size: 15px !important;
        }


        /* Increase sidebar section heading readability. */
        .sidebar .nav-title {
            font-size: 12px !important;
        }


        /* Improve brand text size. */
        .sidebar .brand-name {
            font-size: 18px !important;
        }


        /* Improve brand subtitle size. */
        .sidebar .brand-subtitle {
            font-size: 12px !important;
        }


        /* Main toggle button. */
        .spca-sidebar-toggle {
            position: fixed;
            top: 145px;
            left: var(--spca-sidebar-width);
            transform: translateX(-50%);
            width: 36px;
            height: 36px;
            padding: 0;
            border: 2px solid #ffffff;
            border-radius: 50%;
            background: linear-gradient(135deg, #6d28d9, #8b5cf6);
            color: #ffffff;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            z-index: 10000;
            box-shadow: 0 4px 14px rgba(76, 29, 149, 0.30);
            transition: left 0.25s ease, transform 0.2s ease, box-shadow 0.2s ease;
        }


        /* Three-line hamburger icon. */
        .spca-toggle-icon {
            display: block;
            font-size: 19px;
            line-height: 1;
            font-weight: 700;
            transform: translateY(-1px);
        }


        /* Small hover effect. */
        .spca-sidebar-toggle:hover {
            transform: translateX(-50%) scale(1.05);
            box-shadow: 0 6px 18px rgba(76, 29, 149, 0.40);
        }


        /* Keyboard focus for accessibility. */
        .spca-sidebar-toggle:focus-visible {
            outline: 3px solid rgba(139, 92, 246, 0.35);
            outline-offset: 3px;
        }


        /* Sidebar animation. */
        .sidebar {
            transition: width 0.25s ease, transform 0.25s ease;
        }


        /* Main content animation. */
        .main-content {
            transition: margin-left 0.25s ease, width 0.25s ease;
        }


        /*
         * Collapsed sidebar state.
         * The JavaScript adds this class to <body>.
         */
        body.spca-sidebar-collapsed .sidebar {
            width: var(--spca-collapsed-width) !important;
        }


        /* Move the main content beside the collapsed sidebar. */
        body.spca-sidebar-collapsed .main-content {
            margin-left: var(--spca-collapsed-width) !important;
            width: calc(100% - var(--spca-collapsed-width)) !important;
        }


        /* Move the toggle button to the collapsed sidebar edge. */
        body.spca-sidebar-collapsed .spca-sidebar-toggle {
            left: var(--spca-collapsed-width);
        }


        /* Hide sidebar text while collapsed. */
        body.spca-sidebar-collapsed .sidebar .brand-name,
        body.spca-sidebar-collapsed .sidebar .nav-title {
            display: none !important;
        }


        /* Center the brand when collapsed. */
        body.spca-sidebar-collapsed .sidebar .brand {
            justify-content: center;
            padding-left: 0;
            padding-right: 0;
        }


        /* Center navigation icons when collapsed. */
        body.spca-sidebar-collapsed .sidebar .nav-item {
            justify-content: center;
            padding-left: 8px;
            padding-right: 8px;
            gap: 0;
            font-size: 0;
        }


        /* Keep the navigation icons visible. */
        body.spca-sidebar-collapsed .sidebar .nav-icon {
            font-size: 15px !important;
            margin: 0;
        }


        /* Increase dashboard text sizes for better readability. */
        .main-content .page-title {
            font-size: 15px !important;
        }


        .main-content .page-heading {
            font-size: 32px !important;
        }


        .main-content .welcome-card h2 {
            font-size: 28px !important;
        }


        .main-content .welcome-card p {
            font-size: 14px !important;
        }


        .main-content .stat-number {
            font-size: 27px !important;
        }


        .main-content .stat-label {
            font-size: 13px !important;
        }


        .main-content .section-title {
            font-size: 20px !important;
        }


        .main-content .feature-title {
            font-size: 16px !important;
        }


        .main-content .feature-description {
            font-size: 13px !important;
        }


        .main-content .feature-button {
            font-size: 13px !important;
        }


        /* Center logout icon when collapsed. */
        body.spca-sidebar-collapsed .sidebar .sidebar-bottom {
            left: 10px;
            right: 10px;
        }


        /* Hide the button on very small screens because the desktop sidebar is hidden there. */
        @media (max-width: 700px) {
            .spca-sidebar-toggle {
                display: none;
            }
        }


        /* Use the smaller sidebar width used by the existing tablet layout. */
        @media (min-width: 701px) and (max-width: 1000px) {
            :root {
                --spca-sidebar-width: 205px;
            }
        }

    </style>


    <!-- =================================================
         MAIN CONTENT
         ================================================= -->

    <main class="main-content">


        <!-- =================================================
             TOP BAR
             ================================================= -->

        <header class="topbar">


            <!-- Page title area. -->
            <div>


                <div class="page-title">

                    Student Workspace

                </div>


                <h1 class="page-heading">

                    Dashboard

                </h1>


            </div>


            <!-- =================================================
                 USER INFORMATION
                 ================================================= -->

            <div class="user-area">


                <!-- User name and email. -->
                <div class="user-info">


                    <strong>

                        <?php

                        echo htmlspecialchars(
                            $user_name
                        );

                        ?>

                    </strong>


                    <span>

                        <?php

                        echo htmlspecialchars(
                            $user_email
                        );

                        ?>

                    </span>


                </div>


                <!-- User initials. -->
                <div class="avatar">

                    <?php

                    echo htmlspecialchars(
                        $user_initials
                    );

                    ?>

                </div>


            </div>


        </header>


        <!-- =================================================
             WELCOME CARD
             ================================================= -->

        <section class="welcome-card">


            <h2>


                Welcome back,

                <?php

                echo htmlspecialchars(
                    $user_name
                );

                ?>

                👋


            </h2>


            <p>

                Build your professional profile,
                improve your resume, and take the
                next step toward your career.

            </p>


        </section>


        <!-- =================================================
             STATISTICS
             ================================================= -->

        <div class="stats-grid">


            <!-- =================================================
                 PROFILE COMPLETION
                 ================================================= -->

            <div class="stat-card">


                <div class="stat-icon">

                    ◉

                </div>


                <div class="stat-number">

                    <?php

                    echo $profile_completion;

                    ?>%

                </div>


                <div class="stat-label">

                    Profile Completion

                </div>


            </div>


            <!-- =================================================
                 ATS SCORE
                 ================================================= -->

            <div class="stat-card">


                <div class="stat-icon">

                    ★

                </div>


                <div class="stat-number">

                    <?php

                    echo $ats_score;

                    ?>

                </div>


                <div class="stat-label">

                    Resume ATS Score

                </div>


            </div>


            <!-- =================================================
                 SKILLS
                 ================================================= -->

            <div class="stat-card">


                <div class="stat-icon">

                    ◆

                </div>


                <div class="stat-number">

                    <?php

                    echo $skills_count;

                    ?>

                </div>


                <div class="stat-label">

                    Skills Added

                </div>


            </div>


            <!-- =================================================
                 CAREER ACTIVITIES
                 ================================================= -->

            <div class="stat-card">


                <div class="stat-icon">

                    ✓

                </div>


                <div class="stat-number">

                    <?php

                    echo $career_activities;

                    ?>

                </div>


                <div class="stat-label">

                    Career Activities

                </div>


            </div>


        </div>


        <!-- =================================================
             CAREER TOOLS
             ================================================= -->

        <div class="section-header">


            <h2 class="section-title">

                Career Tools

            </h2>


        </div>


        <div class="feature-grid">


            <!-- =================================================
                 CREATE PORTFOLIO
                 ================================================= -->

            <div class="feature-card">


                <div class="feature-icon">

                    ◉

                </div>


                <h3>

                    Create Portfolio

                </h3>


                <p>

                    Build and manage your professional
                    digital portfolio.

                </p>


                <a
                    href="portfolio.php"
                    class="feature-button"
                >

                    Open Portfolio →

                </a>


            </div>


            <!-- =================================================
                 RESUME BUILDER
                 ================================================= -->

            <div class="feature-card">


                <div class="feature-icon">

                    ▣

                </div>


                <h3>

                    Resume Builder

                </h3>


                <p>

                    Create a professional resume using
                    your education, skills and experience.

                </p>


                <a
                    href="resume_builder.php"
                    class="feature-button"
                >

                    Build Resume →

                </a>


            </div>


            <!-- =================================================
                 RESUME UPLOAD
                 ================================================= -->

            <div class="feature-card">


                <div class="feature-icon">

                    ↑

                </div>


                <h3>

                    Resume Upload

                </h3>


                <p>

                    Upload your existing resume for
                    analysis and ATS evaluation.

                </p>


                <a
                    href="resume_upload.php"
                    class="feature-button"
                >

                    Upload Resume →

                </a>


            </div>


            <!-- =================================================
                 RESUME ANALYZER
                 ================================================= -->

            <div class="feature-card">


                <div class="feature-icon">

                    ◈

                </div>


                <h3>

                    Resume Analyzer

                </h3>


                <p>

                    Analyze your resume and receive
                    improvement suggestions.

                </p>


                <a
                    href="resume_analyzer.php"
                    class="feature-button"
                >

                    Analyze Resume →

                </a>


            </div>


            <!-- =================================================
                 ATS SCORE
                 ================================================= -->

            <div class="feature-card">


                <div class="feature-icon">

                    ★

                </div>


                <h3>

                    ATS Score

                </h3>


                <p>

                    Check how well your resume matches
                    applicant tracking systems.

                </p>


                <a
                    href="ats_score.php"
                    class="feature-button"
                >

                    Check ATS Score →

                </a>


            </div>


            <!-- =================================================
                 SKILL GAP
                 ================================================= -->

            <div class="feature-card">


                <div class="feature-icon">

                    ◇

                </div>


                <h3>

                    Skill Gap Analysis

                </h3>


                <p>

                    Discover missing skills for your
                    desired career role.

                </p>


                <a
                    href="skill_gap.php"
                    class="feature-button"
                >

                    Check Skills →

                </a>


            </div>


            <!-- =================================================
                 CAREER ASSISTANT
                 ================================================= -->

            <div class="feature-card">


                <div class="feature-icon">

                    ✦

                </div>


                <h3>

                    Career Assistant

                </h3>


                <p>

                    Get personalized career guidance
                    based on your profile.

                </p>


                <a
                    href="career_assistant.php"
                    class="feature-button"
                >

                    Explore Assistant →

                </a>


            </div>


            <!-- =================================================
                 MY PROFILE
                 ================================================= -->

            <div class="feature-card">


                <div class="feature-icon">

                    ○

                </div>


                <h3>

                    My Profile

                </h3>


                <p>

                    View and manage your personal
                    career information.

                </p>


                <a
                    href="profile.php"
                    class="feature-button"
                >

                    View Profile →

                </a>


            </div>


        </div>


        <!-- =================================================
             BOTTOM DASHBOARD
             ================================================= -->

        <div class="bottom-grid">


            <!-- =================================================
                 PROFILE PROGRESS
                 ================================================= -->

            <div class="bottom-card">


                <div class="section-header">


                    <h2 class="section-title">

                        Complete Your Profile

                    </h2>


                </div>


                <div class="progress-top">


                    <span>

                        Profile Progress

                    </span>


                    <span class="progress-percent">

                        <?php

                        echo $profile_completion;

                        ?>%

                    </span>


                </div>


                <div class="progress-bar">


                    <div
                        class="progress-fill"
                        style="
                            width:
                            <?php
                            echo $profile_completion;
                            ?>%;
                        "
                    ></div>


                </div>


                <div class="progress-description">

                    Add your education, skills, projects,
                    certifications and professional links
                    to complete your portfolio.

                </div>


                <br>


                <a
                    href="portfolio.php"
                    class="feature-button"
                >

                    Complete Portfolio →

                </a>


            </div>


            <!-- =================================================
                 NEXT STEPS
                 ================================================= -->

            <div class="bottom-card">


                <div class="section-header">


                    <h2 class="section-title">

                        Next Steps

                    </h2>


                </div>


                <!-- Portfolio activity. -->
                <div class="activity">


                    <div class="activity-icon">

                        ◉

                    </div>


                    <div class="activity-text">


                        <?php

                        if ($portfolio_exists) {

                            echo "Portfolio information saved";

                        } else {

                            echo "Create your professional portfolio";

                        }

                        ?>


                    </div>


                </div>


                <!-- Resume activity. -->
                <div class="activity">


                    <div class="activity-icon">

                        ▣

                    </div>


                    <div class="activity-text">

                        Create your first resume

                    </div>


                </div>


                <!-- ATS activity. -->
                <div class="activity">


                    <div class="activity-icon">

                        ★

                    </div>


                    <div class="activity-text">

                        Analyze your resume and check ATS score

                    </div>


                </div>


            </div>


        </div>


    </main>


    <!-- =========================================================
         SIDEBAR TOGGLE JAVASCRIPT
         ========================================================= -->

    <script>

        // Wait until the dashboard HTML has loaded.
        document.addEventListener("DOMContentLoaded", function () {

            // Find the toggle button.
            const sidebarToggle = document.getElementById("sidebarToggle");

            // Stop safely if the button cannot be found.
            if (!sidebarToggle) {
                return;
            }

            // Restore the user's previous sidebar state.
            const savedState = localStorage.getItem("spcaSidebarCollapsed");

            // Apply the saved collapsed state when it exists.
            if (savedState === "true") {
                document.body.classList.add("spca-sidebar-collapsed");
                sidebarToggle.setAttribute("aria-expanded", "false");
            }

            // Toggle the sidebar whenever the round button is clicked.
            sidebarToggle.addEventListener("click", function () {

                // Add or remove the collapsed class.
                const isCollapsed =
                    document.body.classList.toggle("spca-sidebar-collapsed");

                // Update the accessibility state.
                sidebarToggle.setAttribute(
                    "aria-expanded",
                    String(!isCollapsed)
                );

                // Save the current state so it remains after refresh.
                localStorage.setItem(
                    "spcaSidebarCollapsed",
                    String(isCollapsed)
                );

            });

        });

    </script>


<?php

// Load the footer.
require_once "includes/footer.php";

?>

