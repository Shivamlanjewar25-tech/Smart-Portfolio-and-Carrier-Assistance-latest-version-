<?php

// =========================================================
// SMART PORTFOLIO & CAREER ASSISTANT
// RESUME UPLOAD
// =========================================================


// =========================================================
// START SESSION
// =========================================================

// Start the PHP session so we can identify the logged-in user.
session_start();


// =========================================================
// LOGIN PROTECTION
// =========================================================

// Check whether the user is logged in.
if (!isset($_SESSION["user_id"])) {

    // Send unauthenticated users back to login.
    header("Location: ../auth/login.php");

    // Stop the script immediately.
    exit();
}


// =========================================================
// DATABASE CONNECTION
// =========================================================

// Load the existing database connection.
require_once "../config/database.php";


// =========================================================
// GET LOGGED-IN USER
// =========================================================

// Get the current user's ID from the session.
$user_id = intval($_SESSION["user_id"]);


// =========================================================
// USER INFORMATION
// =========================================================

// Set a default user name.
$user_name = "User";


// Create the query to get the logged-in user's name.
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

    // Bind the logged-in user's ID.
    $user_stmt->bind_param("i", $user_id);

    // Execute the query.
    $user_stmt->execute();

    // Get the query result.
    $user_result = $user_stmt->get_result();

    // Check whether the user exists.
    if ($user_result->num_rows > 0) {

        // Get the user information.
        $user_data = $user_result->fetch_assoc();

        // Use the database name when available.
        if (!empty($user_data["name"])) {

            $user_name = $user_data["name"];
        }
    }

    // Close the user statement.
    $user_stmt->close();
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
// UPLOAD SETTINGS
// =========================================================

// Maximum allowed file size.
//
// 5 MB = 5 * 1024 * 1024 bytes.
$max_file_size = 5 * 1024 * 1024;


// Allowed file extensions.
$allowed_extensions = [
    "pdf",
    "doc",
    "docx"
];


// Allowed MIME types.
//
// These are checked in addition to the file extension.
$allowed_mime_types = [
    "application/pdf",
    "application/msword",
    "application/vnd.openxmlformats-officedocument.wordprocessingml.document"
];


// =========================================================
// PAGE VARIABLES
// =========================================================

// Store upload errors here.
$error_message = "";


// Store success messages here.
$success_message = "";


// Store the uploaded resume information.
$uploaded_resume = null;


// =========================================================
// HANDLE RESUME UPLOAD
// =========================================================

