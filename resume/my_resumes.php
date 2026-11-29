<?php

// =========================================================
// SMART PORTFOLIO
// MY RESUMES
//
// This page displays:
//
// 1. Resumes created using Resume Builder.
// 2. Resumes uploaded from the user's computer.
//
// Uploaded resumes are served through this same file.
// This avoids broken upload URL/path problems.
// =========================================================


// =========================================================
// START SESSION
// =========================================================

session_start();


// =========================================================
// LOGIN SECURITY
// =========================================================

if (!isset($_SESSION["user_id"])) {

    header("Location: ../auth/login.php");

    exit();
}


// =========================================================
// DATABASE CONNECTION
// =========================================================

require_once "../config/database.php";


// =========================================================
// GET LOGGED-IN USER ID
// =========================================================

$user_id = intval($_SESSION["user_id"]);


// =========================================================
// DELETE UPLOADED RESUME
// =========================================================
// This section runs only when the Delete button submits a POST request.
// It deletes the database record and the physical uploaded file.

if (
    $_SERVER["REQUEST_METHOD"] === "POST"
    &&
    isset($_POST["action"])
    &&
    $_POST["action"] === "delete_uploaded"
) {

    // Get the uploaded resume ID.
    $delete_id = intval($_POST["resume_id"] ?? 0);

    if ($delete_id <= 0) {

        header("Location: my_resumes.php");

        exit();
    }

    // First get the file name belonging to this logged-in user.
    $delete_sql = "
        SELECT
            stored_file_name
        FROM uploaded_resumes
        WHERE id = ?
        AND user_id = ?
        LIMIT 1
    ";

    $delete_stmt = $conn->prepare($delete_sql);

    if ($delete_stmt) {

        $delete_stmt->bind_param(
            "ii",
            $delete_id,
            $user_id
        );

        $delete_stmt->execute();

        $delete_result = $delete_stmt->get_result();

        if ($delete_result->num_rows === 1) {

            $delete_resume = $delete_result->fetch_assoc();

            $delete_stmt->close();

            // Clean the stored path in the same way as the view code.
            $delete_stored_name = str_replace(
                "\\",
                "/",
                trim($delete_resume["stored_file_name"])
            );

            $delete_stored_name = preg_replace(
                '#^.*?/uploads/#i',
                '',
                $delete_stored_name
            );

            $delete_stored_name = str_replace(
                "..",
                "",
                $delete_stored_name
            );

            // Build the actual physical file path.
            $delete_physical_file =
                dirname(__DIR__)
                . DIRECTORY_SEPARATOR
                . "upload"
                . DIRECTORY_SEPARATOR
                . "uploads"
                . DIRECTORY_SEPARATOR
                . str_replace(
                    "/",
                    DIRECTORY_SEPARATOR,
                    $delete_stored_name
                );

            // Delete the physical file if it exists.
            if (is_file($delete_physical_file)) {

                @unlink($delete_physical_file);
            }

            // Delete only this user's database record.
            $delete_record_sql = "
                DELETE FROM uploaded_resumes
                WHERE id = ?
                AND user_id = ?
            ";

            $delete_record_stmt =
                $conn->prepare($delete_record_sql);

            if ($delete_record_stmt) {

                $delete_record_stmt->bind_param(
                    "ii",
                    $delete_id,
                    $user_id
                );

                if ($delete_record_stmt->execute()) {

                    header(
                        "Location: my_resumes.php?deleted=1"
                    );

                    exit();
                }

                $delete_record_stmt->close();
            }

        } else {

            $delete_stmt->close();
        }
    }

    // If deletion could not be completed, return to the page.
    header("Location: my_resumes.php?delete_error=1");

    exit();
}

// =========================================================
// HELPER FUNCTION
// =========================================================

function e($value)
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        "UTF-8"
    );
}


// =========================================================
// FILE SIZE FUNCTION
// =========================================================

function format_file_size($bytes)
{
    $bytes = intval($bytes);

    if ($bytes < 1024) {

        return $bytes . " B";
    }

    if ($bytes < 1024 * 1024) {

        return number_format(
            $bytes / 1024,
            1
        ) . " KB";
    }

    return number_format(
        $bytes / (1024 * 1024),
        2
    ) . " MB";
}


// =========================================================
// DATE FUNCTION
// =========================================================

