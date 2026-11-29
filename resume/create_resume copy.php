<?php

// =========================================================
// CREATE PROFESSIONAL RESUME
// Smart Portfolio
// =========================================================

// Start the PHP session.
session_start();

// ---------------------------------------------------------
// LOGIN PROTECTION
// ---------------------------------------------------------

// Check whether a user is logged in.
if (!isset($_SESSION['user_id'])) {

    // Send the user to the login page.
    header("Location: ../auth/login.php");

    // Stop the script.
    exit();
}

// ---------------------------------------------------------
// DATABASE CONNECTION
// ---------------------------------------------------------

// Load the existing database connection.
require_once "../config/database.php";

// Get the currently logged-in user's ID.
$user_id = $_SESSION['user_id'];

// ---------------------------------------------------------
// USER INFORMATION
// ---------------------------------------------------------

// Try the common session names used by the project.
$user_name =
    $_SESSION['user_name']
    ?? $_SESSION['name']
    ?? $_SESSION['username']
    ?? "Your Name";

// Try to get the email from the session.
$user_email =
    $_SESSION['user_email']
    ?? $_SESSION['email']
    ?? "";

// ---------------------------------------------------------
// VARIABLES
// ---------------------------------------------------------

// Store database or validation errors.
$error_message = "";

// Store the success message.
$success_message = "";

// ---------------------------------------------------------
// ADD RESUME DATA COLUMN IF REQUIRED
// ---------------------------------------------------------

// The basic resume columns already used by your project are:
//
// user_id
// headline
// summary
// phone
// location
// linkedin
// github
// portfolio_url
//
// The additional professional sections are stored inside
// resume_data as JSON so you do not need many separate tables
// just to build the first professional resume version.

// Check whether the resume_data column exists.
$column_check = $conn->query(
    "SHOW COLUMNS FROM resumes LIKE 'resume_data'"
);

// If the column does not exist, create it.
if ($column_check && $column_check->num_rows === 0) {

    // Add a LONGTEXT column for JSON resume information.
    $conn->query(
        "ALTER TABLE resumes ADD COLUMN resume_data LONGTEXT NULL"
    );
}

// ---------------------------------------------------------
// FORM DEFAULT VALUES
// ---------------------------------------------------------

$resume_title = "Professional Resume";

$professional_title = "";

$phone = "";

$location = "";

$website = "";

$linkedin = "";

$github = "";

$summary = "";

$skills = "";

$education = [];

$experience = [];

$projects = [];

$certifications = [];

$achievements = [];

// ---------------------------------------------------------
// SAVE RESUME
// ---------------------------------------------------------

