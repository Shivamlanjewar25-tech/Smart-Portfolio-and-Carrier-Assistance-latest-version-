<?php

// =========================================================
// SMART PORTFOLIO
// PROFESSIONAL RESUME PREVIEW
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
$user_id = (int) $_SESSION['user_id'];


// =========================================================
// GET RESUME ID
// =========================================================

// Read the resume ID from the URL.
//
// Example:
// resume_preview.php?id=1
//
$resume_id = (int) ($_GET['id'] ?? 0);


// Check whether the resume ID is valid.
if ($resume_id <= 0) {

    // Redirect to the resumes page.
    header("Location: my_resumes.php");

    // Stop execution.
    exit();
}


// =========================================================
// HELPER FUNCTION
// =========================================================

// Safely escape text before displaying it in HTML.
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

// Convert a URL without a protocol into an HTTPS URL.
function make_url($url)
{
    // Remove unnecessary spaces.
    $url = trim((string) $url);

    // Return empty value when no URL exists.
    if ($url === "") {

        return "";
    }

    // Convert the URL to lowercase for protocol checking.
    $lower_url = strtolower($url);

    // Return the URL unchanged if it already has a protocol.
    if (
        str_starts_with($lower_url, "http://") ||
        str_starts_with($lower_url, "https://")
    ) {

        return $url;
    }

    // Add HTTPS automatically.
    return "https://" . $url;
}


// =========================================================
// GET RESUME
// =========================================================