function format_date($date)
{
    $timestamp = strtotime($date);

    if ($timestamp === false) {

        return $date;
    }

    return date(
        "M d, Y • h:i A",
        $timestamp
    );
}


// =========================================================
// SERVE UPLOADED RESUME
//
// IMPORTANT:
//
// Instead of opening the PDF directly with a URL such as:
//
// /upload/resume/uploads/...
//
// we open the file through this PHP page.
//
// This solves the path problem.
// =========================================================

if (isset($_GET["view_uploaded"])) {


    // -------------------------------------------------------
    // Get uploaded resume ID.
    // -------------------------------------------------------

    $resume_id =
        intval($_GET["view_uploaded"]);


    // -------------------------------------------------------
    // Get the file belonging to the logged-in user.
    // -------------------------------------------------------

    $view_sql = "
        SELECT
            file_name,
            stored_file_name,
            file_type
        FROM uploaded_resumes
        WHERE id = ?
        AND user_id = ?
        LIMIT 1
    ";


    $view_stmt =
        $conn->prepare($view_sql);


    if (!$view_stmt) {

        http_response_code(500);

        exit("Unable to prepare file query.");
    }


    $view_stmt->bind_param(
        "ii",
        $resume_id,
        $user_id
    );


    $view_stmt->execute();


    $view_result =
        $view_stmt->get_result();


    if ($view_result->num_rows !== 1) {

        $view_stmt->close();

        http_response_code(404);

        exit("Resume not found.");
    }


    $view_resume =
        $view_result->fetch_assoc();


    $view_stmt->close();


    // -------------------------------------------------------
    // Get stored filename.
    // -------------------------------------------------------

    $stored_file_name =
        str_replace(
            "\\",
            "/",
            trim(
                $view_resume["stored_file_name"]
            )
        );


    // -------------------------------------------------------
    // Remove possible old folder prefixes.
    //
    // This makes the code work even if the database contains:
    //
    // uploads/f7/file.pdf
    //
    // resume/uploads/f7/file.pdf
    //
    // f7/file.pdf
    // -------------------------------------------------------

    $stored_file_name =
        preg_replace(
            '#^.*?/uploads/#i',
            '',
            $stored_file_name
        );


    // -------------------------------------------------------
    // Remove dangerous path traversal.
    // -------------------------------------------------------

    $stored_file_name =
        str_replace(
            "..",
            "",
            $stored_file_name
        );


    // -------------------------------------------------------
    // Build physical file path.
    //
    // Correct project structure:
    //
    // SmartPortfolio/
    //     upload/
    //         uploads/
    //             f7/
    //                 file.pdf
    // -------------------------------------------------------

    $physical_file_path =
        dirname(__DIR__)
        . DIRECTORY_SEPARATOR
        . "upload"
        . DIRECTORY_SEPARATOR
        . "uploads"
        . DIRECTORY_SEPARATOR
        . str_replace(
            "/",
            DIRECTORY_SEPARATOR,
            $stored_file_name
        );


    // -------------------------------------------------------
    // Check physical file.
    // -------------------------------------------------------

    if (!is_file($physical_file_path)) {

        http_response_code(404);

        echo "<h1>Resume file not found</h1>";

        echo "<p>The database record exists, but the actual uploaded file could not be found.</p>";

        echo "<p>Expected location:</p>";

        echo "<pre>"
            . e($physical_file_path)
            . "</pre>";

        exit();
    }


    // -------------------------------------------------------
    // Detect file type.
    // -------------------------------------------------------

    $mime_type =
        mime_content_type(
            $physical_file_path
        );


    // -------------------------------------------------------
    // Default MIME type.
    // -------------------------------------------------------

    if (!$mime_type) {

        $mime_type =
            "application/octet-stream";
    }


    // -------------------------------------------------------
    // Send file headers.
    // -------------------------------------------------------

    header(
        "Content-Type: " . $mime_type
    );


    header(
        "Content-Length: "
        . filesize($physical_file_path)
    );


    header(
        "Content-Disposition: inline; filename=\""
        . basename(
            $view_resume["file_name"]
        )
        . "\""
    );


    header(
        "X-Content-Type-Options: nosniff"
    );


    // -------------------------------------------------------
    // Output the actual file.
    // -------------------------------------------------------

    readfile(
        $physical_file_path
    );


    exit();
}


// =========================================================
// USER INFORMATION
// =========================================================

$user_name = "User";

$user_email = "";


