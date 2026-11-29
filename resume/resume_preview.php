<?php

// =========================================================
// SMART PORTFOLIO
// RESUME PREVIEW
// =========================================================

// Start the PHP session.
session_start();


// =========================================================
// LOGIN PROTECTION
// =========================================================

// Check whether the user is logged in.
if (!isset($_SESSION['user_id'])) {

    // Redirect the user to the login page.
    header("Location: ../auth/login.php");

    // Stop execution.
    exit();
}


// =========================================================
// DATABASE CONNECTION
// =========================================================

// Load the database connection.
require_once "../config/database.php";


// Get the logged-in user's ID.
$user_id = $_SESSION['user_id'];


// =========================================================
// GET RESUME ID
// =========================================================

// Read the resume ID from the URL.
$resume_id = intval($_GET['id'] ?? 0);


// Check whether the resume ID is valid.
if ($resume_id <= 0) {

    // Redirect to the resumes page.
    header("Location: my_resumes.php");

    // Stop execution.
    exit();
}


// =========================================================
// GET RESUME
// =========================================================

// SQL query to get the selected resume.
$sql = "
    SELECT *
    FROM resumes
    WHERE id = ?
    AND user_id = ?
    LIMIT 1
";


// Prepare the SQL query.
$stmt = $conn->prepare($sql);


// Check whether the query was prepared successfully.
if (!$stmt) {

    // Display the database error.
    die(
        "Database error: " .
        htmlspecialchars($conn->error)
    );
}


// Bind resume ID and user ID.
$stmt->bind_param(
    "ii",
    $resume_id,
    $user_id
);


// Execute the query.
$stmt->execute();


// Get the query result.
$result = $stmt->get_result();


// Check whether the resume exists.
if ($result->num_rows === 0) {

    // Close the statement.
    $stmt->close();

    // Display an error.
    die("Resume not found.");
}


// Get resume information.
$resume = $result->fetch_assoc();


// Close the statement.
$stmt->close();


// =========================================================
// GET USER INFORMATION
// =========================================================

// Set a default name.
$user_name = "Your Name";


// Try to get the name from the session.
if (!empty($_SESSION['user_name'])) {

    $user_name = $_SESSION['user_name'];


// Try another session variable.
} elseif (!empty($_SESSION['name'])) {

    $user_name = $_SESSION['name'];


// Try username.
} elseif (!empty($_SESSION['username'])) {

    $user_name = $_SESSION['username'];
}


// =========================================================
// GET USER EMAIL
// =========================================================

// Set a default email.
$user_email = "";


// SQL query to get the user's name and email.
$user_sql = "
    SELECT name, email
    FROM users
    WHERE id = ?
    LIMIT 1
";


// Prepare the user query.
$user_stmt = $conn->prepare($user_sql);


// Check whether the query was prepared.
if ($user_stmt) {

    // Bind user ID.
    $user_stmt->bind_param(
        "i",
        $user_id
    );

    // Execute the query.
    $user_stmt->execute();

    // Get the result.
    $user_result = $user_stmt->get_result();

    // Check whether user data exists.
    if ($user_result->num_rows > 0) {

        // Get user data.
        $user_data = $user_result->fetch_assoc();

        // Use database name if available.
        if (!empty($user_data['name'])) {

            $user_name = $user_data['name'];
        }

        // Get email.
        if (!empty($user_data['email'])) {

            $user_email = $user_data['email'];
        }
    }

    // Close the statement.
    $user_stmt->close();
}


// =========================================================
// HTML ESCAPE FUNCTION
// =========================================================

// Safely escape text before displaying it.
function e($value)
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        "UTF-8"
    );
}


// =========================================================
// URL HELPER
// =========================================================

// Convert normal URLs into complete HTTPS URLs.
function make_url($url)
{
    // Remove unnecessary spaces.
    $url = trim((string) $url);

    // Return empty value when no URL exists.
    if ($url === "") {

        return "";
    }

    // Convert the URL to lowercase for checking.
    $lower_url = strtolower($url);

    // Check whether the URL already contains a protocol.
    if (
        str_starts_with($lower_url, "http://") ||
        str_starts_with($lower_url, "https://")
    ) {

        return $url;
    }

    // Add HTTPS.
    return "https://" . $url;
}