// Check whether the form was submitted using POST.
if ($_SERVER["REQUEST_METHOD"] === "POST") {


    // =====================================================
    // CHECK FILE
    // =====================================================

    // Make sure the resume file field exists.
    if (
        !isset($_FILES["resume_file"])
        ||
        !is_array($_FILES["resume_file"])
    ) {

        // Show an error when no file was received.
        $error_message = "Please select a resume file.";
    }


    // Continue only when a file was received.
    if ($error_message === "") {

        // Store the uploaded file information.
        $file = $_FILES["resume_file"];


        // =================================================
        // CHECK UPLOAD ERROR
        // =================================================

        // PHP uses UPLOAD_ERR_OK when the upload succeeded.
        if ($file["error"] !== UPLOAD_ERR_OK) {

            // Handle the common upload errors.
            switch ($file["error"]) {

                case UPLOAD_ERR_INI_SIZE:
                case UPLOAD_ERR_FORM_SIZE:

                    $error_message =
                        "The selected file is too large.";

                    break;


                case UPLOAD_ERR_PARTIAL:

                    $error_message =
                        "The file upload was incomplete.";

                    break;


                case UPLOAD_ERR_NO_FILE:

                    $error_message =
                        "Please select a resume file.";

                    break;


                default:

                    $error_message =
                        "Unable to upload the selected file.";

                    break;
            }
        }
    }


    // =====================================================
    // VALIDATE UPLOADED FILE
    // =====================================================

    if ($error_message === "") {

        // Get the temporary uploaded file path.
        $temporary_path = $file["tmp_name"];


        // Get the original filename.
        $original_name = basename($file["name"]);


        // Get the uploaded file size.
        $file_size = intval($file["size"]);


        // =================================================
        // CHECK FILE SIZE
        // =================================================

        if ($file_size <= 0) {

            // Reject empty files.
            $error_message =
                "The uploaded file is empty.";
        }


        // Reject files larger than 5 MB.
        elseif ($file_size > $max_file_size) {

            $error_message =
                "Resume file must be 5 MB or smaller.";
        }
    }


    // =====================================================
    // CHECK FILE EXTENSION
    // =====================================================

    if ($error_message === "") {

        // Get the file extension.
        $file_extension = strtolower(
            pathinfo(
                $original_name,
                PATHINFO_EXTENSION
            )
        );


        // Make sure the extension is allowed.
        if (
            !in_array(
                $file_extension,
                $allowed_extensions,
                true
            )
        ) {

            // Reject unsupported extensions.
            $error_message =
                "Only PDF, DOC, and DOCX files are allowed.";
        }
    }


    // =====================================================
    // CHECK MIME TYPE
    // =====================================================

    // Set a default MIME type.
    $detected_mime_type = "";


    if ($error_message === "") {

        // Check whether the PHP fileinfo extension exists.
        if (function_exists("finfo_open")) {

            // Create a file information object.
            $finfo = finfo_open(FILEINFO_MIME_TYPE);


            // Make sure the fileinfo object was created.
            if ($finfo !== false) {

                // Detect the actual MIME type.
                $detected_mime_type = finfo_file(
                    $finfo,
                    $temporary_path
                );


                // Close the file information object.
                finfo_close($finfo);
            }
        }


        // Use the browser-provided MIME type as fallback.
        if (empty($detected_mime_type)) {

            $detected_mime_type =
                $file["type"]
                ?? "application/octet-stream";
        }


        // Check whether the MIME type is allowed.
        if (
            !in_array(
                $detected_mime_type,
                $allowed_mime_types,
                true
            )
        ) {

            // Reject suspicious or unsupported files.
            $error_message =
                "The uploaded file type is not supported.";
        }
    }


    // =====================================================
    // CHECK TEMPORARY FILE
    // =====================================================

    if ($error_message === "") {

        // Make sure PHP confirms this is an uploaded file.
        if (!is_uploaded_file($temporary_path)) {

            // Reject files that did not come through PHP upload.
            $error_message =
                "Invalid file upload.";
        }
    }


    // =====================================================
    // CREATE UPLOAD DIRECTORY
    // =====================================================

    if ($error_message === "") {

        // Define the physical upload directory.
        $upload_directory =
            __DIR__ . DIRECTORY_SEPARATOR . "uploads";


        // Create the directory if it does not exist.
        if (!is_dir($upload_directory)) {

            // Attempt to create the directory.
            if (!mkdir($upload_directory, 0755, true)) {

                // Show an error when the directory cannot be created.
                $error_message =
                    "Unable to create the upload directory.";
            }
        }
    }


    // =====================================================
    // GENERATE SAFE STORED FILE NAME
    // =====================================================

    if ($error_message === "") {

        // Generate a random unique filename.
        //
        // The original filename is NOT used as the stored
        // filename to reduce filename-related security risks.
        try {

            $random_name = bin2hex(
                random_bytes(16)
            );

        } catch (Exception $exception) {

            // Fallback to a timestamp-based random value.
            $random_name =
                md5(
                    uniqid(
                        (string) mt_rand(),
                        true
                    )
                );
        }


        // Add the original extension.
        $stored_name =
            $random_name
            . "."
            . $file_extension;


        // Build the complete destination path.
        $destination_path =
            $upload_directory
            . DIRECTORY_SEPARATOR
            . $stored_name;
    }


    // =====================================================
    // MOVE UPLOADED FILE
    // =====================================================

    if ($error_message === "") {

        // Move the temporary file into our upload directory.
        if (
            !move_uploaded_file(
                $temporary_path,
                $destination_path
            )
        ) {

            // Show an error when the move fails.
            $error_message =
                "Unable to save the uploaded resume.";
        }
    }


    // =====================================================
    // SAVE UPLOAD INFORMATION IN DATABASE
    // =====================================================

    if ($error_message === "") {

        // Prepare the database INSERT query.
        //
        // IMPORTANT:
        // These column names exactly match the
        // uploaded_resumes table in your database:
        //
        // id
        // user_id
        // file_name
        // stored_file_name
        // file_type
        // file_size
        // uploaded_at
        $insert_sql = "
            INSERT INTO uploaded_resumes
            (
                user_id,
                file_name,
                stored_file_name,
                file_type,
                file_size
            )
            VALUES (?, ?, ?, ?, ?)
        ";


        // Prepare the INSERT statement.
        $insert_stmt =
            $conn->prepare($insert_sql);


        // Check whether the query prepared correctly.
        if (!$insert_stmt) {

            // Delete the physical file because the database
            // record could not be created.
            if (file_exists($destination_path)) {

                unlink($destination_path);
            }


            // Store the database error.
            $error_message =
                "Database error: "
                . $conn->error;

        } else {

            // Bind all upload information.
            //
            // i = integer
            // s = string
            $insert_stmt->bind_param(
                "isssi",
                $user_id,
                $original_name,
                $stored_name,
                $detected_mime_type,
                $file_size
            );


            // Execute the INSERT query.
            if ($insert_stmt->execute()) {

                // Store the newly-created upload ID.
                $uploaded_resume_id =
                    $insert_stmt->insert_id;


                // Store information for the success card.
                $uploaded_resume = [
                    "id" => $uploaded_resume_id,
                    "file_name" => $original_name,
                    "file_size" => $file_size,
                    "file_type" => $detected_mime_type
                ];


                // Create the success message.
                $success_message =
                    "Your resume was uploaded successfully.";

            } else {

                // Delete the physical file when the
                // database INSERT fails.
                if (file_exists($destination_path)) {

                    unlink($destination_path);
                }


                // Store the database error.
                $error_message =
                    "Unable to save the resume information: "
                    . $insert_stmt->error;
            }


            // Close the INSERT statement.
            $insert_stmt->close();
        }
    }
}


