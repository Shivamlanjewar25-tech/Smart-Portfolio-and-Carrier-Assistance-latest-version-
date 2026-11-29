<?php
/* =========================================================
   RECRUITER - APPLICANT DETAILS PAGE
   File: recruiter/applicant.php

   PURPOSE:
   ---------------------------------------------------------
   This page displays complete details of a candidate who
   applied for a recruiter's job.

   FEATURES:
   ---------------------------------------------------------
   1. Applicant information
   2. Job information
   3. Exact resume selected by student
   4. View Resume
   5. Download Resume
   6. Resume Analyzer
   7. ATS Score
   8. Contact Candidate
   9. Shortlist Candidate
========================================================= */


/* =========================================================
   1. START SESSION
========================================================= */

session_start();


/* =========================================================
   2. CHECK RECRUITER LOGIN
========================================================= */

if (!isset($_SESSION["recruiter_id"])) {

    header("Location: ../auth/login.php");
    exit;
}


/* =========================================================
   3. DATABASE CONNECTION
========================================================= */

require_once "../config/database.php";


/* =========================================================
   4. RECRUITER INFORMATION
========================================================= */

$recruiter_id =
    intval($_SESSION["recruiter_id"]);

$recruiter_name =
    $_SESSION["recruiter_name"] ?? "Recruiter";

$recruiter_company =
    $_SESSION["recruiter_company"] ?? "";


/* =========================================================
   5. GET APPLICATION ID
=========================================================

   Example:

   applicant.php?id=15

   Here 15 is the application ID.
========================================================= */

$application_id =
    intval($_GET["id"] ?? 0);


/* =========================================================
   6. CHECK APPLICATION ID
========================================================= */

if ($application_id <= 0) {

    die("Invalid application ID.");
}


/* =========================================================
   7. SAFE HTML FUNCTION
========================================================= */

function e($value)
{
    return htmlspecialchars(
        (string)$value,
        ENT_QUOTES,
        "UTF-8"
    );
}


/* =========================================================
   8. MESSAGE VARIABLES
========================================================= */

$message = "";
$error = "";


/* =========================================================
   9. HANDLE SHORTLIST ACTION
========================================================= */

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $action =
        $_POST["action"] ?? "";


    /* -----------------------------------------------------
       SHORTLIST CANDIDATE
    ----------------------------------------------------- */

    if ($action === "shortlist") {

        $update_sql = "

            UPDATE applications

            INNER JOIN jobs
                ON applications.job_id = jobs.id

            SET applications.status = 'Shortlisted'

            WHERE applications.id = ?
              AND jobs.recruiter_id = ?

        ";


        $update_stmt =
            $conn->prepare($update_sql);


        if (!$update_stmt) {

            $error =
                "Unable to prepare shortlist request.";

        } else {

            $update_stmt->bind_param(
                "ii",
                $application_id,
                $recruiter_id
            );


            if ($update_stmt->execute()) {

                if (
                    $update_stmt->affected_rows > 0
                ) {

                    $message =
                        "Candidate has been shortlisted successfully.";

                } else {

                    $message =
                        "Candidate is already shortlisted or no change was required.";
                }

            } else {

                $error =
                    "Unable to shortlist candidate.";
            }


            $update_stmt->close();
        }
    }
}


/* =========================================================
   10. GET APPLICATION + APPLICANT + JOB
========================================================= */

$sql = "

    SELECT

        /* Application information */

        applications.id AS application_id,
        applications.user_id,
        applications.job_id,

        /* Exact resume selected by student */

        applications.resume_type,
        applications.resume_id,

        applications.status,
        applications.applied_at,


        /* Applicant information */

        users.name AS applicant_name,
        users.email AS applicant_email,


        /* Job information */

        jobs.job_title,
        jobs.company_name,
        jobs.description AS job_description,
        jobs.required_skills,
        jobs.location

    FROM applications


    /* Connect application with applicant */

    INNER JOIN users
        ON applications.user_id = users.id


    /* Connect application with job */

    INNER JOIN jobs
        ON applications.job_id = jobs.id


    /* Security:
       recruiter can only see applications
       belonging to their own jobs */

    WHERE applications.id = ?
      AND jobs.recruiter_id = ?

    LIMIT 1

";


/* =========================================================
   11. PREPARE APPLICATION QUERY
========================================================= */

