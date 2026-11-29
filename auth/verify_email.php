<?php

// =========================================================
// SMART PORTFOLIO & CAREER ASSISTANT
// EMAIL VERIFICATION PAGE
//
// FEATURES:
// 1. Verify 6-digit OTP
// 2. Resend OTP
// 3. OTP expiration
// 4. OTP validation
// 5. Database verification
// 6. Registration success email
// =========================================================


// =========================================================
// START SESSION
// =========================================================

session_start();


// =========================================================
// DATABASE CONNECTION
// =========================================================

require_once "../config/database.php";


// =========================================================
// LOAD MAILER
// =========================================================

// This loads PHPMailer and the email functions.

require_once "../config/mailer.php";


// =========================================================
// MESSAGE VARIABLES
// =========================================================

$message = "";

$message_type = "";


// =========================================================
// CHECK VERIFICATION SESSION
// =========================================================

if (!isset($_SESSION["verification_email"])) {

    // If email is not available,
    // send user back to registration.

    header("Location: register.php");

    exit;
}


// =========================================================
// GET EMAIL
// =========================================================

$email =
    $_SESSION["verification_email"];


// =========================================================
// HELPER FUNCTION
// =========================================================

function e($value)
{
    return htmlspecialchars(
        (string)$value,
        ENT_QUOTES,
        "UTF-8"
    );
}


// =========================================================
// HANDLE FORM SUBMISSION
// =========================================================