// =========================================================
// GET PREVIOUS UPLOADS
// =========================================================

// Create an empty array for previous uploads.
$previous_uploads = [];


// Query the logged-in user's uploaded resumes.
//
// IMPORTANT:
// The database uses file_name instead of original_name.
$previous_sql = "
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
    LIMIT 10
";


// Prepare the previous uploads query.
$previous_stmt =
    $conn->prepare($previous_sql);


// Continue when the query was prepared successfully.
if ($previous_stmt) {

    // Bind the logged-in user ID.
    $previous_stmt->bind_param(
        "i",
        $user_id
    );


    // Execute the query.
    $previous_stmt->execute();


    // Get the query result.
    $previous_result =
        $previous_stmt->get_result();


    // Loop through previous uploads.
    while (
        $previous_row =
        $previous_result->fetch_assoc()
    ) {

        // Add the upload to the array.
        $previous_uploads[] =
            $previous_row;
    }


    // Close the query.
    $previous_stmt->close();
}


// =========================================================
// FORMAT FILE SIZE
// =========================================================

// Convert bytes into a readable file size.
function format_file_size($bytes)
{
    // Convert bytes to KB.
    if ($bytes < 1024) {

        return $bytes . " B";
    }


    // Convert bytes to MB.
    if ($bytes < 1024 * 1024) {

        return number_format(
            $bytes / 1024,
            1
        ) . " KB";
    }


    // Return MB for normal resume files.
    return number_format(
        $bytes / (1024 * 1024),
        2
    ) . " MB";
}


// =========================================================
// FORMAT UPLOAD DATE
// =========================================================

