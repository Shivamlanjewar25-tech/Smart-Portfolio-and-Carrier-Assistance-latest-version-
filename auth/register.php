<?php

// =========================================================
// SMART PORTFOLIO & CAREER ASSISTANT
// CREATE ACCOUNT / REGISTRATION PAGE
// =========================================================


// =========================================================
// START SESSION
// =========================================================

session_start();


// =========================================================
// LOAD DATABASE
// =========================================================

// register.php is inside the auth folder.
//
// config/database.php is one folder outside auth.
//
// Therefore:
// ../config/database.php

require_once "../config/database.php";


// =========================================================
// LOAD MAILER
// =========================================================

// mailer.php is inside the config folder.
//
// Therefore:
// ../config/mailer.php

require_once "../config/mailer.php";


// =========================================================
// VARIABLES
// =========================================================

// Message displayed to the user.
$message = "";


// Message type.
// Possible values:
// success
// error

$message_type = "";


// Keep entered name if an error occurs.
$name = "";


// Keep entered email if an error occurs.
$email = "";


// =========================================================
// REGISTRATION PROCESS
// =========================================================

// Check whether form was submitted.
if ($_SERVER["REQUEST_METHOD"] === "POST") {


    // =====================================================
    // GET FORM DATA
    // =====================================================

    // Get name.
    $name = trim(
        $_POST["name"] ?? ""
    );


    // Get email.
    $email = trim(
        $_POST["email"] ?? ""
    );


    // Get password.
    $password =
        $_POST["password"] ?? "";


    // Get confirmation password.
    $confirm_password =
        $_POST["confirm_password"] ?? "";


    // =====================================================
    // VALIDATION
    // =====================================================

    // Check empty fields.
    if (
        empty($name) ||
        empty($email) ||
        empty($password) ||
        empty($confirm_password)
    ) {

        $message =
            "Please fill in all required fields.";

        $message_type =
            "error";


    // =====================================================
    // VALIDATE EMAIL
    // =====================================================

    } elseif (
        !filter_var(
            $email,
            FILTER_VALIDATE_EMAIL
        )
    ) {

        $message =
            "Please enter a valid email address.";

        $message_type =
            "error";


    // =====================================================
    // VALIDATE PASSWORD LENGTH
    // =====================================================

    } elseif (
        strlen($password) < 8
    ) {

        $message =
            "Password must contain at least 8 characters.";

        $message_type =
            "error";


    // =====================================================
    // VALIDATE PASSWORD MATCH
    // =====================================================

    } elseif (
        $password !== $confirm_password
    ) {

        $message =
            "Passwords do not match.";

        $message_type =
            "error";


    } else {


        // =================================================
        // CHECK WHETHER EMAIL ALREADY EXISTS
        // =================================================

        $check_sql = "
            SELECT
                id,
                email_verified
            FROM users
            WHERE email = ?
            LIMIT 1
        ";


        // Prepare query.
        $check_stmt =
            $conn->prepare($check_sql);


        // Check preparation.
        if (!$check_stmt) {

            $message =
                "Database error: " .
                $conn->error;

            $message_type =
                "error";

        } else {


            // Bind email.
            $check_stmt->bind_param(
                "s",
                $email
            );


            // Execute query.
            $check_stmt->execute();


            // Get result.
            $check_result =
                $check_stmt->get_result();


            // =================================================
            // EMAIL ALREADY EXISTS
            // =================================================

            if (
                $check_result->num_rows > 0
            ) {


                // Get existing account.
                $existing_user =
                    $check_result->fetch_assoc();


                // Check whether already verified.
                if (
                    (int)$existing_user["email_verified"] === 1
                ) {

                    $message =
                        "An account with this email already exists.";

                } else {

                    $message =
                        "This email is already registered but not verified.";
                }


                $message_type =
                    "error";


            } else {


                // =============================================
                // HASH PASSWORD
                // =============================================

                // Convert plain password into secure hash.
                $hashed_password =
                    password_hash(
                        $password,
                        PASSWORD_DEFAULT
                    );


                // =============================================
                // GENERATE OTP
                // =============================================

                // Generate random number from 0 to 999999.
                $verification_code =
                    str_pad(
                        random_int(
                            0,
                            999999
                        ),
                        6,
                        "0",
                        STR_PAD_LEFT
                    );


                // =============================================
                // OTP EXPIRATION
                // =============================================

                // OTP will expire after 10 minutes.
                $verification_expires =
                    date(
                        "Y-m-d H:i:s",
                        time() + (10 * 60)
                    );


                // =============================================
                // INSERT USER
                // =============================================

                $insert_sql = "
                    INSERT INTO users
                    (
                        name,
                        email,
                        password,
                        email_verified,
                        verification_code,
                        verification_expires
                    )
                    VALUES
                    (
                        ?,
                        ?,
                        ?,
                        0,
                        ?,
                        ?
                    )
                ";


                // Prepare INSERT query.
                $insert_stmt =
                    $conn->prepare(
                        $insert_sql
                    );


                // Check preparation.
                if (!$insert_stmt) {

                    $message =
                        "Database error: " .
                        $conn->error;

                    $message_type =
                        "error";

                } else {


                    // =========================================
                    // BIND USER DATA
                    // =========================================

                    $insert_stmt->bind_param(
                        "sssss",
                        $name,
                        $email,
                        $hashed_password,
                        $verification_code,
                        $verification_expires
                    );


                    // =========================================
                    // INSERT USER
                    // =========================================

                    if (
                        $insert_stmt->execute()
                    ) {


                        // =====================================
                        // GET USER ID
                        // =====================================

                        $user_id =
                            $conn->insert_id;


                        // =====================================
                        // SEND OTP EMAIL
                        // =====================================

                        $email_sent =
                            sendVerificationEmail(
                                $email,
                                $name,
                                $verification_code
                            );


                        // =====================================
                        // EMAIL SUCCESS
                        // =====================================

                        if ($email_sent) {


                            // =================================
                            // SAVE SESSION DATA
                            // =================================

                            $_SESSION[
                                "verification_user_id"
                            ] =
                                $user_id;


                            $_SESSION[
                                "verification_email"
                            ] =
                                $email;


                            // Store OTP temporarily.
                            //
                            // This is useful during development.
                            //
                            // In production, you should not
                            // depend on this session value.

                            $_SESSION[
                                "verification_code"
                            ] =
                                $verification_code;


                            // =================================
                            // REDIRECT TO VERIFY PAGE
                            // =================================

                            header(
                                "Location: verify_email.php"
                            );

                            exit;


                        } else {


                            // =================================
                            // EMAIL FAILED
                            // =================================

                            // Get PHPMailer error.
                            $mail_error =
                                $_SESSION[
                                    "mail_error"
                                ] ?? "";


                            // =================================
                            // DELETE CREATED ACCOUNT
                            // =================================

                            // Because email could not be sent,
                            // remove the newly created account.
                            //
                            // This allows the user to try
                            // registration again.

                            $delete_sql = "
                                DELETE FROM users
                                WHERE id = ?
                            ";


                            $delete_stmt =
                                $conn->prepare(
                                    $delete_sql
                                );


                            if ($delete_stmt) {

                                $delete_stmt->bind_param(
                                    "i",
                                    $user_id
                                );

                                $delete_stmt->execute();

                                $delete_stmt->close();
                            }


                            // =================================
                            // DISPLAY ERROR
                            // =================================

                            $message =
                                "Account could not be created because the verification email could not be sent.";


                            // Show technical error during
                            // development.

                            if (
                                !empty($mail_error)
                            ) {

                                $message .=
                                    " Mailer error: " .
                                    $mail_error;
                            }


                            $message_type =
                                "error";


                            // Remove old mail error.
                            unset(
                                $_SESSION["mail_error"]
                            );
                        }


                    } else {


                        // Database INSERT failed.
                        $message =
                            "Unable to create your account. Please try again.";

                        $message_type =
                            "error";
                    }


                    // Close INSERT statement.
                    $insert_stmt->close();
                }
            }


            // Close email-check statement.
            $check_stmt->close();
        }
    }
}

