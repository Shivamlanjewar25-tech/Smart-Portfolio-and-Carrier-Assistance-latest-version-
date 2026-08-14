<?php

// =========================================================
// SMART PORTFOLIO & CAREER ASSISTANT
// VIEW MY PORTFOLIO
// =========================================================


// =========================================================
// START SESSION
// =========================================================

// Start the PHP session.
session_start();


// =========================================================
// LOGIN PROTECTION
// =========================================================

// Make sure the user is logged in.
if (!isset($_SESSION["user_id"])) {

    // Send the user to login.
    header("Location: auth/login.php");

    // Stop execution.
    exit();
}


// =========================================================
// DATABASE CONNECTION
// =========================================================

// Load the database connection.
require_once "config/database.php";


// =========================================================
// GET LOGGED-IN USER
// =========================================================

// Get the logged-in user's ID.
$user_id = intval($_SESSION["user_id"]);


// =========================================================
// HELPER FUNCTION
// =========================================================

// Safely display text in HTML.
function e($value)
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        "UTF-8"
    );
}


// =========================================================
// GET USER INFORMATION
// =========================================================

// Create the user query.
$user_sql = "
    SELECT
        name,
        email
    FROM users
    WHERE id = ?
    LIMIT 1
";


// Prepare the user query.
$user_stmt = $conn->prepare($user_sql);


// Bind the user ID.
$user_stmt->bind_param(
    "i",
    $user_id
);


// Execute the query.
$user_stmt->execute();


// Get the result.
$user_result = $user_stmt->get_result();


// Make sure the user exists.
if ($user_result->num_rows !== 1) {

    // Destroy invalid session.
    session_destroy();

    // Send user to login.
    header("Location: auth/login.php");

    // Stop execution.
    exit();
}


// Get user information.
$user = $user_result->fetch_assoc();


// Close user query.
$user_stmt->close();


// =========================================================
// USER INFORMATION
// =========================================================

// Store user's name.
$user_name = $user["name"] ?? "User";


// Store user's email.
$user_email = $user["email"] ?? "";


// =========================================================
// DEFAULT PORTFOLIO VALUES
// =========================================================

// Create empty portfolio values.
$phone = "";
$career_objective = "";
$education = "";
$skills = "";
$projects = "";
$certifications = "";
$github = "";
$linkedin = "";


// =========================================================
// GET PORTFOLIO
// =========================================================

// Get the logged-in user's saved portfolio.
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
    LIMIT 1
";


// Prepare portfolio query.
$portfolio_stmt = $conn->prepare(
    $portfolio_sql
);


// Bind user ID.
$portfolio_stmt->bind_param(
    "i",
    $user_id
);


// Execute portfolio query.
$portfolio_stmt->execute();


// Get portfolio result.
$portfolio_result =
    $portfolio_stmt->get_result();