// Check whether the form was submitted.
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // -----------------------------------------------------
    // BASIC INFORMATION
    // -----------------------------------------------------

    // Get the resume title.
    $resume_title = trim(
        $_POST['resume_title'] ?? "Professional Resume"
    );

    // Get the professional title.
    $professional_title = trim(
        $_POST['professional_title'] ?? ""
    );

    // Get the phone number.
    $phone = trim(
        $_POST['phone'] ?? ""
    );

    // Get the location.
    $location = trim(
        $_POST['location'] ?? ""
    );

    // Get the website.
    $website = trim(
        $_POST['website'] ?? ""
    );

    // Get LinkedIn.
    $linkedin = trim(
        $_POST['linkedin'] ?? ""
    );

    // Get GitHub.
    $github = trim(
        $_POST['github'] ?? ""
    );

    // Get professional summary.
    $summary = trim(
        $_POST['summary'] ?? ""
    );

    // Get skills.
    $skills = trim(
        $_POST['skills'] ?? ""
    );

    // -----------------------------------------------------
    // REPEATING SECTIONS
    // -----------------------------------------------------

    // Get education entries.
    $education = $_POST['education'] ?? [];

    // Get work experience entries.
    $experience = $_POST['experience'] ?? [];

    // Get project entries.
    $projects = $_POST['projects'] ?? [];

    // Get certification entries.
    $certifications = $_POST['certifications'] ?? [];

    // Get achievement entries.
    $achievements = $_POST['achievements'] ?? [];

    // -----------------------------------------------------
    // VALIDATION
    // -----------------------------------------------------

    // Resume title is required.
    if ($resume_title === "") {

        $error_message = "Please enter a resume title.";

    // Professional title is required.
    } elseif ($professional_title === "") {

        $error_message = "Please enter your professional title.";

    // Summary is required.
    } elseif ($summary === "") {

        $error_message = "Please write your professional summary.";

    // Skills are required.
    } elseif ($skills === "") {

        $error_message = "Please add at least one skill.";

    } else {

        // -------------------------------------------------
        // PREPARE ADDITIONAL RESUME INFORMATION
        // -------------------------------------------------

        // Put all advanced resume information into one array.
        $resume_data = [

            "resume_title" => $resume_title,

            "professional_title" => $professional_title,

            "website" => $website,

            "skills" => $skills,

            "education" => $education,

            "experience" => $experience,

            "projects" => $projects,

            "certifications" => $certifications,

            "achievements" => $achievements
        ];

        // Convert the PHP array into JSON.
        $resume_json = json_encode(
            $resume_data,
            JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
        );

        // -------------------------------------------------
        // DATABASE INSERT
        // -------------------------------------------------

        // Prepare the resume INSERT query.
        $sql = "INSERT INTO resumes
                (
                    user_id,
                    headline,
                    summary,
                    phone,
                    location,
                    linkedin,
                    github,
                    portfolio_url,
                    resume_data
                )
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";

        // Prepare the SQL statement.
        $stmt = $conn->prepare($sql);

        // Check whether the query prepared correctly.
        if (!$stmt) {

            // Store the database error.
            $error_message =
                "Database error: " . $conn->error;

        } else {

            // Bind all resume values.
            $stmt->bind_param(
                "issssssss",
                $user_id,
                $professional_title,
                $summary,
                $phone,
                $location,
                $linkedin,
                $github,
                $website,
                $resume_json
            );

            // Execute the query.
            if ($stmt->execute()) {

                // Get the newly-created resume ID.
                $resume_id = $stmt->insert_id;

                // Redirect to the resume preview page.
                header(
                    "Location: resume_preview.php?id=" . $resume_id
                );

                // Stop execution.
                exit();

            } else {

                // Show the database error.
                $error_message =
                    "Unable to save the resume: "
                    . $stmt->error;
            }

            // Close the statement.
            $stmt->close();
        }
    }
}

// =========================================================
// HTML
// =========================================================
?>

<!DOCTYPE html>

<html lang="en">

<head>

    <!-- Define the character encoding. -->
    <meta charset="UTF-8">

    <!-- Make the page responsive. -->
    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <!-- Browser title. -->
    <title>
        Create Professional Resume | Smart Portfolio
    </title>

    <!-- IMPORTANT:
         The actual CSS file in your project is create_resume.css.
    -->
    <link
        rel="stylesheet"
        href="./create_resume.css?v=10"
    >

</head>

<body>

<!-- =====================================================
     MAIN PAGE
     ===================================================== -->

