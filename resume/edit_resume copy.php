<?php

// =========================================================
// SMART PORTFOLIO - EDIT PROFESSIONAL RESUME
// =========================================================

// Start the PHP session.
session_start();

// ---------------------------------------------------------
// LOGIN PROTECTION
// ---------------------------------------------------------

// Make sure the user is logged in.
if (!isset($_SESSION['user_id'])) {

    // Redirect to login.
    header("Location: ../auth/login.php");

    // Stop execution.
    exit();
}

// ---------------------------------------------------------
// DATABASE CONNECTION
// ---------------------------------------------------------

// Load the database connection.
require_once "../config/database.php";

// Get the logged-in user's ID.
$user_id = (int) $_SESSION['user_id'];

// ---------------------------------------------------------
// RESUME ID
// ---------------------------------------------------------

// Get resume ID from URL or POST.
$resume_id = (int) (
    $_GET['id']
    ?? $_POST['resume_id']
    ?? 0
);

// Make sure a valid ID was provided.
if ($resume_id <= 0) {

    header("Location: my_resumes.php");

    exit();
}

// ---------------------------------------------------------
// MAKE SURE resume_data EXISTS
// ---------------------------------------------------------

$column_check = $conn->query(
    "SHOW COLUMNS FROM resumes LIKE 'resume_data'"
);

if ($column_check && $column_check->num_rows === 0) {

    $conn->query(
        "ALTER TABLE resumes ADD COLUMN resume_data LONGTEXT NULL"
    );
}

// ---------------------------------------------------------
// LOAD RESUME
// ---------------------------------------------------------

$sql = "
    SELECT *
    FROM resumes
    WHERE id = ?
    AND user_id = ?
    LIMIT 1
";

// Prepare query.
$stmt = $conn->prepare($sql);

// Check query.
if (!$stmt) {

    die(
        "Database error: " .
        htmlspecialchars($conn->error)
    );
}

// Bind values.
$stmt->bind_param(
    "ii",
    $resume_id,
    $user_id
);

// Execute query.
$stmt->execute();

// Get result.
$result = $stmt->get_result();

// Make sure resume exists.
if ($result->num_rows === 0) {

    $stmt->close();

    die("Resume not found.");
}

// Get resume data.
$resume = $result->fetch_assoc();

// Close statement.
$stmt->close();

// ---------------------------------------------------------
// DECODE JSON DATA
// ---------------------------------------------------------

// Start with an empty array.
$resume_data = [];

// Check whether JSON data exists.
if (!empty($resume['resume_data'])) {

    // Convert JSON into PHP array.
    $decoded_data = json_decode(
        $resume['resume_data'],
        true
    );

    // Use decoded data only if it is an array.
    if (is_array($decoded_data)) {

        $resume_data = $decoded_data;
    }
}

// ---------------------------------------------------------
// DEFAULT USER DATA
// ---------------------------------------------------------

$user_name =
    $_SESSION['user_name']
    ?? $_SESSION['name']
    ?? $_SESSION['username']
    ?? "Your Name";

$user_email =
    $_SESSION['user_email']
    ?? $_SESSION['email']
    ?? "";

// ---------------------------------------------------------
// LOAD CURRENT VALUES
// ---------------------------------------------------------

$resume_title =
    $resume_data['resume_title']
    ?? "Professional Resume";

$professional_title =
    $resume_data['professional_title']
    ?? ($resume['headline'] ?? "");

$website =
    $resume_data['website']
    ?? ($resume['portfolio_url'] ?? "");

$skills =
    $resume_data['skills']
    ?? "";

$education =
    $resume_data['education']
    ?? [];

$experience =
    $resume_data['experience']
    ?? [];

$projects =
    $resume_data['projects']
    ?? [];

$certifications =
    $resume_data['certifications']
    ?? [];

$achievements =
    $resume_data['achievements']
    ?? [];

$phone =
    $resume['phone']
    ?? "";

$location =
    $resume['location']
    ?? "";

$linkedin =
    $resume['linkedin']
    ?? "";

$github =
    $resume['github']
    ?? "";

$summary =
    $resume['summary']
    ?? "";

$error_message = "";

// ---------------------------------------------------------
// HELPER FUNCTION
// ---------------------------------------------------------

