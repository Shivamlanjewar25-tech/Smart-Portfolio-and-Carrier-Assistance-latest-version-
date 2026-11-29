<?php
// =========================================================
// RECRUITER - DELETE JOB
// File: recruiter/delete_job.php
// =========================================================

// Start the session.
session_start();


// =========================================================
// 1. RECRUITER LOGIN CHECK
// =========================================================

if (!isset($_SESSION["recruiter_id"])) {

    // Recruiter is not logged in.
    // Send them to the common login page.
    header("Location: ../auth/login.php");

    exit;
}


// =========================================================
// 2. DATABASE CONNECTION
// =========================================================

require_once "../config/database.php";


// =========================================================
// 3. GET RECRUITER ID
// =========================================================

$recruiter_id = intval($_SESSION["recruiter_id"]);


// =========================================================
// 4. GET JOB ID
// =========================================================

// The URL will look like:
//
// delete_job.php?id=5

$job_id = intval($_GET["id"] ?? 0);


// If no valid job ID is provided,
// return to My Jobs.
if ($job_id <= 0) {

    header("Location: jobs.php");

    exit;
}


// =========================================================
// 5. CHECK WHETHER JOB BELONGS TO THIS RECRUITER
// =========================================================

$check_sql = "
    SELECT id
    FROM jobs
    WHERE id = ?
    AND recruiter_id = ?
    LIMIT 1
";


// Prepare the query.
$check_stmt = $conn->prepare($check_sql);


// Check preparation.
if (!$check_stmt) {

    die("Database error: " . $conn->error);
}


// Bind job ID and recruiter ID.
//
// i = integer
// i = integer

$check_stmt->bind_param(
    "ii",
    $job_id,
    $recruiter_id
);


// Execute the query.
$check_stmt->execute();


// Get result.
$check_result = $check_stmt->get_result();


// If the job does not exist
// or belongs to another recruiter.
if ($check_result->num_rows === 0) {

    $check_stmt->close();

    die("Job not found or you are not authorized to delete this job.");
}


// Close check statement.
$check_stmt->close();


// =========================================================
// 6. DELETE JOB
// =========================================================

$delete_sql = "
    DELETE FROM jobs
    WHERE id = ?
    AND recruiter_id = ?
";


// Prepare DELETE query.
$delete_stmt = $conn->prepare($delete_sql);


// Check preparation.
if (!$delete_stmt) {

    die("Database error while preparing delete query: " . $conn->error);
}


// Bind job ID and recruiter ID.
$delete_stmt->bind_param(
    "ii",
    $job_id,
    $recruiter_id
);


// Execute DELETE query.
if ($delete_stmt->execute()) {

    // Job deleted successfully.

    $delete_stmt->close();

    // Return to My Jobs.
    header("Location: jobs.php");

    exit;

} else {

    // Something went wrong.
    $delete_stmt->close();

    die("Unable to delete the job. Please try again.");
}

?>