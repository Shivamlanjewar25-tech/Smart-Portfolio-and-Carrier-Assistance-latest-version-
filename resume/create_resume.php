<?php

// =========================================================
// SMART PORTFOLIO - CREATE PROFESSIONAL RESUME
// =========================================================

// Start the PHP session.
session_start();

// ---------------------------------------------------------
// LOGIN PROTECTION
// ---------------------------------------------------------

// Make sure the user is logged in.
if (!isset($_SESSION['user_id'])) {

    // Redirect unauthenticated users to login.
    header("Location: ../auth/login.php");

    // Stop execution.
    exit();
}

// ---------------------------------------------------------
// DATABASE CONNECTION
// ---------------------------------------------------------

// Load the project database connection.
require_once "../config/database.php";

// Get the logged-in user's ID.
$user_id = (int) $_SESSION['user_id'];

// ---------------------------------------------------------
// USER INFORMATION
// ---------------------------------------------------------

// Get the user's name from the available session variable.
$user_name =
    $_SESSION['user_name']
    ?? $_SESSION['name']
    ?? $_SESSION['username']
    ?? "Your Name";

// Get the user's email from the available session variable.
$user_email =
    $_SESSION['user_email']
    ?? $_SESSION['email']
    ?? "";

// ---------------------------------------------------------
// VARIABLES
// ---------------------------------------------------------

$error_message = "";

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
// MAKE SURE resume_data COLUMN EXISTS
// ---------------------------------------------------------

// Check whether the resume_data column exists.
$column_check = $conn->query(
    "SHOW COLUMNS FROM resumes LIKE 'resume_data'"
);

// Add the column if it does not exist.
if ($column_check && $column_check->num_rows === 0) {

    $conn->query(
        "ALTER TABLE resumes ADD COLUMN resume_data LONGTEXT NULL"
    );
}

// ---------------------------------------------------------
// HELPER FUNCTION
// ---------------------------------------------------------

// Clean a submitted value.
function clean_value($value)
{
    return trim((string) $value);
}

