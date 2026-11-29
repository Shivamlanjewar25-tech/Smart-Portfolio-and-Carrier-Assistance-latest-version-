<?php

// =========================================================
// SMART PORTFOLIO & CAREER ASSISTANT
// LOGOUT
// =========================================================


// Start the current session.
session_start();


// Remove all session variables.
$_SESSION = [];


// Destroy the current login session.
session_destroy();


// Redirect the user to the login page.
header("Location: login.php");


// Stop executing the script.
exit();

?>