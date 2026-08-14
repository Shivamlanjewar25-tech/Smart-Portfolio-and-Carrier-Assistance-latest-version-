<?php

// =========================================================
// SMART PORTFOLIO & CAREER ASSISTANT
// PUBLIC PORTFOLIO VIEW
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
// GET LOGGED-IN USER ID
// =========================================================

// Get the ID of the currently logged-in user.
$user_id = (int) $_SESSION["user_id"];


// =========================================================
// GET USER INFORMATION
// =========================================================

// SQL query to get the current user's information.
$user_sql = "
    SELECT
        id,
        name,
        email
    FROM users
    WHERE id = ?
    LIMIT 1
";


// Prepare the SQL statement.
$user_stmt = $conn->prepare($user_sql);


// Check whether the statement was prepared successfully.
if (!$user_stmt) {

    // Stop execution if the database query cannot be prepared.
    die("Unable to load user information.");
}


// Attach the user ID to the SQL query.
$user_stmt->bind_param("i", $user_id);


// Execute the query.
$user_stmt->execute();


// Get the result.
$user_result = $user_stmt->get_result();


// =========================================================
// CHECK USER
// =========================================================

// Make sure the logged-in user exists.
if ($user_result->num_rows !== 1) {

    // Close the statement.
    $user_stmt->close();

    // Destroy the invalid session.
    session_destroy();

    // Redirect to login.
    header("Location: auth/login.php");

    // Stop execution.
    exit();
}


// Get the user information.
$user = $user_result->fetch_assoc();


// Close the user statement.
$user_stmt->close();


// =========================================================
// USER DATA
// =========================================================

// Get the user's name.
$user_name = $user["name"] ?? "User";


// Get the user's email.
$user_email = $user["email"] ?? "";


// =========================================================
// DEFAULT PORTFOLIO VALUES
// =========================================================

// Create empty values for portfolio information.
$phone = "";
$career_objective = "";
$education = "";
$skills = "";
$projects = "";
$certifications = "";
$github = "";
$linkedin = "";


// =========================================================
// GET PORTFOLIO INFORMATION
// =========================================================

// SQL query to get the portfolio belonging to this user.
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


// Prepare the portfolio query.
$portfolio_stmt = $conn->prepare($portfolio_sql);


// Check whether the query was prepared successfully.
if (!$portfolio_stmt) {

    // Stop execution if the query cannot be prepared.
    die("Unable to load portfolio information.");
}


// Attach the logged-in user ID.
$portfolio_stmt->bind_param("i", $user_id);


// Execute the portfolio query.
$portfolio_stmt->execute();


// Get the portfolio result.
$portfolio_result = $portfolio_stmt->get_result();


// =========================================================
// GET PORTFOLIO DATA
// =========================================================

// Check whether the user has a portfolio.
if ($portfolio_result->num_rows === 1) {

    // Get portfolio information.
    $portfolio = $portfolio_result->fetch_assoc();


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


    // Get GitHub link.
    $github = $portfolio["github"] ?? "";


    // Get LinkedIn link.
    $linkedin = $portfolio["linkedin"] ?? "";
}


// Close portfolio statement.
$portfolio_stmt->close();


// =========================================================
// CREATE USER INITIALS
// =========================================================

// Remove unnecessary spaces from the name.
$clean_name = trim($user_name);


// Split the name into individual words.
$name_parts = preg_split("/\s+/", $clean_name);


// Create the first initial.
$first_initial = "";


if (!empty($name_parts[0])) {

    $first_initial = strtoupper(
        substr($name_parts[0], 0, 1)
    );
}


// Create the second initial.
$second_initial = "";


if (count($name_parts) > 1) {

    $last_name = $name_parts[count($name_parts) - 1];

    $second_initial = strtoupper(
        substr($last_name, 0, 1)
    );
}


// Combine the initials.
$user_initials = $first_initial . $second_initial;


// =========================================================
// CHECK WHETHER PORTFOLIO IS EMPTY
// =========================================================

// Check all portfolio fields.
$portfolio_empty =
    empty(trim($phone)) &&
    empty(trim($career_objective)) &&
    empty(trim($education)) &&
    empty(trim($skills)) &&
    empty(trim($projects)) &&
    empty(trim($certifications)) &&
    empty(trim($github)) &&
    empty(trim($linkedin));


// =========================================================
// PAGE TITLE
// =========================================================