// ---------------------------------------------------------
// FORM SUBMISSION
// ---------------------------------------------------------

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // -----------------------------------------------------
    // BASIC INFORMATION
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
    // REPEATING DATA
    // -----------------------------------------------------

    // Read education entries.
    $education = $_POST['education'] ?? [];

    // Read experience entries.
    $experience = $_POST['experience'] ?? [];

    // Read project entries.
    $projects = $_POST['projects'] ?? [];

    // Read certification entries.
    $certifications = $_POST['certifications'] ?? [];

    // Read achievement entries.
    $achievements = $_POST['achievements'] ?? [];

    // Make sure all repeating sections are arrays.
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

        $error_message = "Please enter a resume title.";

    } elseif ($professional_title === "") {

        $error_message = "Please enter your professional title.";

    } elseif ($summary === "") {

        $error_message = "Please write your professional summary.";

    } elseif ($skills === "") {

        $error_message = "Please add at least one skill.";

    } else {

        // -------------------------------------------------
        // RESUME JSON DATA
        // -------------------------------------------------

        // Store advanced resume sections in JSON.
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
            JSON_UNESCAPED_SLASHES |
            JSON_UNESCAPED_UNICODE
        );

        // Make sure JSON conversion succeeded.
        if ($resume_json === false) {

            $error_message =
                "Unable to prepare resume data.";

        } else {

            // -------------------------------------------------
            // INSERT RESUME
            // -------------------------------------------------

            $sql = "
                INSERT INTO resumes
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
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
            ";

            // Prepare the database query.
            $stmt = $conn->prepare($sql);

            // Check preparation.
            if (!$stmt) {

                $error_message =
                    "Database error: " . $conn->error;

            } else {

                // Bind all values.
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

                // Execute INSERT.
                if ($stmt->execute()) {

                    // Get the newly-created resume ID.
                    $resume_id = $stmt->insert_id;

                    // Close the statement.
                    $stmt->close();

                    // Open the resume preview.
                    header(
                        "Location: resume_preview.php?id=" .
                        $resume_id
                    );

                    // Stop execution.
                    exit();

                } else {

                    $error_message =
                        "Unable to save the resume: " .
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
        Create Professional Resume | Smart Portfolio
    </title>

    <link
        rel="stylesheet"
        href="./create_resume.css?v=20"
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
                Create Professional Resume
            </h1>

            <p>
                Build a recruiter-ready resume with your complete professional profile.
            </p>

        </div>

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
         MAIN LAYOUT
         ===================================================== -->

    <div class="resume-layout">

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

                        <span class="section-number">00</span>

                        <div>

                            <h2>Resume Setup</h2>

                            <p>
                                Give your resume a clear title and professional identity.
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
                                placeholder="Software Developer Resume"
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
                                Add the contact information recruiters need.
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

                            <small>
                                Your name comes from your registered account.
                            </small>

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
                                Introduce yourself in a concise recruiter-friendly way.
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

                        <span class="section-number">03</span>

                        <div>

                            <h2>Skills</h2>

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

                        <span class="section-number">04</span>

                        <div>

                            <h2>Education</h2>

                            <p>
                                Add your academic qualifications.
                            </p>

                        </div>

                    </div>


                    <div id="education-container">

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
                                    placeholder="CGPA, coursework, achievements, etc."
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
                     05 EXPERIENCE
                     ================================================= -->

                <section class="resume-section">

                    <div class="section-heading">

                        <span class="section-number">05</span>

                        <div>

                            <h2>Work Experience</h2>

                            <p>
                                Highlight internships, jobs and practical experience.
                            </p>

                        </div>

                    </div>


                    <div id="experience-container"></div>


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
                                Showcase projects that demonstrate your abilities.
                            </p>

                        </div>

                    </div>


                    <div id="projects-container"></div>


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
                                Add relevant professional certifications.
                            </p>

                        </div>

                    </div>


                    <div id="certification-container"></div>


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
                                Add awards, competitions and important achievements.
                            </p>

                        </div>

                    </div>


                    <div id="achievement-container"></div>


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
             SIDEBAR
             ================================================= -->

        <aside class="resume-sidebar">

            <div class="tips-card">

                <div class="tips-header">

                    <span class="tips-icon">✦</span>

                    <div>

                        <h3>Professional Tips</h3>

                        <p>Build a stronger resume</p>

                    </div>

                </div>


                <div class="tip-item">

                    <span class="tip-check">✓</span>

                    <div>

                        <strong>Summary</strong>

                        <p>
                            Keep your summary concise and focused.
                        </p>

                    </div>

                </div>


                <div class="tip-item">

                    <span class="tip-check">✓</span>

                    <div>

                        <strong>Skills</strong>

                        <p>
                            Include skills relevant to your target job.
                        </p>

                    </div>

                </div>


                <div class="tip-item">

                    <span class="tip-check">✓</span>

                    <div>

                        <strong>Experience</strong>

                        <p>
                            Focus on achievements instead of only duties.
                        </p>

                    </div>

                </div>


                <div class="tip-item">

                    <span class="tip-check">✓</span>

                    <div>

                        <strong>Projects</strong>

                        <p>
                            Add real projects with measurable results.
                        </p>

                    </div>

                </div>


                <div class="tip-item">

                    <span class="tip-check">✓</span>

                    <div>

                        <strong>ATS Friendly</strong>

                        <p>
                            Use clear headings and simple professional formatting.
                        </p>

                    </div>

                </div>

            </div>

        </aside>

    </div>

</div>


<script>

/*
 * Counters for dynamically-created resume sections.
 */
let educationIndex = 1;
let experienceIndex = 0;
let projectIndex = 0;
let certificationIndex = 0;
let achievementIndex = 0;


/*
 * Remove a repeatable resume item.
 */
function removeItem(button) {

    const item = button.closest(".repeat-item");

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
                placeholder="CGPA, coursework, achievements..."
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
                placeholder="Describe responsibilities, technologies and achievements..."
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
                placeholder="Explain what you built and your contribution..."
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