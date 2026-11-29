<?php
// =========================================================
// RESET PASSWORD
// File: auth/reset_password.php
// =========================================================
//
// FLOW:
//
// verify_otp.php
//      ↓
// OTP correct
//      ↓
// New Password
//      ↓
// Confirm Password
//      ↓
// Change Password
//      ↓
// Login
//
// =========================================================

session_start();

require_once "../config/database.php";

$error = "";
$success = "";

// ---------------------------------------------------------
// CHECK OTP VERIFICATION
// ---------------------------------------------------------

if (
    !isset($_SESSION["password_reset_verified"]) ||
    $_SESSION["password_reset_verified"] !== true ||
    !isset($_SESSION["password_reset_user_id"])
) {

    header("Location: forgot_password.php");

    exit;
}

$user_id = (int) $_SESSION["password_reset_user_id"];

// ---------------------------------------------------------
// PROCESS PASSWORD FORM
// ---------------------------------------------------------

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $password = $_POST["password"] ?? "";

    $confirm_password =
        $_POST["confirm_password"] ?? "";

    // -----------------------------------------------------
    // CHECK PASSWORD
    // -----------------------------------------------------

    if ($password === "") {

        $error =
            "Please enter your new password.";

    } elseif (strlen($password) < 8) {

        $error =
            "Password must contain at least 8 characters.";

    } elseif ($confirm_password === "") {

        $error =
            "Please confirm your password.";

    } elseif ($password !== $confirm_password) {

        $error =
            "Passwords do not match.";

    } else {

        // -------------------------------------------------
        // CREATE SECURE PASSWORD HASH
        // -------------------------------------------------

        $password_hash =
            password_hash(
                $password,
                PASSWORD_DEFAULT
            );

        // -------------------------------------------------
        // UPDATE PASSWORD
        // -------------------------------------------------

        $stmt = $conn->prepare(
            "UPDATE users
             SET password = ?,
                 reset_otp = NULL,
                 reset_otp_expires = NULL
             WHERE id = ?"
        );

        if (!$stmt) {

            $error =
                "Database error. Please try again.";

        } else {

            $stmt->bind_param(
                "si",
                $password_hash,
                $user_id
            );

            if ($stmt->execute()) {

                // -------------------------------------------------
                // CLEAR PASSWORD RESET SESSION
                // -------------------------------------------------

                unset(
                    $_SESSION["password_reset_verified"]
                );

                unset(
                    $_SESSION["password_reset_user_id"]
                );

                unset(
                    $_SESSION["password_reset_email"]
                );

                // -------------------------------------------------
                // PASSWORD CHANGED SUCCESSFULLY
                // -------------------------------------------------

                header(
                    "Location: login.php?reset=success"
                );

                exit;

            } else {

                $error =
                    "Unable to change password. Please try again.";
            }

            $stmt->close();
        }
    }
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

<title>New Password | Smart Portfolio</title>

<style>

/* =========================================================
   RESET
   ========================================================= */

* {
    box-sizing: border-box;
    margin: 0;
    padding: 0;
}

/* =========================================================
   BODY
   ========================================================= */

body {

    min-height: 100vh;

    font-family: Arial, sans-serif;

    background:
        linear-gradient(
            135deg,
            #eef2ff,
            #f8fafc
        );

    display: flex;

    align-items: center;

    justify-content: center;

    padding: 20px;
}

/* =========================================================
   CONTAINER
   ========================================================= */

.container {

    width: 100%;

    max-width: 450px;
}

/* =========================================================
   CARD
   ========================================================= */

.card {

    background: white;

    padding: 40px;

    border-radius: 18px;

    box-shadow:
        0 15px 40px
        rgba(0, 0, 0, 0.10);
}

/* =========================================================
   LOGO
   ========================================================= */

.logo {

    text-align: center;

    font-size: 27px;

    font-weight: bold;

    color: #2563eb;

    margin-bottom: 12px;
}

/* =========================================================
   HEADING
   ========================================================= */

h1 {

    text-align: center;

    color: #111827;

    font-size: 25px;

    margin-bottom: 10px;
}

/* =========================================================
   DESCRIPTION
   ========================================================= */

.description {

    text-align: center;

    color: #6b7280;

    line-height: 1.6;

    margin-bottom: 28px;
}

