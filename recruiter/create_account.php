<?php
// =========================================================
// RECRUITER ACCOUNT CREATOR
// This file is used only to create the first recruiter account.
// After creating the account successfully, DELETE this file.
// =========================================================

require_once "../config/database.php";

// ---------------------------------------------------------
// Default values shown in the form
// ---------------------------------------------------------
$name = "Recruiter";
$email = "recruiter@gmail.com";
$company = "ABC Technologies";
$designation = "HR Manager";

$message = "";
$message_type = "";

// ---------------------------------------------------------
// When the form is submitted
// ---------------------------------------------------------
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // Get values entered by the user
    $name = trim($_POST["name"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";
    $company = trim($_POST["company_name"] ?? "");
    $designation = trim($_POST["designation"] ?? "");

    // -----------------------------------------------------
    // Basic validation
    // -----------------------------------------------------
    if (
        empty($name) ||
        empty($email) ||
        empty($password) ||
        empty($company)
    ) {
        $message = "Please fill all required fields.";
        $message_type = "error";
    }

    // Check email format
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = "Please enter a valid email address.";
        $message_type = "error";
    }

    // Password length
    elseif (strlen($password) < 6) {
        $message = "Password must contain at least 6 characters.";
        $message_type = "error";
    }

    else {

        // -------------------------------------------------
        // Check whether this recruiter email already exists
        // -------------------------------------------------
        $check_sql = "
            SELECT id
            FROM recruiters
            WHERE email = ?
            LIMIT 1
        ";

        $check_stmt = $conn->prepare($check_sql);

        if ($check_stmt) {

            $check_stmt->bind_param("s", $email);
            $check_stmt->execute();

            $check_result = $check_stmt->get_result();

            // If email already exists
            if ($check_result->num_rows > 0) {

                $message = "A recruiter account with this email already exists.";
                $message_type = "error";

            } else {

                // -----------------------------------------
                // IMPORTANT:
                // Never store the password as plain text.
                // password_hash() securely hashes it.
                // -----------------------------------------
                $hashed_password = password_hash(
                    $password,
                    PASSWORD_DEFAULT
                );

                // -----------------------------------------
                // Insert recruiter into existing table
                // -----------------------------------------
                $insert_sql = "
                    INSERT INTO recruiters
                    (
                        name,
                        email,
                        password,
                        company_name,
                        designation
                    )
                    VALUES (?, ?, ?, ?, ?)
                ";

                $insert_stmt = $conn->prepare($insert_sql);

                if ($insert_stmt) {

                    $insert_stmt->bind_param(
                        "sssss",
                        $name,
                        $email,
                        $hashed_password,
                        $company,
                        $designation
                    );

                    if ($insert_stmt->execute()) {

                        $message = "Recruiter account created successfully!";
                        $message_type = "success";

                    } else {

                        $message = "Unable to create recruiter account.";
                        $message_type = "error";
                    }

                    $insert_stmt->close();

                } else {

                    $message = "Database error while creating account.";
                    $message_type = "error";
                }
            }

            $check_stmt->close();

        } else {

            $message = "Database error while checking email.";
            $message_type = "error";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Create Recruiter Account</title>

    <style>

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: Arial, sans-serif;
            background: #f4f7fb;
            min-height: 100vh;

            display: flex;
            align-items: center;
            justify-content: center;

            padding: 20px;
        }

        .container {
            width: 100%;
            max-width: 500px;

            background: white;

            padding: 35px;

            border-radius: 15px;

            box-shadow:
                0 10px 30px rgba(0,0,0,0.10);
        }

        h1 {
            text-align: center;
            margin-bottom: 10px;
            color: #222;
        }

        .subtitle {
            text-align: center;
            color: #777;
            margin-bottom: 25px;
        }

        .message {
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
            text-align: center;
        }

        .success {
            background: #e8f8ee;
            color: #16733a;
        }

        .error {
            background: #fdeaea;
            color: #b42318;
        }

        label {
            display: block;
            margin-bottom: 7px;
            font-weight: bold;
            color: #333;
        }

        input {
            width: 100%;
            padding: 12px;

            border: 1px solid #ddd;
            border-radius: 8px;

            margin-bottom: 18px;

            font-size: 15px;
        }

        input:focus {
            outline: none;
            border-color: #4f46e5;
        }

        button {
            width: 100%;
            padding: 13px;

            border: none;
            border-radius: 8px;

            background: #4f46e5;
            color: white;

            font-size: 16px;
            font-weight: bold;

            cursor: pointer;
        }

        button:hover {
            background: #4338ca;
        }

        .login-info {
            margin-top: 20px;
            padding: 15px;

            background: #f5f7ff;

            border-radius: 8px;

            font-size: 14px;
            color: #555;
        }

    </style>

</head>

<body>

<div class="container">

    <h1>Create Recruiter Account</h1>

    <p class="subtitle">
        Smart Portfolio & Career Assistant
    </p>

    <?php if (!empty($message)): ?>

        <div class="message <?php echo $message_type; ?>">

            <?php echo htmlspecialchars($message); ?>

        </div>

    <?php endif; ?>


    <form method="POST">

        <label>Recruiter Name</label>

        <input
            type="text"
            name="name"
            value="<?php echo htmlspecialchars($name); ?>"
            required
        >


        <label>Email Address</label>

        <input
            type="email"
            name="email"
            value="<?php echo htmlspecialchars($email); ?>"
            required
        >


        <label>Password</label>

        <input
            type="password"
            name="password"
            placeholder="Enter password"
            required
        >


        <label>Company Name</label>

        <input
            type="text"
            name="company_name"
            value="<?php echo htmlspecialchars($company); ?>"
            required
        >


        <label>Designation</label>

        <input
            type="text"
            name="designation"
            value="<?php echo htmlspecialchars($designation); ?>"
        >


        <button type="submit">
            Create Recruiter Account
        </button>

    </form>


    <div class="login-info">

        <strong>For testing:</strong><br><br>

        Email:
        recruiter@gmail.com

        <br>

        Password:
        recruiter123

        <br><br>

        After creating the account, delete
        <strong>create_account.php</strong>
        for security.

    </div>

</div>

</body>

</html>