$user_sql = "
    SELECT
        name,
        email
    FROM users
    WHERE id = ?
    LIMIT 1
";


$user_stmt =
    $conn->prepare($user_sql);


if ($user_stmt) {

    $user_stmt->bind_param(
        "i",
        $user_id
    );

    $user_stmt->execute();

    $user_result =
        $user_stmt->get_result();


    if ($user_result->num_rows === 1) {

        $user_data =
            $user_result->fetch_assoc();


        if (!empty($user_data["name"])) {

            $user_name =
                $user_data["name"];
        }


        if (!empty($user_data["email"])) {

            $user_email =
                $user_data["email"];
        }
    }


    $user_stmt->close();
}


// =========================================================
// SUCCESS MESSAGE
// =========================================================

$success_message = "";


if (isset($_GET["uploaded"])) {

    $success_message =
        "Your resume was uploaded successfully.";
}


if (isset($_GET["deleted"])) {

    $success_message =
        "Your uploaded resume was deleted successfully.";
}


if (isset($_GET["delete_error"])) {

    $success_message =
        "Unable to delete the selected resume. Please try again.";
}


// =========================================================
// CREATED RESUMES
// =========================================================

$created_resumes = [];


$created_sql = "
    SELECT
        id,
        headline,
        summary,
        resume_data,
        created_at
    FROM resumes
    WHERE user_id = ?
    ORDER BY created_at DESC
";


$created_stmt =
    $conn->prepare($created_sql);


if ($created_stmt) {

    $created_stmt->bind_param(
        "i",
        $user_id
    );

    $created_stmt->execute();

    $created_result =
        $created_stmt->get_result();


    while (
        $created_row =
        $created_result->fetch_assoc()
    ) {


        // Default resume title.

        $resume_title =
            "Professional Resume";


        // Try to get title from JSON.

        if (!empty($created_row["resume_data"])) {

            $resume_data =
                json_decode(
                    $created_row["resume_data"],
                    true
                );


            if (
                is_array($resume_data)
                &&
                !empty(
                    $resume_data["resume_title"]
                )
            ) {

                $resume_title =
                    $resume_data["resume_title"];
            }
        }


        $created_row["display_title"] =
            $resume_title;


        $created_resumes[] =
            $created_row;
    }


    $created_stmt->close();
}


// =========================================================
// UPLOADED RESUMES
// =========================================================

$uploaded_resumes = [];


$uploaded_sql = "
    SELECT
        id,
        file_name,
        stored_file_name,
        file_type,
        file_size,
        uploaded_at
    FROM uploaded_resumes
    WHERE user_id = ?
    ORDER BY uploaded_at DESC
";


$uploaded_stmt =
    $conn->prepare($uploaded_sql);


