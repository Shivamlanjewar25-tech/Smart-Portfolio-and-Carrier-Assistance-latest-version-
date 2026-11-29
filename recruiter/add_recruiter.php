<?php
// =========================================================
// SMART PORTFOLIO
// RECRUITER - ADD RECRUITER
// =========================================================


// =========================================================
// 1. START SESSION
// =========================================================

session_start();


// =========================================================
// 2. CHECK RECRUITER LOGIN
// =========================================================

// Only an already logged-in recruiter can create
// another recruiter account.
if (!isset($_SESSION["recruiter_id"])) {

    header("Location: ../auth/login.php");
    exit;
}


// =========================================================
// 3. DATABASE CONNECTION
// =========================================================

require_once "../config/database.php";


// =========================================================
// 4. VARIABLES
// =========================================================

$message = "";
$message_type = "";


// =========================================================
// 5. FORM SUBMISSION
// =========================================================

if ($_SERVER["REQUEST_METHOD"] === "POST") {


    // -----------------------------------------------------
    // Get form values
    // -----------------------------------------------------

    $name = trim($_POST["name"] ?? "");

    $email = trim($_POST["email"] ?? "");

    $password = $_POST["password"] ?? "";

    $company_name =
        trim($_POST["company_name"] ?? "");

    $designation =
        trim($_POST["designation"] ?? "");

    $phone =
        trim($_POST["phone"] ?? "");

    $company_website =
        trim($_POST["company_website"] ?? "");


    // -----------------------------------------------------
    // Validate required fields
    // -----------------------------------------------------

    if (
        $name === "" ||
        $email === "" ||
        $password === "" ||
        $company_name === ""
    ) {

        $message =
            "Please fill all required fields.";

        $message_type = "error";

    }


    // -----------------------------------------------------
    // Validate email
    // -----------------------------------------------------

    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $message =
            "Please enter a valid email address.";

        $message_type = "error";

    }


    // -----------------------------------------------------
    // Validate password
    // -----------------------------------------------------

    elseif (strlen($password) < 6) {

        $message =
            "Password must contain at least 6 characters.";

        $message_type = "error";

    }


    // -----------------------------------------------------
    // Check whether email already exists
    // -----------------------------------------------------

    else {

        $check_sql = "
            SELECT id
            FROM recruiters
            WHERE email = ?
            LIMIT 1
        ";

        $check_stmt =
            mysqli_prepare($conn, $check_sql);


        if (!$check_stmt) {

            $message =
                "Database error. Please try again.";

            $message_type = "error";

        } else {


            // Bind email
            mysqli_stmt_bind_param(
                $check_stmt,
                "s",
                $email
            );


            // Execute
            mysqli_stmt_execute(
                $check_stmt
            );


            // Get result
            $check_result =
                mysqli_stmt_get_result(
                    $check_stmt
                );


            // If email already exists
            if (mysqli_num_rows($check_result) > 0) {

                $message =
                    "A recruiter with this email already exists.";

                $message_type = "error";

            } else {


                // =========================================
                // 6. HASH PASSWORD
                // =========================================

                // Never store the actual password directly
                // in the database.
                $hashed_password =
                    password_hash(
                        $password,
                        PASSWORD_DEFAULT
                    );


                // =========================================
                // 7. INSERT NEW RECRUITER
                // =========================================

                $insert_sql = "
                    INSERT INTO recruiters
                    (
                        name,
                        email,
                        password,
                        company_name,
                        designation,
                        phone,
                        company_website
                    )
                    VALUES
                    (?, ?, ?, ?, ?, ?, ?)
                ";


                $insert_stmt =
                    mysqli_prepare(
                        $conn,
                        $insert_sql
                    );


                if (!$insert_stmt) {

                    $message =
                        "Unable to create recruiter account.";

                    $message_type = "error";

                } else {


                    // Bind all seven values.
                    //
                    // s = string
                    // s = string
                    // s = string
                    // s = string
                    // s = string
                    // s = string
                    // s = string

                    mysqli_stmt_bind_param(
                        $insert_stmt,
                        "sssssss",
                        $name,
                        $email,
                        $hashed_password,
                        $company_name,
                        $designation,
                        $phone,
                        $company_website
                    );


                    // Execute insert
                    if (
                        mysqli_stmt_execute(
                            $insert_stmt
                        )
                    ) {

                        $message =
                            "Recruiter account created successfully.";

                        $message_type = "success";


                        // Clear form values after success.
                        $name = "";
                        $email = "";
                        $password = "";
                        $company_name = "";
                        $designation = "";
                        $phone = "";
                        $company_website = "";

                    } else {

                        $message =
                            "Unable to create recruiter account.";

                        $message_type = "error";
                    }


                    mysqli_stmt_close(
                        $insert_stmt
                    );
                }
            }


            mysqli_stmt_close(
                $check_stmt
            );
        }
    }
}