<div class="resume-page">

    <!-- =================================================
         PAGE HEADER
         ================================================= -->

    <header class="resume-page-header">

        <div>

            <!-- Small page label. -->
            <span class="eyebrow">
                RESUME BUILDER
            </span>

            <!-- Main page heading. -->
            <h1>
                Create Professional Resume
            </h1>

            <!-- Page description. -->
            <p>
                Build a recruiter-ready resume with your complete
                professional profile.
            </p>

        </div>

        <!-- Navigation links. -->
        <div class="header-actions">

            <a
                href="../dashboard.php"
                class="header-link"
            >
                ← Dashboard
            </a>

            <a
                href="my_resumes.php"
                class="header-link"
            >
                My Resumes
            </a>

        </div>

    </header>


    <!-- =================================================
         ERROR MESSAGE
         ================================================= -->

    <?php if ($error_message !== ""): ?>

        <div class="error-message">

            <?php
            echo htmlspecialchars($error_message);
            ?>

        </div>

    <?php endif; ?>


    <!-- =================================================
         MAIN TWO-COLUMN LAYOUT
         ================================================= -->

    <div class="resume-layout">

        <!-- =================================================
             LEFT SIDE - RESUME FORM
             ================================================= -->

        <main class="resume-main">

            <form
                method="POST"
                class="resume-form"
            >

                <!-- =================================================
                     00 RESUME SETUP
                     ================================================= -->

                <section class="resume-section">

                    <div class="section-heading">

                        <span class="section-number">
                            00
                        </span>

                        <div>

                            <h2>
                                Resume Setup
                            </h2>

                            <p>
                                Give your resume a clear title and
                                professional identity.
                            </p>

                        </div>

                    </div>


                    <div class="form-grid">

                        <!-- Resume title. -->
                        <div class="form-group">

                            <label for="resume_title">
                                Resume Title
                            </label>

                            <input
                                id="resume_title"
                                type="text"
                                name="resume_title"
                                value="<?php echo htmlspecialchars($resume_title); ?>"
                                placeholder="Software Developer Resume"
                                required
                            >

                        </div>


                        <!-- Professional title. -->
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

                        <span class="section-number">
                            01
                        </span>

                        <div>

                            <h2>
                                Personal Information
                            </h2>

                            <p>
                                Add the contact information recruiters need.
                            </p>

                        </div>

                    </div>


                    <div class="form-grid">

                        <!-- Full name. -->
                        <div class="form-group">

                            <label>
                                Full Name
                            </label>

                            <input
                                type="text"
                                value="<?php echo htmlspecialchars($user_name); ?>"
                                readonly
                            >

                            <small>
                                Your name comes from your registered account.
                            </small>

                        </div>


                        <!-- Email. -->
                        <div class="form-group">

                            <label>
                                Email
                            </label>

                            <input
                                type="email"
                                value="<?php echo htmlspecialchars($user_email); ?>"
                                readonly
                            >

                        </div>


                        <!-- Phone. -->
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


                        <!-- Location. -->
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


                        <!-- Website. -->
                        <div class="form-group">

                            <label for="website">
                                Website
                            </label>

                            <input
                                id="website"
                                type="url"
                                name="website"
                                value="<?php echo htmlspecialchars($website); ?>"
                                placeholder="https://yourwebsite.com"
                            >

                        </div>


                        <!-- LinkedIn. -->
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


                        <!-- GitHub. -->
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
                     02 PROFESSIONAL SUMMARY
                     ================================================= -->

                <section class="resume-section">

                    <div class="section-heading">

                        <span class="section-number">
                            02
                        </span>

                        <div>

                            <h2>
                                Professional Summary
                            </h2>

                            <p>
                                Introduce yourself in a concise,
                                recruiter-friendly way.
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
                            rows="6"
                            placeholder="Example: Motivated B.Tech AI student with experience in PHP, MySQL, JavaScript and web application development..."
                            required
                        ><?php echo htmlspecialchars($summary); ?></textarea>

                    </div>

                </section>


                <!-- =================================================
                     03 SKILLS
                     ================================================= -->

                <section class="resume-section">

                    <div class="section-heading">

                        <span class="section-number">
                            03
                        </span>

                        <div>

                            <h2>
                                Skills
                            </h2>

                            <p>
                                Add technical and professional skills.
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
                            placeholder="PHP, MySQL, JavaScript, HTML, CSS, Git, React, Python..."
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

                        <span class="section-number">
                            04
                        </span>

                        <div>

                            <h2>
                                Education
                            </h2>

                            <p>
                                Add your academic qualifications.
                            </p>

                        </div>

                    </div>


                    <div id="education-container">

                        <!-- First education entry. -->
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

                                    <label>
                                        Degree
                                    </label>

                                    <input
                                        type="text"
                                        name="education[0][degree]"
                                        placeholder="B.Tech in Artificial Intelligence"
                                    >

                                </div>


                                <div class="form-group">

                                    <label>
                                        Institution
                                    </label>

                                    <input
                                        type="text"
                                        name="education[0][institution]"
                                        placeholder="Raisoni College"
                                    >

                                </div>


                                <div class="form-group">

                                    <label>
                                        Location
                                    </label>

                                    <input
                                        type="text"
                                        name="education[0][location]"
                                        placeholder="Nagpur, Maharashtra"
                                    >

                                </div>


                                <div class="form-group">

                                    <label>
                                        Dates
                                    </label>

                                    <input
                                        type="text"
                                        name="education[0][dates]"
                                        placeholder="2023 - 2027"
                                    >

                                </div>

                            </div>


                            <div class="form-group">

                                <label>
                                    Description
                                </label>

                                <textarea
                                    name="education[0][description]"
                                    rows="3"
                                    placeholder="Relevant coursework, CGPA, achievements, etc."
                                ></textarea>

                            </div>

                        </div>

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
                     05 WORK EXPERIENCE
                     ================================================= -->

                <section class="resume-section">

                    <div class="section-heading">

                        <span class="section-number">
                            05
                        </span>

                        <div>

                            <h2>
                                Work Experience
                            </h2>

                            <p>
                                Highlight internships, jobs and practical experience.
                            </p>

                        </div>

                    </div>


                    <div id="experience-container">

                        <!-- Experience entries are added by JavaScript. -->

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

                        <span class="section-number">
                            06
                        </span>

                        <div>

                            <h2>
                                Projects
                            </h2>

                            <p>
                                Showcase projects that demonstrate your abilities.
                            </p>

                        </div>

                    </div>


                    <div id="projects-container">

                        <!-- Project entries are added by JavaScript. -->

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

                        <span class="section-number">
                            07
                        </span>

                        <div>

                            <h2>
                                Certifications
                            </h2>

                            <p>
                                Add relevant professional certifications.
                            </p>

                        </div>

                    </div>


                    <div id="certification-container">

                        <!-- Certification entries are added by JavaScript. -->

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

                        <span class="section-number">
                            08
                        </span>

                        <div>

                            <h2>
                                Achievements
                            </h2>

                            <p>
                                Add awards, competitions and important achievements.
                            </p>

                        </div>

                    </div>


                    <div id="achievement-container">

                        <!-- Achievement entries are added by JavaScript. -->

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
                     SAVE AREA
                     ================================================= -->

                <div class="form-actions">

                    <a
                        href="my_resumes.php"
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

        </main>


        <!-- =================================================
             RIGHT SIDE - PROFESSIONAL TIPS
             ================================================= -->

        <aside class="resume-sidebar">

            <div class="tips-card">

                <div class="tips-header">

                    <span class="tips-icon">
                        ✦
                    </span>

                    <div>

                        <h3>
                            Professional Tips
                        </h3>

                        <p>
                            Build a stronger resume
                        </p>

                    </div>

                </div>


                <div class="tip-item">

                    <span class="tip-check">
                        ✓
                    </span>

                    <div>

                        <strong>
                            Summary
                        </strong>

                        <p>
                            Keep your summary concise and focused.
                        </p>

                    </div>

                </div>


                <div class="tip-item">

                    <span class="tip-check">
                        ✓
                    </span>

                    <div>

                        <strong>
                            Skills
                        </strong>

                        <p>
                            Include skills relevant to your target job.
                        </p>

                    </div>

                </div>


                <div class="tip-item">

                    <span class="tip-check">
                        ✓
                    </span>

                    <div>

                        <strong>
                            Experience
                        </strong>

                        <p>
                            Focus on achievements instead of only duties.
                        </p>

                    </div>

                </div>


                <div class="tip-item">

                    <span class="tip-check">
                        ✓
                    </span>

                    <div>

                        <strong>
                            Projects
                        </strong>

                        <p>
                            Add real projects with measurable results.
                        </p>

                    </div>

                </div>


                <div class="tip-item">

                    <span class="tip-check">
                        ✓
                    </span>

                    <div>

                        <strong>
                            ATS Friendly
                        </strong>

                        <p>
                            Use clear headings and simple professional formatting.
                        </p>

                    </div>

                </div>

            </div>

        </aside>

    </div>

