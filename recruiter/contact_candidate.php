<?php
/*
=========================================================
 CONTACT CANDIDATE
 Smart Portfolio & Career Assistant
=========================================================

 PURPOSE:
 This page allows a logged-in recruiter to send an email
 to a candidate who has applied for one of the recruiter's
 jobs.

 IMPORTANT:
 - Only recruiters can access this page.
 - Existing users, applications and jobs tables are used.
 - No new database table is required.
 - Existing config/mailer.php is used.
 - PHPMailer is already installed.
=========================================================
*/


/* -------------------------------------------------------
   1. START SESSION
------------------------------------------------------- */
session_start();


/* -------------------------------------------------------
   2. CHECK RECRUITER LOGIN
-------------------------------------------------------
   Only logged-in recruiters are allowed to access
   this page.
------------------------------------------------------- */
if (!isset($_SESSION["recruiter_id"])) {

    header("Location: ../auth/login.php");
    exit;
}


/* -------------------------------------------------------
   3. DATABASE CONNECTION
------------------------------------------------------- */
require_once "../config/database.php";


/* -------------------------------------------------------
   4. LOAD OUR EXISTING MAILER
-------------------------------------------------------
   mailer.php already contains:

   - PHPMailer
   - Gmail SMTP configuration
   - configureGmailSMTP()
   - sendVerificationEmail()
   - sendRegistrationSuccessEmail()
   - sendCandidateEmail()

   Therefore we reuse the existing mail system.
------------------------------------------------------- */
require_once "../config/mailer.php";


/* -------------------------------------------------------
   5. GET RECRUITER INFORMATION
------------------------------------------------------- */
$recruiter_id = intval($_SESSION["recruiter_id"]);

$recruiter_name =
    $_SESSION["recruiter_name"] ?? "Recruiter";

$recruiter_company =
    $_SESSION["recruiter_company"] ?? "Smart Portfolio";


/* -------------------------------------------------------
   6. GET APPLICATION ID FROM URL
-------------------------------------------------------
   Example:

   contact_candidate.php?id=1

   Here 1 is the application ID.
------------------------------------------------------- */
$application_id = intval($_GET["id"] ?? 0);


/* -------------------------------------------------------
   7. CHECK APPLICATION ID
------------------------------------------------------- */
if ($application_id <= 0) {

    die("Invalid application ID.");
}


/* -------------------------------------------------------
   8. FUNCTION TO SAFELY DISPLAY TEXT
-------------------------------------------------------
   htmlspecialchars prevents HTML code from being
   directly executed in the browser.
------------------------------------------------------- */
function e($value)
{
    return htmlspecialchars(
        (string)$value,
        ENT_QUOTES,
        "UTF-8"
    );
}


/* -------------------------------------------------------
   9. VARIABLES
------------------------------------------------------- */
$candidate_name = "";
$candidate_email = "";
$job_title = "";
$company_name = "";

$message = "";
$error = "";


/* -------------------------------------------------------
   10. GET APPLICATION + CANDIDATE DETAILS
-------------------------------------------------------
   We check that the application belongs to a job
   posted by the currently logged-in recruiter.

   applications
        ↓
   users
        ↓
   jobs
        ↓
   recruiters
------------------------------------------------------- */

$sql = "
    SELECT
        applications.id AS application_id,
        applications.user_id,
        applications.job_id,
        applications.status,

        users.name AS candidate_name,
        users.email AS candidate_email,

        jobs.job_title,
        jobs.company_name

    FROM applications

    INNER JOIN users
        ON applications.user_id = users.id

    INNER JOIN jobs
        ON applications.job_id = jobs.id

    WHERE applications.id = ?
      AND jobs.recruiter_id = ?

    LIMIT 1
";


/* -------------------------------------------------------
   11. PREPARE DATABASE QUERY
------------------------------------------------------- */
$stmt = $conn->prepare($sql);


if (!$stmt) {

    die("Database query preparation failed.");
}


/* -------------------------------------------------------
   12. PASS VALUES TO QUERY
------------------------------------------------------- */
$stmt->bind_param(
    "ii",
    $application_id,
    $recruiter_id
);


/* -------------------------------------------------------
   13. EXECUTE QUERY
------------------------------------------------------- */
$stmt->execute();


/* -------------------------------------------------------
   14. GET QUERY RESULT
------------------------------------------------------- */
$result = $stmt->get_result();


