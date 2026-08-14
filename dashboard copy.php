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
$name_parts = explode(" ", trim($user_name));

// Get first initial.
$first_initial = strtoupper(
    substr($name_parts[0], 0, 1)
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
$user_initials = $first_initial . $second_initial;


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
$portfolio_stmt = $conn->prepare($portfolio_sql);

// Attach user ID.
$portfolio_stmt->bind_param("i", $user_id);

// Execute query.
$portfolio_stmt->execute();

// Get portfolio result.
$portfolio_result = $portfolio_stmt->get_result();


// =========================================================
// CHECK PORTFOLIO
// =========================================================

// Check whether portfolio exists.
if ($portfolio_result->num_rows === 1) {

    // Get portfolio row.
    $portfolio = $portfolio_result->fetch_assoc();

    // Mark portfolio as available.
    $portfolio_exists = true;

    // Get phone number.
    $phone = $portfolio["phone"] ?? "";

    // Get career objective.
    $career_objective = $portfolio["career_objective"] ?? "";

    // Get education.
    $education = $portfolio["education"] ?? "";

    // Get skills.
    $skills = $portfolio["skills"] ?? "";

    // Get projects.
    $projects = $portfolio["projects"] ?? "";

    // Get certifications.
    $certifications = $portfolio["certifications"] ?? "";

    // Get GitHub URL.
    $github = $portfolio["github"] ?? "";

    // Get LinkedIn URL.
    $linkedin = $portfolio["linkedin"] ?? "";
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
$total_fields = count($profile_fields);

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
    ($completed_fields / $total_fields) * 100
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
        "/[,;\r\n]+/",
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
$page_title = "Dashboard | Smart Portfolio & Career Assistant";


// =========================================================
// LOAD COMMON HEADER
// =========================================================

// Load the common header.
require_once "includes/header.php";

?>


<!-- =========================================================
     DASHBOARD LAYOUT
     ========================================================= -->

<div class="dashboard-layout">


    <?php

    // =====================================================
    // LOAD SIDEBAR
    // =====================================================

    // Load the sidebar navigation.
    require_once "includes/sidebar.php";

    ?>


    <!-- =====================================================
         MAIN CONTENT
         ===================================================== -->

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
                        echo htmlspecialchars($user_name);
                        ?>
                    </strong>

                    <span>
                        <?php
                        echo htmlspecialchars($user_email);
                        ?>
                    </span>

                </div>


                <!-- User initials. -->

                <div class="avatar">

                    <?php
                    echo htmlspecialchars($user_initials);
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
                echo htmlspecialchars($user_name);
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


            <!-- PROFILE COMPLETION -->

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


            <!-- ATS SCORE -->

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


            <!-- SKILLS -->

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


            <!-- CAREER ACTIVITIES -->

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


            <!-- CREATE PORTFOLIO -->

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


            <!-- RESUME BUILDER -->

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


            <!-- RESUME UPLOAD -->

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


            <!-- RESUME ANALYZER -->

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


            <!-- ATS SCORE -->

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


            <!-- SKILL GAP -->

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


            <!-- CAREER ASSISTANT -->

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


            <!-- MY PROFILE -->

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
                        style="width: <?php echo $profile_completion; ?>%;"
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

</div>


<!-- =========================================================
     SIDEBAR TOGGLE JAVASCRIPT
     ========================================================= -->

<script>

/*
 * SMART PORTFOLIO SIDEBAR TOGGLE
 *
 * This script handles the sidebar collapse/expand button.
 *
 * The script supports several common button selectors so
 * it can work with the existing sidebar.php structure.
 */

document.addEventListener("DOMContentLoaded", function () {

    // ---------------------------------------------------------
    // FIND THE SIDEBAR TOGGLE BUTTON
    // ---------------------------------------------------------

    const toggleSelectors = [
        "#sidebarToggle",
        "#sidebar-toggle",
        ".sidebar-toggle",
        ".sidebar-toggle-btn",
        ".sidebar-toggle-button",
        ".menu-toggle",
        "[data-sidebar-toggle]"
    ];

    let toggleButtons = [];

    // Search for every supported toggle selector.
    toggleSelectors.forEach(function (selector) {

        const buttons = document.querySelectorAll(selector);

        buttons.forEach(function (button) {

            // Avoid adding the same button more than once.
            if (!toggleButtons.includes(button)) {
                toggleButtons.push(button);
            }

        });

    });


    // ---------------------------------------------------------
    // TOGGLE FUNCTION
    // ---------------------------------------------------------

    function toggleSidebar() {

        // Add/remove the collapsed class from the body.
        document.body.classList.toggle(
            "spca-sidebar-collapsed"
        );


        // Check the current state.
        const isCollapsed =
            document.body.classList.contains(
                "spca-sidebar-collapsed"
            );


        // Save the state in browser storage.
        localStorage.setItem(
            "spca_sidebar_collapsed",
            isCollapsed ? "1" : "0"
        );


        // Update accessibility information.
        toggleButtons.forEach(function (button) {

            button.setAttribute(
                "aria-expanded",
                isCollapsed ? "false" : "true"
            );

        });

    }


    // ---------------------------------------------------------
    // ATTACH CLICK EVENTS
    // ---------------------------------------------------------

    toggleButtons.forEach(function (button) {

        button.addEventListener(
            "click",
            function (event) {

                // Prevent normal link/button behavior.
                event.preventDefault();

                // Toggle the sidebar.
                toggleSidebar();

            }
        );

    });


    // ---------------------------------------------------------
    // RESTORE PREVIOUS SIDEBAR STATE
    // ---------------------------------------------------------

    const savedState =
        localStorage.getItem(
            "spca_sidebar_collapsed"
        );


    // If the user previously collapsed the sidebar,
    // keep it collapsed after page refresh.
    if (savedState === "1") {

        document.body.classList.add(
            "spca-sidebar-collapsed"
        );

        toggleButtons.forEach(function (button) {

            button.setAttribute(
                "aria-expanded",
                "false"
            );

        });

    }


    // ---------------------------------------------------------
    // DEBUG MESSAGE
    // ---------------------------------------------------------

    console.log(
        "SPCA Sidebar Toggle Buttons Found:",
        toggleButtons.length
    );

});

</script>


<?php

// =========================================================
// LOAD FOOTER
// =========================================================

// Load the common footer.
require_once "includes/footer.php";

?>