function clean_value($value)
{
    return trim((string) $value);
}

// ---------------------------------------------------------
// UPDATE RESUME
// ---------------------------------------------------------

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // -----------------------------------------------------
    // BASIC DATA
    // -----------------------------------------------------

    $resume_title = clean_value(
        $_POST['resume_title'] ?? "Professional Resume"
    );

    $professional_title = clean_value(
        $_POST['professional_title'] ?? ""
    );

    $phone = clean_value(
        $_POST['phone'] ?? ""
    );

    $location = clean_value(
        $_POST['location'] ?? ""
    );

    $website = clean_value(
        $_POST['website'] ?? ""
    );

    $linkedin = clean_value(
        $_POST['linkedin'] ?? ""
    );

    $github = clean_value(
        $_POST['github'] ?? ""
    );

    $summary = clean_value(
        $_POST['summary'] ?? ""
    );

    $skills = clean_value(
        $_POST['skills'] ?? ""
    );

    // -----------------------------------------------------
    // REPEATING SECTIONS
    // -----------------------------------------------------

    $education =
        $_POST['education']
        ?? [];

    $experience =
        $_POST['experience']
        ?? [];

    $projects =
        $_POST['projects']
        ?? [];

    $certifications =
        $_POST['certifications']
        ?? [];

    $achievements =
        $_POST['achievements']
        ?? [];

    // Make sure arrays are actually arrays.
    if (!is_array($education)) {
        $education = [];
    }

    if (!is_array($experience)) {
        $experience = [];
    }

    if (!is_array($projects)) {
        $projects = [];
    }

    if (!is_array($certifications)) {
        $certifications = [];
    }

    if (!is_array($achievements)) {
        $achievements = [];
    }

    // -----------------------------------------------------
    // VALIDATION
    // -----------------------------------------------------

    if ($resume_title === "") {

        $error_message =
            "Please enter a resume title.";

    } elseif ($professional_title === "") {

        $error_message =
            "Professional title is required.";

    } elseif ($summary === "") {

        $error_message =
            "Professional summary is required.";

    } elseif ($skills === "") {

        $error_message =
            "Please add at least one skill.";

    } else {

        // -------------------------------------------------
        // CREATE JSON DATA
        // -------------------------------------------------

        $resume_data = [

            "resume_title" =>
                $resume_title,

            "professional_title" =>
                $professional_title,

            "website" =>
                $website,

            "skills" =>
                $skills,

            "education" =>
                $education,

            "experience" =>
                $experience,

            "projects" =>
                $projects,

            "certifications" =>
                $certifications,

            "achievements" =>
                $achievements
        ];

        // Convert array to JSON.
        $resume_json = json_encode(
            $resume_data,
            JSON_UNESCAPED_SLASHES |
            JSON_UNESCAPED_UNICODE
        );

        // Check JSON conversion.
        if ($resume_json === false) {

            $error_message =
                "Unable to prepare resume data.";

        } else {

            // -------------------------------------------------
            // UPDATE DATABASE
            // -------------------------------------------------

            $sql = "
                UPDATE resumes
                SET
                    headline = ?,
                    summary = ?,
                    phone = ?,
                    location = ?,
                    linkedin = ?,
                    github = ?,
                    portfolio_url = ?,
                    resume_data = ?
                WHERE id = ?
                AND user_id = ?
            ";

            // Prepare query.
            $stmt = $conn->prepare($sql);

            // Check preparation.
            if (!$stmt) {

                $error_message =
                    "Database error: " .
                    $conn->error;

            } else {

                // Bind values.
                $stmt->bind_param(
                    "ssssssssii",
                    $professional_title,
                    $summary,
                    $phone,
                    $location,
                    $linkedin,
                    $github,
                    $website,
                    $resume_json,
                    $resume_id,
                    $user_id
                );

                // Execute update.
                if ($stmt->execute()) {

                    $stmt->close();

                    // Go back to preview.
                    header(
                        "Location: resume_preview.php?id=" .
                        $resume_id
                    );

                    exit();

                } else {

                    $error_message =
                        "Unable to update your resume: " .
                        $stmt->error;

                    $stmt->close();
                }
            }
        }
    }
}

?>

<!DOCTYPE html>

