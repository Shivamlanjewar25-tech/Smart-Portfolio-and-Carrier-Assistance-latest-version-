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

    // Redirect the user to the login page.
    header("Location: auth/login.php");

    // Stop the script.
    exit();
}


// =========================================================
// DATABASE CONNECTION
// =========================================================

// Load the database connection file.
require_once "config/database.php";


// =========================================================
// GET USER ID
// =========================================================

// Get the logged-in user's ID from the session.
$user_id = $_SESSION["user_id"];


// =========================================================
// GET USER INFORMATION
// =========================================================

// SQL query to get the current user's information.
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


// Check whether the query was prepared successfully.
if (!$stmt) {

    die("Database query error: " . $conn->error);

}


// Attach the user ID to the query.
$stmt->bind_param("i", $user_id);


// Execute the query.
$stmt->execute();


// Get the result.
$result = $stmt->get_result();


// =========================================================
// CHECK USER
// =========================================================

// Make sure the user exists.
if ($result->num_rows !== 1) {

    // Destroy the invalid session.
    session_destroy();

    // Redirect to login.
    header("Location: auth/login.php");

    // Stop execution.
    exit();

}


// Get the user's database record.
$user = $result->fetch_assoc();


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

// Split the user's name into separate parts.
$name_parts = preg_split(
    "/\s+/",
    trim($user_name)
);


// Create the first initial.
$first_initial = strtoupper(
    substr(
        $name_parts[0] ?? "",
        0,
        1
    )
);


// Create the second initial.
$second_initial = "";


// Check whether the user has more than one name.
if (count($name_parts) > 1) {

    // Get the last name initial.
    $second_initial = strtoupper(
        substr(
            $name_parts[count($name_parts) - 1],
            0,
            1
        )
    );

}


// Combine both initials.
$user_initials =
    $first_initial .
    $second_initial;


// =========================================================
// PORTFOLIO DEFAULT VALUES
// =========================================================

// Portfolio existence status.
$portfolio_exists = false;


// Default portfolio values.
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

// SQL query to get portfolio information.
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


// Prepare the portfolio query.
$portfolio_stmt = $conn->prepare($portfolio_sql);


// Check whether the query was prepared.
if (!$portfolio_stmt) {

    die(
        "Portfolio database query error: " .
        $conn->error
    );

}


// Attach the user ID.
$portfolio_stmt->bind_param(
    "i",
    $user_id
);


// Execute the portfolio query.
$portfolio_stmt->execute();


// Get portfolio result.
$portfolio_result =
    $portfolio_stmt->get_result();


// =========================================================
// CHECK PORTFOLIO
// =========================================================

// Check whether portfolio information exists.
if ($portfolio_result->num_rows === 1) {

    // Get portfolio information.
    $portfolio =
        $portfolio_result->fetch_assoc();


    // Mark portfolio as existing.
    $portfolio_exists = true;


    // Get phone.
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


    // Get GitHub.
    $github =
        $portfolio["github"] ?? "";


    // Get LinkedIn.
    $linkedin =
        $portfolio["linkedin"] ?? "";

}


// Close portfolio statement.
$portfolio_stmt->close();


// =========================================================
// PROFILE COMPLETION
// =========================================================

// Store all portfolio fields.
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


// Count total fields.
$total_fields =
    count($profile_fields);


// Start completed field counter.
$completed_fields = 0;


// Check every field.
foreach ($profile_fields as $field) {

    // Count the field when it has data.
    if (!empty(trim((string)$field))) {

        $completed_fields++;

    }

}


// Calculate profile completion percentage.
$profile_completion = 0;


// Avoid division by zero.
if ($total_fields > 0) {

    $profile_completion = round(
        ($completed_fields / $total_fields) * 100
    );

}


// =========================================================
// COUNT SKILLS
// =========================================================

// Start skill counter.
$skills_count = 0;