// Select only the resume belonging to the logged-in user.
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

    // Stop and show a safe database error.
    die(
        "Database error: " .
        e($conn->error)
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


// Get query result.
$result = $stmt->get_result();


// Check whether the resume exists.
if ($result->num_rows === 0) {

    // Close the statement.
    $stmt->close();

    // Show error.
    die("Resume not found.");
}


// Get resume data.
$resume = $result->fetch_assoc();


// Close statement.
$stmt->close();


// =========================================================
// GET USER INFORMATION
// =========================================================

// Default user name.
$user_name = "Your Name";


// Default email.
$user_email = "";


// Get user information from database.
$user_sql = "
    SELECT name, email
    FROM users
    WHERE id = ?
    LIMIT 1
";


// Prepare user query.
$user_stmt = $conn->prepare($user_sql);


// Check whether query preparation worked.
if ($user_stmt) {

    // Bind user ID.
    $user_stmt->bind_param(
        "i",
        $user_id
    );

    // Execute query.
    $user_stmt->execute();

    // Get result.
    $user_result = $user_stmt->get_result();

    // Check whether user exists.
    if ($user_result->num_rows > 0) {

        // Get user information.
        $user_data = $user_result->fetch_assoc();

        // Use database name when available.
        if (!empty($user_data['name'])) {

            $user_name = trim(
                $user_data['name']
            );
        }

        // Use database email when available.
        if (!empty($user_data['email'])) {

            $user_email = trim(
                $user_data['email']
            );
        }
    }

    // Close user statement.
    $user_stmt->close();
}


// =========================================================
// SESSION NAME FALLBACK
// =========================================================

// If database name was not available,
// try the session values.
if ($user_name === "Your Name") {

    // Try session user_name.
    if (!empty($_SESSION['user_name'])) {

        $user_name = trim(
            $_SESSION['user_name']
        );

    // Try session name.
    } elseif (!empty($_SESSION['name'])) {

        $user_name = trim(
            $_SESSION['name']
        );

    // Try session username.
    } elseif (!empty($_SESSION['username'])) {

        $user_name = trim(
            $_SESSION['username']
        );
    }
}


// =========================================================
// BASIC RESUME INFORMATION
// =========================================================

// Professional headline.
$headline = trim(
    $resume['headline'] ?? ""
);


// Professional summary.
$summary = trim(
    $resume['summary'] ?? ""
);


// Phone number.
$phone = trim(
    $resume['phone'] ?? ""
);


// Location.
$location = trim(
    $resume['location'] ?? ""
);


// LinkedIn URL.
$linkedin = trim(
    $resume['linkedin'] ?? ""
);


// GitHub URL.
$github = trim(
    $resume['github'] ?? ""
);


// Portfolio URL.
$portfolio_url = trim(
    $resume['portfolio_url'] ?? ""
);


// Resume creation date.
$created_at = $resume['created_at'] ?? "";


// =========================================================
// READ RESUME JSON
// =========================================================

// Start with an empty array.
$resume_data = [];


// Check whether resume JSON exists.
if (!empty($resume['resume_data'])) {

    // Decode JSON into PHP array.
    $decoded_data = json_decode(
        $resume['resume_data'],
        true
    );

    // Make sure decoded data is an array.
    if (is_array($decoded_data)) {

        $resume_data = $decoded_data;
    }
}


// =========================================================
// GET JSON DATA
// =========================================================

// Resume title.
$resume_title = trim(
    $resume_data['resume_title'] ?? ""
);


// Professional title from JSON.
$professional_title = trim(
    $resume_data['professional_title'] ?? ""
);


// Website.
$website = trim(
    $resume_data['website'] ?? ""
);


// Skills.
$skills = $resume_data['skills'] ?? "";


// Education.
$education = $resume_data['education'] ?? [];


// Experience.
$experience = $resume_data['experience'] ?? [];


// Projects.
$projects = $resume_data['projects'] ?? [];


// Certifications.
$certifications = $resume_data['certifications'] ?? [];


// Achievements.
$achievements = $resume_data['achievements'] ?? [];


// =========================================================
// FALLBACK HEADLINE
// =========================================================

// If database headline is empty,
// use professional title from JSON.
if ($headline === "") {

    $headline = $professional_title;
}


// =========================================================
// NORMALIZE ARRAY DATA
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


// Make sure certifications is an array.
if (!is_array($certifications)) {

    $certifications = [];
}


// Make sure achievements is an array.
if (!is_array($achievements)) {

    $achievements = [];
}


// =========================================================
// NORMALIZE SKILLS
// =========================================================

// Start with empty skill list.
$skill_list = [];


// Check whether skills are already an array.
if (is_array($skills)) {

    $skill_list = $skills;


// Otherwise handle comma-separated skills.
} elseif (is_string($skills)) {

    $skill_list = explode(
        ",",
        $skills
    );
}


// Clean skills.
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
// PREPARE URLS
// =========================================================

// LinkedIn URL.
$linkedin_url = make_url(
    $linkedin
);


// GitHub URL.
$github_url = make_url(
    $github
);


// Portfolio URL.
$portfolio_link = make_url(
    $portfolio_url
);


// Website URL.
$website_url = make_url(
    $website
);


// =========================================================
// CREATE FORMATTED DATE
// =========================================================

// Default formatted date.
$created_date = "";


// Check whether creation date exists.
if (!empty($created_at)) {

    // Convert database date to timestamp.
    $timestamp = strtotime($created_at);

    // Check conversion.
    if ($timestamp !== false) {

        // Format date.
        $created_date = date(
            "F d, Y",
            $timestamp
        );
    }
}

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


    <!-- Dynamic resume title. -->
    <title>
        <?php

        echo e(
            $resume_title !== ""
                ? $resume_title
                : $user_name . " - Resume"
        );

        ?>
    </title>


    <!-- Main resume stylesheet. -->
    <link
        rel="stylesheet"
        href="resume_preview.css?v=30"
    >

</head>


<body>


<!-- =========================================================
     PREVIEW PAGE
     ========================================================= -->

<div class="resume-preview-page">


    <!-- =====================================================
         ACTION BAR
         ===================================================== -->

    <div class="preview-actions">


        <!-- Left actions. -->

        <div class="preview-actions-left">

            <a
                href="my_resumes.php"
                class="preview-button preview-button-secondary"
            >
                ← My Resumes
            </a>

        </div>


        <!-- Right actions. -->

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
                Download / Print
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


            <!-- Optional resume title. -->

            <?php if ($resume_title !== ""): ?>

                <div class="resume-title-small">

                    <?php echo e($resume_title); ?>

                </div>

            <?php endif; ?>


            <!-- Small professional label. -->

            <div class="resume-label">
                PROFESSIONAL RESUME
            </div>


            <!-- Candidate name. -->

            <h1>
                <?php echo e($user_name); ?>
            </h1>


            <!-- Professional headline. -->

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
             EXPERIENCE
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

                    // Skip invalid experience items.
                    if (!is_array($exp)) {
                        continue;
                    }

                    // Job title.
                    $job_title = trim(
                        $exp['job_title'] ?? ""
                    );

                    // Company.
                    $company = trim(
                        $exp['company'] ?? ""
                    );

                    // Location.
                    $exp_location = trim(
                        $exp['location'] ?? ""
                    );

                    // Dates.
                    $exp_dates = trim(
                        $exp['dates'] ?? ""
                    );

                    // Description.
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

                    // Skip invalid project items.
                    if (!is_array($project)) {
                        continue;
                    }

                    // Project name.
                    $project_name = trim(
                        $project['name'] ?? ""
                    );

                    // Technologies.
                    $technologies = trim(
                        $project['technologies'] ?? ""
                    );

                    // Project URL.
                    $project_url = trim(
                        $project['url'] ?? ""
                    );

                    // Project date.
                    $project_date = trim(
                        $project['date'] ?? ""
                    );

                    // Description.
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

                    // Skip invalid education items.
                    if (!is_array($edu)) {
                        continue;
                    }

                    // Degree.
                    $degree = trim(
                        $edu['degree'] ?? ""
                    );

                    // Institution.
                    $institution = trim(
                        $edu['institution'] ?? ""
                    );

                    // Location.
                    $edu_location = trim(
                        $edu['location'] ?? ""
                    );

                    // Dates.
                    $edu_dates = trim(
                        $edu['dates'] ?? ""
                    );

                    // Description.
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

                    // Skip invalid certification items.
                    if (!is_array($cert)) {
                        continue;
                    }

                    // Certification name.
                    $cert_name = trim(
                        $cert['name'] ?? ""
                    );

                    // Organization.
                    $organization = trim(
                        $cert['organization'] ?? ""
                    );

                    // Certification date.
                    $cert_date = trim(
                        $cert['date'] ?? ""
                    );

                    // Credential URL.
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

                    // Skip invalid achievement items.
                    if (!is_array($achievement)) {
                        continue;
                    }

                    // Achievement title.
                    $achievement_title = trim(
                        $achievement['title'] ?? ""
                    );

                    // Organization.
                    $achievement_org = trim(
                        $achievement['organization'] ?? ""
                    );

                    // Description.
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
             RESUME FOOTER
             ================================================= -->

        <footer class="resume-footer">


            <div>
                <?php echo e($user_name); ?> — Resume
            </div>


            <?php if ($created_date !== ""): ?>

                <div>
                    Created <?php echo e($created_date); ?>
                </div>

            <?php endif; ?>


        </footer>


    </main>

</div>


</body>

</html>