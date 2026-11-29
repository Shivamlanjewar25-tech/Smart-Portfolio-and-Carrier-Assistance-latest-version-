<?php

// =========================================================
// SAVE RESUME
// =========================================================

// Start the session so we can access the logged-in user.
session_start();

// Check whether the user is logged in.
if (!isset($_SESSION['user_id'])) {

    // Redirect the user to the login page.
    header("Location: ../auth/login.php");

    // Stop the script.
    exit();
}


// =========================================================
// DATABASE CONNECTION
// =========================================================

// Load the database connection file.
require_once "../config/database.php";


// =========================================================
// GET LOGGED-IN USER
// =========================================================

// Get the ID of the currently logged-in user.
$user_id = $_SESSION['user_id'];


// =========================================================
// GET FORM DATA
// =========================================================

// Get the phone number from the form.
$phone = $_POST['phone'] ?? '';

// Get the career objective.
$career_objective = $_POST['career_objective'] ?? '';

// Get education information.
$education = $_POST['education'] ?? '';

// Get skills information.
$skills = $_POST['skills'] ?? '';

// Get project information.
$projects = $_POST['projects'] ?? '';

// Get experience information.
$experience = $_POST['experience'] ?? '';

// Get certification information.
$certifications = $_POST['certifications'] ?? '';


// =========================================================
// INSERT RESUME INTO DATABASE
// =========================================================

// Prepare the SQL query.
$sql = "INSERT INTO resumes
        (
            user_id,
            phone,
            career_objective,
            education,
            skills,
            projects,
            experience,
            certifications
        )
        VALUES
        (
            ?,
            ?,
            ?,
            ?,
            ?,
            ?,
            ?,
            ?
        )";


// Prepare the database statement.
$stmt = $conn->prepare($sql);


// Check whether the SQL statement was prepared successfully.
if (!$stmt) {

    // Display the database error.
    die("Database error: " . $conn->error);
}


// Bind the form values to the SQL query.
$stmt->bind_param(
    "isssssss",
    $user_id,
    $phone,
    $career_objective,
    $education,
    $skills,
    $projects,
    $experience,
    $certifications
);


// Execute the SQL query.
if ($stmt->execute()) {

    // Get the ID of the newly created resume.
    $resume_id = $stmt->insert_id;

    // Close the statement.
    $stmt->close();

    // Redirect to the resume preview page.
    header(
        "Location: resume_preview.php?id=" . $resume_id
    );

    // Stop the script.
    exit();

} else {

    // Display an error if saving failed.
    echo "Unable to save resume.";

}


// Close the database connection.
$conn->close();

?>