</div>


<!-- =====================================================
     JAVASCRIPT
     ===================================================== -->

<script>

/*
 * Keep track of the next education entry number.
 */
let educationIndex = 1;


/*
 * Keep track of the next experience entry number.
 */
let experienceIndex = 0;


/*
 * Keep track of the next project entry number.
 */
let projectIndex = 0;


/*
 * Keep track of the next certification entry number.
 */
let certificationIndex = 0;


/*
 * Keep track of the next achievement entry number.
 */
let achievementIndex = 0;


/*
 * Remove a dynamically-created section.
 */
function removeItem(button) {

    // Find the closest repeatable item.
    const item = button.closest(".repeat-item");

    // Remove it from the page.
    if (item) {

        item.remove();
    }
}


/*
 * Add a new education entry.
 */
function addEducation() {

    // Get the education container.
    const container =
        document.getElementById("education-container");

    // Create the new education block.
    const item = document.createElement("div");

    // Apply the repeat-item class.
    item.className = "repeat-item";

    // Add the education fields.
    item.innerHTML = `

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

                <label>
                    Degree
                </label>

                <input
                    type="text"
                    name="education[${educationIndex}][degree]"
                    placeholder="B.Tech in Artificial Intelligence"
                >

            </div>


            <div class="form-group">

                <label>
                    Institution
                </label>

                <input
                    type="text"
                    name="education[${educationIndex}][institution]"
                    placeholder="College / University"
                >

            </div>


            <div class="form-group">

                <label>
                    Location
                </label>

                <input
                    type="text"
                    name="education[${educationIndex}][location]"
                    placeholder="Nagpur, Maharashtra"
                >

            </div>


            <div class="form-group">

                <label>
                    Dates
                </label>

                <input
                    type="text"
                    name="education[${educationIndex}][dates]"
                    placeholder="2023 - 2027"
                >

            </div>

        </div>


        <div class="form-group">

            <label>
                Description
            </label>

            <textarea
                name="education[${educationIndex}][description]"
                rows="3"
                placeholder="Academic details..."
            ></textarea>

        </div>

    `;

    // Add the block to the page.
    container.appendChild(item);

    // Increase the counter.
    educationIndex++;
}


