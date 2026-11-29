<?php
// =========================================================
// FORGOT PASSWORD
// File: auth/forgot_password.php
// =========================================================
//
// FLOW:
//
// Student Login
//      ↓
// Forgot Password
//      ↓
// Enter Registered Email
//      ↓
// Get OTP
//      ↓
// PHPMailer sends OTP
//      ↓
// verify_otp.php
//
// =========================================================


// ---------------------------------------------------------
// 1. START SESSION
// ---------------------------------------------------------

session_start();


// ---------------------------------------------------------
// 2. DATABASE CONNECTION
// ---------------------------------------------------------

require_once "../config/database.php";


// ---------------------------------------------------------
// 3. PHPMailer
// ---------------------------------------------------------

require_once "../config/mailer.php";


// ---------------------------------------------------------
// 4. MESSAGE VARIABLES
// ---------------------------------------------------------

$error = "";


// ---------------------------------------------------------
// 5. PROCESS FORM
// ---------------------------------------------------------

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // Get email entered by student
    $email = trim($_POST["email"] ?? "");


    // -----------------------------------------------------
    // 6. VALIDATE EMAIL
    // -----------------------------------------------------

    if ($email === "") {

        $error = "Please enter your registered email address.";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $error = "Please enter a valid email address.";

    } else {


        // -------------------------------------------------
        // 7. FIND VERIFIED STUDENT
        // -------------------------------------------------

        $stmt = $conn->prepare(
            "SELECT id, name, email
             FROM users
             WHERE email = ?
             AND email_verified = 1
             LIMIT 1"
        );


        // Check SQL preparation
        if (!$stmt) {

            $error = "Database error. Please try again.";

        } else {


            // -------------------------------------------------
            // 8. BIND EMAIL
            // -------------------------------------------------

            $stmt->bind_param("s", $email);


            // -------------------------------------------------
            // 9. EXECUTE QUERY
            // -------------------------------------------------

            if (!$stmt->execute()) {

                $error = "Unable to process your request.";

            } else {


                // Get query result
                $result = $stmt->get_result();


                // Get student data
                $user = $result->fetch_assoc();


                // -------------------------------------------------
                // 10. CHECK USER
                // -------------------------------------------------

                if (!$user) {

                    $error =
                        "No verified account was found with this email address.";

                } else {


                    // -------------------------------------------------
                    // 11. GENERATE 6-DIGIT OTP
                    // -------------------------------------------------

                    try {

                        $otp = str_pad(
                            (string) random_int(0, 999999),
                            6,
                            "0",
                            STR_PAD_LEFT
                        );

                    } catch (Throwable $e) {

                        $error = "Unable to generate OTP.";

                        $otp = "";
                    }


                    // Continue only if OTP was generated
                    if ($otp !== "") {


                        // -------------------------------------------------
                        // 12. OTP EXPIRY
                        // -------------------------------------------------

                        // OTP is valid for 10 minutes.

                        $otp_expires = date(
                            "Y-m-d H:i:s",
                            time() + (10 * 60)
                        );


                        // -------------------------------------------------
                        // 13. SAVE OTP IN DATABASE
                        // -------------------------------------------------

                        $update = $conn->prepare(
                            "UPDATE users
                             SET reset_otp = ?,
                                 reset_otp_expires = ?
                             WHERE id = ?"
                        );


                        if (!$update) {

                            $error =
                                "Database error while generating OTP.";

                        } else {


                            // Bind:
                            // s = OTP
                            // s = expiry
                            // i = user ID

                            $update->bind_param(
                                "ssi",
                                $otp,
                                $otp_expires,
                                $user["id"]
                            );


                            // Execute update
                            if (!$update->execute()) {

                                $error =
                                    "Unable to save OTP. Please try again.";

                            } else {


                                // -------------------------------------------------
                                // 14. SAVE EMAIL IN SESSION
                                // -------------------------------------------------

                                $_SESSION["password_reset_email"] =
                                    $user["email"];


                                // Remove old reset verification
                                unset(
                                    $_SESSION["password_reset_verified"]
                                );

                                unset(
                                    $_SESSION["password_reset_user_id"]
                                );


                                // -------------------------------------------------
                                // 15. SEND OTP USING PHPMailer
                                // -------------------------------------------------

                                $mail_sent = sendPasswordResetEmail(
                                    $user["email"],
                                    $user["name"],
                                    $otp
                                );


                                // -------------------------------------------------
                                // 16. EMAIL SENT SUCCESSFULLY
                                // -------------------------------------------------

                                if ($mail_sent === true) {

                                    // Go to OTP verification page
                                    header(
                                        "Location: verify_otp.php"
                                    );

                                    exit;

                                }


                                // -------------------------------------------------
                                // 17. EMAIL FAILED
                                // -------------------------------------------------

                                else {


                                    // Remove OTP because email failed

                                    $clear = $conn->prepare(
                                        "UPDATE users
                                         SET reset_otp = NULL,
                                             reset_otp_expires = NULL
                                         WHERE id = ?"
                                    );


                                    if ($clear) {

                                        $clear->bind_param(
                                            "i",
                                            $user["id"]
                                        );

                                        $clear->execute();

                                        $clear->close();
                                    }


                                    // Get PHPMailer error
                                    $mail_error =
                                        $_SESSION[
                                            "password_reset_mail_error"
                                        ] ?? "";


                                    // Remove stored error
                                    unset(
                                        $_SESSION[
                                            "password_reset_mail_error"
                                        ]
                                    );


                                    if ($mail_error !== "") {

                                        $error =
                                            "OTP could not be sent. " .
                                            "Mail error: " .
                                            $mail_error;

                                    } else {

                                        $error =
                                            "OTP could not be sent to your " .
                                            "email. Please try again.";
                                    }
                                }
                            }


                            // Close update statement
                            $update->close();
                        }
                    }
                }
            }


            // Close select statement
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

    <title>
        Forgot Password | Smart Portfolio
    </title>


    <style>

        /* =====================================================
           BASIC RESET
           ===================================================== */

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }


        /* =====================================================
           PAGE
           ===================================================== */

        body {

            min-height: 100vh;

            font-family: Arial, sans-serif;

            background:
                linear-gradient(
                    135deg,
                    #667eea,
                    #764ba2
                );

            display: flex;

            align-items: center;

            justify-content: center;

            padding: 20px;
        }


        /* =====================================================
           CONTAINER
           ===================================================== */

        .container {

            width: 100%;

            max-width: 550px;
        }


        /* =====================================================
           CARD
           ===================================================== */

        .card {

            background: #ffffff;

            padding: 42px;

            border-radius: 20px;

            box-shadow:
                0 20px 50px
                rgba(0, 0, 0, 0.20);
        }


        /* =====================================================
           ICON
           ===================================================== */

        .icon {

            width: 76px;

            height: 76px;

            margin: 0 auto 20px;

            border-radius: 50%;

            display: flex;

            align-items: center;

            justify-content: center;

            background: #f0edff;

            font-size: 36px;
        }


        /* =====================================================
           LOGO
           ===================================================== */

        .logo {

            text-align: center;

            font-size: 14px;

            font-weight: bold;

            color: #667eea;

            letter-spacing: 1.5px;

            margin-bottom: 10px;
        }


        /* =====================================================
           HEADING
           ===================================================== */

        h1 {

            text-align: center;

            font-size: 30px;

            color: #111827;

            margin-bottom: 12px;
        }


        /* =====================================================
           DESCRIPTION
           ===================================================== */

        .description {

            text-align: center;

            color: #6b7280;

            line-height: 1.6;

            margin-bottom: 28px;

            font-size: 15px;
        }


        /* =====================================================
           ERROR MESSAGE
           ===================================================== */

        .error {

            background: #fee2e2;

            color: #991b1b;

            border: 1px solid #fecaca;

            padding: 13px 15px;

            border-radius: 10px;

            margin-bottom: 20px;

            line-height: 1.5;

            font-size: 14px;
        }


        /* =====================================================
           LABEL
           ===================================================== */

        label {

            display: block;

            font-weight: 600;

            color: #374151;

            margin-bottom: 8px;

            font-size: 14px;
        }


        /* =====================================================
           INPUT
           ===================================================== */

        input[type="email"] {

            width: 100%;

            height: 52px;

            padding: 0 15px;

            border:
                1px solid #d1d5db;

            border-radius: 10px;

            font-size: 15px;

            outline: none;

            transition: 0.2s;
        }


        input[type="email"]:focus {

            border-color: #667eea;

            box-shadow:
                0 0 0 3px
                rgba(102, 126, 234, 0.12);
        }


        /* =====================================================
           BUTTON
           ===================================================== */

        button {

            width: 100%;

            height: 52px;

            margin-top: 20px;

            border: none;

            border-radius: 10px;

            background:
                linear-gradient(
                    135deg,
                    #667eea,
                    #764ba2
                );

            color: white;

            font-size: 16px;

            font-weight: bold;

            cursor: pointer;

            transition: 0.2s;
        }


        button:hover {

            transform: translateY(-1px);

            box-shadow:
                0 8px 20px
                rgba(102, 126, 234, 0.30);
        }


        /* =====================================================
           BACK LINK
           ===================================================== */

        .back {

            display: block;

            text-align: center;

            margin-top: 22px;

            color: #667eea;

            text-decoration: none;

            font-weight: 600;
        }


        .back:hover {

            text-decoration: underline;
        }


        /* =====================================================
           MOBILE
           ===================================================== */

        @media (max-width: 600px) {

            .card {

                padding: 30px 22px;
            }

            h1 {

                font-size: 26px;
            }
        }

    </style>

</head>


<body>


<div class="container">


    <div class="card">


        <!-- =================================================
             LOCK ICON
             ================================================= -->

        <div class="icon">
            🔐
        </div>


        <!-- =================================================
             PROJECT NAME
             ================================================= -->

        <div class="logo">
            SMART PORTFOLIO
        </div>


        <!-- =================================================
             HEADING
             ================================================= -->

        <h1>
            Forgot Password?
        </h1>


        <!-- =================================================
             DESCRIPTION
             ================================================= -->

        <p class="description">

            Enter your registered email address.
            We will send a 6-digit OTP to your email
            for verification.

        </p>


        <!-- =================================================
             ERROR
             ================================================= -->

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


        <!-- =================================================
             EMAIL FORM
             ================================================= -->

        <form method="POST" action="">


            <label for="email">
                Registered Email
            </label>


            <input
                type="email"
                id="email"
                name="email"
                placeholder="Enter your registered email"
                autocomplete="email"
                required
            >


            <button type="submit">
                📩 Get OTP
            </button>


        </form>


        <!-- =================================================
             BACK TO LOGIN
             ================================================= -->

        <a
            href="login.php"
            class="back"
        >
            ← Back to Login
        </a>


    </div>


</div>


</body>

</html>