// =========================================================
// BASIC RESUME INFORMATION
// =========================================================

// Get resume headline.
$headline = trim(
    $resume['headline'] ?? ""
);


// Get resume summary.
$summary = trim(
    $resume['summary'] ?? ""
);


// Get phone number.
$phone = trim(
    $resume['phone'] ?? ""
);


// Get location.
$location = trim(
    $resume['location'] ?? ""
);


// Get LinkedIn URL.
$linkedin = trim(
    $resume['linkedin'] ?? ""
);


// Get GitHub URL.
$github = trim(
    $resume['github'] ?? ""
);


// Get portfolio URL.
$portfolio_url = trim(
    $resume['portfolio_url'] ?? ""
);


// Get creation date.
$created_at = $resume['created_at'] ?? "";


// =========================================================
// READ JSON RESUME DATA
// =========================================================

// Create an empty resume data array.
$resume_data = [];


// Check whether JSON resume data exists.
if (!empty($resume['resume_data'])) {

    // Decode the JSON data.
    $decoded_data = json_decode(
        $resume['resume_data'],
        true
    );

    // Make sure the decoded data is an array.
    if (is_array($decoded_data)) {

        $resume_data = $decoded_data;
    }
}


// =========================================================
// GET JSON DATA
// =========================================================

// Get resume title.
$resume_title = trim(
    $resume_data['resume_title'] ?? ""
);


// Get professional title.
$professional_title = trim(
    $resume_data['professional_title'] ?? ""
);


// Get website.
$website = trim(
    $resume_data['website'] ?? ""
);


// Get skills.
$skills = $resume_data['skills'] ?? "";


// Get education.
$education = $resume_data['education'] ?? [];


// Get experience.
$experience = $resume_data['experience'] ?? [];


// Get projects.
$projects = $resume_data['projects'] ?? [];


// Get certifications.
$certifications = $resume_data['certifications'] ?? [];


// Get achievements.
$achievements = $resume_data['achievements'] ?? [];


// =========================================================
// REMOVE DEFAULT "PROFESSIONAL RESUME" TITLE
// =========================================================

// Check whether the title is the default title.
if (
    strtolower(trim($resume_title)) === "professional resume"
) {

    // Hide the default title.
    $resume_title = "";
}


// =========================================================
// FALLBACK HEADLINE
// =========================================================

// If database headline is empty,
// use professional title from JSON.
if ($headline === "") {

    $headline = $professional_title;
}


// =========================================================
// NORMALIZE REPEATING DATA
// =========================================================

// Make sure education is an array.
if (!is_array($education)) {

    $education = [];
}


// Make sure experience is an array.
if (!is_array($experience)) {

    $experience = [];
}


// Make sure projects is an array.
if (!is_array($projects)) {

    $projects = [];
}


// Make sure certifications are an array.
if (!is_array($certifications)) {

    $certifications = [];
}


// Make sure achievements are an array.
if (!is_array($achievements)) {

    $achievements = [];
}


// =========================================================
// SKILLS
// =========================================================

// Create an empty skill list.
$skill_list = [];


// Check whether skills are already an array.
if (is_array($skills)) {

    $skill_list = $skills;


// Otherwise convert the comma-separated string.
} elseif (is_string($skills)) {

    $skill_list = explode(
        ",",
        $skills
    );
}


// Clean skill values.
$skill_list = array_values(
    array_filter(
        array_map(
            "trim",
            $skill_list
        ),
        function ($skill) {

            return $skill !== "";
        }
    )
);


// =========================================================
// CREATED DATE
// =========================================================

// Set an empty created date.
$created_date = "";


// Check whether created date exists.
if (!empty($created_at)) {

    // Convert date into timestamp.
    $timestamp = strtotime($created_at);

    // Check timestamp.
    if ($timestamp !== false) {

        // Format the date.
        $created_date = date(
            "F d, Y",
            $timestamp
        );
    }
}