// Set the browser page title.
$page_title = "My Portfolio | Smart Portfolio & Career Assistant";


// =========================================================
// LOAD COMMON HEADER
// =========================================================

// Load the website header.
require_once "includes/header.php";

?>


<!-- =========================================================
     PORTFOLIO VIEW PAGE
     ========================================================= -->

<div class="portfolio-view-page">


    <!-- =====================================================
         TOP HEADER
         ===================================================== -->

    <div class="portfolio-topbar">

        <div class="portfolio-heading">

            <div class="portfolio-eyebrow">
                PROFESSIONAL PORTFOLIO
            </div>

            <h1>
                My Portfolio
            </h1>

            <p>
                Your professional profile, skills, education and career information.
            </p>

        </div>


        <!-- =================================================
             ACTION BUTTONS
             ================================================= -->

        <div class="portfolio-actions">

            <!-- Return to dashboard. -->

            <a
                href="dashboard.php"
                class="portfolio-button portfolio-button-light"
            >
                ← Dashboard
            </a>


            <!-- Edit the portfolio. -->

            <a
                href="portfolio.php"
                class="portfolio-button portfolio-button-primary"
            >
                ✎ Edit Portfolio
            </a>

        </div>

    </div>


    <!-- =====================================================
         PROFILE HERO
         ===================================================== -->

    <section class="portfolio-profile-card">


        <!-- Decorative background circles. -->

        <div class="hero-decoration hero-decoration-one"></div>

        <div class="hero-decoration hero-decoration-two"></div>


        <!-- User avatar. -->

        <div class="portfolio-avatar">

            <?php

            // Display the user's initials.
            echo htmlspecialchars($user_initials);

            ?>

        </div>


        <!-- User information. -->

        <div class="portfolio-profile-info">

            <div class="portfolio-small-label">
                CAREER PROFILE
            </div>

            <h2>
                <?php
                echo htmlspecialchars($user_name);
                ?>
            </h2>

            <p class="portfolio-role">
                Student / Professional
            </p>


            <!-- Email. -->

            <div class="portfolio-contact">

                <span>
                    ✉
                </span>

                <span>
                    <?php
                    echo htmlspecialchars($user_email);
                    ?>
                </span>

            </div>


            <!-- Phone. -->

            <?php if (!empty(trim($phone))): ?>

                <div class="portfolio-contact">

                    <span>
                        ☎
                    </span>

                    <span>
                        <?php
                        echo htmlspecialchars($phone);
                        ?>
                    </span>

                </div>

            <?php endif; ?>


            <!-- Social links. -->

            <div class="portfolio-social">

                <?php if (!empty(trim($github))): ?>

                    <a
                        href="<?php echo htmlspecialchars($github); ?>"
                        target="_blank"
                        rel="noopener noreferrer"
                    >
                        GitHub ↗
                    </a>

                <?php endif; ?>


                <?php if (!empty(trim($linkedin))): ?>

                    <a
                        href="<?php echo htmlspecialchars($linkedin); ?>"
                        target="_blank"
                        rel="noopener noreferrer"
                    >
                        LinkedIn ↗
                    </a>

                <?php endif; ?>

            </div>

        </div>


    </section>


    <!-- =====================================================
         EMPTY PORTFOLIO
         ===================================================== -->

    <?php if ($portfolio_empty): ?>


        <section class="portfolio-empty-card">

            <div class="empty-icon">
                ✦
            </div>

            <h2>
                Your Portfolio Is Empty
            </h2>

            <p>
                You have not added your professional information yet.
                Create your portfolio to display your education, skills,
                projects and certifications here.
            </p>

            <a
                href="portfolio.php"
                class="portfolio-button portfolio-button-primary"
            >
                Create Portfolio →
            </a>

        </section>


    <?php else: ?>


        <!-- =================================================
             CAREER OBJECTIVE
             ================================================= -->

        <?php if (!empty(trim($career_objective))): ?>

            <section class="portfolio-content-card">

                <div class="content-card-heading">

                    <div class="content-icon">
                        ✦
                    </div>

                    <div>
                        <div class="content-label">
                            ABOUT ME
                        </div>

                        <h2>
                            Career Objective
                        </h2>
                    </div>

                </div>


                <div class="portfolio-description">

                    <?php

                    // Safely display the career objective.
                    echo nl2br(
                        htmlspecialchars(
                            $career_objective
                        )
                    );

                    ?>

                </div>

            </section>

        <?php endif; ?>


        <!-- =================================================
             EDUCATION
             ================================================= -->

        <?php if (!empty(trim($education))): ?>

            <section class="portfolio-content-card">

                <div class="content-card-heading">

                    <div class="content-icon">
                        🎓
                    </div>

                    <div>
                        <div class="content-label">
                            ACADEMIC BACKGROUND
                        </div>

                        <h2>
                            Education
                        </h2>
                    </div>

                </div>


                <div class="portfolio-description">

                    <?php

                    // Safely display education information.
                    echo nl2br(
                        htmlspecialchars(
                            $education
                        )
                    );

                    ?>

                </div>

            </section>

        <?php endif; ?>


        <!-- =================================================
             SKILLS
             ================================================= -->

        <?php if (!empty(trim($skills))): ?>

            <section class="portfolio-content-card">

                <div class="content-card-heading">

                    <div class="content-icon">
                        ◆
                    </div>

                    <div>
                        <div class="content-label">
                            EXPERTISE
                        </div>

                        <h2>
                            Skills
                        </h2>
                    </div>

                </div>


                <div class="skills-container">

                    <?php

                    // Split skills by comma, semicolon or line break.
                    $skill_items = preg_split(
                        "/[,;\r\n]+/",
                        $skills
                    );


                    // Loop through all skills.
                    foreach ($skill_items as $skill):

                        // Remove unnecessary spaces.
                        $skill = trim($skill);


                        // Only display non-empty skills.
                        if (!empty($skill)):

                    ?>

                            <span class="skill-pill">

                                <?php
                                echo htmlspecialchars($skill);
                                ?>

                            </span>

                    <?php

                        endif;

                    endforeach;

                    ?>

                </div>

            </section>

        <?php endif; ?>


        <!-- =================================================
             PROJECTS
             ================================================= -->

        <?php if (!empty(trim($projects))): ?>

            <section class="portfolio-content-card">

                <div class="content-card-heading">

                    <div class="content-icon">
                        ◈
                    </div>

                    <div>
                        <div class="content-label">
                            WORK
                        </div>

                        <h2>
                            Projects
                        </h2>
                    </div>

                </div>


                <div class="portfolio-description">

                    <?php

                    // Safely display project information.
                    echo nl2br(
                        htmlspecialchars(
                            $projects
                        )
                    );

                    ?>

                </div>

            </section>

        <?php endif; ?>


        <!-- =================================================
             CERTIFICATIONS
             ================================================= -->

        <?php if (!empty(trim($certifications))): ?>

            <section class="portfolio-content-card">

                <div class="content-card-heading">

                    <div class="content-icon">
                        ★
                    </div>

                    <div>
                        <div class="content-label">
                            ACHIEVEMENTS
                        </div>

                        <h2>
                            Certifications
                        </h2>
                    </div>

                </div>


                <div class="portfolio-description">

                    <?php

                    // Safely display certification information.
                    echo nl2br(
                        htmlspecialchars(
                            $certifications
                        )
                    );

                    ?>

                </div>

            </section>

        <?php endif; ?>


    <?php endif; ?>


    <!-- =====================================================
         BOTTOM ACTION
         ===================================================== -->

    <div class="portfolio-bottom-actions">

        <a
            href="dashboard.php"
            class="portfolio-bottom-link"
        >
            ← Back to Dashboard
        </a>


        <a
            href="portfolio.php"
            class="portfolio-bottom-link primary"
        >
            Edit My Portfolio →
        </a>

    </div>