<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>
        Edit Resume | Smart Portfolio
    </title>

    <!-- Use the same professional resume CSS. -->
    <link
        rel="stylesheet"
        href="create_resume.css?v=20"
    >

</head>

<body>

<div class="resume-page">

    <!-- =====================================================
         HEADER
         ===================================================== -->

    <header class="resume-page-header">

        <div>

            <span class="eyebrow">
                RESUME BUILDER
            </span>

            <h1>
                Edit Your Resume
            </h1>

            <p>
                Update your professional resume and keep your career profile ready.
            </p>

        </div>


        <div class="header-actions">

            <a
                href="resume_preview.php?id=<?php echo $resume_id; ?>"
                class="header-link"
            >
                ← Back to Resume
            </a>

            <a
                href="my_resumes.php"
                class="header-link"
            >
                My Resumes
            </a>

        </div>

    </header>


    <!-- =====================================================
         ERROR
         ===================================================== -->

    <?php if ($error_message !== ""): ?>

        <div class="error-message">

            <?php
            echo htmlspecialchars($error_message);
            ?>

        </div>

    <?php endif; ?>


    <!-- =====================================================
         FORM
         ===================================================== -->

    <form
        method="POST"
        class="resume-form"
    >

        <!-- Keep resume ID during update. -->
        <input
            type="hidden"
            name="resume_id"
            value="<?php echo $resume_id; ?>"
        >


        <!-- =================================================
             00 RESUME SETUP
             ================================================= -->

        <section class="resume-section">

            <div class="section-heading">

                <span class="section-number">00</span>

                <div>

                    <h2>Resume Setup</h2>

                    <p>
                        Update your resume identity.
                    </p>

                </div>

            </div>


            <div class="form-grid">

                <div class="form-group">

                    <label for="resume_title">
                        Resume Title
                    </label>

                    <input
                        id="resume_title"
                        type="text"
                        name="resume_title"
                        value="<?php echo htmlspecialchars($resume_title); ?>"
                        placeholder="Professional Resume"
                        required
                    >

                </div>


                <div class="form-group">

                    <label for="professional_title">
                        Professional Title
                    </label>

                    <input
                        id="professional_title"
                        type="text"
                        name="professional_title"
                        value="<?php echo htmlspecialchars($professional_title); ?>"
                        placeholder="Full Stack Developer"
                        required
                    >

                </div>

            </div>

        </section>


        <!-- =================================================
             01 PERSONAL INFORMATION
             ================================================= -->

        <section class="resume-section">

            <div class="section-heading">

                <span class="section-number">01</span>

                <div>

                    <h2>Personal Information</h2>

                    <p>
                        Update your contact information.
                    </p>

                </div>

            </div>


            <div class="form-grid">

                <div class="form-group">

                    <label>Full Name</label>

                    <input
                        type="text"
                        value="<?php echo htmlspecialchars($user_name); ?>"
                        readonly
                    >

                </div>


                <div class="form-group">

                    <label>Email</label>

                    <input
                        type="email"
                        value="<?php echo htmlspecialchars($user_email); ?>"
                        readonly
                    >

                </div>


                <div class="form-group">

                    <label for="phone">
                        Phone
                    </label>

                    <input
                        id="phone"
                        type="text"
                        name="phone"
                        value="<?php echo htmlspecialchars($phone); ?>"
                        placeholder="+91 98765 43210"
                    >

                </div>


                <div class="form-group">

                    <label for="location">
                        Location
                    </label>

                    <input
                        id="location"
                        type="text"
                        name="location"
                        value="<?php echo htmlspecialchars($location); ?>"
                        placeholder="Nagpur, Maharashtra"
                    >

                </div>


                <div class="form-group">

                    <label for="website">
                        Portfolio Website
                    </label>

                    <input
                        id="website"
                        type="url"
                        name="website"
                        value="<?php echo htmlspecialchars($website); ?>"
                        placeholder="https://yourwebsite.com"
                    >

                </div>


                <div class="form-group">

                    <label for="linkedin">
                        LinkedIn
                    </label>

                    <input
                        id="linkedin"
                        type="url"
                        name="linkedin"
                        value="<?php echo htmlspecialchars($linkedin); ?>"
                        placeholder="https://linkedin.com/in/yourname"
                    >

                </div>


                <div class="form-group">

                    <label for="github">
                        GitHub
                    </label>

                    <input
                        id="github"
                        type="url"
                        name="github"
                        value="<?php echo htmlspecialchars($github); ?>"
                        placeholder="https://github.com/yourname"
                    >

                </div>

            </div>

        </section>


        <!-- =================================================
             02 SUMMARY
             ================================================= -->

        <section class="resume-section">

            <div class="section-heading">

                <span class="section-number">02</span>

                <div>

                    <h2>Professional Summary</h2>

                    <p>
                        Update your professional introduction.
                    </p>

                </div>

            </div>


            <div class="form-group">

                <label for="summary">
                    Professional Summary
                </label>

                <textarea
                    id="summary"
                    name="summary"
                    rows="7"
                    placeholder="Write a strong professional summary..."
                    required
                ><?php echo htmlspecialchars($summary); ?></textarea>

            </div>

        </section>


        <!-- =================================================
             03 SKILLS
             ================================================= -->

        <section class="resume-section">

            <div class="section-heading">

                <span class="section-number">03</span>

                <div>

                    <h2>Skills</h2>

                    <p>
                        Update your technical and professional skills.
                    </p>

                </div>

            </div>


            <div class="form-group">

                <label for="skills">
                    Skills
                </label>

                <textarea
                    id="skills"
                    name="skills"
                    rows="4"
                    placeholder="PHP, MySQL, JavaScript, HTML, CSS, Git"
                    required
                ><?php echo htmlspecialchars($skills); ?></textarea>

                <small>
                    Separate skills with commas.
                </small>

            </div>

        </section>


        <!-- =================================================
             04 EDUCATION
             ================================================= -->

        <section class="resume-section">

            <div class="section-heading">

                <span class="section-number">04</span>

                <div>

                    <h2>Education</h2>

                    <p>
                        Update your academic qualifications.
                    </p>

                </div>

            </div>


            <div id="education-container">

                <?php if (empty($education)): ?>

                    <div class="repeat-item">

                        <div class="repeat-header">

                            <strong>
                                Education
                            </strong>

                            <button
                                type="button"
                                class="remove-button"
                                onclick="removeItem(this)"
                            >
                                Remove
                            </button>

                        </div>


                        <div class="form-grid">

                            <div class="form-group">

                                <label>Degree</label>

                                <input
                                    type="text"
                                    name="education[0][degree]"
                                    placeholder="B.Tech in Artificial Intelligence"
                                >

                            </div>


                            <div class="form-group">

                                <label>Institution</label>

                                <input
                                    type="text"
                                    name="education[0][institution]"
                                    placeholder="College / University"
                                >

                            </div>


                            <div class="form-group">

                                <label>Location</label>

                                <input
                                    type="text"
                                    name="education[0][location]"
                                    placeholder="Nagpur, Maharashtra"
                                >

                            </div>


                            <div class="form-group">

                                <label>Dates</label>

                                <input
                                    type="text"
                                    name="education[0][dates]"
                                    placeholder="2023 - 2027"
                                >

                            </div>

                        </div>


                        <div class="form-group">

                            <label>Description</label>

                            <textarea
                                name="education[0][description]"
                                rows="3"
                            ></textarea>

                        </div>

                    </div>

                <?php else: ?>

                    <?php foreach ($education as $index => $item): ?>

                        <div class="repeat-item">

                            <div class="repeat-header">

                                <strong>
                                    Education
                                </strong>

                                <button
                                    type="button"
                                    class="remove-button"
                                    onclick="removeItem(this)"
                                >
                                    Remove
                                </button>

                            </div>


                            <div class="form-grid">

                                <div class="form-group">

                                    <label>Degree</label>

                                    <input
                                        type="text"
                                        name="education[<?php echo $index; ?>][degree]"
                                        value="<?php echo htmlspecialchars($item['degree'] ?? ''); ?>"
                                    >

                                </div>


                                <div class="form-group">

                                    <label>Institution</label>

                                    <input
                                        type="text"
                                        name="education[<?php echo $index; ?>][institution]"
                                        value="<?php echo htmlspecialchars($item['institution'] ?? ''); ?>"
                                    >

                                </div>


                                <div class="form-group">

                                    <label>Location</label>

                                    <input
                                        type="text"
                                        name="education[<?php echo $index; ?>][location]"
                                        value="<?php echo htmlspecialchars($item['location'] ?? ''); ?>"
                                    >

                                </div>


                                <div class="form-group">

                                    <label>Dates</label>

                                    <input
                                        type="text"
                                        name="education[<?php echo $index; ?>][dates]"
                                        value="<?php echo htmlspecialchars($item['dates'] ?? ''); ?>"
                                    >

                                </div>

                            </div>


                            <div class="form-group">

                                <label>Description</label>

                                <textarea
                                    name="education[<?php echo $index; ?>][description]"
                                    rows="3"
                                ><?php echo htmlspecialchars($item['description'] ?? ''); ?></textarea>

                            </div>

                        </div>

                    <?php endforeach; ?>

                <?php endif; ?>

            </div>


            <button
                type="button"
                class="add-button"
                onclick="addEducation()"
            >
                + Add Education
            </button>

        </section>


        <!-- =================================================
             05 EXPERIENCE
             ================================================= -->

        <section class="resume-section">

            <div class="section-heading">

                <span class="section-number">05</span>

                <div>

                    <h2>Work Experience</h2>

                    <p>
                        Update internships, jobs and professional experience.
                    </p>

                </div>

            </div>


            <div id="experience-container">

                <?php foreach ($experience as $index => $item): ?>

                    <div class="repeat-item">

                        <div class="repeat-header">

                            <strong>
                                Work Experience
                            </strong>

                            <button
                                type="button"
                                class="remove-button"
                                onclick="removeItem(this)"
                            >
                                Remove
                            </button>

                        </div>


                        <div class="form-grid">

                            <div class="form-group">

                                <label>Job Title</label>

                                <input
                                    type="text"
                                    name="experience[<?php echo $index; ?>][job_title]"
                                    value="<?php echo htmlspecialchars($item['job_title'] ?? ''); ?>"
                                >

                            </div>


                            <div class="form-group">

                                <label>Company</label>

                                <input
                                    type="text"
                                    name="experience[<?php echo $index; ?>][company]"
                                    value="<?php echo htmlspecialchars($item['company'] ?? ''); ?>"
                                >

                            </div>


                            <div class="form-group">

                                <label>Location</label>

                                <input
                                    type="text"
                                    name="experience[<?php echo $index; ?>][location]"
                                    value="<?php echo htmlspecialchars($item['location'] ?? ''); ?>"
                                >

                            </div>


                            <div class="form-group">

                                <label>Dates</label>

                                <input
                                    type="text"
                                    name="experience[<?php echo $index; ?>][dates]"
                                    value="<?php echo htmlspecialchars($item['dates'] ?? ''); ?>"
                                >

                            </div>

                        </div>


                        <div class="form-group">

                            <label>
                                Responsibilities & Achievements
                            </label>

                            <textarea
                                name="experience[<?php echo $index; ?>][description]"
                                rows="4"
                            ><?php echo htmlspecialchars($item['description'] ?? ''); ?></textarea>

                        </div>

                    </div>

                <?php endforeach; ?>

            </div>


            <button
                type="button"
                class="add-button"
                onclick="addExperience()"
            >
                + Add Experience
            </button>

        </section>


        <!-- =================================================
             06 PROJECTS
             ================================================= -->

        <section class="resume-section">

            <div class="section-heading">

                <span class="section-number">06</span>

                <div>

                    <h2>Projects</h2>

                    <p>
                        Update your strongest projects.
                    </p>

                </div>

            </div>


            <div id="projects-container">

                <?php foreach ($projects as $index => $item): ?>

                    <div class="repeat-item">

                        <div class="repeat-header">

                            <strong>
                                Project
                            </strong>

                            <button
                                type="button"
                                class="remove-button"
                                onclick="removeItem(this)"
                            >
                                Remove
                            </button>

                        </div>


                        <div class="form-grid">

                            <div class="form-group">

                                <label>Project Name</label>

                                <input
                                    type="text"
                                    name="projects[<?php echo $index; ?>][name]"
                                    value="<?php echo htmlspecialchars($item['name'] ?? ''); ?>"
                                >

                            </div>


                            <div class="form-group">

                                <label>Technologies</label>

                                <input
                                    type="text"
                                    name="projects[<?php echo $index; ?>][technologies]"
                                    value="<?php echo htmlspecialchars($item['technologies'] ?? ''); ?>"
                                >

                            </div>


                            <div class="form-group">

                                <label>Project URL</label>

                                <input
                                    type="url"
                                    name="projects[<?php echo $index; ?>][url]"
                                    value="<?php echo htmlspecialchars($item['url'] ?? ''); ?>"
                                >

                            </div>


                            <div class="form-group">

                                <label>Date</label>

                                <input
                                    type="text"
                                    name="projects[<?php echo $index; ?>][date]"
                                    value="<?php echo htmlspecialchars($item['date'] ?? ''); ?>"
                                >

                            </div>

                        </div>


                        <div class="form-group">

                            <label>Project Description</label>

                            <textarea
                                name="projects[<?php echo $index; ?>][description]"
                                rows="4"
                            ><?php echo htmlspecialchars($item['description'] ?? ''); ?></textarea>

                        </div>

                    </div>

                <?php endforeach; ?>

            </div>


            <button
                type="button"
                class="add-button"
                onclick="addProject()"
            >
                + Add Project
            </button>

        </section>


        <!-- =================================================
             07 CERTIFICATIONS
             ================================================= -->

        <section class="resume-section">

            <div class="section-heading">

                <span class="section-number">07</span>

                <div>

                    <h2>Certifications</h2>

                    <p>
                        Update your professional certifications.
                    </p>

                </div>

            </div>


            <div id="certification-container">

                <?php foreach ($certifications as $index => $item): ?>

                    <div class="repeat-item">

                        <div class="repeat-header">

                            <strong>
                                Certification
                            </strong>

                            <button
                                type="button"
                                class="remove-button"
                                onclick="removeItem(this)"
                            >
                                Remove
                            </button>

                        </div>


                        <div class="form-grid">

                            <div class="form-group">

                                <label>Certification Name</label>

                                <input
                                    type="text"
                                    name="certifications[<?php echo $index; ?>][name]"
                                    value="<?php echo htmlspecialchars($item['name'] ?? ''); ?>"
                                >

                            </div>


                            <div class="form-group">

                                <label>Issuing Organization</label>

                                <input
                                    type="text"
                                    name="certifications[<?php echo $index; ?>][organization]"
                                    value="<?php echo htmlspecialchars($item['organization'] ?? ''); ?>"
                                >

                            </div>


                            <div class="form-group">

                                <label>Date</label>

                                <input
                                    type="text"
                                    name="certifications[<?php echo $index; ?>][date]"
                                    value="<?php echo htmlspecialchars($item['date'] ?? ''); ?>"
                                >

                            </div>


                            <div class="form-group">

                                <label>Credential URL</label>

                                <input
                                    type="url"
                                    name="certifications[<?php echo $index; ?>][url]"
                                    value="<?php echo htmlspecialchars($item['url'] ?? ''); ?>"
                                >

                            </div>

                        </div>

                    </div>

                <?php endforeach; ?>

            </div>


            <button
                type="button"
                class="add-button"
                onclick="addCertification()"
            >
                + Add Certification
            </button>

        </section>


        <!-- =================================================
             08 ACHIEVEMENTS
             ================================================= -->

        <section class="resume-section">

            <div class="section-heading">

                <span class="section-number">08</span>

                <div>

                    <h2>Achievements</h2>

                    <p>
                        Update awards, competitions and achievements.
                    </p>

                </div>

            </div>


            <div id="achievement-container">

                <?php foreach ($achievements as $index => $item): ?>

                    <div class="repeat-item">

                        <div class="repeat-header">

                            <strong>
                                Achievement
                            </strong>

                            <button
                                type="button"
                                class="remove-button"
                                onclick="removeItem(this)"
                            >
                                Remove
                            </button>

                        </div>


                        <div class="form-grid">

                            <div class="form-group">

                                <label>Achievement Title</label>

                                <input
                                    type="text"
                                    name="achievements[<?php echo $index; ?>][title]"
                                    value="<?php echo htmlspecialchars($item['title'] ?? ''); ?>"
                                >

                            </div>


                            <div class="form-group">

                                <label>Organization</label>

                                <input
                                    type="text"
                                    name="achievements[<?php echo $index; ?>][organization]"
                                    value="<?php echo htmlspecialchars($item['organization'] ?? ''); ?>"
                                >

                            </div>

                        </div>


                        <div class="form-group">

                            <label>Description</label>

                            <textarea
                                name="achievements[<?php echo $index; ?>][description]"
                                rows="3"
                            ><?php echo htmlspecialchars($item['description'] ?? ''); ?></textarea>

                        </div>

                    </div>

                <?php endforeach; ?>

            </div>


            <button
                type="button"
                class="add-button"
                onclick="addAchievement()"
            >
                + Add Achievement
            </button>

        </section>


        <!-- =================================================
             ACTIONS
             ================================================= -->

        <div class="form-actions">

            <a
                href="resume_preview.php?id=<?php echo $resume_id; ?>"
                class="cancel-button"
            >
                Cancel
            </a>


            <button
                type="submit"
                class="primary-button"
            >
                Save Professional Resume →
            </button>

        </div>

    </form>

