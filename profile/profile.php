<?php
// =========================================================
// STUDENT PROFILE
// File: profile/profile.php
// =========================================================

// ---------------------------------------------------------
// 1. START SESSION
// ---------------------------------------------------------
// The session is required to identify the logged-in student.
session_start();

// ---------------------------------------------------------
// 2. DATABASE CONNECTION
// ---------------------------------------------------------
// database.php is inside the config folder.
// Since this file is inside the profile folder,
// we use ../ to go one folder back.
require_once "../config/database.php";

// ---------------------------------------------------------
// 3. CHECK STUDENT LOGIN
// ---------------------------------------------------------
// Our student login stores the student's ID in:
// $_SESSION["user_id"]
//
// If user_id does not exist, the student is not logged in.
if (!isset($_SESSION["user_id"]) || empty($_SESSION["user_id"])) {

    // Send the student back to the login page.
    header("Location: ../auth/login.php");

    // Stop executing the remaining code.
    exit;
}

// ---------------------------------------------------------
// 4. GET LOGGED-IN STUDENT ID
// ---------------------------------------------------------
$user_id = (int) $_SESSION["user_id"];

// ---------------------------------------------------------
// 5. FETCH STUDENT PROFILE
// ---------------------------------------------------------
// We fetch only the profile belonging to the logged-in user.
//
// The ? is a placeholder.
// The actual user ID is safely supplied using bind_param().
$sql = "
    SELECT
        id,
        name,
        email,
        phone,
        location,
        date_of_birth,
        gender,
        skills,
        bio,
        profile_photo,
        email_verified,
        created_at
    FROM users
    WHERE id = ?
    LIMIT 1
";

// Prepare the SQL statement.
$stmt = $conn->prepare($sql);

// Check whether the statement was prepared successfully.
if (!$stmt) {

    die("Database query error: " . $conn->error);
}

// Bind the student ID.
// "i" means the value is an integer.
$stmt->bind_param("i", $user_id);

// Execute the query.
$stmt->execute();

// Get the result.
$result = $stmt->get_result();

// Fetch the student record.
$user = $result->fetch_assoc();

// Close the statement.
$stmt->close();

// ---------------------------------------------------------
// 6. CHECK WHETHER USER EXISTS
// ---------------------------------------------------------
if (!$user) {

    // Destroy the session because the user record
    // could not be found in the database.
    session_unset();
    session_destroy();

    // Send the user back to login.
    header("Location: ../auth/login.php");

    exit;
}

// ---------------------------------------------------------
// 7. HELPER FUNCTION FOR SAFE HTML OUTPUT
// ---------------------------------------------------------
// htmlspecialchars() prevents database text from being
// interpreted as HTML/JavaScript when displayed.
function e($value)
{
    return htmlspecialchars(
        (string) ($value ?? ""),
        ENT_QUOTES,
        "UTF-8"
    );
}

// ---------------------------------------------------------
// 8. PREPARE DISPLAY VALUES
// ---------------------------------------------------------

// Student name.
$student_name = trim($user["name"] ?? "");

// If name is empty, use a default name.
if ($student_name === "") {
    $student_name = "Student";
}

// Student email.
$student_email = trim($user["email"] ?? "");

// Phone number.
$phone = trim($user["phone"] ?? "");

// Location.
$location = trim($user["location"] ?? "");

// Date of birth.
$date_of_birth = trim($user["date_of_birth"] ?? "");

// Gender.
$gender = trim($user["gender"] ?? "");

// Skills.
$skills = trim($user["skills"] ?? "");

// About/bio.
$bio = trim($user["bio"] ?? "");

// Profile photo.
$profile_photo = trim($user["profile_photo"] ?? "");

// ---------------------------------------------------------
// 9. FORMAT DATE OF BIRTH
// ---------------------------------------------------------
// Database stores the date as YYYY-MM-DD.
// We display it in a more readable format.
$formatted_dob = "Not added";

if ($date_of_birth !== "") {

    $timestamp = strtotime($date_of_birth);

    if ($timestamp !== false) {
        $formatted_dob = date("d M Y", $timestamp);
    }
}

