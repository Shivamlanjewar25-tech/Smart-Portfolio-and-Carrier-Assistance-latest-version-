<?php

// =========================================================
// SMART PORTFOLIO & CAREER ASSISTANT
// LOGIN PAGE
// File: auth/login.php
// =========================================================

// Start the PHP session.
// Sessions allow us to remember whether the user is logged in.
session_start();


// Include the database connection.
// The ".." moves from the auth folder to the main project folder.
require_once "../config/database.php";


// Create an empty variable for login messages.
$message = "";


// Create an empty variable for the message type.
$message_type = "";


// =========================================================
// LOGIN TYPE
// =========================================================

// Default login type is student.
$login_type = $_POST["login_type"] ?? "student";


// Only allow two login types.
// This prevents unexpected values from being used.
if ($login_type !== "student" && $login_type !== "recruiter") {

    $login_type = "student";
}


// =========================================================
// LOGIN PROCESSING
// =========================================================

// Check whether the login form was submitted.
if ($_SERVER["REQUEST_METHOD"] === "POST") {


    // Get the email entered by the user.
    $email = trim($_POST["email"] ?? "");


    // Get the password entered by the user.
    $password = $_POST["password"] ?? "";


    // =====================================================
    // BASIC VALIDATION
    // =====================================================

    // Check whether the email field is empty.
    if (empty($email)) {

        // Display an error message.
        $message = "Please enter your email address.";

        // Set the message type to error.
        $message_type = "error";


    // Check whether the password field is empty.
    } elseif (empty($password)) {

        // Display an error message.
        $message = "Please enter your password.";

        // Set the message type to error.
        $message_type = "error";


    } else {


        // =================================================
        // STUDENT LOGIN
        // =================================================

        if ($login_type === "student") {


            // SQL query to find the student account.
            // The question mark is a placeholder for the email.
            $sql = "
                SELECT id, name, email, password
                FROM users
                WHERE email = ?
            ";


            // Prepare the SQL query.
            // Prepared statements protect against SQL injection.
            $stmt = $conn->prepare($sql);


            // Check whether the SQL statement was prepared.
            if ($stmt) {


                // Attach the email to the question mark.
                // "s" means that the email is a string.
                $stmt->bind_param("s", $email);


                // Execute the SQL query.
                $stmt->execute();


                // Get the result returned from MySQL.
                $result = $stmt->get_result();


                // Check whether one student account was found.
                if ($result->num_rows === 1) {


                    // Convert the database row into an array.
                    $user = $result->fetch_assoc();


                    // Check the entered password against
                    // the password hash stored in the database.
                    if (password_verify($password, $user["password"])) {


                        // =================================================
                        // STUDENT LOGIN SUCCESS
                        // =================================================

                        // Store the student's ID inside the session.
                        $_SESSION["user_id"] = $user["id"];


                        // Store the student's name inside the session.
                        $_SESSION["user_name"] = $user["name"];


                        // Store the student's email inside the session.
                        $_SESSION["user_email"] = $user["email"];


                        // Remove any old recruiter session information.
                        unset($_SESSION["recruiter_id"]);
                        unset($_SESSION["recruiter_name"]);
                        unset($_SESSION["recruiter_email"]);
                        unset($_SESSION["recruiter_company"]);
                        unset($_SESSION["recruiter_designation"]);


                        // Redirect the student to the existing dashboard.
                        header("Location: ../dashboard.php");


                        // Stop the current PHP script.
                        exit;


                    } else {


                        // Password was incorrect.
                        $message = "Incorrect email or password.";


                        // Set message type to error.
                        $message_type = "error";

                    }


                } else {


                    // No student account was found.
                    $message = "Incorrect email or password.";


                    // Set message type to error.
                    $message_type = "error";

                }


                // Close the prepared SQL statement.
                $stmt->close();


            } else {


                // Display a general database error.
                $message = "Something went wrong. Please try again.";


                // Set message type to error.
                $message_type = "error";

            }


        // =================================================
        // RECRUITER LOGIN
        // =================================================

        } elseif ($login_type === "recruiter") {


            // SQL query to find the recruiter account.
            //
            // Existing recruiters table columns:
            // id
            // name
            // email
            // password
            // company_name
            // designation
            // phone
            // company_website
            // created_at
            //
            $sql = "
                SELECT
                    id,
                    name,
                    email,
                    password,
                    company_name,
                    designation
                FROM recruiters
                WHERE email = ?
                LIMIT 1
            ";


            // Prepare the recruiter SQL query.
            $stmt = $conn->prepare($sql);


            // Check whether the SQL statement was prepared.
            if ($stmt) {


                // Attach the email to the question mark.
                // "s" means the email is a string.
                $stmt->bind_param("s", $email);


                // Execute the query.
                $stmt->execute();


                // Get the returned result.
                $result = $stmt->get_result();


                // Check whether one recruiter account was found.
                if ($result->num_rows === 1) {


                    // Convert the recruiter row into an array.
                    $recruiter = $result->fetch_assoc();


                    // Check the entered password against
                    // the password hash stored in the database.
                    if (password_verify($password, $recruiter["password"])) {


                        // =================================================
                        // RECRUITER LOGIN SUCCESS
                        // =================================================

                        // Store recruiter ID in the session.
                        $_SESSION["recruiter_id"] = $recruiter["id"];


                        // Store recruiter name in the session.
                        $_SESSION["recruiter_name"] = $recruiter["name"];


                        // Store recruiter email in the session.
                        $_SESSION["recruiter_email"] = $recruiter["email"];


                        // Store recruiter company name.
                        $_SESSION["recruiter_company"] =
                            $recruiter["company_name"];


                        // Store recruiter designation.
                        $_SESSION["recruiter_designation"] =
                            $recruiter["designation"] ?? "";


                        // Remove any old student session information.
                        unset($_SESSION["user_id"]);
                        unset($_SESSION["user_name"]);
                        unset($_SESSION["user_email"]);


                        // Redirect recruiter to recruiter dashboard.
                        header("Location: ../recruiter/dashboard.php");


                        // Stop executing the script.
                        exit;


                    } else {


                        // Password was incorrect.
                        $message = "Incorrect email or password.";


                        // Set message type to error.
                        $message_type = "error";

                    }


                } else {


                    // No recruiter account was found.
                    $message = "Incorrect email or password.";


                    // Set message type to error.
                    $message_type = "error";

                }


                // Close the prepared SQL statement.
                $stmt->close();


            } else {


                // Display a general database error.
                $message = "Something went wrong. Please try again.";


                // Set message type to error.
                $message_type = "error";

            }

        }

    }
}