if ($uploaded_stmt) {

    $uploaded_stmt->bind_param(
        "i",
        $user_id
    );

    $uploaded_stmt->execute();

    $uploaded_result =
        $uploaded_stmt->get_result();


    while (
        $uploaded_row =
        $uploaded_result->fetch_assoc()
    ) {

        $uploaded_resumes[] =
            $uploaded_row;
    }


    $uploaded_stmt->close();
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
        My Resumes | Smart Portfolio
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
                Helvetica,
                sans-serif;

            background: #f6f5fb;

            color: #19172b;
        }


        a {
            text-decoration: none;
        }


        /* =====================================================
           MAIN PAGE
           ===================================================== */

        .resume-page {

            min-height: 100vh;

            padding: 40px 6%;
        }


        /* =====================================================
           HEADER
           ===================================================== */

        .resume-header {

            display: flex;

            align-items: center;

            justify-content: space-between;

            gap: 25px;

            margin-bottom: 45px;
        }


        .brand-area {

            display: flex;

            align-items: center;

            gap: 14px;
        }


        .brand-mark {

            width: 48px;

            height: 48px;

            border-radius: 14px;

            display: flex;

            align-items: center;

            justify-content: center;

            background:
                linear-gradient(
                    135deg,
                    #6336dc,
                    #8659f0
                );

            color: white;

            font-size: 16px;

            font-weight: 800;
        }


        .brand-text span {

            display: block;

            font-size: 10px;

            letter-spacing: 2px;

            font-weight: 800;

            color: #8a859c;
        }


        .brand-text strong {

            display: block;

            margin-top: 4px;

            font-size: 17px;
        }


        .header-actions {

            display: flex;

            gap: 10px;
        }


        .header-button {

            padding: 12px 18px;

            border-radius: 12px;

            font-size: 14px;

            font-weight: 750;

            transition: 0.2s;
        }


        .dashboard-button {

            color: #5f49a9;

            background: #ece8fa;
        }


        .upload-button {

            color: white;

            background:
                linear-gradient(
                    135deg,
                    #6438dc,
                    #8457ed
                );

            box-shadow:
                0 8px 20px
                rgba(100, 56, 220, 0.20);
        }


        .header-button:hover {

            transform: translateY(-1px);
        }


        /* =====================================================
           INTRO
           ===================================================== */

        .page-intro {

            margin-bottom: 35px;
        }


        .eyebrow {

            display: block;

            margin-bottom: 10px;

            font-size: 11px;

            font-weight: 800;

            letter-spacing: 2px;

            color: #7555d1;
        }


        .page-intro h1 {

            margin: 0 0 12px;

            font-size: 44px;

            letter-spacing: -1.5px;
        }


        .page-intro p {

            max-width: 700px;

            margin: 0;

            color: #77728a;

            line-height: 1.7;

            font-size: 15px;
        }


        /* =====================================================
           MESSAGE
           ===================================================== */

        .message {

            margin-bottom: 25px;

            padding: 15px 18px;

            border-radius: 13px;

            font-size: 14px;

            font-weight: 650;
        }


        .success-message {

            background: #e8f7ee;

            color: #197246;

            border: 1px solid #c9ead7;
        }


        /* =====================================================
           SECTION
           ===================================================== */

        .resume-section {

            margin-bottom: 55px;
        }


        .section-heading {

            display: flex;

            align-items: flex-end;

            justify-content: space-between;

            margin-bottom: 18px;

            gap: 20px;
        }


        .section-heading-left {

            display: flex;

            align-items: center;

            gap: 14px;
        }


        .section-number {

            width: 42px;

            height: 42px;

            border-radius: 12px;

            display: flex;

            align-items: center;

            justify-content: center;

            background: #e9e3ff;

            color: #7044da;

            font-size: 12px;

            font-weight: 900;
        }


        .section-heading h2 {

            margin: 0;

            font-size: 25px;

            letter-spacing: -0.5px;
        }


        .section-heading p {

            margin: 5px 0 0;

            color: #888298;

            font-size: 13px;
        }


        .section-line {

            height: 1px;

            background: #e4e0ed;

            margin-bottom: 22px;
        }


        /* =====================================================
           GRID
           ===================================================== */

        .resume-grid {

            display: grid;

            grid-template-columns:
                repeat(
                    auto-fill,
                    minmax(300px, 1fr)
                );

            gap: 20px;
        }


        /* =====================================================
           CREATED CARD
           ===================================================== */

        .created-card {

            background: white;

            border: 1px solid #e8e4f0;

            border-radius: 20px;

            padding: 22px;

            box-shadow:
                0 10px 30px
                rgba(43, 28, 85, 0.05);

            transition: 0.2s;
        }


        .created-card:hover {

            transform: translateY(-3px);
        }


        .created-card-top {

            display: flex;

            align-items: center;

            justify-content: space-between;

            margin-bottom: 20px;
        }


        .created-icon {

            width: 55px;

            height: 62px;

            border-radius: 14px;

            display: flex;

            align-items: center;

            justify-content: center;

            background: #eee9ff;

            color: #7043db;

            font-size: 25px;
        }


        .created-label {

            padding: 7px 10px;

            border-radius: 20px;

            background: #eeeafd;

            color: #6545b4;

            font-size: 10px;

            font-weight: 850;
        }


        .created-card h3 {

            margin: 0 0 7px;

            font-size: 18px;

            line-height: 1.4;
        }


        .created-headline {

            margin: 0 0 10px;

            color: #6e697f;

            font-size: 13px;
        }


        .created-date {

            display: block;

            color: #9690a3;

            font-size: 12px;

            margin-bottom: 20px;
        }


        /* =====================================================
           CARD BUTTONS
           ===================================================== */

        .card-actions {

            display: flex;

            gap: 9px;
        }


        .card-button {

            flex: 1;

            padding: 10px 12px;

            border-radius: 10px;

            text-align: center;

            font-size: 12px;

            font-weight: 750;
        }


        .view-button {

            color: white;

            background: #6740dc;
        }


        .edit-button {

            color: #6046ac;

            background: #eeeafd;
        }


        /* =====================================================
           UPLOADED CARD
           ===================================================== */

        .uploaded-card {

            background: white;

            border: 1px solid #e8e4f0;

            border-radius: 20px;

            padding: 22px;

            box-shadow:
                0 10px 30px
                rgba(43, 28, 85, 0.05);

            transition: 0.2s;
        }


        .uploaded-card:hover {

            transform: translateY(-3px);
        }


        .uploaded-card-top {

            display: flex;

            align-items: center;

            justify-content: space-between;

            margin-bottom: 20px;
        }


        .file-icon {

            width: 55px;

            height: 62px;

            border-radius: 14px;

            display: flex;

            align-items: center;

            justify-content: center;

            background: #f0ebff;

            color: #7043db;

            font-size: 11px;

            font-weight: 900;
        }


        .uploaded-label {

            padding: 7px 10px;

            border-radius: 20px;

            background: #e8f7ee;

            color: #24764d;

            font-size: 10px;

            font-weight: 850;
        }


        .uploaded-card h3 {

            margin: 0 0 10px;

            font-size: 17px;

            line-height: 1.4;

            word-break: break-word;
        }


        .uploaded-meta {

            display: flex;

            flex-wrap: wrap;

            gap: 7px;

            color: #888298;

            font-size: 12px;

            margin-bottom: 20px;

            line-height: 1.5;
        }


        .dot {

            color: #bbb6c5;
        }


        /* =====================================================
           UPLOADED ACTIONS
           ===================================================== */

        .uploaded-actions {

            display: grid;

            grid-template-columns:
                repeat(3, 1fr);

            gap: 9px;
        }


        .uploaded-action {

            display: block;

            padding: 11px;

            border-radius: 10px;

            text-align: center;

            font-size: 12px;

            font-weight: 750;
        }


        .uploaded-view {

            color: white;

            background: #6740dc;
        }


        .uploaded-download {

            color: #6046ac;

            background: #eeeafd;
        }


        /* Delete button. */

        .uploaded-delete {

            color: #b42318;

            background: #fef3f2;

            border: none;

            cursor: pointer;

            font-family: inherit;

        }


        .uploaded-delete:hover {

            background: #fee4e2;

        }


        /* =====================================================
           EMPTY BOX
           ===================================================== */

        .empty-box {

            padding: 38px 25px;

            text-align: center;

            background: white;

            border: 1px dashed #d7d0e6;

            border-radius: 18px;
        }


        .empty-box-icon {

            width: 55px;

            height: 55px;

            margin: 0 auto 14px;

            border-radius: 15px;

            display: flex;

            align-items: center;

            justify-content: center;

            background: #f0ebff;

            color: #7043db;

            font-size: 24px;
        }


        .empty-box h3 {

            margin: 0 0 7px;

            font-size: 18px;
        }


        .empty-box p {

            margin: 0;

            color: #858096;

            font-size: 13px;

            line-height: 1.6;
        }


        /* =====================================================
           MOBILE
           ===================================================== */

        @media (max-width: 700px) {

            .resume-page {

                padding: 25px 18px;
            }


            .resume-header {

                flex-direction: column;

                align-items: flex-start;
            }


            .header-actions {

                width: 100%;
            }


            .header-button {

                flex: 1;

                text-align: center;
            }


            .page-intro h1 {

                font-size: 34px;
            }


            .resume-grid {

                grid-template-columns: 1fr;
            }


            .section-heading {

                flex-direction: column;

                align-items: flex-start;
            }

        }

    </style>