// Convert database timestamp to readable date.
function format_upload_date($date)
{
    // Convert database date into timestamp.
    $timestamp = strtotime($date);


    // Return original value if conversion fails.
    if ($timestamp === false) {

        return $date;
    }


    // Format the date.
    return date(
        "M d, Y • h:i A",
        $timestamp
    );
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


    <!-- Browser page title. -->
    <title>
        Upload Resume | Smart Portfolio
    </title>


    <!-- Resume upload stylesheet. -->
    <link
        rel="stylesheet"
        href="resume_upload.css?v=2"
    >

</head>


<body>


<!-- =========================================================
     PAGE WRAPPER
     ========================================================= -->

<div class="upload-page">


    <!-- =====================================================
         TOP NAVIGATION
         ===================================================== -->

    <header class="upload-header">


        <!-- Left side of header. -->

        <div class="header-left">


            <!-- Small brand label. -->

            <div class="brand-mark">
                SP
            </div>


            <!-- Brand information. -->

            <div class="brand-text">

                <span>
                    SMART PORTFOLIO
                </span>

                <strong>
                    Resume Upload
                </strong>

            </div>

        </div>


        <!-- Right navigation. -->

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
         MAIN CONTENT
         ===================================================== -->

    <main class="upload-container">


        <!-- =================================================
             PAGE INTRODUCTION
             ================================================= -->

        <section class="page-intro">


            <div>

                <span class="eyebrow">
                    RESUME MANAGEMENT
                </span>


                <h1>
                    Upload your resume
                </h1>


                <p>
                    Upload your existing resume and use it later
                    for resume analysis, ATS scoring and career insights.
                </p>

            </div>


            <div class="user-badge">

                <span class="user-avatar">

                    <?php

                    echo e(
                        strtoupper(
                            substr(
                                $user_name,
                                0,
                                1
                            )
                        )
                    );

                    ?>

                </span>


                <div>

                    <small>
                        Signed in as
                    </small>

                    <strong>
                        <?php echo e($user_name); ?>
                    </strong>

                </div>

            </div>


        </section>


        <!-- =================================================
             ERROR MESSAGE
             ================================================= -->

        <?php if ($error_message !== ""): ?>

            <div class="message message-error">

                <span class="message-icon">
                    !
                </span>


                <div>

                    <strong>
                        Upload failed
                    </strong>

                    <p>
                        <?php echo e($error_message); ?>
                    </p>

                </div>

            </div>

        <?php endif; ?>


        <!-- =================================================
             SUCCESS MESSAGE
             ================================================= -->

        <?php if ($success_message !== ""): ?>

            <div class="message message-success">

                <span class="message-icon">
                    ✓
                </span>


                <div>

                    <strong>
                        Resume uploaded
                    </strong>

                    <p>
                        <?php echo e($success_message); ?>
                    </p>

                </div>

            </div>

        <?php endif; ?>


        <!-- =================================================
             MAIN GRID
             ================================================= -->

        <div class="upload-grid">


            <!-- =============================================
                 UPLOAD CARD
                 ============================================= -->

            <section class="upload-card">


                <div class="card-heading">


                    <div>

                        <span class="card-number">
                            01
                        </span>


                        <div>

                            <h2>
                                Choose your resume
                            </h2>

                            <p>
                                Select a PDF, DOC or DOCX file.
                            </p>

                        </div>

                    </div>

                </div>


                <!-- Upload form. -->

                <form
                    method="POST"
                    enctype="multipart/form-data"
                    class="upload-form"
                >


                    <!-- File drop area. -->

                    <label
                        for="resume_file"
                        class="drop-zone"
                        id="dropZone"
                    >


                        <!-- Upload icon. -->

                        <span class="upload-icon">
                            ↑
                        </span>


                        <!-- Upload title. -->

                        <strong>
                            Drop your resume here
                        </strong>


                        <!-- Upload subtitle. -->

                        <span>
                            or click to browse your computer
                        </span>


                        <!-- Selected filename. -->

                        <span
                            class="selected-file"
                            id="selectedFile"
                        >
                            No file selected
                        </span>


                        <!-- Actual file input. -->

                        <input
                            type="file"
                            name="resume_file"
                            id="resume_file"
                            accept=".pdf,.doc,.docx"
                            required
                        >

                    </label>


                    <!-- File requirements. -->

                    <div class="file-requirements">


                        <div>

                            <span class="requirement-icon">
                                PDF
                            </span>

                            <span>
                                PDF
                            </span>

                        </div>


                        <div>

                            <span class="requirement-icon">
                                DOC
                            </span>

                            <span>
                                DOC / DOCX
                            </span>

                        </div>


                        <div>

                            <span class="requirement-icon">
                                5MB
                            </span>

                            <span>
                                Maximum size
                            </span>

                        </div>


                    </div>


                    <!-- Upload button. -->

                    <button
                        type="submit"
                        class="upload-button"
                        id="uploadButton"
                    >

                        <span>
                            Upload Resume
                        </span>

                        <span>
                            →
                        </span>

                    </button>


                </form>


                <!-- Privacy information. -->

                <div class="privacy-note">

                    <span>
                        🔒
                    </span>

                    <p>
                        Your uploaded resume is stored securely
                        with your account and can only be accessed
                        through your logged-in session.
                    </p>

                </div>


            </section>


            <!-- =============================================
                 WHAT HAPPENS NEXT
                 ============================================= -->

            <aside class="info-card">


                <div class="info-icon">
                    ✦
                </div>


                <span class="eyebrow">
                    WHAT HAPPENS NEXT
                </span>


                <h2>
                    Turn your resume into insights
                </h2>


                <p>
                    Your uploaded resume will become the source
                    for the next career tools in Smart Portfolio.
                </p>


                <!-- Feature steps. -->

                <div class="process-list">


                    <div class="process-item">

                        <span>
                            01
                        </span>

                        <div>

                            <strong>
                                Resume Analysis
                            </strong>

                            <p>
                                Identify strengths, missing sections
                                and areas that need improvement.
                            </p>

                        </div>

                    </div>


                    <div class="process-item">

                        <span>
                            02
                        </span>

                        <div>

                            <strong>
                                ATS Evaluation
                            </strong>

                            <p>
                                Check resume structure, keywords and
                                ATS-friendly content.
                            </p>

                        </div>

                    </div>


                    <div class="process-item">

                        <span>
                            03
                        </span>

                        <div>

                            <strong>
                                Career Improvements
                            </strong>

                            <p>
                                Get actionable suggestions to make
                                your resume stronger.
                            </p>

                        </div>

                    </div>


                </div>


            </aside>


        </div>


        <!-- =================================================
             RECENT UPLOADS
             ================================================= -->

        <?php if (!empty($previous_uploads)): ?>

            <section class="recent-section">


                <div class="section-header">

                    <div>

                        <span class="eyebrow">
                            YOUR FILES
                        </span>

                        <h2>
                            Recent resumes
                        </h2>

                    </div>

                </div>


                <div class="recent-list">


                    <?php foreach (
                        $previous_uploads
                        as $upload
                    ): ?>


                        <div class="recent-item">


                            <div class="recent-file-icon">

                                <?php

                                // Get the extension from the
                                // database file_name column.
                                echo e(
                                    strtoupper(
                                        pathinfo(
                                            $upload["file_name"],
                                            PATHINFO_EXTENSION
                                        )
                                    )
                                );

                                ?>

                            </div>


                            <div class="recent-file-info">

                                <strong>

                                    <?php

                                    // Display the original filename.
                                    echo e(
                                        $upload["file_name"]
                                    );

                                    ?>

                                </strong>


                                <span>

                                    <?php

                                    // Display the readable file size.
                                    echo e(
                                        format_file_size(
                                            $upload["file_size"]
                                        )
                                    );

                                    ?>

                                    <span class="dot">
                                        •
                                    </span>

                                    <?php

                                    // Display the upload date.
                                    echo e(
                                        format_upload_date(
                                            $upload["uploaded_at"]
                                        )
                                    );

                                    ?>

                                </span>

                            </div>


                            <div class="recent-status">

                                <span>
                                    Uploaded
                                </span>

                            </div>


                        </div>


                    <?php endforeach; ?>


                </div>


            </section>

        <?php endif; ?>


    </main>


</div>


<!-- =========================================================
     FILE SELECTION JAVASCRIPT
     ========================================================= -->

<script>

// Get the file input element.
const fileInput =
    document.getElementById("resume_file");


// Get the drop zone element.
const dropZone =
    document.getElementById("dropZone");


// Get the selected filename element.
const selectedFile =
    document.getElementById("selectedFile");


// Get the upload button.
const uploadButton =
    document.getElementById("uploadButton");


// Listen for a file selection.
fileInput.addEventListener(
    "change",
    function () {

        // Check whether a file was selected.
        if (this.files.length > 0) {

            // Get the selected file.
            const file = this.files[0];


            // Display the filename.
            selectedFile.textContent =
                file.name;


            // Add selected styling.
            dropZone.classList.add(
                "has-file"
            );

        } else {

            // Restore the default text.
            selectedFile.textContent =
                "No file selected";


            // Remove selected styling.
            dropZone.classList.remove(
                "has-file"
            );
        }
    }
);


// Prevent default drag behavior.
[
    "dragenter",
    "dragover",
    "dragleave",
    "drop"
].forEach(
    function (eventName) {

        dropZone.addEventListener(
            eventName,
            function (event) {

                // Prevent the browser's default file behavior.
                event.preventDefault();


                // Stop event bubbling.
                event.stopPropagation();
            }
        );
    }
);


// Add visual state when a file is dragged over the area.
[
    "dragenter",
    "dragover"
].forEach(
    function (eventName) {

        dropZone.addEventListener(
            eventName,
            function () {

                // Highlight the drop zone.
                dropZone.classList.add(
                    "dragging"
                );
            }
        );
    }
);


// Remove visual state when dragging ends.
[
    "dragleave",
    "drop"
].forEach(
    function (eventName) {

        dropZone.addEventListener(
            eventName,
            function () {

                // Remove the dragging state.
                dropZone.classList.remove(
                    "dragging"
                );
            }
        );
    }
);


// Handle a dropped file.
dropZone.addEventListener(
    "drop",
    function (event) {

        // Get the dropped files.
        const files =
            event.dataTransfer.files;


        // Stop if no file was dropped.
        if (!files.length) {

            return;
        }


        // Put the dropped file into the input.
        fileInput.files = files;


        // Trigger the normal change handler.
        fileInput.dispatchEvent(
            new Event("change")
        );
    }
);


// Show upload state after form submission.
document
    .querySelector(".upload-form")
    .addEventListener(
        "submit",
        function () {

            // Change the button text.
            uploadButton.innerHTML =
                "<span>Uploading...</span><span>↗</span>";


            // Prevent accidental double submission.
            uploadButton.disabled = true;
        }
    );

</script>


</body>

</html>