// ---------------------------------------------------------
// 10. PROFILE PHOTO PATH
// ---------------------------------------------------------
// If the student has uploaded a profile photo,
// use that image.
//
// The expected database value should be something like:
// profile/uploads/photo.jpg
//
// If there is no photo, a default avatar is displayed.
$photo_url = "";

if ($profile_photo !== "") {

    // If the database already contains a path beginning
    // with "profile/", use it directly.
    if (
        strpos($profile_photo, "profile/") === 0 ||
        strpos($profile_photo, "../") === 0
    ) {

        $photo_url = "../" . ltrim($profile_photo, "/");

    } else {

        // Otherwise assume the filename is stored.
        $photo_url = "uploads/" . basename($profile_photo);
    }
}

// ---------------------------------------------------------
// 11. CREATE INITIALS
// ---------------------------------------------------------
// If there is no profile photo,
// we display the student's initials.
$words = preg_split('/\s+/', trim($student_name));

$initials = "";

if (!empty($words[0])) {
    $initials .= strtoupper(substr($words[0], 0, 1));
}

if (count($words) > 1 && !empty($words[1])) {
    $initials .= strtoupper(substr($words[1], 0, 1));
}

// If initials are empty, use S.
if ($initials === "") {
    $initials = "S";
}

// ---------------------------------------------------------
// 12. EMAIL VERIFICATION STATUS
// ---------------------------------------------------------
$email_verified = (int) ($user["email_verified"] ?? 0);

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <!-- Character encoding -->
    <meta charset="UTF-8">

    <!-- Responsive design -->
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <!-- Browser title -->
    <title>My Profile | Smart Portfolio</title>

    <style>

        /* =================================================
           RESET
           ================================================= */

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        /* =================================================
           BODY
           ================================================= */

        body {
            font-family: Arial, Helvetica, sans-serif;
            background: #f5f7fb;
            color: #1f2937;
            min-height: 100vh;
        }

        /* =================================================
           TOP NAVIGATION
           ================================================= */

        .topbar {
            height: 72px;
            background: #ffffff;
            border-bottom: 1px solid #e5e7eb;

            display: flex;
            align-items: center;
            justify-content: space-between;

            padding: 0 35px;

            position: sticky;
            top: 0;
            z-index: 100;
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .brand-icon {
            width: 42px;
            height: 42px;

            background: linear-gradient(
                135deg,
                #6d28d9,
                #8b5cf6
            );

            border-radius: 12px;

            display: flex;
            align-items: center;
            justify-content: center;

            color: white;
            font-size: 20px;
            font-weight: bold;
        }

        .brand-text {
            font-size: 21px;
            font-weight: 800;
            color: #111827;
            letter-spacing: 0.3px;
        }

        .dashboard-btn {
            text-decoration: none;

            background: #f3f0ff;
            color: #6d28d9;

            padding: 11px 18px;

            border-radius: 9px;

            font-size: 14px;
            font-weight: 700;

            transition: 0.2s;
        }

        .dashboard-btn:hover {
            background: #e9ddff;
        }

        /* =================================================
           MAIN CONTAINER
           ================================================= */

        .container {
            width: min(1100px, 92%);
            margin: 35px auto 60px;
        }

        /* =================================================
           PAGE HEADER
           ================================================= */

        .page-header {
            margin-bottom: 25px;
        }

        .page-header h1 {
            font-size: 30px;
            color: #111827;
            margin-bottom: 7px;
        }

        .page-header p {
            color: #6b7280;
            font-size: 15px;
        }

        /* =================================================
           PROFILE HERO
           ================================================= */

        .profile-card {
            background: #ffffff;
            border-radius: 18px;

            padding: 30px;

            border: 1px solid #e5e7eb;

            box-shadow:
                0 8px 25px rgba(15, 23, 42, 0.06);

            margin-bottom: 22px;
        }

        .profile-header {
            display: flex;
            align-items: center;
            justify-content: space-between;

            gap: 25px;
        }

        .profile-main {
            display: flex;
            align-items: center;
            gap: 22px;
        }

        /* =================================================
           PROFILE PHOTO
           ================================================= */

        .profile-photo {
            width: 110px;
            height: 110px;

            border-radius: 50%;

            object-fit: cover;

            border: 5px solid #f1edff;

            box-shadow:
                0 5px 18px rgba(109, 40, 217, 0.15);
        }

        .profile-initials {
            width: 110px;
            height: 110px;

            border-radius: 50%;

            background: linear-gradient(
                135deg,
                #6d28d9,
                #8b5cf6
            );

            color: white;

            display: flex;
            align-items: center;
            justify-content: center;

            font-size: 34px;
            font-weight: 800;

            border: 5px solid #f1edff;

            box-shadow:
                0 5px 18px rgba(109, 40, 217, 0.15);
        }

        .profile-name {
            font-size: 28px;
            font-weight: 800;
            color: #111827;
            margin-bottom: 7px;
        }

        .profile-email {
            color: #6b7280;
            font-size: 15px;
            margin-bottom: 10px;
        }

        .verified {
            display: inline-flex;
            align-items: center;
            gap: 5px;

            background: #ecfdf5;
            color: #047857;

            padding: 5px 10px;

            border-radius: 20px;

            font-size: 12px;
            font-weight: 700;
        }

        .not-verified {
            display: inline-flex;
            align-items: center;
            gap: 5px;

            background: #fff7ed;
            color: #c2410c;

            padding: 5px 10px;

            border-radius: 20px;

            font-size: 12px;
            font-weight: 700;
        }

        /* =================================================
           EDIT BUTTON
           ================================================= */

        .edit-btn {
            text-decoration: none;

            background: #6d28d9;
            color: white;

            padding: 12px 20px;

            border-radius: 9px;

            font-size: 14px;
            font-weight: 700;

            display: inline-flex;
            align-items: center;
            gap: 7px;

            transition: 0.2s;
        }

        .edit-btn:hover {
            background: #5b21b6;
            transform: translateY(-1px);
        }

        /* =================================================
           INFORMATION GRID
           ================================================= */

        .info-card {
            background: #ffffff;

            border-radius: 18px;

            border: 1px solid #e5e7eb;

            box-shadow:
                0 8px 25px rgba(15, 23, 42, 0.05);

            padding: 30px;

            margin-bottom: 22px;
        }

        .section-title {
            font-size: 20px;
            font-weight: 800;

            color: #111827;

            margin-bottom: 22px;

            display: flex;
            align-items: center;
            gap: 9px;
        }

        .info-grid {
            display: grid;

            grid-template-columns:
                repeat(2, minmax(0, 1fr));

            gap: 20px;
        }

        .info-item {
            background: #f8fafc;

            border: 1px solid #eef2f7;

            border-radius: 12px;

            padding: 17px;
        }

        .info-label {
            font-size: 12px;

            color: #6b7280;

            text-transform: uppercase;

            letter-spacing: 0.6px;

            font-weight: 700;

            margin-bottom: 7px;
        }

        .info-value {
            font-size: 15px;

            color: #111827;

            font-weight: 600;

            word-break: break-word;
        }

        .empty-value {
            color: #9ca3af;
            font-weight: 500;
        }

        /* =================================================
           SKILLS
           ================================================= */

        .skills-box {
            background: #f8fafc;

            border: 1px solid #eef2f7;

            border-radius: 12px;

            padding: 20px;
        }

        .skills-container {
            display: flex;

            flex-wrap: wrap;

            gap: 9px;
        }

        .skill {
            background: #f1edff;

            color: #6d28d9;

            padding: 8px 13px;

            border-radius: 20px;

            font-size: 13px;

            font-weight: 700;
        }

        /* =================================================
           BIO
           ================================================= */

        .bio-box {
            background: #f8fafc;

            border: 1px solid #eef2f7;

            border-radius: 12px;

            padding: 20px;

            color: #4b5563;

            font-size: 15px;

            line-height: 1.7;

            white-space: pre-wrap;
        }

        /* =================================================
           EMPTY PROFILE MESSAGE
           ================================================= */

        .profile-completion {
            background: linear-gradient(
                135deg,
                #f5f3ff,
                #faf5ff
            );

            border: 1px solid #ddd6fe;

            border-radius: 14px;

            padding: 20px;

            margin-bottom: 22px;

            display: flex;

            align-items: center;

            justify-content: space-between;

            gap: 20px;
        }

        .completion-text h3 {
            color: #5b21b6;

            font-size: 17px;

            margin-bottom: 6px;
        }

        .completion-text p {
            color: #6b7280;

            font-size: 13px;
        }

        /* =================================================
           RESPONSIVE DESIGN
           ================================================= */

        @media (max-width: 750px) {

            .topbar {
                padding: 0 18px;
            }

            .brand-text {
                font-size: 18px;
            }

            .dashboard-btn {
                padding: 9px 12px;
                font-size: 12px;
            }

            .container {
                width: 94%;
                margin-top: 25px;
            }

            .profile-header {
                flex-direction: column;

                align-items: flex-start;
            }

            .profile-main {
                width: 100%;
            }

            .edit-btn {
                width: 100%;

                justify-content: center;
            }

            .info-grid {
                grid-template-columns: 1fr;
            }

            .profile-name {
                font-size: 23px;
            }

            .profile-photo,
            .profile-initials {
                width: 85px;
                height: 85px;
            }

            .profile-initials {
                font-size: 27px;
            }

            .profile-card,
            .info-card {
                padding: 20px;
            }

            .profile-completion {
                flex-direction: column;
                align-items: flex-start;
            }
        }

    </style>

</head>

<body>

    <!-- =====================================================
         TOP NAVIGATION
         ===================================================== -->

    <header class="topbar">

        <div class="brand">

            <div class="brand-icon">
                SP
            </div>

            <div class="brand-text">
                SMART PORTFOLIO
            </div>

        </div>

        <a
            href="../dashboard.php"
            class="dashboard-btn"
        >
            ← Dashboard
        </a>

    </header>


    <!-- =====================================================
         MAIN CONTENT
         ===================================================== -->

    <main class="container">

        <!-- PAGE HEADER -->

        <div class="page-header">

            <h1>
                My Profile
            </h1>

            <p>
                View and manage your personal and professional information.
            </p>

        </div>


        <!-- =================================================
             PROFILE HEADER CARD
             ================================================= -->

        <section class="profile-card">

            <div class="profile-header">

                <div class="profile-main">

                    <?php if ($photo_url !== ""): ?>

                        <!-- Student profile photo -->

                        <img
                            src="<?php echo e($photo_url); ?>"
                            alt="Profile Photo"
                            class="profile-photo"
                            onerror="this.style.display='none'; document.getElementById('profileInitials').style.display='flex';"
                        >

                        <!-- Fallback initials -->

                        <div
                            id="profileInitials"
                            class="profile-initials"
                            style="display:none;"
                        >
                            <?php echo e($initials); ?>
                        </div>

                    <?php else: ?>

                        <!-- Initials when no profile photo exists -->

                        <div class="profile-initials">
                            <?php echo e($initials); ?>
                        </div>

                    <?php endif; ?>


                    <div>

                        <div class="profile-name">
                            <?php echo e($student_name); ?>
                        </div>

                        <div class="profile-email">
                            <?php echo e($student_email); ?>
                        </div>


                        <?php if ($email_verified === 1): ?>

                            <span class="verified">
                                ✓ Email Verified
                            </span>

                        <?php else: ?>

                            <span class="not-verified">
                                ! Email Not Verified
                            </span>

                        <?php endif; ?>

                    </div>

                </div>


                <!-- EDIT PROFILE BUTTON -->

                <a
                    href="edit_profile.php"
                    class="edit-btn"
                >
                    ✎ Edit Profile
                </a>

            </div>

        </section>


        <!-- =================================================
             PROFILE COMPLETION MESSAGE
             ================================================= -->

        <?php

        // Count how many optional profile fields are filled.

        $filled_fields = 0;
        $total_fields = 6;

        if ($phone !== "") {
            $filled_fields++;
        }

        if ($location !== "") {
            $filled_fields++;
        }

        if ($date_of_birth !== "") {
            $filled_fields++;
        }

        if ($gender !== "") {
            $filled_fields++;
        }

        if ($skills !== "") {
            $filled_fields++;
        }

        if ($bio !== "") {
            $filled_fields++;
        }

        $completion = round(
            ($filled_fields / $total_fields) * 100
        );

        ?>


        <?php if ($completion < 100): ?>

            <section class="profile-completion">

                <div class="completion-text">

                    <h3>
                        Complete your profile
                    </h3>

                    <p>
                        Your profile is <?php echo $completion; ?>% complete.
                        Add your remaining information to build a complete professional profile.
                    </p>

                </div>

                <a
                    href="edit_profile.php"
                    class="edit-btn"
                >
                    Complete Profile
                </a>

            </section>

        <?php endif; ?>


        <!-- =================================================
             PERSONAL INFORMATION
             ================================================= -->

        <section class="info-card">

            <h2 class="section-title">
                👤 Personal Information
            </h2>


            <div class="info-grid">

                <!-- Phone -->

                <div class="info-item">

                    <div class="info-label">
                        Phone Number
                    </div>

                    <div class="info-value">

                        <?php if ($phone !== ""): ?>

                            <?php echo e($phone); ?>

                        <?php else: ?>

                            <span class="empty-value">
                                Not added
                            </span>

                        <?php endif; ?>

                    </div>

                </div>


                <!-- Location -->

                <div class="info-item">

                    <div class="info-label">
                        Location
                    </div>

                    <div class="info-value">

                        <?php if ($location !== ""): ?>

                            <?php echo e($location); ?>

                        <?php else: ?>

                            <span class="empty-value">
                                Not added
                            </span>

                        <?php endif; ?>

                    </div>

                </div>


                <!-- Date of Birth -->

                <div class="info-item">

                    <div class="info-label">
                        Date of Birth
                    </div>

                    <div class="info-value">

                        <?php echo e($formatted_dob); ?>

                    </div>

                </div>


                <!-- Gender -->

                <div class="info-item">

                    <div class="info-label">
                        Gender
                    </div>

                    <div class="info-value">

                        <?php if ($gender !== ""): ?>

                            <?php echo e($gender); ?>

                        <?php else: ?>

                            <span class="empty-value">
                                Not added
                            </span>

                        <?php endif; ?>

                    </div>

                </div>

            </div>

        </section>


        <!-- =================================================
             SKILLS
             ================================================= -->

        <section class="info-card">

            <h2 class="section-title">
                💡 Skills
            </h2>

            <div class="skills-box">

                <?php if ($skills !== ""): ?>

                    <div class="skills-container">

                        <?php

                        // Skills can be stored like:
                        //
                        // PHP, MySQL, HTML, CSS, JavaScript
                        //
                        // Convert them into separate skill badges.

                        $skill_list = preg_split(
                            '/[,;\n]+/',
                            $skills
                        );

                        foreach ($skill_list as $skill):

                            $skill = trim($skill);

                            if ($skill === "") {
                                continue;
                            }

                        ?>

                            <span class="skill">
                                <?php echo e($skill); ?>
                            </span>

                        <?php endforeach; ?>

                    </div>

                <?php else: ?>

                    <span class="empty-value">
                        No skills added yet.
                    </span>

                <?php endif; ?>

            </div>

        </section>


        <!-- =================================================
             ABOUT ME
             ================================================= -->

        <section class="info-card">

            <h2 class="section-title">
                📝 About Me
            </h2>

            <div class="bio-box">

                <?php if ($bio !== ""): ?>

                    <?php echo e($bio); ?>

                <?php else: ?>

                    <span class="empty-value">
                        No information added yet.
                    </span>

                <?php endif; ?>

            </div>

        </section>


    </main>

</body>

</html>