<?php
// =========================================================
// STUDENT EDIT PROFILE
// File: profile/edit_profile.php
// =========================================================

// ---------------------------------------------------------
// 1. START SESSION
// ---------------------------------------------------------
// Session is required to identify the logged-in student.
session_start();

// ---------------------------------------------------------
// 2. DATABASE CONNECTION
// ---------------------------------------------------------
// database.php is inside the config folder.
// This file is inside the profile folder,
// so ../ moves one folder back.
require_once "../config/database.php";

// ---------------------------------------------------------
// 3. CHECK STUDENT LOGIN
// ---------------------------------------------------------
// Only a logged-in student can edit a profile.
if (!isset($_SESSION["user_id"]) || empty($_SESSION["user_id"])) {

    header("Location: ../auth/login.php");
    exit;
}

// ---------------------------------------------------------
// 4. GET LOGGED-IN STUDENT ID
// ---------------------------------------------------------
$user_id = (int) $_SESSION["user_id"];

// ---------------------------------------------------------
// 5. HELPER FUNCTION
// ---------------------------------------------------------
// This function safely displays text inside HTML.
function e($value)
{
    return htmlspecialchars(
        (string) ($value ?? ""),
        ENT_QUOTES,
        "UTF-8"
    );
}

// ---------------------------------------------------------
// 6. VARIABLES
// ---------------------------------------------------------

$name = "";
$email = "";
$phone = "";
$location = "";
$date_of_birth = "";
$gender = "";
$skills = "";
$bio = "";
$profile_photo = "";

$error = "";
$success = "";

// ---------------------------------------------------------
// 7. FETCH CURRENT USER DATA
// ---------------------------------------------------------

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
        profile_photo
    FROM users
    WHERE id = ?
    LIMIT 1
";

$stmt = $conn->prepare($sql);

if (!$stmt) {

    die("Database query error: " . $conn->error);
}

// Bind logged-in user's ID.
$stmt->bind_param("i", $user_id);

// Execute query.
$stmt->execute();

// Get result.
$result = $stmt->get_result();

// Get user record.
$user = $result->fetch_assoc();

// Close statement.
$stmt->close();

// ---------------------------------------------------------
// 8. CHECK USER
// ---------------------------------------------------------

if (!$user) {

    session_unset();
    session_destroy();

    header("Location: ../auth/login.php");
    exit;
}

// ---------------------------------------------------------
// 9. LOAD CURRENT VALUES
// ---------------------------------------------------------

$name = trim($user["name"] ?? "");
$email = trim($user["email"] ?? "");
$phone = trim($user["phone"] ?? "");
$location = trim($user["location"] ?? "");
$date_of_birth = trim($user["date_of_birth"] ?? "");
$gender = trim($user["gender"] ?? "");
$skills = trim($user["skills"] ?? "");
$bio = trim($user["bio"] ?? "");
$profile_photo = trim($user["profile_photo"] ?? "");