// Check whether portfolio exists.
if ($portfolio_result->num_rows === 1) {

    // Get portfolio data.
    $portfolio =
        $portfolio_result->fetch_assoc();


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


// Close portfolio query.
$portfolio_stmt->close();


// =========================================================
// CHECK WHETHER PORTFOLIO EXISTS
// =========================================================

$portfolio_exists =
    (
        $phone !== ""
        ||
        $career_objective !== ""
        ||
        $education !== ""
        ||
        $skills !== ""
        ||
        $projects !== ""
        ||
        $certifications !== ""
        ||
        $github !== ""
        ||
        $linkedin !== ""
    );


// =========================================================
// SPLIT SKILLS
// =========================================================

// Convert skills into an array.
$skill_list = [];


// Check whether skills exist.
if (!empty(trim($skills))) {

    // Support comma, semicolon and new lines.
    $skill_list = preg_split(
        "/[,;\n]+/",
        $skills
    );


    // Remove empty values.
    $skill_list = array_filter(
        array_map(
            "trim",
            $skill_list
        )
    );
}


// =========================================================
// PAGE HTML
// =========================================================

?>

<!DOCTYPE html>

<html lang="en">

<head>

    <!-- Character encoding. -->
    <meta charset="UTF-8">


    <!-- Responsive layout. -->
    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >


    <!-- Page title. -->
    <title>
        My Portfolio | Smart Portfolio
    </title>


    <style>

        /* =====================================================
           GLOBAL
           ===================================================== */

        * {
            box-sizing: border-box;
        }


        body {
            margin: 0;
            font-family:
                Inter,
                Arial,
                sans-serif;
            background:
                #f5f5fb;
            color:
                #17152d;
        }


        a {
            text-decoration: none;
        }


        /* =====================================================
           PAGE
           ===================================================== */

        .portfolio-page {
            min-height: 100vh;
            padding: 40px 20px;
        }


        .portfolio-container {
            width: min(
                1100px,
                100%
            );

            margin: 0 auto;
        }


        /* =====================================================
           TOP BAR
           ===================================================== */

        .top-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 20px;

            margin-bottom: 30px;
        }


        .brand {
            display: flex;
            align-items: center;
            gap: 12px;
        }


        .brand-icon {
            width: 46px;
            height: 46px;

            display: flex;
            align-items: center;
            justify-content: center;

            border-radius: 14px;

            background:
                linear-gradient(
                    135deg,
                    #6d35e8,
                    #8f5cf1
                );

            color: white;
            font-weight: 800;
        }


        .brand-text strong {
            display: block;
            font-size: 17px;
        }


        .brand-text span {
            display: block;
            margin-top: 2px;

            color: #85829c;
            font-size: 13px;
        }


        .top-actions {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }


        .top-button {
            padding: 11px 18px;

            border-radius: 12px;

            font-weight: 700;
            font-size: 14px;
        }


        .button-secondary {
            background: white;
            color: #28243f;
            border: 1px solid #e2e0eb;
        }


        .button-primary {
            background: #6d35e8;
            color: white;
        }


        /* =====================================================
           HERO
           ===================================================== */

        .portfolio-hero {
            position: relative;
            overflow: hidden;

            padding: 55px;

            border-radius: 28px;

            background:
                linear-gradient(
                    135deg,
                    #1d1648,
                    #5124a7
                );

            color: white;

            box-shadow:
                0 20px 50px
                rgba(54, 30, 120, 0.20);
        }


        .portfolio-hero::after {
            content: "";

            position: absolute;

            width: 280px;
            height: 280px;

            right: -100px;
            top: -130px;

            border-radius: 50%;

            background:
                rgba(255,255,255,0.08);
        }


        .hero-label {
            display: inline-block;

            margin-bottom: 15px;

            padding: 7px 12px;

            border-radius: 20px;

            background:
                rgba(255,255,255,0.12);

            font-size: 12px;
            font-weight: 800;
            letter-spacing: 1px;
        }


        .portfolio-hero h1 {
            margin: 0;

            font-size:
                clamp(
                    38px,
                    6vw,
                    64px
                );

            line-height: 1.05;
        }


        .portfolio-hero p {
            max-width: 720px;

            margin:
                18px 0 0;

            color:
                rgba(255,255,255,0.82);

            font-size: 18px;

            line-height: 1.7;
        }


        .contact-row {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;

            margin-top: 28px;
        }


        .contact-pill {
            padding: 9px 13px;

            border-radius: 30px;

            background:
                rgba(255,255,255,0.10);

            color: white;

            font-size: 13px;
        }


        /* =====================================================
           CONTENT GRID
           ===================================================== */

        .content-grid {
            display: grid;

            grid-template-columns:
                1.7fr
                1fr;

            gap: 22px;

            margin-top: 22px;
        }


        .portfolio-card {
            background: white;

            border: 1px solid #e8e6f0;

            border-radius: 22px;

            padding: 28px;

            box-shadow:
                0 10px 30px
                rgba(27, 20, 60, 0.05);
        }


        .portfolio-card.full {
            grid-column:
                1 / -1;
        }


        .section-label {
            margin-bottom: 8px;

            color: #7140e8;

            font-size: 12px;
            font-weight: 800;

            letter-spacing: 1.5px;
            text-transform: uppercase;
        }


        .portfolio-card h2 {
            margin:
                0 0 18px;

            font-size: 25px;
        }


        .portfolio-card p {
            margin: 0;

            color: #66627c;

            line-height: 1.8;

            white-space: pre-line;
        }


        /* =====================================================
           SKILLS
           ===================================================== */

        .skills {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
        }


        .skill {
            padding: 9px 14px;

            border-radius: 30px;

            background: #f0eaff;

            color: #6330d3;

            font-size: 13px;
            font-weight: 700;
        }


        /* =====================================================
           LINKS
           ===================================================== */

        .social-links {
            display: flex;
            flex-direction: column;

            gap: 12px;
        }


        .social-link {
            display: flex;
            align-items: center;
            justify-content: space-between;

            padding: 14px 16px;

            border-radius: 13px;

            background: #f8f7fc;

            color: #3d3857;

            font-weight: 700;
        }


        .social-link:hover {
            background: #eee8ff;
            color: #6733d9;
        }


        /* =====================================================
           EMPTY STATE
           ===================================================== */

        .empty-state {
            text-align: center;

            padding: 70px 25px;

            background: white;

            border-radius: 25px;

            border: 1px solid #e6e3ef;
        }


        .empty-icon {
            width: 70px;
            height: 70px;

            margin: 0 auto 20px;

            display: flex;
            align-items: center;
            justify-content: center;

            border-radius: 22px;

            background: #efe9ff;

            color: #7138e3;

            font-size: 28px;
        }


        .empty-state h2 {
            margin-bottom: 10px;
        }


        .empty-state p {
            color: #77738d;
            margin-bottom: 25px;
        }


        /* =====================================================
           RESPONSIVE
           ===================================================== */

        @media (max-width: 800px) {

            .content-grid {
                grid-template-columns: 1fr;
            }


            .portfolio-card.full {
                grid-column: auto;
            }


            .portfolio-hero {
                padding: 35px 25px;
            }


            .top-bar {
                align-items: flex-start;
                flex-direction: column;
            }

        }

    </style>

