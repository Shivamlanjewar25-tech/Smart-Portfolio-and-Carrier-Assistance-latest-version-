<?php

// =========================================================
// DELETE RESUME
// =========================================================

// Start session.
session_start();

// Check login.
if (!isset($_SESSION['user_id'])) {

    header("Location: ../auth/login.php");

    exit();
}

// Load database.
require_once "../config/database.php";

// Get logged-in user.
$user_id = $_SESSION['user_id'];

// Get resume ID.
$resume_id = intval($_GET['id'] ?? 0);

// Make sure ID is valid.
if ($resume_id > 0) {

    // Delete only the resume belonging to this user.
    $sql = "DELETE FROM resumes
            WHERE id = ?
            AND user_id = ?";

    // Prepare statement.
    $stmt = $conn->prepare($sql);

    // Bind IDs.
    $stmt->bind_param(
        "ii",
        $resume_id,
        $user_id
    );

    // Execute deletion.
    $stmt->execute();

    // Close statement.
    $stmt->close();
}

// Close connection.
$conn->close();

// Return to My Resumes.
header("Location: my_resumes.php");

exit();