// =========================================================
// PREPARE URLS
// =========================================================

// Prepare LinkedIn URL.
$linkedin_url = make_url(
    $linkedin
);


// Prepare GitHub URL.
$github_url = make_url(
    $github
);


// Prepare portfolio URL.
$portfolio_link = make_url(
    $portfolio_url
);


// Prepare website URL.
$website_url = make_url(
    $website
);

?>

<!DOCTYPE html>

<html lang="en">

<head>

    <!-- Character encoding. -->
    <meta charset="UTF-8">

    <!-- Responsive viewport. -->
    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <!-- Browser title. -->
    <title>
        <?php
        echo e(
            $user_name . " - Resume"
        );
        ?>
    </title>

    <!-- Resume stylesheet. -->
    <link
        rel="stylesheet"
        href="resume_preview.css?v=30"
    >

</head>


<body>


<!-- =========================================================
     MAIN PREVIEW PAGE
     ========================================================= -->

<div class="resume-preview-page">


    <!-- =====================================================
         TOP ACTION BAR
         ===================================================== -->

    <div class="preview-actions">


        <!-- Back button. -->

        <div class="preview-actions-left">

            <a
                href="my_resumes.php"
                class="preview-button preview-button-secondary"
            >
                ← My Resumes
            </a>

        </div>


        <!-- Edit and download buttons. -->

        <div class="preview-actions-right">

            <a
                href="edit_resume.php?id=<?php echo $resume_id; ?>"
                class="preview-button preview-button-secondary"
            >
                Edit Resume
            </a>


            <a
                href="download_resume.php?id=<?php echo $resume_id; ?>"
                class="preview-button preview-button-primary"
            >
                ↓ Download / Print
            </a>

        </div>

    </div>


    <!-- =====================================================
         RESUME PAPER
         ===================================================== -->

    <main class="resume-paper">


        <!-- =================================================
             HEADER
             ================================================= -->

        <header class="resume-header">


            <!-- Custom resume title.
                 Default "Professional Resume" is hidden. -->

            <?php if ($resume_title !== ""): ?>

                <div class="resume-title-small">

                    <?php echo e($resume_title); ?>

                </div>

            <?php endif; ?>


            <!-- Candidate name. -->

            <h1>

                <?php echo e($user_name); ?>

            </h1>


            <!-- Professional title. -->

            <?php if ($headline !== ""): ?>

                <h2>

                    <?php echo e($headline); ?>

                </h2>

            <?php endif; ?>


            <!-- =================================================
                 CONTACT INFORMATION
                 ================================================= -->

            <div class="contact-information">


                <!-- Email. -->

                <?php if ($user_email !== ""): ?>

                    <span class="contact-item">

                        <span class="contact-icon">
                            @
                        </span>

                        <?php echo e($user_email); ?>

                    </span>

                <?php endif; ?>


                <!-- Phone. -->

                <?php if ($phone !== ""): ?>

                    <span class="contact-item">

                        <span class="contact-icon">
                            ☎
                        </span>

                        <?php echo e($phone); ?>

                    </span>

                <?php endif; ?>


                <!-- Location. -->

                <?php if ($location !== ""): ?>

                    <span class="contact-item">

                        <span class="contact-icon">
                            ●
                        </span>

                        <?php echo e($location); ?>

                    </span>

                <?php endif; ?>


                <!-- Website. -->

                <?php if ($website_url !== ""): ?>

                    <a
                        href="<?php echo e($website_url); ?>"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="contact-item contact-link"
                    >

                        <span class="contact-icon">
                            ↗
                        </span>

                        Website

                    </a>

                <?php endif; ?>


                <!-- LinkedIn. -->

                <?php if ($linkedin_url !== ""): ?>

                    <a
                        href="<?php echo e($linkedin_url); ?>"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="contact-item contact-link"
                    >

                        <span class="contact-icon">
                            in
                        </span>

                        LinkedIn

                    </a>

                <?php endif; ?>


                <!-- GitHub. -->

                <?php if ($github_url !== ""): ?>

                    <a
                        href="<?php echo e($github_url); ?>"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="contact-item contact-link"
                    >

                        <span class="contact-icon">
                            GH
                        </span>

                        GitHub

                    </a>

                <?php endif; ?>


                <!-- Portfolio. -->

                <?php if ($portfolio_link !== ""): ?>

                    <a
                        href="<?php echo e($portfolio_link); ?>"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="contact-item contact-link"
                    >

                        <span class="contact-icon">
                            ↗
                        </span>

                        Portfolio

                    </a>

                <?php endif; ?>


            </div>

        </header>


        <!-- =================================================
             PROFESSIONAL SUMMARY
             ================================================= -->

        <?php if ($summary !== ""): ?>

            <section class="resume-section">

                <div class="section-title">

                    <span class="section-line"></span>

                    <h3>
                        PROFESSIONAL SUMMARY
                    </h3>

                </div>


                <p class="summary-text">

                    <?php
                    echo nl2br(
                        e($summary)
                    );
                    ?>

                </p>

            </section>

        <?php endif; ?>


        <!-- =================================================
             SKILLS
             ================================================= -->

        <?php if (!empty($skill_list)): ?>

            <section class="resume-section">

                <div class="section-title">

                    <span class="section-line"></span>

                    <h3>
                        SKILLS
                    </h3>

                </div>


                <div class="skills-list">

                    <?php foreach ($skill_list as $skill): ?>

                        <span class="skill-badge">

                            <?php echo e($skill); ?>

                        </span>

                    <?php endforeach; ?>

                </div>

            </section>

        <?php endif; ?>


        <!-- =================================================
             EDUCATION
             ================================================= -->

        <?php if (!empty($education)): ?>

            <section class="resume-section">

                <div class="section-title">

                    <span class="section-line"></span>

                    <h3>
                        EDUCATION
                    </h3>

                </div>


                <?php foreach ($education as $edu): ?>

                    <?php

                    // Ignore invalid education items.
                    if (!is_array($edu)) {
                        continue;
                    }

                    // Get degree.
                    $degree = trim(
                        $edu['degree'] ?? ""
                    );

                    // Get institution.
                    $institution = trim(
                        $edu['institution'] ?? ""
                    );

                    // Get location.
                    $edu_location = trim(
                        $edu['location'] ?? ""
                    );

                    // Get dates.
                    $edu_dates = trim(
                        $edu['dates'] ?? ""
                    );

                    // Get description.
                    $edu_description = trim(
                        $edu['description'] ?? ""
                    );

                    ?>

                    <div class="resume-item">

                        <div class="resume-item-top">

                            <div>

                                <?php if ($degree !== ""): ?>

                                    <h4 class="resume-item-title">

                                        <?php echo e($degree); ?>

                                    </h4>

                                <?php endif; ?>


                                <?php if ($institution !== ""): ?>

                                    <div class="resume-item-subtitle">

                                        <?php echo e($institution); ?>

                                    </div>

                                <?php endif; ?>


                                <?php if ($edu_location !== ""): ?>

                                    <div class="resume-item-location">

                                        <?php echo e($edu_location); ?>

                                    </div>

                                <?php endif; ?>

                            </div>


                            <?php if ($edu_dates !== ""): ?>

                                <div class="resume-item-date">

                                    <?php echo e($edu_dates); ?>

                                </div>

                            <?php endif; ?>

                        </div>


                        <?php if ($edu_description !== ""): ?>

                            <div class="resume-item-description">

                                <?php
                                echo nl2br(
                                    e($edu_description)
                                );
                                ?>

                            </div>

                        <?php endif; ?>

                    </div>

                <?php endforeach; ?>

            </section>

        <?php endif; ?>


        <!-- =================================================
             WORK EXPERIENCE
             ================================================= -->

        <?php if (!empty($experience)): ?>

            <section class="resume-section">

                <div class="section-title">

                    <span class="section-line"></span>

                    <h3>
                        WORK EXPERIENCE
                    </h3>

                </div>


                <?php foreach ($experience as $exp): ?>

                    <?php

                    // Ignore invalid experience items.
                    if (!is_array($exp)) {
                        continue;
                    }

                    // Get job title.
                    $job_title = trim(
                        $exp['job_title'] ?? ""
                    );

                    // Get company.
                    $company = trim(
                        $exp['company'] ?? ""
                    );

                    // Get location.
                    $exp_location = trim(
                        $exp['location'] ?? ""
                    );

                    // Get dates.
                    $exp_dates = trim(
                        $exp['dates'] ?? ""
                    );

                    // Get description.
                    $exp_description = trim(
                        $exp['description'] ?? ""
                    );

                    ?>

                    <div class="resume-item">

                        <div class="resume-item-top">

                            <div>

                                <?php if ($job_title !== ""): ?>

                                    <h4 class="resume-item-title">

                                        <?php echo e($job_title); ?>

                                    </h4>

                                <?php endif; ?>


                                <?php if ($company !== ""): ?>

                                    <div class="resume-item-subtitle">

                                        <?php echo e($company); ?>

                                    </div>

                                <?php endif; ?>


                                <?php if ($exp_location !== ""): ?>

                                    <div class="resume-item-location">

                                        <?php echo e($exp_location); ?>

                                    </div>

                                <?php endif; ?>

                            </div>


                            <?php if ($exp_dates !== ""): ?>

                                <div class="resume-item-date">

                                    <?php echo e($exp_dates); ?>

                                </div>

                            <?php endif; ?>

                        </div>


                        <?php if ($exp_description !== ""): ?>

                            <div class="resume-item-description">

                                <?php
                                echo nl2br(
                                    e($exp_description)
                                );
                                ?>

                            </div>

                        <?php endif; ?>

                    </div>

                <?php endforeach; ?>

            </section>

        <?php endif; ?>


        <!-- =================================================
             PROJECTS
             ================================================= -->

        <?php if (!empty($projects)): ?>

            <section class="resume-section">

                <div class="section-title">

                    <span class="section-line"></span>

                    <h3>
                        PROJECTS
                    </h3>

                </div>


                <?php foreach ($projects as $project): ?>

                    <?php

                    // Ignore invalid project items.
                    if (!is_array($project)) {
                        continue;
                    }

                    // Get project name.
                    $project_name = trim(
                        $project['name'] ?? ""
                    );

                    // Get technologies.
                    $technologies = trim(
                        $project['technologies'] ?? ""
                    );

                    // Get project URL.
                    $project_url = trim(
                        $project['url'] ?? ""
                    );

                    // Get project date.
                    $project_date = trim(
                        $project['date'] ?? ""
                    );

                    // Get project description.
                    $project_description = trim(
                        $project['description'] ?? ""
                    );

                    // Prepare project URL.
                    $project_link = make_url(
                        $project_url
                    );

                    ?>

                    <div class="resume-item">

                        <div class="resume-item-top">

                            <div>

                                <?php if ($project_name !== ""): ?>

                                    <h4 class="resume-item-title">

                                        <?php echo e($project_name); ?>

                                    </h4>

                                <?php endif; ?>

                            </div>


                            <?php if ($project_date !== ""): ?>

                                <div class="resume-item-date">

                                    <?php echo e($project_date); ?>

                                </div>

                            <?php endif; ?>

                        </div>


                        <?php if ($technologies !== ""): ?>

                            <div class="resume-technologies">

                                <strong>
                                    Technologies:
                                </strong>

                                <?php echo e($technologies); ?>

                            </div>

                        <?php endif; ?>


                        <?php if ($project_description !== ""): ?>

                            <div class="resume-item-description">

                                <?php
                                echo nl2br(
                                    e($project_description)
                                );
                                ?>

                            </div>

                        <?php endif; ?>


                        <?php if ($project_link !== ""): ?>

                            <a
                                href="<?php echo e($project_link); ?>"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="resume-item-link"
                            >

                                View Project →

                            </a>

                        <?php endif; ?>

                    </div>

                <?php endforeach; ?>

            </section>

        <?php endif; ?>


        <!-- =================================================
             CERTIFICATIONS
             ================================================= -->

        <?php if (!empty($certifications)): ?>

            <section class="resume-section">

                <div class="section-title">

                    <span class="section-line"></span>

                    <h3>
                        CERTIFICATIONS
                    </h3>

                </div>


                <?php foreach ($certifications as $cert): ?>

                    <?php

                    // Ignore invalid certification items.
                    if (!is_array($cert)) {
                        continue;
                    }

                    // Get certification name.
                    $cert_name = trim(
                        $cert['name'] ?? ""
                    );

                    // Get organization.
                    $organization = trim(
                        $cert['organization'] ?? ""
                    );

                    // Get date.
                    $cert_date = trim(
                        $cert['date'] ?? ""
                    );

                    // Get credential URL.
                    $credential_url = trim(
                        $cert['url'] ?? ""
                    );

                    // Prepare credential URL.
                    $credential_link = make_url(
                        $credential_url
                    );

                    ?>

                    <div class="resume-item">

                        <div class="resume-item-top">

                            <div>

                                <?php if ($cert_name !== ""): ?>

                                    <h4 class="resume-item-title">

                                        <?php echo e($cert_name); ?>

                                    </h4>

                                <?php endif; ?>


                                <?php if ($organization !== ""): ?>

                                    <div class="resume-item-subtitle">

                                        <?php echo e($organization); ?>

                                    </div>

                                <?php endif; ?>

                            </div>


                            <?php if ($cert_date !== ""): ?>

                                <div class="resume-item-date">

                                    <?php echo e($cert_date); ?>

                                </div>

                            <?php endif; ?>

                        </div>


                        <?php if ($credential_link !== ""): ?>

                            <a
                                href="<?php echo e($credential_link); ?>"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="resume-item-link"
                            >

                                View Credential →

                            </a>

                        <?php endif; ?>

                    </div>

                <?php endforeach; ?>

            </section>

        <?php endif; ?>


        <!-- =================================================
             ACHIEVEMENTS
             ================================================= -->

        <?php if (!empty($achievements)): ?>

            <section class="resume-section">

                <div class="section-title">

                    <span class="section-line"></span>

                    <h3>
                        ACHIEVEMENTS
                    </h3>

                </div>


                <?php foreach ($achievements as $achievement): ?>

                    <?php

                    // Ignore invalid achievement items.
                    if (!is_array($achievement)) {
                        continue;
                    }

                    // Get achievement title.
                    $achievement_title = trim(
                        $achievement['title'] ?? ""
                    );

                    // Get organization.
                    $achievement_org = trim(
                        $achievement['organization'] ?? ""
                    );

                    // Get description.
                    $achievement_description = trim(
                        $achievement['description'] ?? ""
                    );

                    ?>

                    <div class="resume-item">

                        <?php if ($achievement_title !== ""): ?>

                            <h4 class="resume-item-title">

                                <?php echo e($achievement_title); ?>

                            </h4>

                        <?php endif; ?>


                        <?php if ($achievement_org !== ""): ?>

                            <div class="resume-item-subtitle">

                                <?php echo e($achievement_org); ?>

                            </div>

                        <?php endif; ?>


                        <?php if ($achievement_description !== ""): ?>

                            <div class="resume-item-description">

                                <?php
                                echo nl2br(
                                    e($achievement_description)
                                );
                                ?>

                            </div>

                        <?php endif; ?>

                    </div>

                <?php endforeach; ?>

            </section>

        <?php endif; ?>


        <!-- =================================================
             FOOTER
             ================================================= -->

        <footer class="resume-footer">

            <div>

                <span class="footer-brand">
                    SMART PORTFOLIO
                </span>

                <span class="footer-divider">
                    |
                </span>

                Resume

            </div>


            <?php if ($created_date !== ""): ?>

                <div>

                    Created
                    <?php echo e($created_date); ?>

                </div>

            <?php endif; ?>

        </footer>


    </main>


</div>


</body>

</html>