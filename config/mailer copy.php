
<?php

// =========================================================
// SMART PORTFOLIO & CAREER ASSISTANT
// GMAIL MAILER CONFIGURATION
// =========================================================


// =========================================================
// START SESSION
// =========================================================

if (session_status() === PHP_SESSION_NONE) {

    session_start();

}


// =========================================================
// LOAD PHPMailer
// =========================================================

// PHPMailer is installed using Composer.

require_once __DIR__ . '/../vendor/autoload.php';


// =========================================================
// IMPORT PHPMailer CLASSES
// =========================================================

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;


// =========================================================
// COMMON GMAIL SMTP CONFIGURATION
// =========================================================

function configureGmailSMTP($mail)
{

    // Tell PHPMailer to use SMTP.
    $mail->isSMTP();


    // Gmail SMTP server.
    $mail->Host = 'smtp.gmail.com';


    // Enable SMTP authentication.
    $mail->SMTPAuth = true;


    // =====================================================
    // YOUR GMAIL ACCOUNT
    // =====================================================

    $mail->Username = 'sh';


    // =====================================================
    // YOUR GOOGLE APP PASSWORD
    // =====================================================

   

    $mail->Password = '';



    // Gmail STARTTLS encryption.
    $mail->SMTPSecure =
        PHPMailer::ENCRYPTION_STARTTLS;


    // Gmail SMTP port.
    $mail->Port = 587;


    // UTF-8 support.
    $mail->CharSet = 'UTF-8';
}


// =========================================================
// SEND VERIFICATION / OTP EMAIL
// =========================================================

function sendVerificationEmail(
    $recipientEmail,
    $recipientName,
    $verificationCode
) {

    // Create PHPMailer object.
    $mail = new PHPMailer(true);


    try {

        // Configure Gmail SMTP.
        configureGmailSMTP($mail);


        // =================================================
        // SENDER
        // =================================================

        $mail->setFrom(
            'shivamlanjewar2502@gmail.com',
            'Smart Portfolio & Career Assistant'
        );


        // =================================================
        // RECEIVER
        // =================================================

        $mail->addAddress(
            $recipientEmail,
            $recipientName
        );


        // =================================================
        // EMAIL FORMAT
        // =================================================

        $mail->isHTML(true);


        // =================================================
        // SUBJECT
        // =================================================

        $mail->Subject =
            'Verify Your Email - Smart Portfolio & Career Assistant';


        // =================================================
        // SAFE NAME
        // =================================================

        $safeName = htmlspecialchars(
            $recipientName,
            ENT_QUOTES,
            'UTF-8'
        );


        // =================================================
        // SAFE OTP
        // =================================================

        $safeCode = htmlspecialchars(
            $verificationCode,
            ENT_QUOTES,
            'UTF-8'
        );


        // =================================================
        // OTP EMAIL BODY
        // =================================================

        $mail->Body = '

        <!DOCTYPE html>

        <html lang="en">

        <head>

            <meta charset="UTF-8">

            <meta
                name="viewport"
                content="width=device-width, initial-scale=1.0"
            >

            <title>Email Verification</title>

        </head>

        <body
            style="
                margin:0;
                padding:0;
                background:#f5f3ff;
                font-family:Arial,Helvetica,sans-serif;
            "
        >

            <div
                style="
                    max-width:600px;
                    margin:40px auto;
                    background:#ffffff;
                    border-radius:16px;
                    padding:40px;
                    box-shadow:0 10px 30px rgba(0,0,0,0.08);
                "
            >

                <div
                    style="
                        width:70px;
                        height:70px;
                        margin:0 auto 20px;
                        background:#7c3aed;
                        color:#ffffff;
                        border-radius:18px;
                        text-align:center;
                        font-size:22px;
                        font-weight:bold;
                        line-height:70px;
                    "
                >
                    SPCA
                </div>


                <h1
                    style="
                        text-align:center;
                        color:#182033;
                        font-size:26px;
                        margin:0 0 15px;
                    "
                >
                    Verify Your Email
                </h1>


                <p
                    style="
                        text-align:center;
                        color:#667085;
                        font-size:15px;
                    "
                >
                    Hello ' . $safeName . ',
                </p>


                <p
                    style="
                        text-align:center;
                        color:#667085;
                        font-size:15px;
                        line-height:1.6;
                    "
                >
                    Thank you for creating an account with
                    <strong>
                        Smart Portfolio &amp; Career Assistant
                    </strong>.
                </p>


                <p
                    style="
                        text-align:center;
                        color:#667085;
                        font-size:15px;
                    "
                >
                    Your verification code is:
                </p>


                <div
                    style="
                        margin:25px auto;
                        padding:18px;
                        max-width:250px;
                        background:#f5f3ff;
                        border:2px solid #8b5cf6;
                        border-radius:12px;
                        text-align:center;
                        font-size:32px;
                        font-weight:bold;
                        letter-spacing:8px;
                        color:#6d28d9;
                    "
                >
                    ' . $safeCode . '
                </div>


                <p
                    style="
                        text-align:center;
                        color:#667085;
                        font-size:14px;
                    "
                >
                    This verification code is valid for
                    <strong>10 minutes</strong>.
                </p>


                <p
                    style="
                        text-align:center;
                        color:#98a2b3;
                        font-size:12px;
                        margin-top:30px;
                    "
                >
                    If you did not create this account,
                    you can safely ignore this email.
                </p>


                <hr
                    style="
                        border:none;
                        border-top:1px solid #eeeeee;
                        margin:30px 0;
                    "
                >


                <p
                    style="
                        text-align:center;
                        color:#98a2b3;
                        font-size:11px;
                    "
                >
                    Smart Portfolio &amp; Career Assistant
                </p>

            </div>

        </body>

        </html>

        ';


        // =================================================
        // PLAIN TEXT VERSION
        // =================================================

        $mail->AltBody =
            "Hello $recipientName,\n\n"
            . "Your Smart Portfolio verification code is: "
            . $verificationCode
            . "\n\n"
            . "This code is valid for 10 minutes.";


        // =================================================
        // SEND EMAIL
        // =================================================

        $mail->send();


        // Email successfully sent.
        return true;


    } catch (Exception $e) {

        // Store PHPMailer error.
        $_SESSION['mail_error'] =
            $mail->ErrorInfo;


        // Email failed.
        return false;
    }
}