?>

<!DOCTYPE html>

<html lang="en">


<head>


    <!-- Set the character encoding. -->
    <meta charset="UTF-8">


    <!-- Make the page responsive on mobile devices. -->
    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >


    <!-- Browser tab title. -->
    <title>
        Login | Smart Portfolio & Career Assistant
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
        href="https://fonts.gstatic.com"
    >


    <link
        href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap"
        rel="stylesheet"
    >


    <!-- =================================================
         PAGE CSS
         ================================================= -->

    <style>


        /* =================================================
           GLOBAL SETTINGS
           ================================================= */

        * {
            box-sizing: border-box;
        }


        body {
            margin: 0;

            font-family: "Inter", sans-serif;

            min-height: 100vh;

            background:
                linear-gradient(
                    135deg,
                    #f7f5ff 0%,
                    #f8faff 50%,
                    #f3f7ff 100%
                );

            color: #172033;

            display: flex;

            justify-content: center;

            align-items: center;

            padding: 30px;
        }


        /* =================================================
           MAIN PAGE CONTAINER
           ================================================= */

        .page-container {
            width: 100%;

            max-width: 1180px;

            min-height: 720px;

            display: flex;

            justify-content: center;

            align-items: center;
        }


        /* =================================================
           LOGIN CARD
           ================================================= */

        .login-card {
            width: 100%;

            max-width: 590px;

            background: rgba(255, 255, 255, 0.95);

            border: 1px solid rgba(255, 255, 255, 0.9);

            border-radius: 26px;

            padding: 42px 48px 38px;

            box-shadow:
                0 25px 70px rgba(70, 55, 140, 0.12);

            position: relative;

            overflow: hidden;
        }


        .login-card::before {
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
           BRANDING
           ================================================= */

        .brand {
            text-align: center;

            margin-bottom: 27px;
        }


        .logo {
            width: 68px;

            height: 68px;

            margin: 0 auto 18px;

            border-radius: 19px;

            display: flex;

            align-items: center;

            justify-content: center;

            background:
                linear-gradient(
                    135deg,
                    #5b21b6,
                    #7c3aed,
                    #8b5cf6
                );

            color: white;

            font-size: 25px;

            font-weight: 800;

            box-shadow:
                0 12px 30px rgba(124, 58, 237, 0.28);
        }


        .brand h1 {
            margin: 0;

            font-size: 23px;

            font-weight: 800;

            color: #182033;

            letter-spacing: -0.5px;
        }


        .brand p {
            margin: 7px 0 0;

            color: #7b8498;

            font-size: 13px;

            font-weight: 500;
        }


        /* =================================================
           WELCOME MESSAGE
           ================================================= */

        .welcome {
            text-align: center;

            margin-bottom: 25px;
        }


        .welcome h2 {
            margin: 0 0 7px;

            font-size: 29px;

            font-weight: 800;

            letter-spacing: -1px;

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

            font-size: 13px;
        }


        /* =================================================
           LOGIN TYPE TABS
           ================================================= */

        .login-tabs {
            display: grid;

            grid-template-columns: 1fr 1fr;

            gap: 5px;

            padding: 4px;

            border: 1px solid #e6e3f4;

            background: #faf9ff;

            border-radius: 11px;

            margin-bottom: 27px;
        }


        .login-tab {
            height: 42px;

            border: 1px solid transparent;

            border-radius: 8px;

            background: transparent;

            color: #70798c;

            font-family: inherit;

            font-size: 12px;

            font-weight: 600;

            cursor: pointer;
        }


        .login-tab.active {
            background: white;

            color: #6d28d9;

            border-color: #cbb8f5;

            box-shadow:
                0 3px 10px rgba(80, 50, 150, 0.08);
        }


        /* =================================================
           MESSAGE
           ================================================= */

        .error {
            margin-bottom: 20px;

            padding: 12px 14px;

            border-radius: 10px;

            background: #fff1f2;

            border: 1px solid #fecdd3;

            color: #be123c;

            font-size: 12px;

            text-align: center;
        }


        .success {
            margin-bottom: 20px;

            padding: 12px 14px;

            border-radius: 10px;

            background: #f0fdf4;

            border: 1px solid #bbf7d0;

            color: #15803d;

            font-size: 12px;

            text-align: center;
        }


        /* =================================================
           FORM
           ================================================= */

        .form-group {
            margin-bottom: 20px;
        }


        .label-row {
            display: flex;

            justify-content: space-between;

            align-items: center;

            margin-bottom: 8px;
        }


        .label-row label {
            font-size: 12px;

            font-weight: 700;

            color: #344054;
        }


        /* =================================================
           FORGOT PASSWORD LINK
           ================================================= */

        .forgot-link {
            color: #6d28d9;

            text-decoration: none;

            font-size: 11px;

            font-weight: 600;
        }


        .forgot-link:hover {
            color: #4c1d95;

            text-decoration: underline;
        }


        /* =================================================
           INPUT
           ================================================= */

        .input-box {
            position: relative;
        }


        .input-icon {
            position: absolute;

            left: 15px;

            top: 50%;

            transform: translateY(-50%);

            color: #98a2b3;

            font-size: 16px;

            pointer-events: none;
        }


        .input-box input {
            width: 100%;

            height: 52px;

            padding:
                0 48px 0 45px;

            border: 1px solid #d9dce5;

            border-radius: 9px;

            outline: none;

            background: #ffffff;

            color: #1d2939;

            font-family: inherit;

            font-size: 13px;

            transition:
                0.2s ease;
        }


        .input-box input::placeholder {
            color: #a4aabd;
        }


        .input-box input:focus {
            border-color: #8b5cf6;

            box-shadow:
                0 0 0 4px rgba(139, 92, 246, 0.09);
        }


        .password-toggle {
            position: absolute;

            right: 14px;

            top: 50%;

            transform: translateY(-50%);

            border: none;

            background: transparent;

            color: #8b5cf6;

            font-family: inherit;

            font-size: 11px;

            font-weight: 700;

            cursor: pointer;
        }


        /* =================================================
           REMEMBER ME
           ================================================= */

        .remember-row {
            display: flex;

            align-items: center;

            justify-content: space-between;

            margin-top: 4px;

            margin-bottom: 22px;
        }


        .remember-label {
            display: flex;

            align-items: center;

            gap: 8px;

            color: #667085;

            font-size: 12px;

            cursor: pointer;
        }


        .remember-label input {
            width: 15px;

            height: 15px;

            accent-color: #7c3aed;

            cursor: pointer;
        }


        /* =================================================
           LOGIN BUTTON
           ================================================= */

        .login-button {
            width: 100%;

            height: 53px;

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

            font-size: 14px;

            font-weight: 700;

            cursor: pointer;

            box-shadow:
                0 9px 22px rgba(124, 58, 237, 0.24);

            transition:
                0.2s ease;

            display: flex;

            align-items: center;

            justify-content: center;

            gap: 10px;
        }


        .login-button:hover {
            transform: translateY(-2px);

            box-shadow:
                0 13px 28px rgba(124, 58, 237, 0.32);
        }


        .login-arrow {
            width: 21px;

            height: 21px;

            border: 1px solid rgba(255,255,255,0.5);

            border-radius: 50%;

            display: inline-flex;

            align-items: center;

            justify-content: center;
        }


        /* =================================================
           DIVIDER
           ================================================= */

        .divider {
            display: flex;

            align-items: center;

            gap: 13px;

            margin: 25px 0 19px;

            color: #98a2b3;

            font-size: 11px;
        }


        .divider::before,
        .divider::after {
            content: "";

            flex: 1;

            height: 1px;

            background: #e7e8ed;
        }


        /* =================================================
           SOCIAL BUTTONS
           ================================================= */

        .social-buttons {
            display: grid;

            grid-template-columns: repeat(3, 1fr);

            gap: 10px;
        }


        .social-button {
            height: 45px;

            border: 1px solid #e0e2e8;

            border-radius: 9px;

            background: white;

            color: #667085;

            font-family: inherit;

            font-size: 11px;

            font-weight: 600;

            cursor: not-allowed;

            opacity: 0.75;

            display: flex;

            align-items: center;

            justify-content: center;

            gap: 7px;
        }


        .social-icon {
            font-size: 16px;

            font-weight: 800;
        }


        /* =================================================
           REGISTER
           ================================================= */

        .register-area {
            text-align: center;

            margin-top: 27px;

            color: #667085;

            font-size: 12px;
        }


        .register-area a {
            color: #6d28d9;

            text-decoration: none;

            font-weight: 700;

            margin-left: 4px;
        }


        .register-area a:hover {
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

            margin-top: 22px;

            color: #98a2b3;

            font-size: 10px;
        }


        .security-check {
            width: 17px;

            height: 17px;

            display: flex;

            align-items: center;

            justify-content: center;

            border-radius: 50%;

            background: #ecfdf3;

            color: #12b76a;

            font-size: 10px;

            font-weight: 800;
        }


        /* =================================================
           RESPONSIVE DESIGN
           ================================================= */

        @media (max-width: 700px) {

            body {
                padding: 15px;
            }


            .login-card {
                padding:
                    35px 25px 30px;

                border-radius: 20px;
            }


            .welcome h2 {
                font-size: 25px;
            }


            .social-buttons {
                grid-template-columns: 1fr;
            }

        }


        @media (max-width: 420px) {

            body {
                padding: 8px;
            }


            .login-card {
                padding:
                    30px 20px 25px;
            }


            .brand h1 {
                font-size: 20px;
            }


            .welcome h2 {
                font-size: 23px;
            }

        }


    </style>


</head>


<body>


<!-- =====================================================
     PAGE CONTAINER
     ===================================================== -->

<div class="page-container">


    <!-- =================================================
         LOGIN CARD
         ================================================= -->

    <main class="login-card">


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
             WELCOME MESSAGE
             ================================================= -->

        <div class="welcome">


            <!-- Main welcome heading. -->
            <h2>

                Welcome <span>Back!</span>

            </h2>


            <!-- Welcome description. -->
            <p>

                Login to continue your career journey

            </p>


        </div>



        <!-- =================================================
             LOGIN TYPE
             ================================================= -->

        <div class="login-tabs">


            <!-- Student login tab. -->

            <button
                type="button"
                id="studentTab"
                class="login-tab <?php echo ($login_type === "student") ? "active" : ""; ?>"
                onclick="selectLoginType('student')"
            >

                <span class="tab-icon">
                    🎓
                </span>

                Student Login

            </button>


            <!-- Recruiter login tab. -->

            <button
                type="button"
                id="recruiterTab"
                class="login-tab <?php echo ($login_type === "recruiter") ? "active" : ""; ?>"
                onclick="selectLoginType('recruiter')"
            >

                <span class="tab-icon">
                    💼
                </span>

                Recruiter Login

            </button>


        </div>



        <!-- =================================================
             LOGIN MESSAGE
             ================================================= -->

        <?php if (!empty($message)): ?>


            <div
                class="<?php echo htmlspecialchars($message_type); ?>"
            >

                <?php echo htmlspecialchars($message); ?>

            </div>


        <?php endif; ?>



        <!-- =================================================
             LOGIN FORM
             ================================================= -->

        <form
            method="POST"
            action=""
        >


            <!--
                Hidden field stores whether the user selected
                Student Login or Recruiter Login.

                JavaScript changes this value when the tab
                is clicked.
            -->

            <input
                type="hidden"
                id="login_type"
                name="login_type"
                value="<?php echo htmlspecialchars($login_type); ?>"
            >


            <!-- =================================================
                 EMAIL
                 ================================================= -->

            <div class="form-group">


                <div class="label-row">


                    <label for="email">

                        Email Address

                    </label>


                </div>


                <div class="input-box">


                    <span class="input-icon">

                        ✉

                    </span>


                    <input
                        type="email"
                        id="email"
                        name="email"
                        placeholder="Enter your email"
                        autocomplete="email"
                        required
                    >


                </div>


            </div>



            <!-- =================================================
                 PASSWORD
                 ================================================= -->

            <div class="form-group">


                <div class="label-row">


                    <label for="password">

                        Password

                    </label>


                    <!--
                        FORGOT PASSWORD LINK

                        This opens:
                        auth/forgot_password.php

                        The forgot-password page will handle
                        the student password reset process.
                    -->

                    <a
                        href="forgot_password.php"
                        class="forgot-link"
                    >

                        Forgot Password?

                    </a>


                </div>


                <div class="input-box">


                    <span class="input-icon">

                        🔒

                    </span>


                    <input
                        type="password"
                        id="password"
                        name="password"
                        placeholder="Enter your password"
                        autocomplete="current-password"
                        required
                    >


                    <button
                        type="button"
                        class="password-toggle"
                        onclick="togglePassword()"
                    >

                        Show

                    </button>


                </div>


            </div>



            <!-- =================================================
                 REMEMBER ME
                 ================================================= -->

            <div class="remember-row">


                <label class="remember-label">


                    <input
                        type="checkbox"
                        name="remember"
                    >


                    <span>

                        Remember me

                    </span>


                </label>


            </div>



            <!-- =================================================
                 LOGIN BUTTON
                 ================================================= -->

            <button
                type="submit"
                class="login-button"
            >


                <span id="loginButtonText">

                    <?php
                    echo ($login_type === "recruiter")
                        ? "Login as Recruiter"
                        : "Login";
                    ?>

                </span>


                <span class="login-arrow">

                    →

                </span>


            </button>


        </form>



        <!-- =================================================
             SOCIAL LOGIN DIVIDER
             ================================================= -->

        <div class="divider">

            <span>

                or continue with

            </span>

        </div>



        <!-- =================================================
             SOCIAL LOGIN BUTTONS
             ================================================= -->

        <div class="social-buttons">


            <button
                type="button"
                class="social-button"
                title="Google login will be implemented later"
            >

                <span class="social-icon">

                    G

                </span>

                Google

            </button>


            <button
                type="button"
                class="social-button"
                title="LinkedIn login will be implemented later"
            >

                <span class="social-icon">

                    in

                </span>

                LinkedIn

            </button>


            <button
                type="button"
                class="social-button"
                title="GitHub login will be implemented later"
            >

                <span class="social-icon">

                    ●

                </span>

                GitHub

            </button>


        </div>



        <!-- =================================================
             CREATE ACCOUNT
             ================================================= -->

        <div class="register-area">


            <span>

                Don't have an account?

            </span>


            <a href="register.php">

                Sign up here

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
     ================================================= -->

<script>


    // =====================================================
    // LOGIN TYPE SELECTION
    // =====================================================

    function selectLoginType(type) {


        // Get the hidden login type field.
        const loginType =
            document.getElementById("login_type");


        // Get the Student tab.
        const studentTab =
            document.getElementById("studentTab");


        // Get the Recruiter tab.
        const recruiterTab =
            document.getElementById("recruiterTab");


        // Get the login button text.
        const loginButtonText =
            document.getElementById("loginButtonText");


        // Save the selected login type.
        loginType.value = type;


        // =================================================
        // STUDENT LOGIN
        // =================================================

        if (type === "student") {


            // Activate Student tab.
            studentTab.classList.add("active");


            // Deactivate Recruiter tab.
            recruiterTab.classList.remove("active");


            // Change button text back to normal Login.
            loginButtonText.textContent = "Login";


        // =================================================
        // RECRUITER LOGIN
        // =================================================

        } else {


            // Activate Recruiter tab.
            recruiterTab.classList.add("active");


            // Deactivate Student tab.
            studentTab.classList.remove("active");


            // Change button text.
            loginButtonText.textContent =
                "Login as Recruiter";

        }

    }


    // =====================================================
    // PASSWORD SHOW / HIDE
    // =====================================================

    function togglePassword() {


        // Find the password input.
        const passwordInput =
            document.getElementById("password");


        // Find the Show/Hide button.
        const toggleButton =
            document.querySelector(".password-toggle");


        // Check whether password is currently hidden.
        if (passwordInput.type === "password") {


            // Make password visible.
            passwordInput.type = "text";


            // Change button text.
            toggleButton.textContent = "Hide";


        } else {


            // Hide password again.
            passwordInput.type = "password";


            // Change button text.
            toggleButton.textContent = "Show";

        }

    }


</script>


</body>

</html>