?>


<!DOCTYPE html>

<html lang="en">


<head>


    <!-- =================================================
         CHARACTER ENCODING
         ================================================= -->

    <meta charset="UTF-8">


    <!-- =================================================
         RESPONSIVE DESIGN
         ================================================= -->

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >


    <!-- =================================================
         PAGE TITLE
         ================================================= -->

    <title>
        Create Account | Smart Portfolio & Career Assistant
    </title>


    <!-- =================================================
         GOOGLE FONT
         ================================================= -->

    <link
        rel="preconnect"
        href="https://fonts.googleapis.com"
    >


    <link
        rel="preconnect"
        href="https://fonts.googleapis.com"
        crossorigin
    >


    <link
        href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap"
        rel="stylesheet"
    >


    <!-- =================================================
         CSS
         ================================================= -->

    <style>


        /* =================================================
           GLOBAL
           ================================================= */

        * {

            box-sizing: border-box;
        }


        body {

            margin: 0;

            font-family:
                "Inter",
                sans-serif;

            min-height: 100vh;

            background:
                linear-gradient(
                    135deg,
                    #f7f5ff 0%,
                    #f8faff 50%,
                    #f3f7ff 100%
                );

            display: flex;

            justify-content: center;

            align-items: center;

            padding: 30px;

            color: #172033;
        }


        /* =================================================
           PAGE CONTAINER
           ================================================= */

        .page-container {

            width: 100%;

            max-width: 1180px;

            display: flex;

            justify-content: center;

            align-items: center;
        }


        /* =================================================
           REGISTER CARD
           ================================================= */

        .register-card {

            width: 100%;

            max-width: 590px;

            background:
                rgba(
                    255,
                    255,
                    255,
                    0.97
                );

            border-radius: 26px;

            padding:
                40px
                48px
                34px;

            border:
                1px solid
                rgba(
                    255,
                    255,
                    255,
                    0.9
                );

            box-shadow:
                0 25px 70px
                rgba(
                    70,
                    55,
                    140,
                    0.12
                );

            position: relative;

            overflow: hidden;
        }


        /* Purple top line. */

        .register-card::before {

            content: "";

            position: absolute;

            top: 0;

            left: 0;

            right: 0;

            height: 4px;

            background:
                linear-gradient(
                    90deg,
                    #5b21b6,
                    #7c3aed,
                    #8b5cf6,
                    #6366f1
                );
        }


        /* =================================================
           BRAND
           ================================================= */

        .brand {

            text-align: center;

            margin-bottom: 23px;
        }


        .logo {

            width: 60px;

            height: 60px;

            margin:
                0 auto 14px;

            border-radius: 17px;

            background:
                linear-gradient(
                    135deg,
                    #5b21b6,
                    #7c3aed,
                    #8b5cf6
                );

            color: white;

            display: flex;

            justify-content: center;

            align-items: center;

            font-size: 21px;

            font-weight: 800;

            box-shadow:
                0 10px 25px
                rgba(
                    124,
                    58,
                    237,
                    0.25
                );
        }


        .brand h1 {

            margin: 0;

            font-size: 20px;

            font-weight: 800;

            color: #182033;
        }


        .brand p {

            margin:
                6px 0 0;

            color: #7b8498;

            font-size: 12px;

            font-weight: 500;
        }


        /* =================================================
           WELCOME
           ================================================= */

        .welcome {

            text-align: center;

            margin-bottom: 25px;
        }


        .welcome h2 {

            margin:
                0 0 6px;

            font-size: 28px;

            font-weight: 800;

            letter-spacing: -0.8px;

            color: #182033;
        }


        .welcome h2 span {

            background:
                linear-gradient(
                    90deg,
                    #5b21b6,
                    #8b5cf6
                );

            -webkit-background-clip: text;

            -webkit-text-fill-color: transparent;
        }


        .welcome p {

            margin: 0;

            color: #7b8498;

            font-size: 12px;
        }


        /* =================================================
           ERROR
           ================================================= */

        .error {

            margin-bottom: 18px;

            padding:
                11px
                14px;

            background: #fff1f2;

            border:
                1px solid
                #fecdd3;

            border-radius: 9px;

            color: #be123c;

            font-size: 11px;

            text-align: center;

            line-height: 1.5;
        }


        /* =================================================
           SUCCESS
           ================================================= */

        .success {

            margin-bottom: 18px;

            padding:
                11px
                14px;

            background: #f0fdf4;

            border:
                1px solid
                #bbf7d0;

            border-radius: 9px;

            color: #15803d;

            font-size: 11px;

            text-align: center;
        }


        /* =================================================
           FORM GROUP
           ================================================= */

        .form-group {

            margin-bottom: 17px;
        }


        /* =================================================
           FORM LABEL
           ================================================= */

        .form-label {

            display: block;

            margin-bottom: 7px;

            color: #344054;

            font-size: 12px;

            font-weight: 700;
        }


        /* =================================================
           INPUT BOX
           ================================================= */

        .input-box {

            position: relative;
        }


        /* =================================================
           INPUT ICON
           ================================================= */

        .input-icon {

            position: absolute;

            left: 15px;

            top: 50%;

            transform:
                translateY(-50%);

            color: #98a2b3;

            font-size: 15px;

            pointer-events: none;
        }


        /* =================================================
           INPUT
           ================================================= */

        .input-box input {

            width: 100%;

            height: 49px;

            padding:
                0 48px
                0 43px;

            border:
                1px solid
                #d9dce5;

            border-radius: 9px;

            background: white;

            color: #1d2939;

            font-family: inherit;

            font-size: 12px;

            outline: none;

            transition: 0.2s ease;
        }


        .input-box input::placeholder {

            color: #a4aabd;
        }


        .input-box input:focus {

            border-color: #8b5cf6;

            box-shadow:
                0 0 0 4px
                rgba(
                    139,
                    92,
                    246,
                    0.09
                );
        }


        /* =================================================
           PASSWORD TOGGLE
           ================================================= */

        .password-toggle {

            position: absolute;

            right: 14px;

            top: 50%;

            transform:
                translateY(-50%);

            border: none;

            background: transparent;

            color: #7c3aed;

            font-family: inherit;

            font-size: 10px;

            font-weight: 700;

            cursor: pointer;
        }


        /* =================================================
           PASSWORD STRENGTH
           ================================================= */

        .password-strength {

            margin-top: 7px;

            display: none;
        }


        .strength-bars {

            display: grid;

            grid-template-columns:
                repeat(3, 1fr);

            gap: 4px;

            margin-bottom: 5px;
        }


        .strength-bar {

            height: 3px;

            background: #e5e7eb;

            border-radius: 10px;
        }


        .strength-text {

            font-size: 9px;

            color: #98a2b3;
        }


        /* =================================================
           REGISTER BUTTON
           ================================================= */

        .register-button {

            width: 100%;

            height: 51px;

            border: none;

            border-radius: 9px;

            background:
                linear-gradient(
                    90deg,
                    #5b21b6,
                    #7c3aed,
                    #8b5cf6
                );

            color: white;

            font-family: inherit;

            font-size: 13px;

            font-weight: 700;

            cursor: pointer;

            box-shadow:
                0 9px 22px
                rgba(
                    124,
                    58,
                    237,
                    0.24
                );

            transition: 0.2s ease;

            display: flex;

            align-items: center;

            justify-content: center;

            gap: 9px;

            margin-top: 5px;
        }


        .register-button:hover {

            transform:
                translateY(-2px);

            box-shadow:
                0 13px 28px
                rgba(
                    124,
                    58,
                    237,
                    0.32
                );
        }


        .button-arrow {

            width: 21px;

            height: 21px;

            border:
                1px solid
                rgba(
                    255,
                    255,
                    255,
                    0.5
                );

            border-radius: 50%;

            display: inline-flex;

            align-items: center;

            justify-content: center;

            font-size: 12px;
        }


        /* =================================================
           LOGIN
           ================================================= */

        .login-area {

            text-align: center;

            margin-top: 22px;

            color: #667085;

            font-size: 11px;
        }


        .login-area a {

            color: #6d28d9;

            text-decoration: none;

            font-weight: 700;

            margin-left: 4px;
        }


        .login-area a:hover {

            text-decoration: underline;
        }


        /* =================================================
           SECURITY
           ================================================= */

        .security {

            display: flex;

            justify-content: center;

            align-items: center;

            gap: 6px;

            margin-top: 18px;

            color: #98a2b3;

            font-size: 9px;
        }


        .security-check {

            width: 17px;

            height: 17px;

            background: #ecfdf3;

            color: #12b76a;

            border-radius: 50%;

            display: flex;

            align-items: center;

            justify-content: center;

            font-size: 9px;

            font-weight: 800;
        }


        /* =================================================
           RESPONSIVE
           ================================================= */

        @media (max-width: 650px) {

            body {

                padding: 15px;
            }


            .register-card {

                padding:
                    32px
                    25px
                    28px;
            }


            .welcome h2 {

                font-size: 25px;
            }
        }


        @media (max-width: 400px) {

            .register-card {

                padding:
                    28px
                    19px
                    25px;
            }


            .brand h1 {

                font-size: 18px;
            }


            .welcome h2 {

                font-size: 23px;
            }
        }

    </style>