</div>


<script>

/*
 * Calculate the next available indexes from PHP data.
 */
let educationIndex =
    <?php echo max(1, count($education)); ?>;

let experienceIndex =
    <?php echo count($experience); ?>;

let projectIndex =
    <?php echo count($projects); ?>;

let certificationIndex =
    <?php echo count($certifications); ?>;

let achievementIndex =
    <?php echo count($achievements); ?>;


/*
 * Remove an existing or newly-created item.
 */
function removeItem(button) {

    const item =
        button.closest(".repeat-item");

    if (item) {

        item.remove();
    }
}


/*
 * Add education.
 */
function addEducation() {

    const container =
        document.getElementById("education-container");

    const item =
        document.createElement("div");

    item.className = "repeat-item";

    item.innerHTML = `

        <div class="repeat-header">

            <strong>Education</strong>

            <button
                type="button"
                class="remove-button"
                onclick="removeItem(this)"
            >
                Remove
            </button>

        </div>

        <div class="form-grid">

            <div class="form-group">

                <label>Degree</label>

                <input
                    type="text"
                    name="education[${educationIndex}][degree]"
                    placeholder="B.Tech in Artificial Intelligence"
                >

            </div>

            <div class="form-group">

                <label>Institution</label>

                <input
                    type="text"
                    name="education[${educationIndex}][institution]"
                    placeholder="College / University"
                >

            </div>

            <div class="form-group">

                <label>Location</label>

                <input
                    type="text"
                    name="education[${educationIndex}][location]"
                    placeholder="Nagpur, Maharashtra"
                >

            </div>

            <div class="form-group">

                <label>Dates</label>

                <input
                    type="text"
                    name="education[${educationIndex}][dates]"
                    placeholder="2023 - 2027"
                >

            </div>

        </div>

        <div class="form-group">

            <label>Description</label>

            <textarea
                name="education[${educationIndex}][description]"
                rows="3"
                placeholder="Academic details..."
            ></textarea>

        </div>
    `;

    container.appendChild(item);

    educationIndex++;
}