// ---------------------------------------------------------
// 10. HANDLE FORM SUBMISSION
// ---------------------------------------------------------

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // -----------------------------------------------------
    // Get submitted values
    // -----------------------------------------------------

    $name = trim($_POST["name"] ?? "");
    $phone = trim($_POST["phone"] ?? "");
    $location = trim($_POST["location"] ?? "");
    $date_of_birth = trim($_POST["date_of_birth"] ?? "");
    $gender = trim($_POST["gender"] ?? "");
    $skills = trim($_POST["skills"] ?? "");
    $bio = trim($_POST["bio"] ?? "");

    // -----------------------------------------------------
    // Remove profile photo request
    // -----------------------------------------------------

    $remove_photo = isset($_POST["remove_photo"])
        && $_POST["remove_photo"] === "1";

    // -----------------------------------------------------
    // Validate name
    // -----------------------------------------------------

    if ($name === "") {

        $error = "Please enter your name.";
    }

    // -----------------------------------------------------
    // Validate name length
    // -----------------------------------------------------

    if ($error === "" && strlen($name) > 100) {

        $error = "Name cannot be longer than 100 characters.";
    }

    // -----------------------------------------------------
    // Validate phone
    // -----------------------------------------------------

    if ($error === "" && $phone !== "") {

        // Allows digits, spaces, +, -, (, )
        if (!preg_match('/^[0-9+\-\s()]{7,20}$/', $phone)) {

            $error = "Please enter a valid phone number.";
        }
    }

    // -----------------------------------------------------
    // Validate location length
    // -----------------------------------------------------

    if ($error === "" && strlen($location) > 150) {

        $error = "Location cannot be longer than 150 characters.";
    }

    // -----------------------------------------------------
    // Validate date
    // -----------------------------------------------------

    if ($error === "" && $date_of_birth !== "") {

        $date_object = DateTime::createFromFormat(
            "Y-m-d",
            $date_of_birth
        );

        if (
            !$date_object ||
            $date_object->format("Y-m-d") !== $date_of_birth
        ) {

            $error = "Please enter a valid date of birth.";
        }
    }

    // -----------------------------------------------------
    // Validate gender
    // -----------------------------------------------------

    $allowed_genders = [
        "",
        "Male",
        "Female",
        "Other",
        "Prefer not to say"
    ];

    if (
        $error === "" &&
        !in_array($gender, $allowed_genders, true)
    ) {

        $error = "Please select a valid gender.";
    }

    // -----------------------------------------------------
    // Validate skills
    // -----------------------------------------------------

    if ($error === "" && strlen($skills) > 1000) {

        $error = "Skills information is too long.";
    }

    // -----------------------------------------------------
    // Validate bio
    // -----------------------------------------------------

    if ($error === "" && strlen($bio) > 3000) {

        $error = "About Me cannot be longer than 3000 characters.";
    }

    // =====================================================
    // 11. HANDLE PROFILE PHOTO
    // =====================================================

    $new_profile_photo = $profile_photo;

    $new_uploaded_file = "";
    $old_photo_to_delete = "";

    if ($error === "") {

        // -------------------------------------------------
        // Remove existing photo
        // -------------------------------------------------

        if ($remove_photo && $profile_photo !== "") {

            $old_photo_to_delete = $profile_photo;

            $new_profile_photo = "";
        }

        // -------------------------------------------------
        // Check whether a new image was uploaded
        // -------------------------------------------------

        if (
            isset($_FILES["profile_photo"]) &&
            $_FILES["profile_photo"]["error"] !== UPLOAD_ERR_NO_FILE
        ) {

            // Get upload error code.
            $upload_error = $_FILES["profile_photo"]["error"];

            // -------------------------------------------------
            // Check upload error
            // -------------------------------------------------

            if ($upload_error !== UPLOAD_ERR_OK) {

                $error = "There was a problem uploading the profile photo.";

            } else {

                // -------------------------------------------------
                // Maximum file size: 2 MB
                // -------------------------------------------------

                $max_file_size = 2 * 1024 * 1024;

                if (
                    $_FILES["profile_photo"]["size"] >
                    $max_file_size
                ) {

                    $error = "Profile photo must be smaller than 2 MB.";
                }
            }

            // -------------------------------------------------
            // Validate image type
            // -------------------------------------------------

            if ($error === "") {

                $tmp_file =
                    $_FILES["profile_photo"]["tmp_name"];

                // Get MIME type using finfo.
                $finfo = finfo_open(FILEINFO_MIME_TYPE);

                if (!$finfo) {

                    $error =
                        "Unable to check the uploaded image.";

                } else {

                    $mime_type =
                        finfo_file(
                            $finfo,
                            $tmp_file
                        );

                    finfo_close($finfo);

                    // Allowed MIME types.
                    $allowed_types = [
                        "image/jpeg" => "jpg",
                        "image/png" => "png",
                        "image/webp" => "webp"
                    ];

                    if (
                        !isset(
                            $allowed_types[$mime_type]
                        )
                    ) {

                        $error =
                            "Only JPG, PNG and WEBP images are allowed.";

                    } else {

                        // -------------------------------------------------
                        // Create uploads directory if necessary
                        // -------------------------------------------------

                        $upload_directory =
                            __DIR__ . "/uploads";

                        if (
                            !is_dir(
                                $upload_directory
                            )
                        ) {

                            if (
                                !mkdir(
                                    $upload_directory,
                                    0755,
                                    true
                                )
                            ) {

                                $error =
                                    "Unable to create the profile upload folder.";
                            }
                        }

                        // -------------------------------------------------
                        // Generate unique filename
                        // -------------------------------------------------

                        if ($error === "") {

                            $extension =
                                $allowed_types[$mime_type];

                            try {

                                $random_name =
                                    bin2hex(
                                        random_bytes(16)
                                    );

                            } catch (Exception $e) {

                                $random_name =
                                    uniqid(
                                        "profile_",
                                        true
                                    );
                            }

                            $new_uploaded_file =
                                $random_name .
                                "." .
                                $extension;

                            $destination =
                                $upload_directory .
                                "/" .
                                $new_uploaded_file;

                            // -------------------------------------------------
                            // Move uploaded image
                            // -------------------------------------------------

                            if (
                                !move_uploaded_file(
                                    $tmp_file,
                                    $destination
                                )
                            ) {

                                $error =
                                    "Unable to save the profile photo.";

                                $new_uploaded_file = "";
                            }
                        }
                    }
                }
            }

            // -------------------------------------------------
            // If upload succeeded, save new path
            // -------------------------------------------------

            if (
                $error === "" &&
                $new_uploaded_file !== ""
            ) {

                // Database stores path relative to project root.
                $new_profile_photo =
                    "profile/uploads/" .
                    $new_uploaded_file;

                // Existing photo should be deleted after
                // successful database update.
                if ($profile_photo !== "") {

                    $old_photo_to_delete =
                        $profile_photo;
                }
            }
        }
    }

    // =====================================================
    // 12. UPDATE DATABASE
    // =====================================================

    if ($error === "") {

        $update_sql = "
            UPDATE users
            SET
                name = ?,
                phone = ?,
                location = ?,
                date_of_birth = NULLIF(?, ''),
                gender = ?,
                skills = ?,
                bio = ?,
                profile_photo = ?
            WHERE id = ?
            LIMIT 1
        ";

        $update_stmt =
            $conn->prepare($update_sql);

        if (!$update_stmt) {

            $error =
                "Unable to prepare profile update: " .
                $conn->error;

        } else {

            // Bind values.
            $update_stmt->bind_param(
                "ssssssssi",
                $name,
                $phone,
                $location,
                $date_of_birth,
                $gender,
                $skills,
                $bio,
                $new_profile_photo,
                $user_id
            );

            // Execute update.
            if ($update_stmt->execute()) {

                // ---------------------------------------------
                // Delete old profile photo
                // only after successful DB update.
                // ---------------------------------------------

                if (
                    $old_photo_to_delete !== "" &&
                    $old_photo_to_delete !==
                    $new_profile_photo
                ) {

                    // Convert database path to physical path.

                    if (
                        strpos(
                            $old_photo_to_delete,
                            "profile/"
                        ) === 0
                    ) {

                        $old_photo_path =
                            dirname(__DIR__) .
                            "/" .
                            $old_photo_to_delete;

                        if (
                            is_file(
                                $old_photo_path
                            )
                        ) {

                            @unlink(
                                $old_photo_path
                            );
                        }
                    }
                }

                // ---------------------------------------------
                // Show success message.
                // ---------------------------------------------

                $success =
                    "Profile updated successfully.";

                // ---------------------------------------------
                // Reload profile photo variable.
                // ---------------------------------------------

                $profile_photo =
                    $new_profile_photo;

            } else {

                // ---------------------------------------------
                // If database update failed and a new image
                // was uploaded, delete that new image.
                // ---------------------------------------------

                if (
                    $new_uploaded_file !== ""
                ) {

                    $new_file_path =
                        __DIR__ .
                        "/uploads/" .
                        $new_uploaded_file;

                    if (
                        is_file(
                            $new_file_path
                        )
                    ) {

                        @unlink(
                            $new_file_path
                        );
                    }
                }

                $error =
                    "Unable to update your profile. Please try again.";
            }

            $update_stmt->close();
        }
    }
}