</head>


<body>


<div class="resume-page">


    <!-- =====================================================
         HEADER
         ===================================================== -->

    <header class="resume-header">


        <div class="brand-area">

            <div class="brand-mark">
                SP
            </div>


            <div class="brand-text">

                <span>
                    SMART PORTFOLIO
                </span>

                <strong>
                    Resume Management
                </strong>

            </div>

        </div>


        <div class="header-actions">


            <a
                href="../dashboard.php"
                class="header-button dashboard-button"
            >
                ← Dashboard
            </a>


            <!-- IMPORTANT:
                 resume_upload.php is directly inside upload/
            -->

            <a
                href="../upload/resume_upload.php"
                class="header-button upload-button"
            >
                ↑ Upload Resume
            </a>


        </div>

    </header>


    <!-- =====================================================
         PAGE INTRO
         ===================================================== -->

    <section class="page-intro">

        <span class="eyebrow">
            RESUME MANAGEMENT
        </span>


        <h1>
            My Resumes
        </h1>


        <p>
            Manage resumes created with Smart Portfolio
            and resumes uploaded from your computer.
        </p>

    </section>


    <!-- =====================================================
         SUCCESS MESSAGE
         ===================================================== -->

    <?php if ($success_message !== ""): ?>

        <div class="message success-message">

            <?php

            echo e(
                $success_message
            );

            ?>

        </div>

    <?php endif; ?>


    <!-- =====================================================
         CREATED RESUMES
         ===================================================== -->

    <section class="resume-section">


        <div class="section-heading">


            <div class="section-heading-left">


                <span class="section-number">
                    01
                </span>


                <div>

                    <h2>
                        Created Resumes
                    </h2>


                    <p>
                        Resumes you created using Resume Builder
                    </p>

                </div>


            </div>


            <a
                href="create_resume.php"
                class="header-button upload-button"
            >
                + Create Resume
            </a>


        </div>


        <div class="section-line"></div>


        <?php if (!empty($created_resumes)): ?>


            <div class="resume-grid">


                <?php foreach (
                    $created_resumes
                    as $resume
                ): ?>


                    <article class="created-card">


                        <div class="created-card-top">


                            <div class="created-icon">
                                📄
                            </div>


                            <span class="created-label">
                                CREATED
                            </span>


                        </div>


                        <h3>

                            <?php

                            echo e(
                                $resume["display_title"]
                            );

                            ?>

                        </h3>


                        <?php if (
                            !empty(
                                $resume["headline"]
                            )
                        ): ?>


                            <p class="created-headline">

                                <?php

                                echo e(
                                    $resume["headline"]
                                );

                                ?>

                            </p>


                        <?php endif; ?>


                        <span class="created-date">

                            Created:

                            <?php

                            echo e(
                                format_date(
                                    $resume["created_at"]
                                )
                            );

                            ?>

                        </span>


                        <div class="card-actions">


                            <a
                                href="resume_preview.php?id=<?php
                                    echo intval(
                                        $resume["id"]
                                    );
                                ?>"
                                class="card-button view-button"
                            >
                                View Resume
                            </a>


                            <a
                                href="edit_resume.php?id=<?php
                                    echo intval(
                                        $resume["id"]
                                    );
                                ?>"
                                class="card-button edit-button"
                            >
                                Edit Resume
                            </a>


                        </div>


                    </article>


                <?php endforeach; ?>


            </div>


        <?php else: ?>


            <div class="empty-box">


                <div class="empty-box-icon">
                    +
                </div>


                <h3>
                    No created resumes yet
                </h3>


                <p>
                    Create your first professional resume
                    using the Resume Builder.
                </p>


            </div>


        <?php endif; ?>


    </section>


    <!-- =====================================================
         UPLOADED RESUMES
         ===================================================== -->

    <section class="resume-section">


        <div class="section-heading">


            <div class="section-heading-left">


                <span class="section-number">
                    02
                </span>


                <div>

                    <h2>
                        Uploaded Resumes
                    </h2>


                    <p>
                        Existing resumes uploaded from your computer
                    </p>

                </div>


            </div>


            <!-- IMPORTANT:
                 Correct upload location.
            -->

            <a
                href="../upload/resume_upload.php"
                class="header-button upload-button"
            >
                ↑ Upload Resume
            </a>


        </div>


        <div class="section-line"></div>


        <?php if (!empty($uploaded_resumes)): ?>


            <div class="resume-grid">


                <?php foreach (
                    $uploaded_resumes
                    as $resume
                ): ?>


                    <?php

                    // =================================================
                    // FILE EXTENSION
                    // =================================================

                    $extension =
                        strtoupper(
                            pathinfo(
                                $resume["file_name"],
                                PATHINFO_EXTENSION
                            )
                        );


                    // =================================================
                    // FILE VIEW URL
                    // =================================================

                    // Instead of directly opening:
                    //
                    // upload/uploads/file.pdf
                    //
                    // we send the request through this PHP page.
                    //
                    // This completely avoids the broken URL problem.

                    $view_url =
                        "my_resumes.php?view_uploaded="
                        . intval(
                            $resume["id"]
                        );


                    // =================================================
                    // CHECK ACTUAL FILE
                    // =================================================

                    $stored_name =
                        str_replace(
                            "\\",
                            "/",
                            trim(
                                $resume[
                                    "stored_file_name"
                                ]
                            )
                        );


                    // Remove an old "uploads/" prefix
                    // if it was accidentally stored in DB.

                    $stored_name =
                        preg_replace(
                            '#^.*?/uploads/#i',
                            '',
                            $stored_name
                        );


                    // Remove path traversal.

                    $stored_name =
                        str_replace(
                            "..",
                            "",
                            $stored_name
                        );


                    // Build physical path.

                    $physical_file =
                        dirname(__DIR__)
                        . DIRECTORY_SEPARATOR
                        . "upload"
                        . DIRECTORY_SEPARATOR
                        . "uploads"
                        . DIRECTORY_SEPARATOR
                        . str_replace(
                            "/",
                            DIRECTORY_SEPARATOR,
                            $stored_name
                        );


                    // Check whether physical file exists.

                    $file_exists =
                        is_file(
                            $physical_file
                        );

                    ?>


                    <!-- =================================================
                         UPLOADED RESUME CARD
                         ================================================= -->

                    <article class="uploaded-card">


                        <div class="uploaded-card-top">


                            <div class="file-icon">

                                <?php

                                echo e(
                                    $extension
                                );

                                ?>

                            </div>


                            <span class="uploaded-label">

                                <?php if ($file_exists): ?>

                                    UPLOADED

                                <?php else: ?>

                                    FILE MISSING

                                <?php endif; ?>

                            </span>


                        </div>


                        <h3>

                            <?php

                            echo e(
                                $resume["file_name"]
                            );

                            ?>

                        </h3>


                        <div class="uploaded-meta">


                            <span>

                                <?php

                                echo e(
                                    $extension
                                );

                                ?>

                            </span>


                            <span class="dot">
                                •
                            </span>


                            <span>

                                <?php

                                echo e(
                                    format_file_size(
                                        $resume["file_size"]
                                    )
                                );

                                ?>

                            </span>


                            <span class="dot">
                                •
                            </span>


                            <span>

                                <?php

                                echo e(
                                    format_date(
                                        $resume["uploaded_at"]
                                    )
                                );

                                ?>

                            </span>


                        </div>


                        <div class="uploaded-actions">


                            <?php if ($file_exists): ?>


                                <!-- VIEW -->

                                <a
                                    href="<?php
                                        echo e(
                                            $view_url
                                        );
                                    ?>"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="uploaded-action uploaded-view"
                                >
                                    View Resume
                                </a>


                                <!-- DOWNLOAD -->

                                <a
                                    href="<?php
                                        echo e(
                                            $view_url
                                            . "&download=1"
                                        );
                                    ?>"
                                    class="uploaded-action uploaded-download"
                                >
                                    Download
                                </a>


                                <!-- DELETE -->

                                <form
                                    method="POST"
                                    onsubmit="return confirm('Are you sure you want to delete this resume?');"
                                    style="margin:0;"
                                >

                                    <input
                                        type="hidden"
                                        name="action"
                                        value="delete_uploaded"
                                    >

                                    <input
                                        type="hidden"
                                        name="resume_id"
                                        value="<?php echo intval($resume["id"]); ?>"
                                    >

                                    <button
                                        type="submit"
                                        class="uploaded-action uploaded-delete"
                                        style="width:100%;"
                                    >
                                        Delete
                                    </button>

                                </form>


                            <?php else: ?>


                                <span
                                    class="uploaded-action"
                                    style="
                                        background:#fee2e2;
                                        color:#b91c1c;
                                    "
                                >
                                    File Not Found
                                </span>


                                <a
                                    href="../upload/resume_upload.php"
                                    class="uploaded-action"
                                    style="
                                        background:#eeeafd;
                                        color:#6046ac;
                                    "
                                >
                                    Re-upload
                                </a>


                            <?php endif; ?>


                        </div>


                    </article>


                <?php endforeach; ?>


            </div>


        <?php else: ?>


            <div class="empty-box">


                <div class="empty-box-icon">
                    ↑
                </div>


                <h3>
                    No uploaded resumes yet
                </h3>


                <p>
                    Already have a resume?
                    Upload your PDF, DOC or DOCX file
                    and it will appear here.
                </p>


            </div>


        <?php endif; ?>


    </section>


</div>


</body>

</html>