// =========================================================
// SEND REGISTRATION SUCCESS EMAIL
// =========================================================

function sendRegistrationSuccessEmail(
    $recipientEmail,
    $recipientName
) {

    // Create PHPMailer object.
    $mail = new PHPMailer(true);


    try {

        // Configure Gmail SMTP.
        configureGmailSMTP($mail);


        // =================================================
        // SENDER
        // =================================================

        $mail->setFrom(
            'shivamlanjewar2502@gmail.com',
            'Smart Portfolio & Career Assistant'
        );


        // =================================================
        // RECEIVER
        // =================================================

        $mail->addAddress(
            $recipientEmail,
            $recipientName
        );


        // =================================================
        // EMAIL FORMAT
        // =================================================

        $mail->isHTML(true);


        // =================================================
        // SUBJECT
        // =================================================

        $mail->Subject =
            'Registration Successful - Smart Portfolio & Career Assistant';


        // =================================================
        // SAFE NAME
        // =================================================

        $safeName = htmlspecialchars(
            $recipientName,
            ENT_QUOTES,
            'UTF-8'
        );


        // =================================================
        // SUCCESS EMAIL BODY
        // =================================================

        $mail->Body = '

        <!DOCTYPE html>

        <html lang="en">

        <head>

            <meta charset="UTF-8">

            <meta
                name="viewport"
                content="width=device-width, initial-scale=1.0"
            >

            <title>Registration Successful</title>

        </head>


        <body
            style="
                margin:0;
                padding:0;
                background:#f5f3ff;
                font-family:Arial,Helvetica,sans-serif;
            "
        >

            <div
                style="
                    max-width:600px;
                    margin:40px auto;
                    background:#ffffff;
                    border-radius:16px;
                    padding:40px;
                    box-shadow:0 10px 30px rgba(0,0,0,0.08);
                "
            >

                <!-- Logo -->

                <div
                    style="
                        width:70px;
                        height:70px;
                        margin:0 auto 20px;
                        background:#7c3aed;
                        color:#ffffff;
                        border-radius:18px;
                        text-align:center;
                        font-size:22px;
                        font-weight:bold;
                        line-height:70px;
                    "
                >
                    SPCA
                </div>


                <!-- Success Icon -->

                <div
                    style="
                        width:60px;
                        height:60px;
                        margin:0 auto 20px;
                        background:#ecfdf3;
                        color:#16a34a;
                        border-radius:50%;
                        text-align:center;
                        font-size:32px;
                        font-weight:bold;
                        line-height:60px;
                    "
                >
                    ✓
                </div>


                <!-- Heading -->

                <h1
                    style="
                        text-align:center;
                        color:#182033;
                        font-size:26px;
                        margin:0 0 15px;
                    "
                >
                    Registration Successful!
                </h1>


                <!-- Greeting -->

                <p
                    style="
                        text-align:center;
                        color:#667085;
                        font-size:15px;
                    "
                >
                    Hello <strong>' . $safeName . '</strong>,
                </p>


                <!-- Main message -->

                <p
                    style="
                        text-align:center;
                        color:#667085;
                        font-size:15px;
                        line-height:1.7;
                    "
                >
                    Your email has been successfully verified
                    and your Smart Portfolio &amp; Career Assistant
                    account has been created successfully.
                </p>


                <!-- Welcome box -->

                <div
                    style="
                        margin:25px 0;
                        padding:20px;
                        background:#f5f3ff;
                        border-radius:12px;
                        text-align:center;
                    "
                >

                    <strong
                        style="
                            color:#6d28d9;
                            font-size:17px;
                        "
                    >
                        Welcome to Smart Portfolio
                        &amp; Career Assistant!
                    </strong>

                    <p
                        style="
                            color:#667085;
                            font-size:13px;
                            line-height:1.6;
                            margin:10px 0 0;
                        "
                    >
                        Your account is now ready to use.
                    </p>

                </div>


                <!-- Features -->

                <p
                    style="
                        color:#344054;
                        font-size:14px;
                        font-weight:bold;
                    "
                >
                    You can now access features such as:
                </p>


                <ul
                    style="
                        color:#667085;
                        font-size:13px;
                        line-height:1.9;
                    "
                >

                    <li>Create Professional Portfolio</li>

                    <li>Resume Builder</li>

                    <li>Resume Upload</li>

                    <li>Resume Analyzer</li>

                    <li>ATS Resume Score</li>

                    <li>Career Assistance</li>

                </ul>


                <!-- Login message -->

                <div
                    style="
                        margin-top:25px;
                        padding:18px;
                        background:#f0fdf4;
                        border:1px solid #bbf7d0;
                        border-radius:12px;
                        text-align:center;
                    "
                >

                    <p
                        style="
                            margin:0;
                            color:#15803d;
                            font-size:14px;
                            font-weight:bold;
                        "
                    >
                        Your account is ready!
                    </p>

                    <p
                        style="
                            margin:8px 0 0;
                            color:#667085;
                            font-size:12px;
                        "
                    >
                        You can now log in using your
                        registered email and password.
                    </p>

                </div>


                <!-- Security -->

                <p
                    style="
                        text-align:center;
                        color:#98a2b3;
                        font-size:12px;
                        margin-top:30px;
                    "
                >
                    If you did not create this account,
                    please contact the administrator.
                </p>


                <hr
                    style="
                        border:none;
                        border-top:1px solid #eeeeee;
                        margin:30px 0;
                    "
                >


                <!-- Footer -->

                <p
                    style="
                        text-align:center;
                        color:#98a2b3;
                        font-size:11px;
                    "
                >
                    Smart Portfolio &amp; Career Assistant
                </p>

            </div>

        </body>

        </html>

        ';


        // =================================================
        // PLAIN TEXT VERSION
        // =================================================

        $mail->AltBody =
            "Hello $recipientName,\n\n"
            . "Your email has been successfully verified.\n\n"
            . "Your Smart Portfolio & Career Assistant "
            . "account has been created successfully.\n\n"
            . "You can now log in using your registered "
            . "email and password.\n\n"
            . "Welcome to Smart Portfolio & Career Assistant!";


        // =================================================
        // SEND EMAIL
        // =================================================

        $mail->send();


        // Email sent successfully.
        return true;


    } catch (Exception $e) {

        // Store error for debugging.
        $_SESSION['registration_mail_error'] =
            $mail->ErrorInfo;


        // Do not make account verification fail
        // just because this optional email failed.
        return false;
    }
}