// =========================================================
// 13. PREPARE CURRENT PHOTO URL
// =========================================================

$photo_url = "";

if ($profile_photo !== "") {

    if (
        strpos(
            $profile_photo,
            "profile/"
        ) === 0
    ) {

        $photo_url =
            "../" .
            ltrim(
                $profile_photo,
                "/"
            );

    } else {

        $photo_url =
            "uploads/" .
            basename(
                $profile_photo
            );
    }
}

// =========================================================
// 14. CREATE INITIALS
// =========================================================

$words =
    preg_split(
        '/\s+/',
        trim($name)
    );

$initials = "";

if (!empty($words[0])) {

    $initials .=
        strtoupper(
            substr(
                $words[0],
                0,
                1
            )
        );
}

if (
    count($words) > 1 &&
    !empty($words[1])
) {

    $initials .=
        strtoupper(
            substr(
                $words[1],
                0,
                1
            )
        );
}

if ($initials === "") {

    $initials = "S";
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <!-- =====================================================
         BASIC PAGE INFORMATION
         ===================================================== -->

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Edit Profile | Smart Portfolio</title>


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
            font-family:
                Arial,
                Helvetica,
                sans-serif;

            background: #f5f7fb;

            color: #1f2937;

            min-height: 100vh;
        }


        /* =================================================
           TOPBAR
           ================================================= */

        .topbar {
            height: 72px;

            background: #ffffff;

            border-bottom:
                1px solid #e5e7eb;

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

            background:
                linear-gradient(
                    135deg,
                    #6d28d9,
                    #8b5cf6
                );

            border-radius: 12px;

            display: flex;

            align-items: center;

            justify-content: center;

            color: #ffffff;

            font-size: 18px;

            font-weight: 800;
        }


        .brand-text {
            font-size: 21px;

            font-weight: 800;

            color: #111827;
        }


        .back-btn {
            text-decoration: none;

            background: #f3f0ff;

            color: #6d28d9;

            padding: 11px 18px;

            border-radius: 9px;

            font-size: 14px;

            font-weight: 700;

            transition: 0.2s;
        }


        .back-btn:hover {
            background: #e9ddff;
        }


        /* =================================================
           MAIN
           ================================================= */

        .container {
            width: min(950px, 92%);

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
           FORM CARD
           ================================================= */

        .form-card {
            background: #ffffff;

            border:
                1px solid #e5e7eb;

            border-radius: 18px;

            padding: 30px;

            box-shadow:
                0 8px 25px
                rgba(
                    15,
                    23,
                    42,
                    0.06
                );
        }


        /* =================================================
           ALERTS
           ================================================= */

        .alert {
            padding: 13px 16px;

            border-radius: 10px;

            margin-bottom: 22px;

            font-size: 14px;

            line-height: 1.5;
        }


        .alert-error {
            background: #fef2f2;

            border:
                1px solid #fecaca;

            color: #b91c1c;
        }


        .alert-success {
            background: #ecfdf5;

            border:
                1px solid #a7f3d0;

            color: #047857;
        }


        /* =================================================
           SECTION
           ================================================= */

        .form-section {
            margin-bottom: 30px;
        }


        .section-title {
            font-size: 19px;

            font-weight: 800;

            color: #111827;

            margin-bottom: 20px;

            padding-bottom: 12px;

            border-bottom:
                1px solid #eef2f7;
        }


        /* =================================================
           PROFILE PHOTO AREA
           ================================================= */

        .photo-area {
            display: flex;

            align-items: center;

            gap: 25px;

            margin-bottom: 10px;
        }


        .current-photo,
        .photo-initials {
            width: 105px;

            height: 105px;

            flex-shrink: 0;

            border-radius: 50%;

            border:
                5px solid #f1edff;
        }


        .current-photo {
            object-fit: cover;
        }


        .photo-initials {
            background:
                linear-gradient(
                    135deg,
                    #6d28d9,
                    #8b5cf6
                );

            color: white;

            display: flex;

            align-items: center;

            justify-content: center;

            font-size: 30px;

            font-weight: 800;
        }


        .photo-content {
            flex: 1;
        }


        .photo-content h3 {
            font-size: 16px;

            color: #111827;

            margin-bottom: 6px;
        }


        .photo-content p {
            color: #6b7280;

            font-size: 13px;

            margin-bottom: 13px;

            line-height: 1.5;
        }


        .file-input {
            width: 100%;

            font-size: 13px;

            color: #4b5563;
        }


        .file-input::file-selector-button {
            border: none;

            background: #f1edff;

            color: #6d28d9;

            padding: 9px 13px;

            border-radius: 8px;

            font-weight: 700;

            cursor: pointer;

            margin-right: 10px;
        }


        /* =================================================
           FORM GRID
           ================================================= */

        .form-grid {
            display: grid;

            grid-template-columns:
                repeat(2, minmax(0, 1fr));

            gap: 20px;
        }


        .form-group {
            margin-bottom: 3px;
        }


        .full-width {
            grid-column: 1 / -1;
        }


        /* =================================================
           LABEL
           ================================================= */

        label {
            display: block;

            font-size: 13px;

            font-weight: 700;

            color: #374151;

            margin-bottom: 8px;
        }


        .required {
            color: #dc2626;
        }


        /* =================================================
           INPUTS
           ================================================= */

        input[type="text"],
        input[type="tel"],
        input[type="date"],
        select,
        textarea {
            width: 100%;

            border:
                1px solid #d1d5db;

            background: #ffffff;

            color: #111827;

            border-radius: 10px;

            padding: 12px 13px;

            font-size: 14px;

            outline: none;

            transition:
                border-color 0.2s,
                box-shadow 0.2s;
        }


        input:focus,
        select:focus,
        textarea:focus {
            border-color: #8b5cf6;

            box-shadow:
                0 0 0 3px
                rgba(
                    139,
                    92,
                    246,
                    0.12
                );
        }


        textarea {
            resize: vertical;

            min-height: 130px;

            line-height: 1.6;
        }


        .help-text {
            color: #9ca3af;

            font-size: 12px;

            margin-top: 6px;
        }


        /* =================================================
           REMOVE PHOTO
           ================================================= */

        .remove-photo {
            margin-top: 13px;

            display: flex;

            align-items: center;

            gap: 8px;

            color: #b91c1c;

            font-size: 13px;

            cursor: pointer;
        }


        .remove-photo input {
            width: 16px;

            height: 16px;

            accent-color: #dc2626;
        }


        /* =================================================
           BUTTONS
           ================================================= */

        .button-row {
            display: flex;

            justify-content: flex-end;

            gap: 12px;

            padding-top: 10px;

            border-top:
                1px solid #eef2f7;
        }


        .cancel-btn,
        .save-btn {
            border: none;

            text-decoration: none;

            padding: 12px 20px;

            border-radius: 9px;

            font-size: 14px;

            font-weight: 700;

            cursor: pointer;

            transition: 0.2s;
        }


        .cancel-btn {
            background: #f3f4f6;

            color: #374151;
        }


        .cancel-btn:hover {
            background: #e5e7eb;
        }


        .save-btn {
            background: #6d28d9;

            color: #ffffff;
        }


        .save-btn:hover {
            background: #5b21b6;

            transform: translateY(-1px);
        }


        /* =================================================
           RESPONSIVE
           ================================================= */

        @media (max-width: 700px) {

            .topbar {
                padding: 0 18px;
            }


            .brand-text {
                font-size: 18px;
            }


            .back-btn {
                padding: 9px 12px;

                font-size: 12px;
            }


            .container {
                width: 94%;

                margin-top: 25px;
            }


            .form-card {
                padding: 20px;
            }


            .form-grid {
                grid-template-columns: 1fr;
            }


            .full-width {
                grid-column: auto;
            }


            .photo-area {
                align-items: flex-start;

                flex-direction: column;
            }


            .button-row {
                flex-direction: column;
            }


            .cancel-btn,
            .save-btn {
                width: 100%;

                text-align: center;
            }
        }

    </style>

</head>


<body>


    <!-- =====================================================
         TOPBAR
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
            href="profile.php"
            class="back-btn"
        >
            ← My Profile
        </a>

    </header>


    <!-- =====================================================
         MAIN CONTENT
         ===================================================== -->

    <main class="container">


        <!-- PAGE HEADER -->

        <div class="page-header">

            <h1>
                Edit Profile
            </h1>

            <p>
                Update your personal and professional information.
            </p>

        </div>


        <!-- =================================================
             FORM CARD
             ================================================= -->

        <div class="form-card">


            <!-- ERROR MESSAGE -->

            <?php if ($error !== ""): ?>

                <div class="alert alert-error">
                    ⚠
                    <?php echo e($error); ?>
                </div>

            <?php endif; ?>


            <!-- SUCCESS MESSAGE -->

            <?php if ($success !== ""): ?>

                <div class="alert alert-success">
                    ✓
                    <?php echo e($success); ?>
                </div>

            <?php endif; ?>


            <!-- =================================================
                 FORM
                 ================================================= -->

            <form
                method="POST"
                action=""
                enctype="multipart/form-data"
            >


                <!-- =================================================
                     PROFILE PHOTO
                     ================================================= -->

                <div class="form-section">

                    <div class="section-title">
                        📷 Profile Photo
                    </div>


                    <div class="photo-area">


                        <?php if ($photo_url !== ""): ?>

                            <img
                                src="<?php echo e($photo_url); ?>"
                                alt="Profile Photo"
                                class="current-photo"
                                id="photoPreview"
                            >

                        <?php else: ?>

                            <div
                                class="photo-initials"
                                id="photoInitials"
                            >
                                <?php echo e($initials); ?>
                            </div>

                        <?php endif; ?>


                        <div class="photo-content">

                            <h3>
                                Upload your profile picture
                            </h3>

                            <p>
                                JPG, PNG or WEBP only.
                                Maximum size: 2 MB.
                            </p>


                            <input
                                type="file"
                                name="profile_photo"
                                id="profilePhoto"
                                class="file-input"
                                accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                            >


                            <?php if ($photo_url !== ""): ?>

                                <label class="remove-photo">

                                    <input
                                        type="checkbox"
                                        name="remove_photo"
                                        value="1"
                                    >

                                    Remove current profile photo

                                </label>

                            <?php endif; ?>

                        </div>

                    </div>

                </div>


                <!-- =================================================
                     PERSONAL INFORMATION
                     ================================================= -->

                <div class="form-section">

                    <div class="section-title">
                        👤 Personal Information
                    </div>


                    <div class="form-grid">


                        <!-- NAME -->

                        <div class="form-group">

                            <label for="name">
                                Full Name
                                <span class="required">*</span>
                            </label>

                            <input
                                type="text"
                                id="name"
                                name="name"
                                value="<?php echo e($name); ?>"
                                maxlength="100"
                                placeholder="Enter your full name"
                                required
                            >

                        </div>


                        <!-- EMAIL -->

                        <div class="form-group">

                            <label for="email">
                                Email Address
                            </label>

                            <input
                                type="text"
                                id="email"
                                value="<?php echo e($email); ?>"
                                readonly
                                style="
                                    background:#f3f4f6;
                                    color:#6b7280;
                                    cursor:not-allowed;
                                "
                            >

                            <div class="help-text">
                                Email is linked to your account and cannot be changed here.
                            </div>

                        </div>


                        <!-- PHONE -->

                        <div class="form-group">

                            <label for="phone">
                                Phone Number
                            </label>

                            <input
                                type="tel"
                                id="phone"
                                name="phone"
                                value="<?php echo e($phone); ?>"
                                maxlength="20"
                                placeholder="+91 9876543210"
                            >

                        </div>


                        <!-- LOCATION -->

                        <div class="form-group">

                            <label for="location">
                                Location
                            </label>

                            <input
                                type="text"
                                id="location"
                                name="location"
                                value="<?php echo e($location); ?>"
                                maxlength="150"
                                placeholder="Nagpur, Maharashtra"
                            >

                        </div>


                        <!-- DATE OF BIRTH -->

                        <div class="form-group">

                            <label for="date_of_birth">
                                Date of Birth
                            </label>

                            <input
                                type="date"
                                id="date_of_birth"
                                name="date_of_birth"
                                value="<?php echo e($date_of_birth); ?>"
                            >

                        </div>


                        <!-- GENDER -->

                        <div class="form-group">

                            <label for="gender">
                                Gender
                            </label>

                            <select
                                id="gender"
                                name="gender"
                            >

                                <option
                                    value=""
                                    <?php
                                    echo $gender === ""
                                        ? "selected"
                                        : "";
                                    ?>
                                >
                                    Select Gender
                                </option>


                                <option
                                    value="Male"
                                    <?php
                                    echo $gender === "Male"
                                        ? "selected"
                                        : "";
                                    ?>
                                >
                                    Male
                                </option>


                                <option
                                    value="Female"
                                    <?php
                                    echo $gender === "Female"
                                        ? "selected"
                                        : "";
                                    ?>
                                >
                                    Female
                                </option>


                                <option
                                    value="Other"
                                    <?php
                                    echo $gender === "Other"
                                        ? "selected"
                                        : "";
                                    ?>
                                >
                                    Other
                                </option>


                                <option
                                    value="Prefer not to say"
                                    <?php
                                    echo $gender ===
                                        "Prefer not to say"
                                        ? "selected"
                                        : "";
                                    ?>
                                >
                                    Prefer not to say
                                </option>

                            </select>

                        </div>


                    </div>

                </div>


                <!-- =================================================
                     SKILLS
                     ================================================= -->

                <div class="form-section">

                    <div class="section-title">
                        💡 Skills
                    </div>


                    <div class="form-group">

                        <label for="skills">
                            Your Skills
                        </label>


                        <textarea
                            id="skills"
                            name="skills"
                            maxlength="1000"
                            placeholder="Example: Python, PHP, MySQL, HTML, CSS, JavaScript, Machine Learning"
                        ><?php echo e($skills); ?></textarea>


                        <div class="help-text">
                            Separate multiple skills using commas.
                        </div>

                    </div>

                </div>


                <!-- =================================================
                     ABOUT ME
                     ================================================= -->

                <div class="form-section">

                    <div class="section-title">
                        📝 About Me
                    </div>


                    <div class="form-group">

                        <label for="bio">
                            Professional Introduction
                        </label>


                        <textarea
                            id="bio"
                            name="bio"
                            maxlength="3000"
                            placeholder="Write a short professional introduction about yourself..."
                        ><?php echo e($bio); ?></textarea>


                        <div class="help-text">
                            Tell recruiters about your education,
                            interests, experience and career goals.
                        </div>

                    </div>

                </div>


                <!-- =================================================
                     BUTTONS
                     ================================================= -->

                <div class="button-row">


                    <a
                        href="profile.php"
                        class="cancel-btn"
                    >
                        Cancel
                    </a>


                    <button
                        type="submit"
                        class="save-btn"
                    >
                        ✓ Save Changes
                    </button>


                </div>


            </form>

        </div>

    </main>


    <!-- =====================================================
         IMAGE PREVIEW JAVASCRIPT
         ===================================================== -->

    <script>

        // -----------------------------------------------------
        // Get the profile photo input.
        // -----------------------------------------------------

        const profilePhoto =
            document.getElementById("profilePhoto");


        // -----------------------------------------------------
        // When the student selects an image,
        // show it immediately as a preview.
        // -----------------------------------------------------

        if (profilePhoto) {

            profilePhoto.addEventListener(
                "change",
                function () {

                    // Get selected file.
                    const file =
                        this.files[0];

                    // Stop if no file selected.
                    if (!file) {
                        return;
                    }

                    // Make sure the browser can read images.
                    if (!file.type.startsWith("image/")) {
                        return;
                    }

                    // Create temporary image URL.
                    const imageURL =
                        URL.createObjectURL(file);


                    // Check whether an image already exists.
                    const existingImage =
                        document.getElementById(
                            "photoPreview"
                        );


                    // Check whether initials are displayed.
                    const initials =
                        document.getElementById(
                            "photoInitials"
                        );


                    // If an existing image exists,
                    // replace its source.
                    if (existingImage) {

                        existingImage.src =
                            imageURL;

                    }

                    // If initials are displayed,
                    // replace initials with image preview.
                    else if (initials) {

                        const image =
                            document.createElement(
                                "img"
                            );

                        image.id =
                            "photoPreview";

                        image.className =
                            "current-photo";

                        image.alt =
                            "Profile Photo";

                        image.src =
                            imageURL;

                        initials.replaceWith(
                            image
                        );
                    }

                }
            );

        }

    </script>


</body>

</html>