/*
 * Add work experience.
 */
function addExperience() {

    const container =
        document.getElementById("experience-container");

    const item =
        document.createElement("div");

    item.className = "repeat-item";

    item.innerHTML = `

        <div class="repeat-header">

            <strong>Work Experience</strong>

            <button
                type="button"
                class="remove-button"
                onclick="removeItem(this)"
            >
                Remove
            </button>

        </div>

        <div class="form-grid">

            <div class="form-group">

                <label>Job Title</label>

                <input
                    type="text"
                    name="experience[${experienceIndex}][job_title]"
                    placeholder="Software Developer Intern"
                >

            </div>

            <div class="form-group">

                <label>Company</label>

                <input
                    type="text"
                    name="experience[${experienceIndex}][company]"
                    placeholder="Company Name"
                >

            </div>

            <div class="form-group">

                <label>Location</label>

                <input
                    type="text"
                    name="experience[${experienceIndex}][location]"
                    placeholder="Remote / Nagpur"
                >

            </div>

            <div class="form-group">

                <label>Dates</label>

                <input
                    type="text"
                    name="experience[${experienceIndex}][dates]"
                    placeholder="June 2025 - August 2025"
                >

            </div>

        </div>

        <div class="form-group">

            <label>Responsibilities & Achievements</label>

            <textarea
                name="experience[${experienceIndex}][description]"
                rows="4"
                placeholder="Describe your responsibilities and achievements..."
            ></textarea>

        </div>
    `;

    container.appendChild(item);

    experienceIndex++;
}