$stmt =
    $conn->prepare($sql);


if (!$stmt) {

    die(
        "Database query error: " .
        $conn->error
    );
}


/* =========================================================
   12. BIND PARAMETERS
========================================================= */

$stmt->bind_param(
    "ii",
    $application_id,
    $recruiter_id
);


/* =========================================================
   13. EXECUTE QUERY
========================================================= */

$stmt->execute();


/* =========================================================
   14. GET RESULT
========================================================= */

$result =
    $stmt->get_result();


/* =========================================================
   15. CHECK APPLICATION
========================================================= */

if ($result->num_rows === 0) {

    $stmt->close();

    die(
        "Applicant not found or you do not have permission to view this application."
    );
}


/* =========================================================
   16. STORE APPLICATION DATA
========================================================= */

$application =
    $result->fetch_assoc();


/* =========================================================
   17. CLOSE STATEMENT
========================================================= */

$stmt->close();


/* =========================================================
   18. RESUME VARIABLE
========================================================= */

$resume = null;


/* =========================================================
   19. GET SELECTED RESUME TYPE
========================================================= */

$selected_resume_type =
    $application["resume_type"] ?? "";


/* =========================================================
   20. GET SELECTED RESUME ID
========================================================= */

$selected_resume_id =
    intval(
        $application["resume_id"] ?? 0
    );


/* =========================================================
   21. UPLOADED RESUME
========================================================= */

if (
    $selected_resume_type === "uploaded"
    &&
    $selected_resume_id > 0
) {

    $resume_sql = "

        SELECT

            id,
            file_name,
            stored_file_name,
            file_type,
            file_size,
            uploaded_at

        FROM uploaded_resumes

        WHERE id = ?
          AND user_id = ?

        LIMIT 1

    ";


    $resume_stmt =
        $conn->prepare($resume_sql);


    if ($resume_stmt) {

        $resume_stmt->bind_param(
            "ii",
            $selected_resume_id,
            $application["user_id"]
        );


        $resume_stmt->execute();


        $resume_result =
            $resume_stmt->get_result();


        if (
            $resume_result->num_rows > 0
        ) {

            $resume =
                $resume_result->fetch_assoc();


            $resume["selected_type"] =
                "uploaded";
        }


        $resume_stmt->close();
    }
}


/* =========================================================
   22. CREATED / WEB RESUME
========================================================= */

elseif (
    $selected_resume_type === "created"
    &&
    $selected_resume_id > 0
) {

    $resume_sql = "

        SELECT

            id,
            resume_type,
            headline,
            summary,
            skills,
            education,
            experience,
            projects,
            certifications,
            phone,
            location,
            linkedin,
            github,
            portfolio_url,
            file_path,
            original_filename,
            created_at

        FROM resumes

        WHERE id = ?
          AND user_id = ?
          AND resume_type = 'created'

        LIMIT 1

    ";


    $resume_stmt =
        $conn->prepare($resume_sql);


    if ($resume_stmt) {

        $resume_stmt->bind_param(
            "ii",
            $selected_resume_id,
            $application["user_id"]
        );


        $resume_stmt->execute();


        $resume_result =
            $resume_stmt->get_result();


        if (
            $resume_result->num_rows > 0
        ) {

            $resume =
                $resume_result->fetch_assoc();


            $resume["selected_type"] =
                "created";
        }


        $resume_stmt->close();
    }
}


/* =========================================================
   23. IF RESUME IS NOT AVAILABLE
========================================================= */

else {

    $resume = null;
}

?>


<!DOCTYPE html>

<html lang="en">

