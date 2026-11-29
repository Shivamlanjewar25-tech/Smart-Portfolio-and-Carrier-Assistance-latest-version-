<?php
// =========================================================
// RECRUITER LOGOUT
// File: recruiter/logout.php
//
// PURPOSE:
// ---------------------------------------------------------
// This file logs the recruiter out of Smart Portfolio.
//
// LOGOUT PROCESS:
// ---------------------------------------------------------
// 1. Start the session.
// 2. Remove all session variables.
// 3. Destroy the current session.
// 4. Remove the session cookie.
// 5. Redirect the recruiter to the login page.
// =========================================================


// =========================================================
// 1. START SESSION
// =========================================================

// Start or resume the current PHP session.
session_start();


// =========================================================
// 2. REMOVE ALL SESSION VARIABLES
// =========================================================
//
// This removes values such as:
//
// $_SESSION["recruiter_id"]
// $_SESSION["recruiter_name"]
// $_SESSION["recruiter_company"]
//
// and any other session values.

$_SESSION = [];


// =========================================================
// 3. REMOVE SESSION COOKIE
// =========================================================
//
// PHP normally stores the session ID in a cookie.
// We remove that cookie so the browser no longer
// uses the old session ID.

if (ini_get("session.use_cookies")) {

    // Get the current session cookie settings.
    $params = session_get_cookie_params();

    // Expire the session cookie.
    setcookie(
        session_name(),
        "",
        time() - 42000,
        $params["path"],
        $params["domain"],
        $params["secure"],
        $params["httponly"]
    );
}


// =========================================================
// 4. DESTROY SESSION
// =========================================================
//
// This destroys the session data stored by PHP.

session_destroy();


// =========================================================
// 5. PREVENT OLD PAGE CACHE
// =========================================================
//
// These headers help prevent the browser from showing
// protected recruiter pages using an old cached copy
// after logout.

header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");


// =========================================================
// 6. REDIRECT TO LOGIN PAGE
// =========================================================
//
// logout.php is inside:
//
// SmartPortfolio/recruiter/
//
// The login page is inside:
//
// SmartPortfolio/auth/login.php
//
// Therefore we go one folder back using ../

header("Location: ../auth/login.php");


// =========================================================
// 7. STOP SCRIPT
// =========================================================

exit;

?>