/*
 * Add project.
 */
function addProject() {

    const container =
        document.getElementById("projects-container");

    const item =
        document.createElement("div");

    item.className = "repeat-item";

    item.innerHTML = `

        <div class="repeat-header">

            <strong>Project</strong>

            <button
                type="button"
                class="remove-button"
                onclick="removeItem(this)"
            >
                Remove
            </button>

        </div>

        <div class="form-grid">

            <div class="form-group">

                <label>Project Name</label>

                <input
                    type="text"
                    name="projects[${projectIndex}][name]"
                    placeholder="Smart Portfolio"
                >

            </div>

            <div class="form-group">

                <label>Technologies</label>

                <input
                    type="text"
                    name="projects[${projectIndex}][technologies]"
                    placeholder="PHP, MySQL, JavaScript"
                >

            </div>

            <div class="form-group">

                <label>Project URL</label>

                <input
                    type="url"
                    name="projects[${projectIndex}][url]"
                    placeholder="https://github.com/yourname/project"
                >

            </div>

            <div class="form-group">

                <label>Date</label>

                <input
                    type="text"
                    name="projects[${projectIndex}][date]"
                    placeholder="2026"
                >

            </div>

        </div>

        <div class="form-group">

            <label>Project Description</label>

            <textarea
                name="projects[${projectIndex}][description]"
                rows="4"
                placeholder="Explain what you built..."
            ></textarea>

        </div>
    `;

    container.appendChild(item);

    projectIndex++;
}