</div>


<!-- =========================================================
     PORTFOLIO PAGE DESIGN
     ========================================================= -->

<style>

/* =========================================================
   MAIN PORTFOLIO PAGE
   ========================================================= */

.portfolio-view-page {

    width: 100%;

    max-width: 1180px;

    margin: 0 auto;

    padding: 42px 40px 70px;

    box-sizing: border-box;

}


/* =========================================================
   TOP HEADER
   ========================================================= */

.portfolio-topbar {

    display: flex;

    justify-content: space-between;

    align-items: flex-end;

    gap: 30px;

    margin-bottom: 30px;

}


.portfolio-eyebrow {

    color: #6d28d9;

    font-size: 12px;

    font-weight: 800;

    letter-spacing: 2px;

    margin-bottom: 8px;

}


.portfolio-heading h1 {

    margin: 0;

    color: #111827;

    font-size: 42px;

    font-weight: 850;

    line-height: 1.1;

}


.portfolio-heading p {

    margin: 10px 0 0;

    color: #74809a;

    font-size: 16px;

}


/* =========================================================
   ACTION BUTTONS
   ========================================================= */

.portfolio-actions {

    display: flex;

    gap: 10px;

    flex-wrap: wrap;

}


.portfolio-button {

    display: inline-flex;

    align-items: center;

    justify-content: center;

    min-height: 44px;

    padding: 0 18px;

    border-radius: 12px;

    text-decoration: none;

    font-size: 14px;

    font-weight: 800;

    transition: 0.2s ease;

    box-sizing: border-box;

}


