<?php
// =========================================================
// VERIFY PASSWORD RESET OTP
// File: auth/verify_otp.php
// =========================================================
//
// FLOW:
//
// forgot_password.php
//        ↓
// OTP sent to email
//        ↓
// verify_otp.php
//        ↓
// Enter OTP
//        ↓
// Verify OTP
//        ↓
// reset_password.php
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
// 3. CHECK PASSWORD RESET SESSION
// ---------------------------------------------------------
//
// forgot_password.php stores the student's email in:
//
// $_SESSION["password_reset_email"]
//
// If it does not exist, the student did not properly start
// the password reset process.
// ---------------------------------------------------------

if (!isset($_SESSION["password_reset_email"])) {

    header("Location: forgot_password.php");
    exit;
}


// Get email from session
$email = $_SESSION["password_reset_email"];


// ---------------------------------------------------------
// 4. VARIABLES
// ---------------------------------------------------------

$error = "";


// ---------------------------------------------------------
// 5. PROCESS OTP FORM
// ---------------------------------------------------------

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // Get OTP entered by student
    $otp = trim($_POST["otp"] ?? "");


    // -----------------------------------------------------
    // 6. VALIDATE OTP FORMAT
    // -----------------------------------------------------

    if ($otp === "") {

        $error = "Please enter the OTP.";

    } elseif (!preg_match("/^[0-9]{6}$/", $otp)) {

        $error = "OTP must contain exactly 6 digits.";

    } else {


        // -------------------------------------------------
        // 7. FIND USER AND OTP
        // -------------------------------------------------

        $stmt = $conn->prepare(
            "SELECT id, name, email, reset_otp, reset_otp_expires
             FROM users
             WHERE email = ?
             LIMIT 1"
        );


        // Check SQL preparation
        if (!$stmt) {

            $error = "Database error. Please try again.";

        } else {


            // -------------------------------------------------
            // 8. BIND EMAIL
            // -------------------------------------------------

            $stmt->bind_param(
                "s",
                $email
            );


            // -------------------------------------------------
            // 9. EXECUTE QUERY
            // -------------------------------------------------

            if (!$stmt->execute()) {

                $error = "Unable to verify OTP.";

            } else {


                // Get result
                $result = $stmt->get_result();


                // Get user
                $user = $result->fetch_assoc();


                // -------------------------------------------------
                // 10. CHECK USER
                // -------------------------------------------------

                if (!$user) {

                    $error =
                        "Account could not be found.";

                } else {


                    // -------------------------------------------------
                    // 11. CHECK WHETHER OTP EXISTS
                    // -------------------------------------------------

                    if (
                        empty($user["reset_otp"]) ||
                        empty($user["reset_otp_expires"])
                    ) {

                        $error =
                            "No active OTP was found. "
                            . "Please request a new OTP.";

                    } else {


                        // -------------------------------------------------
                        // 12. CHECK OTP EXPIRATION
                        // -------------------------------------------------

                        $current_time = time();

                        $expiry_time =
                            strtotime(
                                $user["reset_otp_expires"]
                            );


                        if ($current_time > $expiry_time) {

                            $error =
                                "Your OTP has expired. "
                                . "Please request a new OTP.";

                        } else {


                            // -------------------------------------------------
                            // 13. COMPARE OTP
                            // -------------------------------------------------

                            if (
                                hash_equals(
                                    (string) $user["reset_otp"],
                                    (string) $otp
                                )
                            ) {


                                // ---------------------------------------------
                                // 14. OTP IS CORRECT
                                // ---------------------------------------------

                                // Clear OTP from database so the same OTP
                                // cannot be reused.

                                $clear_stmt = $conn->prepare(
                                    "UPDATE users
                                     SET reset_otp = NULL,
                                         reset_otp_expires = NULL
                                     WHERE id = ?"
                                );


                                if ($clear_stmt) {

                                    $clear_stmt->bind_param(
                                        "i",
                                        $user["id"]
                                    );

                                    $clear_stmt->execute();

                                    $clear_stmt->close();
                                }


                                // ---------------------------------------------
                                // 15. REGENERATE SESSION ID
                                // ---------------------------------------------
                                //
                                // This creates a new session ID after the
                                // important verification step.
                                // ---------------------------------------------

                                session_regenerate_id(true);


                                // ---------------------------------------------
                                // 16. SAVE VERIFIED USER
                                // ---------------------------------------------

                                $_SESSION["password_reset_verified"] = true;

                                $_SESSION["password_reset_user_id"] =
                                    $user["id"];

                                $_SESSION["password_reset_email"] =
                                    $user["email"];


                                // ---------------------------------------------
                                // 17. GO TO NEW PASSWORD PAGE
                                // ---------------------------------------------

                                header(
                                    "Location: reset_password.php"
                                );

                                exit;

                            } else {

                                // ---------------------------------------------
                                // WRONG OTP
                                // ---------------------------------------------

                                $error =
                                    "Incorrect OTP. "
                                    . "Please check your email and try again.";
                            }
                        }
                    }
                }
            }


            // Close statement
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
        Verify OTP | Smart Portfolio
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
                    #eef2ff,
                    #f8fafc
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

            max-width: 500px;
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
                rgba(0, 0, 0, 0.10);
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

            background: #eef2ff;

            font-size: 35px;
        }


        /* =====================================================
           LOGO
           ===================================================== */

        .logo {

            text-align: center;

            font-size: 14px;

            font-weight: bold;

            color: #2563eb;

            letter-spacing: 1.5px;

            margin-bottom: 10px;
        }


        /* =====================================================
           HEADING
           ===================================================== */

        h1 {

            text-align: center;

            font-size: 29px;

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

            font-size: 15px;

            margin-bottom: 25px;
        }


        /* =====================================================
           EMAIL DISPLAY
           ===================================================== */

        .email-box {

            background: #f8fafc;

            border: 1px solid #e5e7eb;

            padding: 12px 15px;

            border-radius: 10px;

            text-align: center;

            color: #374151;

            font-size: 14px;

            margin-bottom: 22px;

            word-break: break-word;
        }


        .email-box strong {

            color: #2563eb;
        }


        /* =====================================================
           ERROR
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

            text-align: center;

            font-weight: 600;

            color: #374151;

            margin-bottom: 10px;

            font-size: 15px;
        }


        /* =====================================================
           OTP INPUT
           ===================================================== */

        .otp-input {

            width: 100%;

            height: 58px;

            padding: 0 15px;

            border:
                1px solid #d1d5db;

            border-radius: 10px;

            outline: none;

            text-align: center;

            font-size: 25px;

            font-weight: bold;

            letter-spacing: 10px;

            color: #111827;

            transition: 0.2s;
        }


        .otp-input:focus {

            border-color: #2563eb;

            box-shadow:
                0 0 0 3px
                rgba(37, 99, 235, 0.12);
        }


        /* =====================================================
           VERIFY BUTTON
           ===================================================== */

        button {

            width: 100%;

            height: 52px;

            margin-top: 20px;

            border: none;

            border-radius: 10px;

            background: #2563eb;

            color: #ffffff;

            font-size: 16px;

            font-weight: bold;

            cursor: pointer;

            transition: 0.2s;
        }


        button:hover {

            background: #1d4ed8;

            transform: translateY(-1px);

            box-shadow:
                0 8px 20px
                rgba(37, 99, 235, 0.25);
        }


        /* =====================================================
           BACK LINK
           ===================================================== */

        .back {

            display: block;

            text-align: center;

            margin-top: 22px;

            color: #2563eb;

            text-decoration: none;

            font-weight: 600;
        }


        .back:hover {

            text-decoration: underline;
        }


        /* =====================================================
           OTP INFORMATION
           ===================================================== */

        .info {

            text-align: center;

            margin-top: 18px;

            color: #6b7280;

            font-size: 13px;

            line-height: 1.5;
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

            .otp-input {

                font-size: 22px;

                letter-spacing: 7px;
            }
        }

    </style>

</head>


<body>


<div class="container">


    <div class="card">


        <!-- =================================================
             ICON
             ================================================= -->

        <div class="icon">
            🔢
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
            Verify OTP
        </h1>


        <!-- =================================================
             DESCRIPTION
             ================================================= -->

        <p class="description">

            Enter the 6-digit OTP that was sent
            to your registered email address.

        </p>


        <!-- =================================================
             EMAIL
             ================================================= -->

        <div class="email-box">

            OTP sent to:

            <br>

            <strong>
                <?php
                echo htmlspecialchars(
                    $email,
                    ENT_QUOTES,
                    "UTF-8"
                );
                ?>
            </strong>

        </div>


        <!-- =================================================
             ERROR MESSAGE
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
             OTP FORM
             ================================================= -->

        <form
            method="POST"
            action=""
            autocomplete="off"
        >


            <label for="otp">
                Enter 6-Digit OTP
            </label>


            <input
                type="text"
                id="otp"
                name="otp"
                class="otp-input"
                placeholder="••••••"
                maxlength="6"
                minlength="6"
                pattern="[0-9]{6}"
                inputmode="numeric"
                autocomplete="one-time-code"
                required
            >


            <button type="submit">
                ✓ Verify OTP
            </button>


        </form>


        <!-- =================================================
             INFORMATION
             ================================================= -->

        <div class="info">

            Your OTP is valid for 10 minutes.

        </div>


        <!-- =================================================
             BACK TO FORGOT PASSWORD
             ================================================= -->

        <a
            href="forgot_password.php"
            class="back"
        >
            ← Request New OTP
        </a>


    </div>


</div>


</body>

</html>