/*
 * Add certification.
 */
function addCertification() {

    const container =
        document.getElementById("certification-container");

    const item =
        document.createElement("div");

    item.className = "repeat-item";

    item.innerHTML = `

        <div class="repeat-header">

            <strong>Certification</strong>

            <button
                type="button"
                class="remove-button"
                onclick="removeItem(this)"
            >
                Remove
            </button>

        </div>

        <div class="form-grid">

            <div class="form-group">

                <label>Certification Name</label>

                <input
                    type="text"
                    name="certifications[${certificationIndex}][name]"
                    placeholder="AWS Cloud Practitioner"
                >

            </div>

            <div class="form-group">

                <label>Issuing Organization</label>

                <input
                    type="text"
                    name="certifications[${certificationIndex}][organization]"
                    placeholder="Amazon Web Services"
                >

            </div>

            <div class="form-group">

                <label>Date</label>

                <input
                    type="text"
                    name="certifications[${certificationIndex}][date]"
                    placeholder="2026"
                >

            </div>

            <div class="form-group">

                <label>Credential URL</label>

                <input
                    type="url"
                    name="certifications[${certificationIndex}][url]"
                    placeholder="https://..."
                >

            </div>

        </div>
    `;

    container.appendChild(item);

    certificationIndex++;
}


/*
 * Add achievement.
 */
function addAchievement() {

    const container =
        document.getElementById("achievement-container");

    const item =
        document.createElement("div");

    item.className = "repeat-item";

    item.innerHTML = `

        <div class="repeat-header">

            <strong>Achievement</strong>

            <button
                type="button"
                class="remove-button"
                onclick="removeItem(this)"
            >
                Remove
            </button>

        </div>

        <div class="form-grid">

            <div class="form-group">

                <label>Achievement Title</label>

                <input
                    type="text"
                    name="achievements[${achievementIndex}][title]"
                    placeholder="Winner - Hackathon 2026"
                >

            </div>

            <div class="form-group">

                <label>Organization</label>

                <input
                    type="text"
                    name="achievements[${achievementIndex}][organization]"
                    placeholder="College / Organization"
                >

            </div>

        </div>

        <div class="form-group">

            <label>Description</label>

            <textarea
                name="achievements[${achievementIndex}][description]"
                rows="3"
                placeholder="Describe your achievement..."
            ></textarea>

        </div>
    `;

    container.appendChild(item);

    achievementIndex++;
}

</script>

</body>

</html>