// =========================================================
// SEND CANDIDATE CONTACT EMAIL
// =========================================================
//
// This function sends an email from the recruiter
// to a candidate using the existing Gmail SMTP setup.
//
// =========================================================

function sendCandidateEmail(
    $recipientEmail,
    $recipientName,
    $subject,
    $candidateMessage,
    $recruiterName,
    $companyName
) {

    // Create a new PHPMailer object.
    $mail = new PHPMailer(true);

    try {

        // -------------------------------------------------
        // USE OUR EXISTING GMAIL SMTP CONFIGURATION
        // -------------------------------------------------

        configureGmailSMTP($mail);


        // -------------------------------------------------
        // SENDER
        // -------------------------------------------------

        $mail->setFrom(
            'shivamlanjewar2502@gmail.com',
            'Smart Portfolio & Career Assistant'
        );


        // -------------------------------------------------
        // CANDIDATE / RECEIVER
        // -------------------------------------------------

        $mail->addAddress(
            $recipientEmail,
            $recipientName
        );


        // -------------------------------------------------
        // REPLY-TO
        // -------------------------------------------------
        //
        // When the candidate clicks Reply, the reply
        // will go to the Gmail account configured above.
        //

        $mail->addReplyTo(
            'shivamlanjewar2502@gmail.com',
            $recruiterName
        );


        // -------------------------------------------------
        // EMAIL FORMAT
        // -------------------------------------------------

        $mail->isHTML(true);


        // -------------------------------------------------
        // EMAIL SUBJECT
        // -------------------------------------------------

        $mail->Subject = $subject;


        // -------------------------------------------------
        // MAKE USER INPUT SAFE FOR HTML EMAIL
        // -------------------------------------------------

        $safeName = htmlspecialchars(
            $recipientName,
            ENT_QUOTES,
            'UTF-8'
        );

        $safeMessage = nl2br(
            htmlspecialchars(
                $candidateMessage,
                ENT_QUOTES,
                'UTF-8'
            )
        );

        $safeRecruiter = htmlspecialchars(
            $recruiterName,
            ENT_QUOTES,
            'UTF-8'
        );

        $safeCompany = htmlspecialchars(
            $companyName,
            ENT_QUOTES,
            'UTF-8'
        );


        // -------------------------------------------------
        // HTML EMAIL BODY
        // -------------------------------------------------

        $mail->Body = '

        <!DOCTYPE html>

        <html>

        <body style="
            margin:0;
            padding:0;
            background:#f4f7fb;
            font-family:Arial,Helvetica,sans-serif;
        ">

            <div style="
                max-width:600px;
                margin:40px auto;
                background:#ffffff;
                border-radius:14px;
                padding:35px;
                border:1px solid #e5e7eb;
            ">

                <h2 style="
                    color:#2563eb;
                    margin-top:0;
                ">
                    Smart Portfolio & Career Assistant
                </h2>

                <p style="
                    color:#374151;
                    font-size:15px;
                ">
                    Hello <strong>' . $safeName . '</strong>,
                </p>

                <p style="
                    color:#374151;
                    font-size:15px;
                    line-height:1.7;
                ">
                    ' . $safeMessage . '
                </p>

                <hr style="
                    border:none;
                    border-top:1px solid #e5e7eb;
                    margin:25px 0;
                ">

                <p style="
                    color:#6b7280;
                    font-size:13px;
                    line-height:1.6;
                ">
                    Regards,<br>
                    <strong>' . $safeRecruiter . '</strong><br>
                    ' . $safeCompany . '
                </p>

                <p style="
                    color:#9ca3af;
                    font-size:11px;
                    margin-top:25px;
                ">
                    This email was sent through
                    Smart Portfolio & Career Assistant.
                </p>

            </div>

        </body>

        </html>

        ';


        // -------------------------------------------------
        // PLAIN TEXT VERSION
        // -------------------------------------------------

        $mail->AltBody =
            "Hello $recipientName,\n\n"
            . $candidateMessage
            . "\n\nRegards,\n"
            . "$recruiterName\n"
            . "$companyName";


        // -------------------------------------------------
        // SEND EMAIL
        // -------------------------------------------------

        $mail->send();


        // Email was successfully sent.
        return true;


    } catch (Exception $e) {

        // Store PHPMailer error for debugging.
        $_SESSION["candidate_mail_error"] =
            $mail->ErrorInfo;

        // Email failed.
        return false;
    }
}