.portfolio-button-light {

    background: #f1edff;

    color: #5b21b6;

    border: 1px solid #e4dcff;

}


.portfolio-button-light:hover {

    background: #e6ddff;

    transform: translateY(-1px);

}


.portfolio-button-primary {

    color: #ffffff;

    background:
        linear-gradient(
            135deg,
            #5420a5,
            #7c3aed
        );

    box-shadow:
        0 10px 24px
        rgba(109, 40, 217, 0.20);

}


.portfolio-button-primary:hover {

    transform: translateY(-2px);

    box-shadow:
        0 14px 30px
        rgba(109, 40, 217, 0.28);

}


/* =========================================================
   PROFILE HERO
   ========================================================= */

.portfolio-profile-card {

    position: relative;

    overflow: hidden;

    display: flex;

    align-items: center;

    gap: 28px;

    min-height: 250px;

    padding: 42px;

    border-radius: 26px;

    color: #ffffff;

    background:
        linear-gradient(
            135deg,
            #24104e 0%,
            #4c1d95 45%,
            #7c3aed 100%
        );

    box-shadow:
        0 20px 45px
        rgba(76, 29, 149, 0.22);

    margin-bottom: 24px;

}


/* =========================================================
   HERO DECORATION
   ========================================================= */

.hero-decoration {

    position: absolute;

    border-radius: 50%;

    background: rgba(255,255,255,0.08);

    pointer-events: none;

}


.hero-decoration-one {

    width: 330px;

    height: 330px;

    right: -100px;

    top: -170px;

}


.hero-decoration-two {

    width: 180px;

    height: 180px;

    right: 80px;

    bottom: -125px;

    background: rgba(255,255,255,0.06);

}


/* =========================================================
   AVATAR
   ========================================================= */

.portfolio-avatar {

    position: relative;

    z-index: 2;

    width: 118px;

    height: 118px;

    min-width: 118px;

    border-radius: 30px;

    display: flex;

    align-items: center;

    justify-content: center;

    background: rgba(255,255,255,0.15);

    border: 2px solid rgba(255,255,255,0.30);

    box-shadow:
        0 12px 30px
        rgba(0,0,0,0.18);

    font-size: 38px;

    font-weight: 850;

}


/* =========================================================
   PROFILE INFORMATION
   ========================================================= */

.portfolio-profile-info {

    position: relative;

    z-index: 2;

}


.portfolio-small-label {

    font-size: 11px;

    font-weight: 800;

    letter-spacing: 2px;

    opacity: 0.78;

    margin-bottom: 7px;

}


.portfolio-profile-info h2 {

    margin: 0;

    font-size: 36px;

    line-height: 1.15;

    font-weight: 850;

}


.portfolio-role {

    margin: 8px 0 14px;

    font-size: 17px;

    opacity: 0.88;

}


.portfolio-contact {

    display: flex;

    align-items: center;

    gap: 8px;

    margin-top: 6px;

    font-size: 14px;

    opacity: 0.85;

}


.portfolio-social {

    display: flex;

    flex-wrap: wrap;

    gap: 9px;

    margin-top: 17px;

}


.portfolio-social a {

    color: #ffffff;

    text-decoration: none;

    font-size: 13px;

    font-weight: 800;

    padding: 8px 13px;

    border-radius: 9px;

    background: rgba(255,255,255,0.13);

    border: 1px solid rgba(255,255,255,0.20);

}


.portfolio-social a:hover {

    background: rgba(255,255,255,0.23);

}


/* =========================================================
   CONTENT CARDS
   ========================================================= */