/* -------------------------------------------------------
   15. CHECK APPLICATION
------------------------------------------------------- */
if ($result->num_rows === 0) {

    die(
        "Candidate application not found or you do not have permission to contact this candidate."
    );
}


/* -------------------------------------------------------
   16. GET CANDIDATE DATA
------------------------------------------------------- */
$candidate = $result->fetch_assoc();


$candidate_name =
    $candidate["candidate_name"];

$candidate_email =
    $candidate["candidate_email"];

$job_title =
    $candidate["job_title"];

$company_name =
    $candidate["company_name"];


/* -------------------------------------------------------
   17. CLOSE DATABASE QUERY
------------------------------------------------------- */
$stmt->close();


/* =======================================================
   18. HANDLE CONTACT FORM
======================================================= */

if ($_SERVER["REQUEST_METHOD"] === "POST") {


    /* ---------------------------------------------------
       GET SUBJECT
    --------------------------------------------------- */
    $subject = trim(
        $_POST["subject"] ?? ""
    );


    /* ---------------------------------------------------
       GET MESSAGE
    --------------------------------------------------- */
    $candidate_message = trim(
        $_POST["candidate_message"] ?? ""
    );


    /* ---------------------------------------------------
       VALIDATE SUBJECT
    --------------------------------------------------- */
    if ($subject === "") {

        $error =
            "Please enter a subject.";
    }


    /* ---------------------------------------------------
       VALIDATE MESSAGE
    --------------------------------------------------- */
    elseif ($candidate_message === "") {

        $error =
            "Please enter a message.";
    }


    /* ---------------------------------------------------
       CHECK MESSAGE LENGTH
    --------------------------------------------------- */
    elseif (strlen($candidate_message) < 10) {

        $error =
            "Message should contain at least 10 characters.";
    }


    /* ---------------------------------------------------
       CHECK EMAIL ADDRESS
    --------------------------------------------------- */
    elseif (!filter_var($candidate_email, FILTER_VALIDATE_EMAIL)) {

        $error =
            "Candidate email address is invalid.";
    }


    /* ---------------------------------------------------
       EVERYTHING IS VALID
    --------------------------------------------------- */
    else {


        /*
        ---------------------------------------------------
        CALL OUR EXISTING PHPMailer FUNCTION

        The function was added to:

        config/mailer.php

        Function:

        sendCandidateEmail()
        ---------------------------------------------------
        */

        $email_sent = sendCandidateEmail(
            $candidate_email,
            $candidate_name,
            $subject,
            $candidate_message,
            $recruiter_name,
            $company_name
        );


        /* ------------------------------------------------
           EMAIL SUCCESS
        ------------------------------------------------ */
        if ($email_sent === true) {

            $message =
                "Email sent successfully to "
                . $candidate_name
                . " at "
                . $candidate_email
                . ".";


            /*
            Clear the form after successful sending.
            */
            $_POST["subject"] = "";

            $_POST["candidate_message"] = "";
        }


        /* ------------------------------------------------
           EMAIL FAILED
        ------------------------------------------------ */
        else {

            /*
            Get the PHPMailer error that was stored
            inside mailer.php.
            */

            $mail_error =
                $_SESSION["candidate_mail_error"]
                ?? "Unknown email error.";


            $error =
                "Email could not be sent. "
                . $mail_error;


            /*
            Remove the temporary error after reading it.
            */
            unset(
                $_SESSION["candidate_mail_error"]
            );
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
        Contact Candidate | Smart Portfolio
    </title>


    <style>

        /* =================================================
           BASIC RESET
        ================================================= */

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }


        /* =================================================
           BODY
        ================================================= */

        body {

            font-family:
                Arial,
                Helvetica,
                sans-serif;

            background:
                #f4f7fb;

            color:
                #1f2937;
        }


        /* =================================================
           TOP HEADER
        ================================================= */

        .header {

            width: 100%;

            background:
                #ffffff;

            border-bottom:
                1px solid #e5e7eb;

            padding:
                18px 40px;

            display:
                flex;

            justify-content:
                space-between;

            align-items:
                center;
        }


        .logo {

            font-size:
                22px;

            font-weight:
                700;

            color:
                #2563eb;
        }


        .recruiter-info {

            font-size:
                14px;

            color:
                #6b7280;
        }


        /* =================================================
           MAIN CONTAINER
        ================================================= */

        .container {

            width:
                92%;

            max-width:
                1100px;

            margin:
                35px auto;
        }


        /* =================================================
           BACK BUTTON
        ================================================= */

        .back-link {

            display:
                inline-block;

            margin-bottom:
                20px;

            text-decoration:
                none;

            color:
                #2563eb;

            font-weight:
                600;
        }


        .back-link:hover {

            text-decoration:
                underline;
        }


        /* =================================================
           PAGE TITLE
        ================================================= */

        .page-title {

            margin-bottom:
                25px;
        }


        .page-title h1 {

            font-size:
                30px;

            margin-bottom:
                8px;
        }


        .page-title p {

            color:
                #6b7280;

            font-size:
                15px;
        }


        /* =================================================
           GRID
        ================================================= */

        .content-grid {

            display:
                grid;

            grid-template-columns:
                330px 1fr;

            gap:
                25px;
        }


        /* =================================================
           CARD
        ================================================= */

        .card {

            background:
                #ffffff;

            border-radius:
                14px;

            padding:
                25px;

            box-shadow:
                0 5px 20px rgba(0, 0, 0, 0.06);

            border:
                1px solid #e5e7eb;
        }


        /* =================================================
           CANDIDATE PROFILE
        ================================================= */

        .candidate-avatar {

            width:
                75px;

            height:
                75px;

            border-radius:
                50%;

            background:
                #2563eb;

            color:
                #ffffff;

            display:
                flex;

            align-items:
                center;

            justify-content:
                center;

            font-size:
                28px;

            font-weight:
                700;

            margin-bottom:
                18px;
        }


        .candidate-card h2 {

            font-size:
                22px;

            margin-bottom:
                8px;
        }


        .candidate-email {

            color:
                #2563eb;

            word-break:
                break-word;

            margin-bottom:
                25px;
        }


        .detail {

            padding:
                14px 0;

            border-bottom:
                1px solid #eeeeee;
        }


        .detail:last-child {

            border-bottom:
                none;
        }


        .detail-label {

            font-size:
                12px;

            color:
                #6b7280;

            margin-bottom:
                5px;

            text-transform:
                uppercase;

            letter-spacing:
                0.5px;
        }


        .detail-value {

            font-size:
                15px;

            font-weight:
                600;
        }


        /* =================================================
           FORM
        ================================================= */

        .form-card h2 {

            margin-bottom:
                8px;
        }


        .form-description {

            color:
                #6b7280;

            font-size:
                14px;

            margin-bottom:
                25px;
        }


        .form-group {

            margin-bottom:
                20px;
        }


        .form-group label {

            display:
                block;

            font-weight:
                600;

            margin-bottom:
                8px;

            font-size:
                14px;
        }


        .form-group input,
        .form-group textarea {

            width:
                100%;

            padding:
                13px 14px;

            border:
                1px solid #d1d5db;

            border-radius:
                8px;

            font-size:
                14px;

            font-family:
                inherit;

            outline:
                none;

            transition:
                0.2s;
        }


        .form-group input:focus,
        .form-group textarea:focus {

            border-color:
                #2563eb;

            box-shadow:
                0 0 0 3px rgba(
                    37,
                    99,
                    235,
                    0.10
                );
        }


        .form-group textarea {

            min-height:
                220px;

            resize:
                vertical;
        }


        /* =================================================
           SEND BUTTON
        ================================================= */

        .send-button {

            width:
                100%;

            padding:
                14px;

            border:
                none;

            border-radius:
                8px;

            background:
                #2563eb;

            color:
                #ffffff;

            font-size:
                15px;

            font-weight:
                700;

            cursor:
                pointer;

            transition:
                0.2s;
        }


        .send-button:hover {

            background:
                #1d4ed8;
        }


        /* =================================================
           SUCCESS MESSAGE
        ================================================= */

        .success-message {

            background:
                #ecfdf5;

            border:
                1px solid #a7f3d0;

            color:
                #047857;

            padding:
                14px;

            border-radius:
                8px;

            margin-bottom:
                20px;

            font-size:
                14px;
        }


        /* =================================================
           ERROR MESSAGE
        ================================================= */

        .error-message {

            background:
                #fef2f2;

            border:
                1px solid #fecaca;

            color:
                #b91c1c;

            padding:
                14px;

            border-radius:
                8px;

            margin-bottom:
                20px;

            font-size:
                14px;

            line-height:
                1.5;
        }


        /* =================================================
           RESPONSIVE DESIGN
        ================================================= */

        @media (max-width: 800px) {

            .content-grid {

                grid-template-columns:
                    1fr;
            }


            .header {

                padding:
                    15px 20px;
            }


            .container {

                width:
                    94%;
            }

        }

    </style>

</head>


<body>


    <!-- =================================================
         HEADER
    ================================================= -->

    <header class="header">

        <div class="logo">
            SMART PORTFOLIO
        </div>


        <div class="recruiter-info">

            Recruiter:

            <strong>

                <?php
                echo e($recruiter_name);
                ?>

            </strong>

        </div>

    </header>



    <!-- =================================================
         MAIN CONTENT
    ================================================= -->

    <main class="container">


        <!-- Back to Applicant Details -->

        <a
            href="applicant.php?id=<?php echo intval($application_id); ?>"
            class="back-link"
        >
            ← Back to Applicant Details
        </a>



        <!-- Page Heading -->

        <div class="page-title">

            <h1>
                Contact Candidate
            </h1>

            <p>
                Send a professional message to the candidate
                regarding their job application.
            </p>

        </div>



        <!-- =================================================
             CONTENT GRID
        ================================================= -->

        <div class="content-grid">


            <!-- =================================================
                 LEFT: CANDIDATE INFORMATION
            ================================================= -->

            <div class="card candidate-card">


                <!-- Candidate Initial -->

                <div class="candidate-avatar">

                    <?php

                    /*
                    Get the first letter of the
                    candidate's name.
                    */

                    echo e(
                        strtoupper(
                            substr(
                                trim($candidate_name),
                                0,
                                1
                            )
                        )
                    );

                    ?>

                </div>


                <!-- Candidate Name -->

                <h2>

                    <?php
                    echo e($candidate_name);
                    ?>

                </h2>


                <!-- Candidate Email -->

                <div class="candidate-email">

                    <?php
                    echo e($candidate_email);
                    ?>

                </div>


                <!-- Applied Job -->

                <div class="detail">

                    <div class="detail-label">
                        Applied For
                    </div>

                    <div class="detail-value">

                        <?php
                        echo e($job_title);
                        ?>

                    </div>

                </div>


                <!-- Company -->

                <div class="detail">

                    <div class="detail-label">
                        Company
                    </div>

                    <div class="detail-value">

                        <?php
                        echo e($company_name);
                        ?>

                    </div>

                </div>


                <!-- Recruiter -->

                <div class="detail">

                    <div class="detail-label">
                        Recruiter
                    </div>

                    <div class="detail-value">

                        <?php
                        echo e($recruiter_name);
                        ?>

                    </div>

                </div>


            </div>



            <!-- =================================================
                 RIGHT: CONTACT FORM
            ================================================= -->

            <div class="card form-card">


                <h2>
                    Write Message
                </h2>


                <p class="form-description">

                    Your email will be sent to:

                    <strong>

                        <?php
                        echo e($candidate_email);
                        ?>

                    </strong>

                </p>



                <!-- =================================================
                     SUCCESS MESSAGE
                ================================================= -->

                <?php if ($message !== ""): ?>

                    <div class="success-message">

                        <?php
                        echo e($message);
                        ?>

                    </div>

                <?php endif; ?>



                <!-- =================================================
                     ERROR MESSAGE
                ================================================= -->

                <?php if ($error !== ""): ?>

                    <div class="error-message">

                        <?php
                        echo e($error);
                        ?>

                    </div>

                <?php endif; ?>



                <!-- =================================================
                     CONTACT FORM
                ================================================= -->

                <form
                    method="POST"
                    action=""
                >


                    <!-- =================================================
                         SUBJECT
                    ================================================= -->

                    <div class="form-group">

                        <label for="subject">
                            Subject
                        </label>

                        <input
                            type="text"
                            id="subject"
                            name="subject"
                            placeholder="Enter email subject"
                            value="<?php
                                echo e(
                                    $_POST["subject"] ?? ""
                                );
                            ?>"
                            required
                        >

                    </div>



                    <!-- =================================================
                         MESSAGE
                    ================================================= -->

                    <div class="form-group">

                        <label for="candidate_message">
                            Message
                        </label>

                        <textarea
                            id="candidate_message"
                            name="candidate_message"
                            placeholder="Write your message to the candidate..."
                            required
                        ><?php
                            echo e(
                                $_POST["candidate_message"] ?? ""
                            );
                        ?></textarea>

                    </div>



                    <!-- =================================================
                         SEND EMAIL BUTTON
                    ================================================= -->

                    <button
                        type="submit"
                        class="send-button"
                    >
                        ✉ Send Email
                    </button>


                </form>

            </div>


        </div>

    </main>


</body>

</html>