</head>


<body>

<div class="portfolio-page">

    <div class="portfolio-container">


        <!-- =================================================
             TOP NAVIGATION
             ================================================= -->

        <div class="top-bar">


            <div class="brand">

                <div class="brand-icon">
                    SP
                </div>


                <div class="brand-text">

                    <strong>
                        Smart Portfolio
                    </strong>

                    <span>
                        Professional Portfolio
                    </span>

                </div>

            </div>


            <div class="top-actions">

                <a
                    href="dashboard.php"
                    class="top-button button-secondary"
                >
                    ← Dashboard
                </a>


                <a
                    href="portfolio.php"
                    class="top-button button-primary"
                >
                    ✎ Edit Portfolio
                </a>

            </div>

        </div>


        <?php if (!$portfolio_exists): ?>


            <!-- =============================================
                 EMPTY PORTFOLIO
                 ============================================= -->

            <section class="empty-state">

                <div class="empty-icon">
                    ◇
                </div>


                <h2>
                    Your portfolio is not ready yet
                </h2>


                <p>
                    Create your professional portfolio first.
                    Your saved information will appear here.
                </p>


                <a
                    href="portfolio.php"
                    class="top-button button-primary"
                >
                    Create Portfolio →
                </a>

            </section>


        <?php else: ?>


            <!-- =============================================
                 PORTFOLIO HERO
                 ============================================= -->

            <section class="portfolio-hero">


                <span class="hero-label">
                    MY PROFESSIONAL PORTFOLIO
                </span>


                <h1>
                    <?php echo e($user_name); ?>
                </h1>


                <p>
                    <?php

                    if (!empty($career_objective)) {

                        echo e(
                            $career_objective
                        );

                    } else {

                        echo "Welcome to my professional portfolio.";

                    }

                    ?>
                </p>


                <div class="contact-row">


                    <?php if (!empty($user_email)): ?>

                        <span class="contact-pill">
                            ✉
                            <?php
                            echo e(
                                $user_email
                            );
                            ?>
                        </span>

                    <?php endif; ?>


                    <?php if (!empty($phone)): ?>

                        <span class="contact-pill">
                            ☎
                            <?php
                            echo e(
                                $phone
                            );
                            ?>
                        </span>

                    <?php endif; ?>


                </div>

            </section>


            <!-- =============================================
                 MAIN CONTENT
                 ============================================= -->

            <div class="content-grid">


                <!-- =========================================
                     ABOUT
                     ========================================= -->

                <?php if (!empty($career_objective)): ?>

                    <section class="portfolio-card full">

                        <div class="section-label">
                            About Me
                        </div>


                        <h2>
                            Career Objective
                        </h2>


                        <p>
                            <?php
                            echo e(
                                $career_objective
                            );
                            ?>
                        </p>

                    </section>

                <?php endif; ?>


                <!-- =========================================
                     EDUCATION
                     ========================================= -->

                <?php if (!empty($education)): ?>

                    <section class="portfolio-card">

                        <div class="section-label">
                            Education
                        </div>


                        <h2>
                            Academic Background
                        </h2>


                        <p>
                            <?php
                            echo e(
                                $education
                            );
                            ?>
                        </p>

                    </section>

                <?php endif; ?>


                <!-- =========================================
                     SKILLS
                     ========================================= -->

                <?php if (!empty($skill_list)): ?>

                    <section class="portfolio-card">

                        <div class="section-label">
                            Skills
                        </div>


                        <h2>
                            What I Know
                        </h2>


                        <div class="skills">

                            <?php foreach (
                                $skill_list
                                as $skill
                            ): ?>

                                <span class="skill">

                                    <?php
                                    echo e(
                                        $skill
                                    );
                                    ?>

                                </span>

                            <?php endforeach; ?>

                        </div>

                    </section>

                <?php endif; ?>


                <!-- =========================================
                     PROJECTS
                     ========================================= -->

                <?php if (!empty($projects)): ?>

                    <section class="portfolio-card">

                        <div class="section-label">
                            Projects
                        </div>


                        <h2>
                            My Work
                        </h2>


                        <p>
                            <?php
                            echo e(
                                $projects
                            );
                            ?>
                        </p>

                    </section>

                <?php endif; ?>


                <!-- =========================================
                     CERTIFICATIONS
                     ========================================= -->

                <?php if (!empty($certifications)): ?>

                    <section class="portfolio-card">

                        <div class="section-label">
                            Certifications
                        </div>


                        <h2>
                            Achievements
                        </h2>


                        <p>
                            <?php
                            echo e(
                                $certifications
                            );
                            ?>
                        </p>

                    </section>

                <?php endif; ?>


                <!-- =========================================
                     SOCIAL LINKS
                     ========================================= -->

                <?php if (
                    !empty($github)
                    ||
                    !empty($linkedin)
                ): ?>

                    <section class="portfolio-card full">

                        <div class="section-label">
                            Connect
                        </div>


                        <h2>
                            Find Me Online
                        </h2>


                        <div class="social-links">


                            <?php if (!empty($github)): ?>

                                <a
                                    href="<?php echo e($github); ?>"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="social-link"
                                >

                                    <span>
                                        GitHub
                                    </span>

                                    <span>
                                        ↗
                                    </span>

                                </a>

                            <?php endif; ?>


                            <?php if (!empty($linkedin)): ?>

                                <a
                                    href="<?php echo e($linkedin); ?>"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="social-link"
                                >

                                    <span>
                                        LinkedIn
                                    </span>

                                    <span>
                                        ↗
                                    </span>

                                </a>

                            <?php endif; ?>


                        </div>

                    </section>

                <?php endif; ?>


            </div>


        <?php endif; ?>


    </div>

</div>

</body>

</html>