// =========================================================
// SEND PASSWORD RESET OTP EMAIL
// =========================================================
//
// This function sends a 6-digit OTP to the student's
// registered email address.
//
// It uses the SAME Gmail SMTP configuration already used
// by the other email functions above.
//
// =========================================================

function sendPasswordResetEmail(
    $recipientEmail,
    $recipientName,
    $resetCode
) {

    // Create a new PHPMailer object.
    $mail = new PHPMailer(true);


    try {

        // -------------------------------------------------
        // USE EXISTING GMAIL SMTP CONFIGURATION
        // -------------------------------------------------

        configureGmailSMTP($mail);


        // -------------------------------------------------
        // SENDER
        // -------------------------------------------------

        $mail->setFrom(
            'shivamlanjewar2502@gmail.com',
            'Smart Portfolio & Career Assistant'
        );


        // -------------------------------------------------
        // RECEIVER
        // -------------------------------------------------

        $mail->addAddress(
            $recipientEmail,
            $recipientName
        );


        // -------------------------------------------------
        // EMAIL FORMAT
        // -------------------------------------------------

        $mail->isHTML(true);


        // -------------------------------------------------
        // SUBJECT
        // -------------------------------------------------

        $mail->Subject =
            'Password Reset OTP - Smart Portfolio & Career Assistant';


        // -------------------------------------------------
        // SAFE NAME
        // -------------------------------------------------

        $safeName = htmlspecialchars(
            $recipientName,
            ENT_QUOTES,
            'UTF-8'
        );


        // -------------------------------------------------
        // SAFE OTP
        // -------------------------------------------------

        $safeCode = htmlspecialchars(
            $resetCode,
            ENT_QUOTES,
            'UTF-8'
        );


        // -------------------------------------------------
        // HTML EMAIL BODY
        // -------------------------------------------------

        $mail->Body = '

        <!DOCTYPE html>

        <html lang="en">

        <head>

            <meta charset="UTF-8">

            <meta
                name="viewport"
                content="width=device-width, initial-scale=1.0"
            >

            <title>Password Reset OTP</title>

        </head>


        <body
            style="
                margin:0;
                padding:0;
                background:#f5f3ff;
                font-family:Arial,Helvetica,sans-serif;
            "
        >

            <div
                style="
                    max-width:600px;
                    margin:40px auto;
                    background:#ffffff;
                    border-radius:16px;
                    padding:40px;
                    box-shadow:0 10px 30px rgba(0,0,0,0.08);
                "
            >

                <!-- LOGO -->

                <div
                    style="
                        width:70px;
                        height:70px;
                        margin:0 auto 20px;
                        background:#7c3aed;
                        color:#ffffff;
                        border-radius:18px;
                        text-align:center;
                        font-size:22px;
                        font-weight:bold;
                        line-height:70px;
                    "
                >
                    SPCA
                </div>


                <!-- HEADING -->

                <h1
                    style="
                        text-align:center;
                        color:#182033;
                        font-size:26px;
                        margin:0 0 15px;
                    "
                >
                    Password Reset
                </h1>


                <!-- GREETING -->

                <p
                    style="
                        text-align:center;
                        color:#667085;
                        font-size:15px;
                    "
                >
                    Hello <strong>' . $safeName . '</strong>,
                </p>


                <!-- MESSAGE -->

                <p
                    style="
                        text-align:center;
                        color:#667085;
                        font-size:15px;
                        line-height:1.6;
                    "
                >
                    We received a request to reset the password
                    for your Smart Portfolio &amp; Career Assistant
                    account.
                </p>


                <p
                    style="
                        text-align:center;
                        color:#667085;
                        font-size:15px;
                    "
                >
                    Your password reset OTP is:
                </p>


                <!-- OTP -->

                <div
                    style="
                        margin:25px auto;
                        padding:18px;
                        max-width:250px;
                        background:#f5f3ff;
                        border:2px solid #8b5cf6;
                        border-radius:12px;
                        text-align:center;
                        font-size:32px;
                        font-weight:bold;
                        letter-spacing:8px;
                        color:#6d28d9;
                    "
                >
                    ' . $safeCode . '
                </div>


                <!-- EXPIRATION -->

                <p
                    style="
                        text-align:center;
                        color:#667085;
                        font-size:14px;
                    "
                >
                    This OTP is valid for
                    <strong>10 minutes</strong>.
                </p>


                <!-- SECURITY -->

                <p
                    style="
                        text-align:center;
                        color:#98a2b3;
                        font-size:12px;
                        margin-top:30px;
                        line-height:1.6;
                    "
                >
                    If you did not request a password reset,
                    you can safely ignore this email.
                </p>


                <hr
                    style="
                        border:none;
                        border-top:1px solid #eeeeee;
                        margin:30px 0;
                    "
                >


                <!-- FOOTER -->

                <p
                    style="
                        text-align:center;
                        color:#98a2b3;
                        font-size:11px;
                    "
                >
                    Smart Portfolio &amp; Career Assistant
                </p>

            </div>

        </body>

        </html>

        ';


        // -------------------------------------------------
        // PLAIN TEXT VERSION
        // -------------------------------------------------

        $mail->AltBody =
            "Hello $recipientName,\n\n"
            . "Your password reset OTP is: "
            . $resetCode
            . "\n\n"
            . "This OTP is valid for 10 minutes.\n\n"
            . "If you did not request a password reset, "
            . "you can safely ignore this email.";


        // -------------------------------------------------
        // SEND EMAIL
        // -------------------------------------------------

        $mail->send();


        // Email was successfully sent.
        return true;


    } catch (Exception $e) {

        // Store PHPMailer error for debugging.
        $_SESSION["password_reset_mail_error"] =
            $mail->ErrorInfo;


        // Email failed.
        return false;
    }
}


?>
```