if ($_SERVER["REQUEST_METHOD"] === "POST") {


    // =====================================================
    // DETERMINE ACTION
    // =====================================================

    // verify = verify OTP
    // resend = resend OTP

    $action =
        $_POST["action"] ?? "verify";


    // =====================================================
    // RESEND OTP
    // =====================================================

    if ($action === "resend") {


        // =================================================
        // FIND USER
        // =================================================

        $sql = "
            SELECT
                id,
                name,
                email,
                email_verified
            FROM users
            WHERE email = ?
            LIMIT 1
        ";


        // Prepare query.

        $stmt =
            $conn->prepare($sql);


        if (!$stmt) {

            $message =
                "Unable to process your request. Please try again.";

            $message_type =
                "error";

        } else {


            // Bind email.

            $stmt->bind_param(
                "s",
                $email
            );


            // Execute query.

            $stmt->execute();


            // Get result.

            $result =
                $stmt->get_result();


            // =================================================
            // USER NOT FOUND
            // =================================================

            if ($result->num_rows === 0) {

                $message =
                    "User account not found. Please register again.";

                $message_type =
                    "error";

            } else {


                // Get user.

                $user =
                    $result->fetch_assoc();


                // =================================================
                // ALREADY VERIFIED
                // =================================================

                if (
                    (int)$user["email_verified"] === 1
                ) {

                    $message =
                        "Your email is already verified.";

                    $message_type =
                        "success";

                } else {


                    // =================================================
                    // GENERATE NEW OTP
                    // =================================================

                    $new_otp =
                        (string)random_int(
                            100000,
                            999999
                        );


                    // =================================================
                    // OTP EXPIRATION
                    // =================================================

                    $expiry_timestamp =
                        time() + (10 * 60);


                    // Convert timestamp to MySQL DATETIME.

                    $verification_expires =
                        date(
                            "Y-m-d H:i:s",
                            $expiry_timestamp
                        );


                    // =================================================
                    // UPDATE OTP DATABASE
                    // =================================================

                    $update_sql = "
                        UPDATE users
                        SET
                            verification_code = ?,
                            verification_expires = ?
                        WHERE email = ?
                    ";


                    // Prepare update.

                    $update_stmt =
                        $conn->prepare(
                            $update_sql
                        );


                    if (!$update_stmt) {

                        $message =
                            "Unable to generate a new verification code.";

                        $message_type =
                            "error";

                    } else {


                        // Bind values.

                        $update_stmt->bind_param(
                            "sss",
                            $new_otp,
                            $verification_expires,
                            $email
                        );


                        // Execute update.

                        if (
                            $update_stmt->execute()
                        ) {


                            // =================================================
                            // SEND NEW OTP EMAIL
                            // =================================================

                            $otp_email_sent =
                                sendVerificationEmail(
                                    $user["email"],
                                    $user["name"],
                                    $new_otp
                                );


                            // =================================================
                            // EMAIL SENT
                            // =================================================

                            if ($otp_email_sent) {


                                // Save OTP generation time.

                                $_SESSION[
                                    "last_generated_otp"
                                ] =
                                    $new_otp;


                                $_SESSION[
                                    "otp_generated_at"
                                ] =
                                    time();


                                $message =
                                    "A new verification code has been sent to your email. "
                                    . "It is valid for 10 minutes.";

                                $message_type =
                                    "success";


                            } else {


                                // =================================================
                                // EMAIL FAILED
                                // =================================================

                                $mail_error =
                                    $_SESSION[
                                        "mail_error"
                                    ] ?? "";


                                $message =
                                    "Unable to send the new verification code.";

                                if (
                                    !empty($mail_error)
                                ) {

                                    $message .=
                                        " Mailer error: "
                                        . $mail_error;
                                }


                                $message_type =
                                    "error";


                                unset(
                                    $_SESSION["mail_error"]
                                );
                            }


                        } else {

                            $message =
                                "Unable to generate a new verification code.";

                            $message_type =
                                "error";
                        }


                        // Close update.

                        $update_stmt->close();
                    }
                }
            }


            // Close select.

            $stmt->close();
        }
    }


    // =====================================================
    // VERIFY OTP
    // =====================================================

    else {


        // Get entered OTP.

        $code =
            trim(
                $_POST["verification_code"] ?? ""
            );


        // =================================================
        // EMPTY OTP
        // =================================================

        if ($code === "") {

            $message =
                "Please enter the verification code.";

            $message_type =
                "error";
        }


        // =================================================
        // OTP FORMAT
        // =================================================

        elseif (
            !preg_match(
                "/^[0-9]{6}$/",
                $code
            )
        ) {

            $message =
                "Verification code must contain 6 digits.";

            $message_type =
                "error";
        }


        // =================================================
        // CHECK DATABASE
        // =================================================

        else {


            // =================================================
            // FIND USER
            // =================================================

            $sql = "
                SELECT
                    id,
                    name,
                    email,
                    email_verified,
                    verification_code,
                    verification_expires
                FROM users
                WHERE email = ?
                LIMIT 1
            ";


            // Prepare query.

            $stmt =
                $conn->prepare($sql);


            if (!$stmt) {

                $message =
                    "Unable to verify your email. Please try again.";

                $message_type =
                    "error";

            } else {


                // Bind email.

                $stmt->bind_param(
                    "s",
                    $email
                );


                // Execute.

                $stmt->execute();


                // Get result.

                $result =
                    $stmt->get_result();


                // =================================================
                // USER NOT FOUND
                // =================================================

                if (
                    $result->num_rows === 0
                ) {

                    $message =
                        "User account not found.";

                    $message_type =
                        "error";
                }


                // =================================================
                // USER FOUND
                // =================================================

                else {


                    // Get user.

                    $user =
                        $result->fetch_assoc();


                    // =================================================
                    // ALREADY VERIFIED
                    // =================================================

                    if (
                        (int)$user["email_verified"] === 1
                    ) {

                        $message =
                            "Your email is already verified.";

                        $message_type =
                            "success";
                    }


                    // =================================================
                    // NO OTP
                    // =================================================

                    elseif (
                        empty(
                            $user["verification_code"]
                        )
                    ) {

                        $message =
                            "No active verification code was found. "
                            . "Please click Resend OTP.";

                        $message_type =
                            "error";
                    }


                    // =================================================
                    // WRONG OTP
                    // =================================================

                    elseif (
                        !hash_equals(
                            (string)$user["verification_code"],
                            (string)$code
                        )
                    ) {

                        $message =
                            "Invalid verification code.";

                        $message_type =
                            "error";
                    }


                    // =================================================
                    // EXPIRED OTP
                    // =================================================

                    elseif (
                        empty(
                            $user["verification_expires"]
                        )
                        ||
                        strtotime(
                            $user["verification_expires"]
                        ) < time()
                    ) {

                        $message =
                            "Verification code has expired. "
                            . "Please click Resend OTP.";

                        $message_type =
                            "error";
                    }


                    // =================================================
                    // OTP CORRECT
                    // =================================================

                    else {


                        // =================================================
                        // VERIFY EMAIL IN DATABASE
                        // =================================================

                        $update_sql = "
                            UPDATE users
                            SET
                                email_verified = 1,
                                verification_code = NULL,
                                verification_expires = NULL
                            WHERE email = ?
                        ";


                        // Prepare update.

                        $update_stmt =
                            $conn->prepare(
                                $update_sql
                            );


                        if (!$update_stmt) {

                            $message =
                                "Unable to verify your email. "
                                . "Please try again.";

                            $message_type =
                                "error";

                        } else {


                            // Bind email.

                            $update_stmt->bind_param(
                                "s",
                                $email
                            );


                            // Execute database update.

                            if (
                                $update_stmt->execute()
                            ) {


                                // =================================================
                                // SEND REGISTRATION SUCCESS EMAIL
                                // =================================================

                                // At this point:
                                //
                                // 1. OTP is correct.
                                // 2. OTP is not expired.
                                // 3. email_verified = 1.
                                //
                                // Therefore we send the user
                                // a registration-success email.

                                $registration_email_sent =
                                    sendRegistrationSuccessEmail(
                                        $user["email"],
                                        $user["name"]
                                    );


                                // =================================================
                                // REMOVE VERIFICATION SESSION
                                // =================================================

                                unset(
                                    $_SESSION[
                                        "verification_email"
                                    ]
                                );


                                unset(
                                    $_SESSION[
                                        "last_generated_otp"
                                    ]
                                );


                                unset(
                                    $_SESSION[
                                        "otp_generated_at"
                                    ]
                                );


                                // =================================================
                                // SUCCESS MESSAGE
                                // =================================================

                                $message =
                                    "Email verified successfully! "
                                    . "Your account has been created successfully.";

                                $message_type =
                                    "success";


                                // =================================================
                                // OPTIONAL MAIL ERROR
                                // =================================================

                                // We do NOT show an error to the user
                                // if the registration-success email fails.
                                //
                                // The account is already successfully verified.

                                if (
                                    !$registration_email_sent
                                ) {

                                    // Save error for development.

                                    $registration_mail_error =
                                        $_SESSION[
                                            "registration_mail_error"
                                        ] ?? "";

                                    unset(
                                        $_SESSION[
                                            "registration_mail_error"
                                        ]
                                    );
                                }


                                // =================================================
                                // REDIRECT TO LOGIN
                                // =================================================

                                header(
                                    "refresh:3;url=login.php"
                                );

                            } else {

                                $message =
                                    "Unable to verify your email. "
                                    . "Please try again.";

                                $message_type =
                                    "error";
                            }


                            // Close update.

                            $update_stmt->close();
                        }
                    }
                }


                // Close select.

                $stmt->close();
            }
        }
    }
}