</head>


<body>


<!-- =====================================================
     MAIN CONTAINER
     ===================================================== -->

<div class="page-container">


    <!-- =================================================
         REGISTER CARD
         ================================================= -->

    <main class="register-card">


        <!-- =================================================
             BRANDING
             ================================================= -->

        <div class="brand">


            <!-- Project logo. -->

            <div class="logo">
                SPCA
            </div>


            <!-- Project name. -->

            <h1>
                Smart Portfolio &amp; Career Assistant
            </h1>


            <!-- Project subtitle. -->

            <p>
                AI-Powered Career Growth Platform
            </p>

        </div>


        <!-- =================================================
             WELCOME
             ================================================= -->

        <div class="welcome">


            <h2>
                Create <span>Account</span>
            </h2>


            <p>
                Start building your professional career profile
            </p>

        </div>


        <!-- =================================================
             MESSAGE
             ================================================= -->

        <?php if (!empty($message)): ?>


            <div
                class="<?php echo htmlspecialchars($message_type); ?>"
            >

                <?php
                echo htmlspecialchars($message);
                ?>

            </div>


        <?php endif; ?>


        <!-- =================================================
             REGISTRATION FORM
             ================================================= -->

        <form
            method="POST"
            action=""
            onsubmit="return validateForm()"
        >


            <!-- =================================================
                 FULL NAME
                 ================================================= -->

            <div class="form-group">


                <label
                    class="form-label"
                    for="name"
                >
                    Full Name
                </label>


                <div class="input-box">


                    <span class="input-icon">
                        👤
                    </span>


                    <input
                        type="text"
                        id="name"
                        name="name"
                        placeholder="Enter your full name"
                        value="<?php echo htmlspecialchars($name); ?>"
                        autocomplete="name"
                        required
                    >


                </div>


            </div>


            <!-- =================================================
                 EMAIL
                 ================================================= -->

            <div class="form-group">


                <label
                    class="form-label"
                    for="email"
                >
                    Email Address
                </label>


                <div class="input-box">


                    <span class="input-icon">
                        ✉
                    </span>


                    <input
                        type="email"
                        id="email"
                        name="email"
                        placeholder="Enter your email address"
                        value="<?php echo htmlspecialchars($email); ?>"
                        autocomplete="email"
                        required
                    >


                </div>


            </div>


            <!-- =================================================
                 PASSWORD
                 ================================================= -->

            <div class="form-group">


                <label
                    class="form-label"
                    for="password"
                >
                    Password
                </label>


                <div class="input-box">


                    <span class="input-icon">
                        🔒
                    </span>


                    <input
                        type="password"
                        id="password"
                        name="password"
                        placeholder="Minimum 8 characters"
                        autocomplete="new-password"
                        oninput="checkPasswordStrength()"
                        required
                    >


                    <button
                        type="button"
                        class="password-toggle"
                        onclick="togglePassword(
                            'password',
                            this
                        )"
                    >
                        Show
                    </button>


                </div>


                <!-- Password strength. -->

                <div
                    class="password-strength"
                    id="passwordStrength"
                >


                    <div class="strength-bars">


                        <div
                            class="strength-bar"
                            id="bar1"
                        ></div>


                        <div
                            class="strength-bar"
                            id="bar2"
                        ></div>


                        <div
                            class="strength-bar"
                            id="bar3"
                        ></div>


                    </div>


                    <div
                        class="strength-text"
                        id="strengthText"
                    >
                        Password strength
                    </div>


                </div>


            </div>


            <!-- =================================================
                 CONFIRM PASSWORD
                 ================================================= -->

            <div class="form-group">


                <label
                    class="form-label"
                    for="confirm_password"
                >
                    Confirm Password
                </label>


                <div class="input-box">


                    <span class="input-icon">
                        🔐
                    </span>


                    <input
                        type="password"
                        id="confirm_password"
                        name="confirm_password"
                        placeholder="Enter your password again"
                        autocomplete="new-password"
                        required
                    >


                    <button
                        type="button"
                        class="password-toggle"
                        onclick="togglePassword(
                            'confirm_password',
                            this
                        )"
                    >
                        Show
                    </button>


                </div>


            </div>


            <!-- =================================================
                 REGISTER BUTTON
                 ================================================= -->

            <button
                type="submit"
                class="register-button"
            >


                <span>
                    Create Account
                </span>


                <span class="button-arrow">
                    →
                </span>


            </button>


        </form>


        <!-- =================================================
             LOGIN LINK
             ================================================= -->

        <div class="login-area">


            <span>
                Already have an account?
            </span>


            <a href="login.php">
                Login here
            </a>


        </div>


        <!-- =================================================
             SECURITY MESSAGE
             ================================================= -->

        <div class="security">


            <span class="security-check">
                ✓
            </span>


            <span>
                Your information is securely protected
            </span>


        </div>


    </main>