/*
 * Add a work experience entry.
 */
function addExperience() {

    // Get the experience container.
    const container =
        document.getElementById("experience-container");

    // Create a new item.
    const item = document.createElement("div");

    // Apply the repeatable item class.
    item.className = "repeat-item";

    // Add experience fields.
    item.innerHTML = `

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

                <label>
                    Job Title
                </label>

                <input
                    type="text"
                    name="experience[${experienceIndex}][job_title]"
                    placeholder="Software Developer Intern"
                >

            </div>


            <div class="form-group">

                <label>
                    Company
                </label>

                <input
                    type="text"
                    name="experience[${experienceIndex}][company]"
                    placeholder="Company Name"
                >

            </div>


            <div class="form-group">

                <label>
                    Location
                </label>

                <input
                    type="text"
                    name="experience[${experienceIndex}][location]"
                    placeholder="Nagpur / Remote"
                >

            </div>


            <div class="form-group">

                <label>
                    Dates
                </label>

                <input
                    type="text"
                    name="experience[${experienceIndex}][dates]"
                    placeholder="June 2025 - August 2025"
                >

            </div>

        </div>


        <div class="form-group">

            <label>
                Responsibilities & Achievements
            </label>

            <textarea
                name="experience[${experienceIndex}][description]"
                rows="4"
                placeholder="Describe your responsibilities, technologies and achievements..."
            ></textarea>

        </div>

    `;

    // Add the item.
    container.appendChild(item);

    // Increase the index.
    experienceIndex++;
}