// =========================================================
// 8. GET CURRENT RECRUITER INFORMATION
// =========================================================

$recruiter_name =
    $_SESSION["recruiter_name"] ?? "Recruiter";

$recruiter_company =
    $_SESSION["recruiter_company"] ?? "";


// =========================================================
// 9. SAFE OUTPUT FUNCTION
// =========================================================

function e($value)
{
    return htmlspecialchars(
        $value ?? "",
        ENT_QUOTES,
        "UTF-8"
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
        Add Recruiter | Smart Portfolio
    </title>


    <style>

        /* =====================================================
           RESET
           ===================================================== */

        * {

            box-sizing: border-box;

            margin: 0;

            padding: 0;

        }


        /* =====================================================
           BODY
           ===================================================== */

        body {

            font-family:
                Arial,
                Helvetica,
                sans-serif;

            background: #f4f7fb;

            color: #1f2937;

        }


        /* =====================================================
           HEADER
           ===================================================== */

        .header {

            background: #ffffff;

            border-bottom:
                1px solid #e5e7eb;

            padding:
                18px 35px;

            display: flex;

            justify-content:
                space-between;

            align-items: center;

        }


        .logo {

            font-size: 22px;

            font-weight: 700;

            color: #111827;

        }


        .logo span {

            color: #2563eb;

        }


        .header-right {

            display: flex;

            align-items: center;

            gap: 20px;

        }


        .recruiter-info {

            text-align: right;

        }


        .recruiter-name {

            font-weight: 700;

            color: #111827;

        }


        .recruiter-company {

            font-size: 13px;

            color: #6b7280;

            margin-top: 3px;

        }


        .back-link {

            text-decoration: none;

            color: #2563eb;

            font-weight: 600;

        }


        /* =====================================================
           MAIN
           ===================================================== */

        .container {

            max-width: 850px;

            margin:
                40px auto;

            padding:
                0 20px;

        }


        /* =====================================================
           PAGE HEADER
           ===================================================== */

        .page-header {

            margin-bottom: 25px;

        }


        .page-header h1 {

            font-size: 32px;

            margin-bottom: 8px;

            color: #111827;

        }


        .page-header p {

            color: #6b7280;

            font-size: 15px;

            line-height: 1.6;

        }


        /* =====================================================
           FORM CARD
           ===================================================== */

        .form-card {

            background: #ffffff;

            border-radius: 16px;

            padding: 30px;

            box-shadow:
                0 8px 30px
                rgba(0, 0, 0, 0.06);

        }


        /* =====================================================
           MESSAGE
           ===================================================== */

        .message {

            padding: 14px 16px;

            border-radius: 9px;

            margin-bottom: 22px;

            font-size: 14px;

            font-weight: 600;

        }


        .message.success {

            background: #dcfce7;

            color: #166534;

            border:
                1px solid #bbf7d0;

        }


        .message.error {

            background: #fee2e2;

            color: #991b1b;

            border:
                1px solid #fecaca;

        }


        /* =====================================================
           FORM GRID
           ===================================================== */

        .form-grid {

            display: grid;

            grid-template-columns:
                repeat(2, minmax(0, 1fr));

            gap: 20px;

        }


        .form-group {

            display: flex;

            flex-direction: column;

        }


        .form-group.full {

            grid-column:
                1 / -1;

        }


        /* =====================================================
           LABEL
           ===================================================== */

        label {

            font-size: 14px;

            font-weight: 600;

            margin-bottom: 8px;

            color: #374151;

        }


        .required {

            color: #dc2626;

        }


        /* =====================================================
           INPUT
           ===================================================== */

        input {

            width: 100%;

            padding:
                12px 14px;

            border:
                1px solid #d1d5db;

            border-radius: 8px;

            font-size: 14px;

            outline: none;

            transition:
                border-color 0.2s ease,
                box-shadow 0.2s ease;

        }


        input:focus {

            border-color: #2563eb;

            box-shadow:
                0 0 0 3px
                rgba(37, 99, 235, 0.10);

        }


        /* =====================================================
           HELP TEXT
           ===================================================== */

        .help-text {

            margin-top: 6px;

            font-size: 12px;

            color: #6b7280;

        }


        /* =====================================================
           BUTTON AREA
           ===================================================== */

        .button-area {

            margin-top: 25px;

            padding-top: 20px;

            border-top:
                1px solid #e5e7eb;

            display: flex;

            justify-content:
                flex-end;

            gap: 12px;

        }


        /* =====================================================
           CANCEL BUTTON
           ===================================================== */

        .cancel-button {

            display: inline-block;

            padding:
                12px 20px;

            border:
                1px solid #d1d5db;

            border-radius: 8px;

            text-decoration: none;

            color: #374151;

            font-size: 14px;

            font-weight: 600;

            background: #ffffff;

        }


        .cancel-button:hover {

            background: #f9fafb;

        }


        /* =====================================================
           CREATE BUTTON
           ===================================================== */

        .create-button {

            border: none;

            padding:
                12px 22px;

            border-radius: 8px;

            background: #2563eb;

            color: #ffffff;

            font-size: 14px;

            font-weight: 600;

            cursor: pointer;

        }


        .create-button:hover {

            background: #1d4ed8;

        }


        /* =====================================================
           SECURITY NOTE
           ===================================================== */

        .security-note {

            margin-top: 20px;

            padding: 15px;

            background: #eff6ff;

            border-radius: 9px;

            color: #1e40af;

            font-size: 13px;

            line-height: 1.6;

        }


        /* =====================================================
           RESPONSIVE
           ===================================================== */

        @media (max-width: 700px) {

            .header {

                padding:
                    16px 20px;

            }


            .recruiter-info {

                display: none;

            }


            .form-grid {

                grid-template-columns: 1fr;

            }


            .form-group.full {

                grid-column: auto;

            }


            .container {

                margin-top: 25px;

            }


            .form-card {

                padding: 20px;

            }


            .button-area {

                flex-direction: column;

            }


            .cancel-button,
            .create-button {

                width: 100%;

                text-align: center;

            }

        }

    </style>

</head>


<body>


    <!-- =====================================================
         HEADER
         ===================================================== -->

    <header class="header">


        <div class="logo">

            SMART
            <span>PORTFOLIO</span>

        </div>


        <div class="header-right">


            <div class="recruiter-info">

                <div class="recruiter-name">

                    <?php
                    echo e($recruiter_name);
                    ?>

                </div>

                <div class="recruiter-company">

                    <?php
                    echo e($recruiter_company);
                    ?>

                </div>

            </div>


            <a
                href="dashboard.php"
                class="back-link"
            >

                ← Dashboard

            </a>


        </div>

    </header>



    <!-- =====================================================
         MAIN CONTENT
         ===================================================== -->

    <main class="container">


        <!-- Page heading -->

        <div class="page-header">

            <h1>
                Add Recruiter
            </h1>

            <p>
                Create a new recruiter account for your
                organization. The new recruiter will be able
                to log in using the email and password created
                here.
            </p>

        </div>



        <!-- =================================================
             FORM CARD
             ================================================= -->

        <div class="form-card">


            <!-- =================================================
                 SUCCESS / ERROR MESSAGE
                 ================================================= -->

            <?php if ($message !== ""): ?>

                <div
                    class="message <?php echo e($message_type); ?>"
                >

                    <?php
                    echo e($message);
                    ?>

                </div>

            <?php endif; ?>



            <!-- =================================================
                 RECRUITER FORM
                 ================================================= -->

            <form
                method="POST"
                action=""
            >


                <div class="form-grid">


                    <!-- =========================================
                         NAME
                         ========================================= -->

                    <div class="form-group">

                        <label for="name">

                            Full Name
                            <span class="required">*</span>

                        </label>

                        <input
                            type="text"
                            id="name"
                            name="name"
                            value="<?php echo e($name ?? ''); ?>"
                            placeholder="Enter recruiter name"
                            required
                        >

                    </div>



                    <!-- =========================================
                         EMAIL
                         ========================================= -->

                    <div class="form-group">

                        <label for="email">

                            Email Address
                            <span class="required">*</span>

                        </label>

                        <input
                            type="email"
                            id="email"
                            name="email"
                            value="<?php echo e($email ?? ''); ?>"
                            placeholder="recruiter@example.com"
                            required
                        >

                    </div>



                    <!-- =========================================
                         PASSWORD
                         ========================================= -->

                    <div class="form-group">

                        <label for="password">

                            Password
                            <span class="required">*</span>

                        </label>

                        <input
                            type="password"
                            id="password"
                            name="password"
                            placeholder="Enter password"
                            minlength="6"
                            required
                        >

                        <div class="help-text">

                            Minimum 6 characters.

                        </div>

                    </div>



                    <!-- =========================================
                         COMPANY
                         ========================================= -->

                    <div class="form-group">

                        <label for="company_name">

                            Company Name
                            <span class="required">*</span>

                        </label>

                        <input
                            type="text"
                            id="company_name"
                            name="company_name"
                            value="<?php echo e($company_name ?? ''); ?>"
                            placeholder="Enter company name"
                            required
                        >

                    </div>



                    <!-- =========================================
                         DESIGNATION
                         ========================================= -->

                    <div class="form-group">

                        <label for="designation">

                            Designation

                        </label>

                        <input
                            type="text"
                            id="designation"
                            name="designation"
                            value="<?php echo e($designation ?? ''); ?>"
                            placeholder="e.g. HR Manager"
                        >

                    </div>



                    <!-- =========================================
                         PHONE
                         ========================================= -->

                    <div class="form-group">

                        <label for="phone">

                            Phone Number

                        </label>

                        <input
                            type="text"
                            id="phone"
                            name="phone"
                            value="<?php echo e($phone ?? ''); ?>"
                            placeholder="Enter phone number"
                        >

                    </div>



                    <!-- =========================================
                         COMPANY WEBSITE
                         ========================================= -->

                    <div class="form-group full">

                        <label for="company_website">

                            Company Website

                        </label>

                        <input
                            type="text"
                            id="company_website"
                            name="company_website"
                            value="<?php echo e($company_website ?? ''); ?>"
                            placeholder="https://example.com"
                        >

                    </div>


                </div>



                <!-- =================================================
                     SECURITY NOTE
                     ================================================= -->

                <div class="security-note">

                    🔒 Only logged-in recruiters can access
                    this page. The new recruiter's password
                    is securely hashed before it is stored in
                    the database.

                </div>



                <!-- =================================================
                     BUTTONS
                     ================================================= -->

                <div class="button-area">


                    <a
                        href="dashboard.php"
                        class="cancel-button"
                    >

                        Cancel

                    </a>


                    <button
                        type="submit"
                        class="create-button"
                    >

                        Create Recruiter

                    </button>


                </div>


            </form>


        </div>


    </main>


</body>

</html>