<head>

    <!-- Character encoding -->

    <meta charset="UTF-8">


    <!-- Responsive design -->

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >


    <!-- Page title -->

    <title>
        Applicant Details | Smart Portfolio
    </title>


    <style>

        /* =================================================
           BASIC RESET
        ================================================= */

        * {

            margin: 0;
            padding: 0;
            box-sizing: border-box;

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
                #222;

        }


        /* =================================================
           MAIN CONTAINER
        ================================================= */

        .container {

            width: 92%;

            max-width: 1100px;

            margin: 40px auto;

        }


        /* =================================================
           HEADER
        ================================================= */

        .header {

            background: white;

            padding: 25px;

            border-radius: 12px;

            margin-bottom: 20px;

            box-shadow:
                0 4px 15px
                rgba(0,0,0,0.08);

        }


        .header h1 {

            margin-bottom: 8px;

        }


        .header p {

            color: #666;

        }


        /* =================================================
           SUCCESS MESSAGE
        ================================================= */

        .success {

            background:
                #e8f7ee;

            color:
                #1b6b3a;

            padding:
                14px;

            border-radius:
                8px;

            margin-bottom:
                20px;

        }


        /* =================================================
           ERROR MESSAGE
        ================================================= */

        .error {

            background:
                #fdeaea;

            color:
                #a12626;

            padding:
                14px;

            border-radius:
                8px;

            margin-bottom:
                20px;

        }


        /* =================================================
           CARD
        ================================================= */

        .card {

            background:
                #ffffff;

            padding:
                25px;

            border-radius:
                12px;

            margin-bottom:
                20px;

            box-shadow:
                0 4px 15px
                rgba(0,0,0,0.08);

        }


        .card h2 {

            margin-bottom:
                20px;

            color:
                #222;

        }


        /* =================================================
           INFORMATION ROW
        ================================================= */

        .info-row {

            display:
                flex;

            padding:
                12px 0;

            border-bottom:
                1px solid #eeeeee;

        }


        .info-row:last-child {

            border-bottom:
                none;

        }


        .label {

            width:
                220px;

            font-weight:
                bold;

            color:
                #555;

        }


        .value {

            flex:
                1;

            color:
                #222;

        }


        /* =================================================
           STATUS
        ================================================= */

        .status {

            display:
                inline-block;

            padding:
                7px 13px;

            border-radius:
                20px;

            font-size:
                13px;

            font-weight:
                bold;

        }


        .status-pending {

            background:
                #fff4cc;

            color:
                #8a6800;

        }


        .status-reviewed {

            background:
                #e5f0ff;

            color:
                #245da8;

        }


        .status-shortlisted {

            background:
                #e5f8eb;

            color:
                #1d753d;

        }


        .status-rejected {

            background:
                #ffe5e5;

            color:
                #a52323;

        }


        /* =================================================
           BUTTON CONTAINER
        ================================================= */

        .buttons {

            display:
                flex;

            flex-wrap:
                wrap;

            gap:
                12px;

            margin-top:
                20px;

        }


        /* =================================================
           COMMON BUTTON
        ================================================= */

        .btn {

            display:
                inline-block;

            padding:
                11px 18px;

            border-radius:
                7px;

            text-decoration:
                none;

            border:
                none;

            cursor:
                pointer;

            font-size:
                14px;

            font-weight:
                bold;

            transition:
                0.2s;

        }


        /* =================================================
           PRIMARY BUTTON
        ================================================= */

        .btn-primary {

            background:
                #2563eb;

            color:
                white;

        }


        /* =================================================
           SECONDARY BUTTON
        ================================================= */

        .btn-secondary {

            background:
                #64748b;

            color:
                white;

        }


        /* =================================================
           SUCCESS BUTTON
        ================================================= */

        .btn-success {

            background:
                #16a34a;

            color:
                white;

        }


        /* =================================================
           ATS BUTTON
        ================================================= */

        .btn-ats {

            background:
                #7c3aed;

            color:
                white;

        }


        /* =================================================
           WARNING BUTTON
        ================================================= */

        .btn-warning {

            background:
                #f59e0b;

            color:
                white;

        }


        /* =================================================
           DARK BUTTON
        ================================================= */

        .btn-dark {

            background:
                #1f2937;

            color:
                white;

        }


        /* =================================================
           BUTTON HOVER
        ================================================= */

        .btn:hover {

            opacity:
                0.88;

            transform:
                translateY(-1px);

        }


        /* =================================================
           MOBILE RESPONSIVE
        ================================================= */

        @media (max-width: 700px) {

            .info-row {

                flex-direction:
                    column;

                gap:
                    5px;

            }


            .label {

                width:
                    100%;

            }


            .container {

                width:
                    95%;

            }

        }

    </style>

</head>


<body>