.portfolio-content-card {

    background: #ffffff;

    border: 1px solid #e7e3ef;

    border-radius: 22px;

    padding: 28px 30px;

    margin-bottom: 20px;

    box-shadow:
        0 8px 25px
        rgba(30, 20, 70, 0.05);

}


/* =========================================================
   CARD HEADING
   ========================================================= */

.content-card-heading {

    display: flex;

    align-items: center;

    gap: 13px;

    margin-bottom: 20px;

}


.content-icon {

    width: 45px;

    height: 45px;

    min-width: 45px;

    display: flex;

    align-items: center;

    justify-content: center;

    border-radius: 13px;

    background: #f1eaff;

    color: #6d28d9;

    font-size: 18px;

}


.content-label {

    color: #7c3aed;

    font-size: 10px;

    font-weight: 800;

    letter-spacing: 1.5px;

    margin-bottom: 3px;

}


.content-card-heading h2 {

    margin: 0;

    color: #111827;

    font-size: 22px;

    font-weight: 800;

}


/* =========================================================
   DESCRIPTION
   ========================================================= */

.portfolio-description {

    color: #59657c;

    font-size: 15px;

    line-height: 1.85;

}


/* =========================================================
   SKILLS
   ========================================================= */

.skills-container {

    display: flex;

    flex-wrap: wrap;

    gap: 10px;

}


.skill-pill {

    display: inline-flex;

    align-items: center;

    padding: 9px 15px;

    border-radius: 999px;

    background: #f3edff;

    color: #5b21b6;

    border: 1px solid #e4d8ff;

    font-size: 13px;

    font-weight: 800;

}


/* =========================================================
   EMPTY PORTFOLIO
   ========================================================= */

.portfolio-empty-card {

    text-align: center;

    padding: 60px 30px;

    background: #ffffff;

    border: 1px dashed #cfc4e8;

    border-radius: 24px;

    box-shadow:
        0 8px 25px
        rgba(30, 20, 70, 0.04);

}


.empty-icon {

    width: 70px;

    height: 70px;

    margin: 0 auto 18px;

    display: flex;

    align-items: center;

    justify-content: center;

    border-radius: 20px;

    background: #f1eaff;

    color: #6d28d9;

    font-size: 28px;

}


.portfolio-empty-card h2 {

    margin: 0 0 10px;

    color: #111827;

    font-size: 25px;

}


.portfolio-empty-card p {

    max-width: 650px;

    margin: 0 auto 25px;

    color: #74809a;

    line-height: 1.7;

}


/* =========================================================
   BOTTOM ACTIONS
   ========================================================= */

.portfolio-bottom-actions {

    display: flex;

    justify-content: space-between;

    align-items: center;

    gap: 15px;

    padding-top: 10px;

}


.portfolio-bottom-link {

    display: inline-flex;

    align-items: center;

    padding: 11px 16px;

    border-radius: 11px;

    text-decoration: none;

    color: #667085;

    font-size: 14px;

    font-weight: 800;

}


.portfolio-bottom-link:hover {

    background: #f3f0fa;

}


.portfolio-bottom-link.primary {

    color: #6d28d9;

}


/* =========================================================
   MOBILE DESIGN
   ========================================================= */

@media (max-width: 800px) {

    .portfolio-view-page {

        padding: 28px 18px 50px;

    }


    .portfolio-topbar {

        flex-direction: column;

        align-items: flex-start;

    }


    .portfolio-heading h1 {

        font-size: 34px;

    }


    .portfolio-profile-card {

        flex-direction: column;

        align-items: flex-start;

        padding: 30px 24px;

    }


    .portfolio-profile-info h2 {

        font-size: 29px;

    }


    .portfolio-content-card {

        padding: 23px 20px;

    }


    .portfolio-bottom-actions {

        flex-direction: column;

        align-items: stretch;

    }

}


/* =========================================================
   SMALL MOBILE
   ========================================================= */

@media (max-width: 480px) {

    .portfolio-actions {

        width: 100%;

    }


    .portfolio-actions .portfolio-button {

        flex: 1;

    }


    .portfolio-profile-card {

        text-align: left;

    }


    .portfolio-avatar {

        width: 95px;

        height: 95px;

        min-width: 95px;

        border-radius: 25px;

    }

}

</style>


<?php

// =========================================================
// LOAD COMMON FOOTER
// =========================================================

// Load the website footer.
require_once "includes/footer.php";

?>