/*
 * Add a project entry.
 */
function addProject() {

    // Get the project container.
    const container =
        document.getElementById("projects-container");

    // Create the project item.
    const item = document.createElement("div");

    // Apply styling class.
    item.className = "repeat-item";

    // Add project fields.
    item.innerHTML = `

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

                <label>
                    Project Name
                </label>

                <input
                    type="text"
                    name="projects[${projectIndex}][name]"
                    placeholder="Smart Portfolio"
                >

            </div>


            <div class="form-group">

                <label>
                    Technologies
                </label>

                <input
                    type="text"
                    name="projects[${projectIndex}][technologies]"
                    placeholder="PHP, MySQL, JavaScript"
                >

            </div>


            <div class="form-group">

                <label>
                    Project URL
                </label>

                <input
                    type="url"
                    name="projects[${projectIndex}][url]"
                    placeholder="https://github.com/yourname/project"
                >

            </div>


            <div class="form-group">

                <label>
                    Date
                </label>

                <input
                    type="text"
                    name="projects[${projectIndex}][date]"
                    placeholder="2026"
                >

            </div>

        </div>


        <div class="form-group">

            <label>
                Project Description
            </label>

            <textarea
                name="projects[${projectIndex}][description]"
                rows="4"
                placeholder="Explain what you built, the problem it solves and your contribution..."
            ></textarea>

        </div>

    `;

    // Add the project.
    container.appendChild(item);

    // Increase the project counter.
    projectIndex++;
}


/*
 * Add a certification.
 */
function addCertification() {

    // Get the certification container.
    const container =
        document.getElementById("certification-container");

    // Create a new item.
    const item = document.createElement("div");

    // Apply repeatable styling.
    item.className = "repeat-item";

    // Add certification fields.
    item.innerHTML = `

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

                <label>
                    Certification Name
                </label>

                <input
                    type="text"
                    name="certifications[${certificationIndex}][name]"
                    placeholder="AWS Cloud Practitioner"
                >

            </div>


            <div class="form-group">

                <label>
                    Issuing Organization
                </label>

                <input
                    type="text"
                    name="certifications[${certificationIndex}][organization]"
                    placeholder="Amazon Web Services"
                >

            </div>


            <div class="form-group">

                <label>
                    Date
                </label>

                <input
                    type="text"
                    name="certifications[${certificationIndex}][date]"
                    placeholder="2026"
                >

            </div>


            <div class="form-group">

                <label>
                    Credential URL
                </label>

                <input
                    type="url"
                    name="certifications[${certificationIndex}][url]"
                    placeholder="https://..."
                >

            </div>

        </div>

    `;

    // Add the certification.
    container.appendChild(item);

    // Increase the counter.
    certificationIndex++;
}


/*
 * Add an achievement.
 */
function addAchievement() {

    // Get the achievement container.
    const container =
        document.getElementById("achievement-container");

    // Create the achievement item.
    const item = document.createElement("div");

    // Apply repeatable styling.
    item.className = "repeat-item";

    // Add achievement fields.
    item.innerHTML = `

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

                <label>
                    Achievement Title
                </label>

                <input
                    type="text"
                    name="achievements[${achievementIndex}][title]"
                    placeholder="Winner - Hackathon 2026"
                >

            </div>


            <div class="form-group">

                <label>
                    Organization
                </label>

                <input
                    type="text"
                    name="achievements[${achievementIndex}][organization]"
                    placeholder="College / Organization"
                >

            </div>

        </div>


        <div class="form-group">

            <label>
                Description
            </label>

            <textarea
                name="achievements[${achievementIndex}][description]"
                rows="3"
                placeholder="Describe your achievement..."
            ></textarea>

        </div>

    `;

    // Add the achievement.
    container.appendChild(item);

    // Increase the achievement counter.
    achievementIndex++;
}

</script>

</body>

</html>