<div class="container">


    <!-- =================================================
         PAGE HEADER
    ================================================= -->

    <div class="header">

        <h1>
            Applicant Details
        </h1>

        <p>
            View candidate information and manage the application.
        </p>

    </div>


    <!-- =================================================
         SUCCESS MESSAGE
    ================================================= -->

    <?php if ($message !== ""): ?>

        <div class="success">

            <?php echo e($message); ?>

        </div>

    <?php endif; ?>


    <!-- =================================================
         ERROR MESSAGE
    ================================================= -->

    <?php if ($error !== ""): ?>

        <div class="error">

            <?php echo e($error); ?>

        </div>

    <?php endif; ?>


    <!-- =================================================
         APPLICANT INFORMATION
    ================================================= -->

    <div class="card">

        <h2>
            👤 Applicant Information
        </h2>


        <div class="info-row">

            <div class="label">
                Name
            </div>

            <div class="value">

                <?php

                echo e(
                    $application["applicant_name"]
                );

                ?>

            </div>

        </div>


        <div class="info-row">

            <div class="label">
                Email
            </div>

            <div class="value">

                <?php

                echo e(
                    $application["applicant_email"]
                );

                ?>

            </div>

        </div>


        <div class="info-row">

            <div class="label">
                Application Status
            </div>

            <div class="value">

                <?php

                $status =
                    $application["status"];


                $status_class =
                    strtolower($status);

                ?>

                <span
                    class="status status-<?php echo e($status_class); ?>"
                >

                    <?php

                    echo e($status);

                    ?>

                </span>

            </div>

        </div>


        <div class="info-row">

            <div class="label">
                Applied At
            </div>

            <div class="value">

                <?php

                echo e(
                    $application["applied_at"]
                );

                ?>

            </div>

        </div>

    </div>


    <!-- =================================================
         JOB INFORMATION
    ================================================= -->

    <div class="card">

        <h2>
            💼 Job Information
        </h2>


        <div class="info-row">

            <div class="label">
                Job Title
            </div>

            <div class="value">

                <?php

                echo e(
                    $application["job_title"]
                );

                ?>

            </div>

        </div>


        <div class="info-row">

            <div class="label">
                Company
            </div>

            <div class="value">

                <?php

                echo e(
                    $application["company_name"]
                );

                ?>

            </div>

        </div>


        <div class="info-row">

            <div class="label">
                Location
            </div>

            <div class="value">

                <?php

                echo e(
                    $application["location"]
                );

                ?>

            </div>

        </div>


        <div class="info-row">

            <div class="label">
                Required Skills
            </div>

            <div class="value">

                <?php

                echo nl2br(
                    e(
                        $application["required_skills"]
                    )
                );

                ?>

            </div>

        </div>


        <div class="info-row">

            <div class="label">
                Job Description
            </div>

            <div class="value">

                <?php

                echo nl2br(
                    e(
                        $application["job_description"]
                    )
                );

                ?>

            </div>

        </div>

    </div>


    <!-- =================================================
         SUBMITTED RESUME
    ================================================= -->

    <div class="card">

        <h2>
            📄 Submitted Resume
        </h2>


        <?php if ($resume): ?>


            <!-- =========================================
                 RESUME TYPE
            ========================================== -->

            <div class="info-row">

                <div class="label">
                    Resume Type
                </div>

                <div class="value">


                    <?php if (
                        $resume["selected_type"]
                        ===
                        "uploaded"
                    ): ?>

                        📄 Uploaded Resume

                    <?php else: ?>

                        🌐 Web Resume / Resume Builder

                    <?php endif; ?>


                </div>

            </div>


            <!-- =================================================
                 UPLOADED RESUME
            ================================================== -->

            <?php if (
                $resume["selected_type"]
                ===
                "uploaded"
            ): ?>


                <div class="info-row">

                    <div class="label">
                        File Name
                    </div>

                    <div class="value">

                        <?php

                        echo e(
                            $resume["file_name"]
                        );

                        ?>

                    </div>

                </div>


                <div class="info-row">

                    <div class="label">
                        File Type
                    </div>

                    <div class="value">

                        <?php

                        echo e(
                            $resume["file_type"]
                        );

                        ?>

                    </div>

                </div>


                <div class="info-row">

                    <div class="label">
                        File Size
                    </div>

                    <div class="value">

                        <?php

                        $size_kb =
                            $resume["file_size"]
                            / 1024;

                        echo number_format(
                            $size_kb,
                            2
                        )
                        . " KB";

                        ?>

                    </div>

                </div>


                <div class="info-row">

                    <div class="label">
                        Uploaded At
                    </div>

                    <div class="value">

                        <?php

                        echo e(
                            $resume["uploaded_at"]
                        );

                        ?>

                    </div>

                </div>


                <!-- =================================================
                     RESUME ACTION BUTTONS
                ================================================== -->

                <div class="buttons">


                    <!-- VIEW RESUME -->

                    <a
                        href="view_resume.php?id=<?php echo intval($resume["id"]); ?>"
                        target="_blank"
                        class="btn btn-primary"
                    >

                        👁 View Resume

                    </a>


                    <!-- DOWNLOAD -->

                    <a
                        href="view_resume.php?id=<?php echo intval($resume["id"]); ?>&download=1"
                        class="btn btn-secondary"
                    >

                        ⬇ Download

                    </a>


                    <!-- RESUME ANALYZER -->

                    <a
                        href="resume_analyzer.php?application_id=<?php echo intval($application_id); ?>"
                        class="btn btn-success"
                    >

                        📊 Resume Analyzer

                    </a>


                    <!-- ATS SCORE -->

                    <a
                        href="ats_score.php?application_id=<?php echo intval($application_id); ?>"
                        class="btn btn-ats"
                    >

                        🎯 ATS Score

                    </a>


                </div>


            <?php else: ?>


                <!-- =================================================
                     WEB / CREATED RESUME
                ================================================== -->


                <div class="info-row">

                    <div class="label">
                        Resume Title
                    </div>

                    <div class="value">

                        <?php

                        if (
                            !empty(
                                $resume["headline"]
                            )
                        ) {

                            echo e(
                                $resume["headline"]
                            );

                        } else {

                            echo "My Web Resume";

                        }

                        ?>

                    </div>

                </div>


                <?php if (
                    !empty(
                        $resume["summary"]
                    )
                ): ?>

                    <div class="info-row">

                        <div class="label">
                            Summary
                        </div>

                        <div class="value">

                            <?php

                            echo nl2br(
                                e(
                                    $resume["summary"]
                                )
                            );

                            ?>

                        </div>

                    </div>

                <?php endif; ?>


                <?php if (
                    !empty(
                        $resume["skills"]
                    )
                ): ?>

                    <div class="info-row">

                        <div class="label">
                            Skills
                        </div>

                        <div class="value">

                            <?php

                            echo nl2br(
                                e(
                                    $resume["skills"]
                                )
                            );

                            ?>

                        </div>

                    </div>

                <?php endif; ?>


                <?php if (
                    !empty(
                        $resume["education"]
                    )
                ): ?>

                    <div class="info-row">

                        <div class="label">
                            Education
                        </div>

                        <div class="value">

                            <?php

                            echo nl2br(
                                e(
                                    $resume["education"]
                                )
                            );

                            ?>

                        </div>

                    </div>

                <?php endif; ?>


                <?php if (
                    !empty(
                        $resume["experience"]
                    )
                ): ?>

                    <div class="info-row">

                        <div class="label">
                            Experience
                        </div>

                        <div class="value">

                            <?php

                            echo nl2br(
                                e(
                                    $resume["experience"]
                                )
                            );

                            ?>

                        </div>

                    </div>

                <?php endif; ?>


                <?php if (
                    !empty(
                        $resume["projects"]
                    )
                ): ?>

                    <div class="info-row">

                        <div class="label">
                            Projects
                        </div>

                        <div class="value">

                            <?php

                            echo nl2br(
                                e(
                                    $resume["projects"]
                                )
                            );

                            ?>

                        </div>

                    </div>

                <?php endif; ?>


                <?php if (
                    !empty(
                        $resume["certifications"]
                    )
                ): ?>

                    <div class="info-row">

                        <div class="label">
                            Certifications
                        </div>

                        <div class="value">

                            <?php

                            echo nl2br(
                                e(
                                    $resume["certifications"]
                                )
                            );

                            ?>

                        </div>

                    </div>

                <?php endif; ?>


                <?php if (
                    !empty(
                        $resume["phone"]
                    )
                ): ?>

                    <div class="info-row">

                        <div class="label">
                            Phone
                        </div>

                        <div class="value">

                            <?php

                            echo e(
                                $resume["phone"]
                            );

                            ?>

                        </div>

                    </div>

                <?php endif; ?>


                <?php if (
                    !empty(
                        $resume["location"]
                    )
                ): ?>

                    <div class="info-row">

                        <div class="label">
                            Location
                        </div>

                        <div class="value">

                            <?php

                            echo e(
                                $resume["location"]
                            );

                            ?>

                        </div>

                    </div>

                <?php endif; ?>


                <?php if (
                    !empty(
                        $resume["linkedin"]
                    )
                ): ?>

                    <div class="info-row">

                        <div class="label">
                            LinkedIn
                        </div>

                        <div class="value">

                            <?php

                            echo e(
                                $resume["linkedin"]
                            );

                            ?>

                        </div>

                    </div>

                <?php endif; ?>


                <?php if (
                    !empty(
                        $resume["github"]
                    )
                ): ?>

                    <div class="info-row">

                        <div class="label">
                            GitHub
                        </div>

                        <div class="value">

                            <?php

                            echo e(
                                $resume["github"]
                            );

                            ?>

                        </div>

                    </div>

                <?php endif; ?>


                <?php if (
                    !empty(
                        $resume["portfolio_url"]
                    )
                ): ?>

                    <div class="info-row">

                        <div class="label">
                            Portfolio
                        </div>

                        <div class="value">

                            <?php

                            echo e(
                                $resume["portfolio_url"]
                            );

                            ?>

                        </div>

                    </div>

                <?php endif; ?>


                <div class="info-row">

                    <div class="label">
                        Created At
                    </div>

                    <div class="value">

                        <?php

                        echo e(
                            $resume["created_at"]
                        );

                        ?>

                    </div>

                </div>


                <!-- =================================================
                     WEB RESUME ACTION BUTTONS
                ================================================== -->

                <div class="buttons">


                    <!-- RESUME ANALYZER -->

                    <a
                        href="resume_analyzer.php?application_id=<?php echo intval($application_id); ?>"
                        class="btn btn-success"
                    >

                        📊 Resume Analyzer

                    </a>


                    <!-- ATS SCORE -->

                    <a
                        href="ats_score.php?application_id=<?php echo intval($application_id); ?>"
                        class="btn btn-ats"
                    >

                        🎯 ATS Score

                    </a>


                </div>


            <?php endif; ?>


        <?php else: ?>


            <!-- =================================================
                 NO RESUME
            ================================================== -->

            <p>

                The resume selected for this application
                could not be found.

            </p>


            <!-- Still show ATS button because the ATS page
                 can handle the application and display
                 an appropriate message. -->

            <div class="buttons">

                <a
                    href="ats_score.php?application_id=<?php echo intval($application_id); ?>"
                    class="btn btn-ats"
                >

                    🎯 ATS Score

                </a>

            </div>


        <?php endif; ?>

    </div>


    <!-- =================================================
         CANDIDATE ACTIONS
    ================================================= -->

    <div class="card">

        <h2>
            ⚙️ Candidate Actions
        </h2>


        <div class="buttons">


            <!-- =================================================
                 CONTACT CANDIDATE
            ================================================= -->

            <a
                href="contact_candidate.php?id=<?php echo intval($application_id); ?>"
                class="btn btn-primary"
            >

                ✉️ Contact Candidate

            </a>


            <!-- =================================================
                 ATS SCORE
                 
                 Main ATS button also available here so recruiter
                 does not need to scroll back to the resume.
            ================================================= -->

            <a
                href="ats_score.php?application_id=<?php echo intval($application_id); ?>"
                class="btn btn-ats"
            >

                🎯 Check ATS Score

            </a>


            <!-- =================================================
                 SHORTLIST
            ================================================= -->

            <?php if (
                $application["status"]
                !==
                "Shortlisted"
            ): ?>

                <form method="POST">

                    <input
                        type="hidden"
                        name="action"
                        value="shortlist"
                    >


                    <button
                        type="submit"
                        class="btn btn-success"
                    >

                        ⭐ Shortlist Candidate

                    </button>

                </form>

            <?php else: ?>

                <span
                    class="btn btn-warning"
                >

                    ✓ Already Shortlisted

                </span>

            <?php endif; ?>


            <!-- =================================================
                 BACK TO APPLICATIONS
            ================================================== -->

            <a
                href="applications.php"
                class="btn btn-dark"
            >

                ← Back to Applications

            </a>


        </div>

    </div>


</div>


</body>

</html>