// =========================================================
// OTP RESEND COUNTDOWN
// =========================================================

// Default countdown.

$otp_remaining_seconds = 0;


// Check whether OTP was generated.

if (
    isset(
        $_SESSION["otp_generated_at"]
    )
) {

    // Calculate elapsed time.

    $elapsed =
        time() -
        (int)$_SESSION["otp_generated_at"];


    // Resend cooldown.

    $cooldown =
        60;


    // Remaining seconds.

    $otp_remaining_seconds =
        max(
            0,
            $cooldown - $elapsed
        );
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
        Verify Email | Smart Portfolio & Career Assistant
    </title>


    <style>

        * {
            box-sizing: border-box;
        }


        body {

            margin: 0;

            min-height: 100vh;

            font-family:
                Arial,
                Helvetica,
                sans-serif;

            background:
                linear-gradient(
                    135deg,
                    #f7f5ff,
                    #f3f7ff
                );

            display: flex;

            justify-content: center;

            align-items: center;

            padding: 20px;

            color: #172033;
        }


        .verify-card {

            width: 100%;

            max-width: 500px;

            background: #ffffff;

            border-radius: 22px;

            padding: 40px;

            box-shadow:
                0 20px 60px
                rgba(
                    70,
                    55,
                    140,
                    0.15
                );

            text-align: center;
        }


        .logo {

            width: 65px;

            height: 65px;

            margin:
                0 auto 18px;

            border-radius: 18px;

            background:
                linear-gradient(
                    135deg,
                    #5b21b6,
                    #8b5cf6
                );

            color: white;

            display: flex;

            align-items: center;

            justify-content: center;

            font-size: 20px;

            font-weight: bold;
        }


        h1 {

            margin:
                0 0 10px;

            font-size: 27px;
        }


        .description {

            color: #667085;

            font-size: 14px;

            line-height: 1.6;

            margin-bottom: 25px;
        }


        .email {

            font-weight: bold;

            color: #6d28d9;

            word-break: break-word;
        }


        .message {

            padding: 12px;

            border-radius: 9px;

            margin-bottom: 18px;

            font-size: 13px;

            line-height: 1.5;
        }


        .error {

            background: #fff1f2;

            border:
                1px solid
                #fecdd3;

            color: #be123c;
        }


        .success {

            background: #f0fdf4;

            border:
                1px solid
                #bbf7d0;

            color: #15803d;
        }


        label {

            display: block;

            text-align: left;

            margin-bottom: 8px;

            font-size: 13px;

            font-weight: bold;
        }


        input {

            width: 100%;

            height: 52px;

            border:
                1px solid
                #d9dce5;

            border-radius: 10px;

            padding:
                0 15px;

            text-align: center;

            font-size: 20px;

            letter-spacing: 6px;

            outline: none;
        }


        input:focus {

            border-color:
                #8b5cf6;

            box-shadow:
                0 0 0 4px
                rgba(
                    139,
                    92,
                    246,
                    0.10
                );
        }


        .verify-button {

            width: 100%;

            height: 52px;

            margin-top: 20px;

            border: none;

            border-radius: 10px;

            background:
                linear-gradient(
                    90deg,
                    #5b21b6,
                    #7c3aed,
                    #8b5cf6
                );

            color: white;

            font-size: 14px;

            font-weight: bold;

            cursor: pointer;
        }


        .verify-button:hover {

            opacity: 0.92;
        }


        .resend-area {

            margin-top: 20px;

            padding-top: 20px;

            border-top:
                1px solid
                #eeeaf5;
        }


        .resend-text {

            color: #667085;

            font-size: 13px;

            margin-bottom: 10px;
        }


        .resend-button {

            width: 100%;

            height: 46px;

            border:
                1px solid
                #d8ccf7;

            border-radius: 10px;

            background: #f8f5ff;

            color: #6d28d9;

            font-size: 13px;

            font-weight: bold;

            cursor: pointer;
        }


        .resend-button:hover {

            background: #f1ebff;
        }


        .resend-button:disabled {

            cursor: not-allowed;

            opacity: 0.55;
        }


        .cooldown {

            margin-top: 8px;

            color: #8a8598;

            font-size: 11px;
        }


        .login {

            margin-top: 20px;

            font-size: 13px;

            color: #667085;
        }


        .login a {

            color: #6d28d9;

            text-decoration: none;

            font-weight: bold;
        }


        @media (max-width: 550px) {

            .verify-card {

                padding: 28px 20px;
            }


            h1 {

                font-size: 24px;
            }
        }

    </style>

</head>


<body>


<div class="verify-card">


    <!-- =================================================
         LOGO
         ================================================= -->

    <div class="logo">

        SPCA

    </div>


    <!-- =================================================
         HEADING
         ================================================= -->

    <h1>

        Verify Your Email

    </h1>


    <!-- =================================================
         DESCRIPTION
         ================================================= -->

    <div class="description">

        A verification code has been sent to:

        <br>

        <span class="email">

            <?php

            echo e($email);

            ?>

        </span>

        <br><br>

        Enter the 6-digit verification code below.

    </div>


    <!-- =================================================
         MESSAGE
         ================================================= -->

    <?php if (!empty($message)): ?>

        <div
            class="
                message
                <?php
                echo e($message_type);
                ?>
            "
        >

            <?php

            echo e($message);

            ?>

        </div>

    <?php endif; ?>


    <!-- =================================================
         VERIFY FORM
         ================================================= -->

    <form
        method="POST"
        autocomplete="off"
    >

        <input
            type="hidden"
            name="action"
            value="verify"
        >


        <label
            for="verification_code"
        >

            Verification Code

        </label>


        <input
            type="text"
            id="verification_code"
            name="verification_code"
            maxlength="6"
            minlength="6"
            pattern="[0-9]{6}"
            inputmode="numeric"
            autocomplete="one-time-code"
            placeholder="000000"
            required
        >


        <button
            type="submit"
            class="verify-button"
        >

            Verify Email

        </button>

    </form>


    <!-- =================================================
         RESEND OTP
         ================================================= -->

    <div class="resend-area">


        <div class="resend-text">

            Didn't receive the code?

        </div>


        <form
            method="POST"
        >

            <input
                type="hidden"
                name="action"
                value="resend"
            >


            <button
                type="submit"
                class="resend-button"
                id="resendButton"
                <?php

                if (
                    $otp_remaining_seconds > 0
                ) {

                    echo "disabled";

                }

                ?>
            >

                Resend OTP

            </button>

        </form>


        <div
            class="cooldown"
            id="cooldownText"
        >

            <?php

            if (
                $otp_remaining_seconds > 0
            ) {

                echo
                    "You can resend another OTP in "
                    . $otp_remaining_seconds
                    . " seconds.";

            } else {

                echo
                    "You can request a new OTP.";

            }

            ?>

        </div>

    </div>


    <!-- =================================================
         LOGIN
         ================================================= -->

    <div class="login">

        Already verified?

        <a href="login.php">

            Login here

        </a>

    </div>


</div>


<!-- =========================================================
     COUNTDOWN JAVASCRIPT
     ========================================================= -->

<script>

    // Get resend button.

    const resendButton =
        document.getElementById(
            "resendButton"
        );


    // Get countdown text.

    const cooldownText =
        document.getElementById(
            "cooldownText"
        );


    // Get remaining seconds from PHP.

    let remainingSeconds =
        <?php

        echo (int)$otp_remaining_seconds;

        ?>;


    // =====================================================
    // COUNTDOWN
    // =====================================================

    if (
        remainingSeconds > 0
    ) {


        const countdown =
            setInterval(
                function () {


                    // Reduce remaining time.

                    remainingSeconds--;


                    // =================================================
                    // TIMER FINISHED
                    // =================================================

                    if (
                        remainingSeconds <= 0
                    ) {

                        clearInterval(
                            countdown
                        );


                        resendButton.disabled =
                            false;


                        cooldownText.textContent =
                            "You can request a new OTP.";

                    }


                    // =================================================
                    // TIMER STILL RUNNING
                    // =================================================

                    else {

                        cooldownText.textContent =
                            "You can resend another OTP in "
                            +
                            remainingSeconds
                            +
                            " seconds.";

                    }

                },
                1000
            );

    }

</script>


</body>

</html>