/* =========================================================
   LABEL
   ========================================================= */

label {

    display: block;

    font-weight: 600;

    color: #374151;

    margin-bottom: 8px;
}

/* =========================================================
   PASSWORD WRAPPER
   ========================================================= */

.password-wrapper {

    position: relative;

    margin-bottom: 20px;
}

/* =========================================================
   PASSWORD INPUT
   ========================================================= */

.password-wrapper input {

    width: 100%;

    padding: 14px 48px 14px 14px;

    border:
        1px solid #d1d5db;

    border-radius: 10px;

    font-size: 15px;

    outline: none;
}

.password-wrapper input:focus {

    border-color: #2563eb;

    box-shadow:
        0 0 0 3px
        rgba(37, 99, 235, 0.10);
}

/* =========================================================
   SHOW PASSWORD BUTTON
   ========================================================= */

.toggle-password {

    position: absolute;

    right: 12px;

    top: 50%;

    transform: translateY(-50%);

    border: none;

    background: transparent;

    color: #6b7280;

    font-size: 20px;

    cursor: pointer;

    width: auto;

    padding: 0;
}

.toggle-password:hover {

    background: transparent;
}

/* =========================================================
   MAIN BUTTON
   ========================================================= */

.change-button {

    width: 100%;

    border: none;

    padding: 14px;

    border-radius: 10px;

    background: #2563eb;

    color: white;

    font-size: 16px;

    font-weight: bold;

    cursor: pointer;
}

.change-button:hover {

    background: #1d4ed8;
}

/* =========================================================
   ERROR
   ========================================================= */

.error {

    background: #fee2e2;

    color: #991b1b;

    padding: 12px;

    border-radius: 10px;

    margin-bottom: 18px;

    line-height: 1.5;
}

</style>

</head>

<body>

<div class="container">

    <div class="card">

        <div class="logo">
            SMART PORTFOLIO
        </div>

        <h1>
            Create New Password
        </h1>

        <p class="description">

            Your OTP has been verified.
            Create a new password for your account.

        </p>

        <?php if ($error !== ""): ?>

            <div class="error">

                <?php
                echo htmlspecialchars(
                    $error,
                    ENT_QUOTES,
                    "UTF-8"
                );
                ?>

            </div>

        <?php endif; ?>

        <form method="POST">

            <!-- =========================================
                 NEW PASSWORD
                 ========================================= -->

            <label for="password">
                New Password
            </label>

            <div class="password-wrapper">

                <input
                    type="password"
                    id="password"
                    name="password"
                    placeholder="Enter new password"
                    minlength="8"
                    autocomplete="new-password"
                    required
                >

                <button
                    type="button"
                    class="toggle-password"
                    onclick="togglePassword('password', this)"
                    aria-label="Show password"
                >
                    👁
                </button>

            </div>

            <!-- =========================================
                 CONFIRM PASSWORD
                 ========================================= -->

            <label for="confirm_password">
                Confirm Password
            </label>

            <div class="password-wrapper">

                <input
                    type="password"
                    id="confirm_password"
                    name="confirm_password"
                    placeholder="Confirm new password"
                    minlength="8"
                    autocomplete="new-password"
                    required
                >

                <button
                    type="button"
                    class="toggle-password"
                    onclick="togglePassword('confirm_password', this)"
                    aria-label="Show password"
                >
                    👁
                </button>

            </div>

            <!-- =========================================
                 CHANGE PASSWORD
                 ========================================= -->

            <button
                type="submit"
                class="change-button"
            >
                Change Password
            </button>

        </form>

    </div>

</div>

<script>

// =========================================================
// SHOW / HIDE PASSWORD
// =========================================================

function togglePassword(
    inputId,
    button
) {

    // Get password input
    const input =
        document.getElementById(inputId);

    // Check current input type
    if (input.type === "password") {

        // Show password
        input.type = "text";

        // Change icon
        button.textContent = "🙈";

        // Change accessibility label
        button.setAttribute(
            "aria-label",
            "Hide password"
        );

    } else {

        // Hide password
        input.type = "password";

        // Change icon
        button.textContent = "👁";

        // Change accessibility label
        button.setAttribute(
            "aria-label",
            "Show password"
        );
    }
}

</script>

</body>

</html>