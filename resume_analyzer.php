<?php

// =========================================================
// SMART PORTFOLIO
// RESUME ANALYZER ROUTER
// =========================================================
//
// This file is located at:
//
// SmartPortfolio/resume_analyzer.php
//
// The actual Resume Analyzer page is located at:
//
// SmartPortfolio/resume/resume_analyzer.php
//
// This file sends the user from the root URL to the
// actual Resume Analyzer page.
// =========================================================


// =========================================================
// START SESSION
// =========================================================

session_start();


// =========================================================
// CHECK LOGIN
// =========================================================

// Check whether the user is logged in.
if (!isset($_SESSION["user_id"])) {

    // Send the user to the login page.
    header("Location: auth/login.php");

    // Stop the PHP script.
    exit();
}


// =========================================================
// REDIRECT TO ACTUAL ANALYZER
// =========================================================

// Send the user to the actual Resume Analyzer file.
header("Location: resume/resume_analyzer.php");

// Stop execution.
exit();

?>