</div>


<!-- =====================================================
     JAVASCRIPT
     ===================================================== -->

<script>


    // =====================================================
    // SHOW / HIDE PASSWORD
    // =====================================================

    function togglePassword(inputId, button) {


        // Find input.
        const input =
            document.getElementById(inputId);


        // Check current type.
        if (
            input.type === "password"
        ) {


            // Show password.
            input.type = "text";


            // Change button.
            button.textContent = "Hide";


        } else {


            // Hide password.
            input.type = "password";


            // Change button.
            button.textContent = "Show";
        }
    }


    // =====================================================
    // PASSWORD STRENGTH
    // =====================================================

    function checkPasswordStrength() {


        // Get password.
        const password =
            document.getElementById(
                "password"
            ).value;


        // Strength box.
        const strengthBox =
            document.getElementById(
                "passwordStrength"
            );


        // Strength bars.
        const bar1 =
            document.getElementById("bar1");

        const bar2 =
            document.getElementById("bar2");

        const bar3 =
            document.getElementById("bar3");


        // Strength text.
        const strengthText =
            document.getElementById(
                "strengthText"
            );


        // Hide when empty.
        if (
            password.length === 0
        ) {

            strengthBox.style.display =
                "none";

            return;
        }


        // Show strength box.
        strengthBox.style.display =
            "block";


        // Start score.
        let score = 0;


        // Minimum 8 characters.
        if (
            password.length >= 8
        ) {

            score++;
        }


        // Uppercase and lowercase.
        if (
            /[a-z]/.test(password) &&
            /[A-Z]/.test(password)
        ) {

            score++;
        }


        // Number or special character.
        if (
            /[0-9]/.test(password) ||
            /[^A-Za-z0-9]/.test(password)
        ) {

            score++;
        }


        // Reset bars.
        bar1.style.background =
            "#e5e7eb";

        bar2.style.background =
            "#e5e7eb";

        bar3.style.background =
            "#e5e7eb";


        // Weak.
        if (
            score === 1
        ) {

            bar1.style.background =
                "#ef4444";

            strengthText.textContent =
                "Weak password";


        // Good.
        } else if (
            score === 2
        ) {

            bar1.style.background =
                "#f59e0b";

            bar2.style.background =
                "#f59e0b";

            strengthText.textContent =
                "Good password";


        // Strong.
        } else if (
            score === 3
        ) {

            bar1.style.background =
                "#22c55e";

            bar2.style.background =
                "#22c55e";

            bar3.style.background =
                "#22c55e";

            strengthText.textContent =
                "Strong password";
        }
    }


    // =====================================================
    // FORM VALIDATION
    // =====================================================

    function validateForm() {


        // Get password.
        const password =
            document.getElementById(
                "password"
            ).value;


        // Get confirmation.
        const confirmPassword =
            document.getElementById(
                "confirm_password"
            ).value;


        // Check password length.
        if (
            password.length < 8
        ) {

            alert(
                "Password must contain at least 8 characters."
            );

            return false;
        }


        // Check password match.
        if (
            password !== confirmPassword
        ) {

            alert(
                "Password and Confirm Password must match."
            );

            return false;
        }


        // Allow submission.
        return true;
    }

</script>


</body>

</html>