// Check whether skills exist.
if (!empty(trim($skills))) {

    // Split skills using comma,
    // semicolon or new line.
    $skill_list = preg_split(
        "/[,;\r\n]+/",
        $skills
    );


    // Count every valid skill.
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


// Career activities will be connected later.
$career_activities = 0;


// =========================================================
// PAGE SETTINGS
// =========================================================

// Set page title.
$page_title =
    "Dashboard | Smart Portfolio & Career Assistant";


// =========================================================
// LOAD HEADER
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

    // Load sidebar navigation.
    require_once "includes/sidebar.php";

    ?>


    <!-- =====================================================
         MAIN CONTENT
         ===================================================== -->

    <main class="main-content">


        <!-- =================================================
             TOP BAR
             ================================================= -->

        <header class="topbar dashboard-topbar">


            <!-- Page heading. -->

            <div class="dashboard-heading-area">

                <div class="dashboard-label">
                    STUDENT WORKSPACE
                </div>

                <h1 class="dashboard-title">
                    Dashboard
                </h1>

                <p class="dashboard-subtitle">
                    Manage your portfolio, resume and
                    career tools from one place.
                </p>

            </div>


            <!-- =================================================
                 USER AREA
                 ================================================= -->

            <div class="dashboard-user-card">


                <div class="dashboard-user-info">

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


                <div class="dashboard-avatar">

                    <?php
                    echo htmlspecialchars(
                        $user_initials
                    );
                    ?>

                </div>

            </div>

        </header>


        <!-- =================================================
             WELCOME / CAREER HERO
             ================================================= -->

        <section class="dashboard-welcome-card">


            <!-- Decorative circles. -->

            <div class="welcome-decoration decoration-one"></div>

            <div class="welcome-decoration decoration-two"></div>


            <!-- Welcome content. -->

            <div class="welcome-content">


                <div class="welcome-badge">
                    YOUR CAREER JOURNEY
                </div>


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
                    create or upload your resume,
                    improve your ATS score and
                    prepare for your next career opportunity.

                </p>


                <!-- =================================================
                     PORTFOLIO ACTION BUTTONS
                     ================================================= -->

                <div class="welcome-actions">


<!-- =========================================================
     PORTFOLIO ACTION BUTTONS
     ========================================================= -->

<div class="welcome-actions">

    <!-- =====================================================
         VIEW PORTFOLIO
         ===================================================== -->

    <a
        href="portfolio_view.php"
        class="welcome-button primary"
    >
        View Portfolio →
    </a>


    <!-- =====================================================
         EDIT PORTFOLIO
         ===================================================== -->

    <a
        href="portfolio.php"
        class="welcome-button secondary"
    >
        Edit Portfolio ✎
    </a>


    <!-- =====================================================
         UPLOAD RESUME
         ===================================================== -->

    <a
        href="upload/resume_upload.php"
        class="welcome-button secondary"
    >
        Upload Resume ↑
    </a>

</div>

            <!-- =================================================
                 PROFILE COMPLETION CIRCLE
                 ================================================= -->

            <div class="welcome-progress-area">


                <div
                    class="progress-circle"
                    style="
                        --progress:
                        <?php
                        echo $profile_completion;
                        ?>%;
                    "
                >

                    <div class="progress-circle-inner">

                        <strong>
                            <?php
                            echo $profile_completion;
                            ?>%
                        </strong>

                    </div>

                </div>


                <h3>
                    Profile Complete
                </h3>


                <p>
                    Keep improving your
                    professional profile.
                </p>


            </div>


        </section>


        <!-- =================================================
             STATISTICS
             ================================================= -->

        <div class="stats-grid dashboard-stats">


            <!-- =================================================
                 PROFILE COMPLETION
                 ================================================= -->

            <div class="stat-card dashboard-stat-card">

                <div class="stat-top-row">

                    <div class="stat-icon">
                        ◉
                    </div>

                    <span class="stat-badge">
                        PROFILE
                    </span>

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

            <div class="stat-card dashboard-stat-card">

                <div class="stat-top-row">

                    <div class="stat-icon">
                        ★
                    </div>

                    <span class="stat-badge">
                        ATS
                    </span>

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

            <div class="stat-card dashboard-stat-card">

                <div class="stat-top-row">

                    <div class="stat-icon">
                        ◆
                    </div>

                    <span class="stat-badge">
                        SKILLS
                    </span>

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
                 CAREER ACTIVITY
                 ================================================= -->

            <div class="stat-card dashboard-stat-card">

                <div class="stat-top-row">

                    <div class="stat-icon">
                        ✓
                    </div>

                    <span class="stat-badge">
                        ACTIVITY
                    </span>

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
             CAREER TOOLS HEADER
             ================================================= -->

        <div class="section-header dashboard-tools-header">


            <div>

                <div class="tools-label">
                    TOOLS
                </div>

                <h2 class="section-title">
                    Career Tools
                </h2>

            </div>


            <span class="tools-count">
                08 tools available
            </span>


        </div>


        <!-- =================================================
             CAREER TOOLS
             ================================================= -->

        <div class="feature-grid dashboard-feature-grid">


            <!-- =================================================
                 PORTFOLIO
                 ================================================= -->

            <div class="feature-card dashboard-feature-card">

                <div class="feature-icon">
                    ◉
                </div>


                <h3>
                    My Portfolio
                </h3>


                <p>
                    View and manage your professional
                    digital portfolio.
                </p>


                <div class="feature-actions">

                    <a
                        href="portfolio_view.php"
                        class="feature-button"
                    >
                        View Portfolio →
                    </a>


                    <a
                        href="portfolio.php"
                        class="feature-link"
                    >
                        Edit
                    </a>

                </div>

            </div>


            <!-- =================================================
                 RESUME BUILDER
                 ================================================= -->

            <div class="feature-card dashboard-feature-card">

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
                    href="resume/create_resume.php"
                    class="feature-button"
                >
                    Build Resume →
                </a>

            </div>


            <!-- =================================================
                 RESUME UPLOAD
                 ================================================= -->

            <div class="feature-card dashboard-feature-card">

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
                    href="upload/resume_upload.php"
                    class="feature-button"
                >
                    Upload Resume →
                </a>

            </div>


            <!-- =================================================
                 RESUME ANALYZER
                 ================================================= -->

            <div class="feature-card dashboard-feature-card">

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

            <div class="feature-card dashboard-feature-card">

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

            <div class="feature-card dashboard-feature-card">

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

            <div class="feature-card dashboard-feature-card">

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

            <div class="feature-card dashboard-feature-card">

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

        <div class="bottom-grid dashboard-bottom-grid">


            <!-- =================================================
                 PROFILE PROGRESS
                 ================================================= -->

            <div class="bottom-card dashboard-bottom-card">


                <div class="section-header">

                    <div>

                        <div class="tools-label">
                            PROFILE
                        </div>

                        <h2 class="section-title">
                            Complete Your Profile
                        </h2>

                    </div>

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

            <div class="bottom-card dashboard-bottom-card">


                <div class="section-header">

                    <div>

                        <div class="tools-label">
                            GET STARTED
                        </div>

                        <h2 class="section-title">
                            Next Steps
                        </h2>

                    </div>

                </div>


                <!-- =================================================
                     PORTFOLIO ACTIVITY
                     ================================================= -->

                <div class="activity dashboard-activity">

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


                <!-- =================================================
                     RESUME ACTIVITY
                     ================================================= -->

                <div class="activity dashboard-activity">

                    <div class="activity-icon">
                        ▣
                    </div>


                    <div class="activity-text">
                        Create or upload your resume
                    </div>

                </div>


                <!-- =================================================
                     ATS ACTIVITY
                     ================================================= -->

                <div class="activity dashboard-activity">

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
     DASHBOARD DESIGN
     ========================================================= -->

<style>

/* =========================================================
   DASHBOARD TOP BAR
   ========================================================= */

.dashboard-topbar {

    align-items: center;

    margin-bottom: 25px;

}


.dashboard-heading-area {

    min-width: 0;

}


.dashboard-label {

    color: #6d28d9;

    font-size: 13px;

    font-weight: 800;

    letter-spacing: 2px;

    margin-bottom: 7px;

}


.dashboard-title {

    margin: 0;

    font-size: 40px;

    font-weight: 850;

    color: #111827;

}


.dashboard-subtitle {

    margin: 5px 0 0;

    color: #7b8498;

    font-size: 16px;

}


.dashboard-user-card {

    display: flex;

    align-items: center;

    gap: 15px;

    padding: 10px 14px 10px 20px;

    background: #ffffff;

    border: 1px solid #ece9f4;

    border-radius: 18px;

    box-shadow:
        0 8px 25px
        rgba(30, 20, 70, 0.06);

}


.dashboard-user-info {

    display: flex;

    flex-direction: column;

    text-align: right;

}


.dashboard-user-info strong {

    color: #111827;

    font-size: 14px;

}


.dashboard-user-info span {

    color: #9aa1b2;

    font-size: 12px;

    margin-top: 3px;

}


.dashboard-avatar {

    width: 48px;

    height: 48px;

    border-radius: 50%;

    display: flex;

    align-items: center;

    justify-content: center;

    background:
        linear-gradient(
            135deg,
            #6d28d9,
            #8b5cf6
        );

    color: #ffffff;

    font-size: 14px;

    font-weight: 800;

}


/* =========================================================
   WELCOME CARD
   ========================================================= */

.dashboard-welcome-card {

    position: relative;

    overflow: hidden;

    display: flex;

    align-items: center;

    justify-content: space-between;

    gap: 40px;

    min-height: 280px;

    padding: 40px;

    margin-bottom: 28px;

    border-radius: 28px;

    background:
        linear-gradient(
            135deg,
            #21104f 0%,
            #4c1d95 48%,
            #7c3aed 100%
        );

    color: #ffffff;

    box-shadow:
        0 20px 50px
        rgba(76, 29, 149, 0.22);

}


.welcome-content {

    position: relative;

    z-index: 2;

    max-width: 850px;

}


.welcome-badge {

    display: inline-flex;

    padding: 7px 15px;

    margin-bottom: 16px;

    border-radius: 999px;

    background:
        rgba(255,255,255,0.13);

    border: 1px solid
        rgba(255,255,255,0.22);

    font-size: 11px;

    font-weight: 800;

    letter-spacing: 1.4px;

}


.welcome-content h2 {

    margin: 0;

    font-size: 36px;

    line-height: 1.15;

    font-weight: 850;

}


.welcome-content p {

    max-width: 760px;

    margin: 12px 0 24px;

    color:
        rgba(255,255,255,0.82);

    font-size: 16px;

    line-height: 1.7;

}


/* =========================================================
   WELCOME BUTTONS
   ========================================================= */

.welcome-actions {

    display: flex;

    flex-wrap: wrap;

    gap: 10px;

}


.welcome-button {

    display: inline-flex;

    align-items: center;

    justify-content: center;

    gap: 9px;

    min-height: 44px;

    padding: 0 18px;

    border-radius: 12px;

    text-decoration: none;

    font-size: 14px;

    font-weight: 800;

    transition:
        transform 0.2s ease,
        box-shadow 0.2s ease,
        background 0.2s ease;

}


.welcome-button:hover {

    transform: translateY(-2px);

}


.welcome-primary {

    background: #ffffff;

    color: #4c1d95;

    box-shadow:
        0 8px 20px
        rgba(0,0,0,0.16);

}


.welcome-primary:hover {

    background: #f8f5ff;

    box-shadow:
        0 12px 25px
        rgba(0,0,0,0.20);

}


.welcome-secondary {

    color: #ffffff;

    background:
        rgba(255,255,255,0.12);

    border: 1px solid
        rgba(255,255,255,0.25);

}


.welcome-secondary:hover {

    background:
        rgba(255,255,255,0.20);

}


/* =========================================================
   PROFILE CIRCLE
   ========================================================= */

.welcome-progress-area {

    position: relative;

    z-index: 2;

    flex-shrink: 0;

    width: 180px;

    text-align: center;

}


.progress-circle {

    width: 135px;

    height: 135px;

    margin: 0 auto 12px;

    padding: 11px;

    border-radius: 50%;

    display: flex;

    align-items: center;

    justify-content: center;

    background:
        conic-gradient(
            #ffffff var(--progress),
            rgba(255,255,255,0.20) 0
        );

}


.progress-circle-inner {

    width: 100%;

    height: 100%;

    border-radius: 50%;

    display: flex;

    align-items: center;

    justify-content: center;

    background: #35116f;

}


.progress-circle-inner strong {

    font-size: 25px;

    color: #ffffff;

}


.welcome-progress-area h3 {

    margin: 0;

    font-size: 15px;

}


.welcome-progress-area p {

    margin: 5px 0 0;

    color:
        rgba(255,255,255,0.70);

    font-size: 12px;

    line-height: 1.5;

}


/* =========================================================
   DECORATIVE CIRCLES
   ========================================================= */

.welcome-decoration {

    position: absolute;

    border-radius: 50%;

    background:
        rgba(255,255,255,0.08);

    pointer-events: none;

}


.decoration-one {

    width: 310px;

    height: 310px;

    right: 90px;

    top: -170px;

}


.decoration-two {

    width: 200px;

    height: 200px;

    right: -70px;

    bottom: -110px;

}


/* =========================================================
   STATISTICS
   ========================================================= */

.dashboard-stats {

    margin-bottom: 34px;

}


.dashboard-stat-card {

    min-height: 150px;

    transition:
        transform 0.2s ease,
        box-shadow 0.2s ease;

}


.dashboard-stat-card:hover {

    transform: translateY(-3px);

    box-shadow:
        0 14px 30px
        rgba(30,20,70,0.09);

}


.stat-top-row {

    display: flex;

    align-items: center;

    justify-content: space-between;

    margin-bottom: 12px;

}


.stat-badge {

    padding: 5px 9px;

    border-radius: 8px;

    background: #f2eaff;

    color: #6d28d9;

    font-size: 9px;

    font-weight: 800;

    letter-spacing: 0.7px;

}


/* =========================================================
   TOOLS HEADER
   ========================================================= */

.dashboard-tools-header {

    align-items: flex-end;

    margin-bottom: 18px;

}


.tools-label {

    color: #6d28d9;

    font-size: 11px;

    font-weight: 850;

    letter-spacing: 1.5px;

    margin-bottom: 4px;

}


.tools-count {

    color: #7b8498;

    font-size: 13px;

}


/* =========================================================
   FEATURE CARDS
   ========================================================= */

.dashboard-feature-grid {

    margin-bottom: 30px;

}


.dashboard-feature-card {

    position: relative;

    transition:
        transform 0.2s ease,
        box-shadow 0.2s ease;

}


.dashboard-feature-card:hover {

    transform: translateY(-4px);

    box-shadow:
        0 16px 35px
        rgba(30,20,70,0.09);

}


.feature-actions {

    display: flex;

    align-items: center;

    gap: 15px;

    flex-wrap: wrap;

}


.feature-link {

    color: #6d28d9;

    text-decoration: none;

    font-size: 13px;

    font-weight: 800;

}


.feature-link:hover {

    text-decoration: underline;

}


/* =========================================================
   BOTTOM CARDS
   ========================================================= */

.dashboard-bottom-grid {

    margin-bottom: 40px;

}


.dashboard-bottom-card {

    border-radius: 22px;

}


.dashboard-activity {

    padding: 12px 0;

}


.dashboard-activity + .dashboard-activity {

    border-top: 1px solid #eeeaf5;

}


/* =========================================================
   MOBILE
   ========================================================= */

@media (max-width: 900px) {

    .dashboard-welcome-card {

        flex-direction: column;

        align-items: flex-start;

    }


    .welcome-progress-area {

        width: 100%;

        text-align: left;

    }


    .progress-circle {

        margin-left: 0;

    }

}


@media (max-width: 700px) {

    .dashboard-topbar {

        flex-direction: column;

        align-items: flex-start;

    }


    .dashboard-user-card {

        width: 100%;

        box-sizing: border-box;

        justify-content: space-between;

    }


    .dashboard-user-info {

        text-align: left;

    }


    .dashboard-title {

        font-size: 32px;

    }


    .dashboard-welcome-card {

        padding: 28px 22px;

        border-radius: 22px;

    }


    .welcome-content h2 {

        font-size: 28px;

    }


    .welcome-actions {

        width: 100%;

        flex-direction: column;

    }


    .welcome-button {

        width: 100%;

        box-sizing: border-box;

    }


    .welcome-progress-area {

        text-align: center;

    }


    .progress-circle {

        margin-left: auto;

        margin-right: auto;

    }


    .tools-count {

        display: none;

    }

}

</style>


<?php

// =========================================================
// LOAD FOOTER
// =========================================================

// Load the common footer.
require_once "includes/footer.php";

?>