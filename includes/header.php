<?php

// =========================================================
// COMMON HEADER
// =========================================================

// Get the page title from the page that includes this file.
$page_title = $page_title ?? "Smart Portfolio & Career Assistant";


// =========================================================
// DETERMINE CURRENT PAGE
// =========================================================

// Check if the current page is the Create Resume page.
$is_create_resume = ($page_title === "Create Resume");


// =========================================================
// DETERMINE BASE PATH
// =========================================================

// If the page is inside the resume folder,
// we need to go one level up to reach CSS files.
if ($is_create_resume) {

    // Move from /resume/ back to /SmartPortfolio/.
    $base_path = "../";

} else {

    // Dashboard pages are directly inside SmartPortfolio.
    $base_path = "";

}

?>

<!DOCTYPE html>

<html lang="en">

<head>

    <!-- Set character encoding. -->
    <meta charset="UTF-8">

    <!-- Make the website responsive. -->
    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <!-- Set browser tab title. -->
    <title>
        <?php echo htmlspecialchars($page_title); ?>
    </title>


    <!-- =====================================================
         GOOGLE FONT
         ===================================================== -->

    <!-- Connect to Google Fonts. -->
    <link
        rel="preconnect"
        href="https://fonts.googleapis.com"
    >

    <!-- Connect to Google Fonts static server. -->
    <link
        rel="preconnect"
        href="https://fonts.gstatic.com"
        crossorigin
    >

    <!-- Load Inter font. -->
    <link
        href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap"
        rel="stylesheet"
    >


    <!-- =====================================================
         COMMON CSS FILES
         ===================================================== -->

    <!-- Common website CSS. -->
    <link
        rel="stylesheet"
        href="<?php echo $base_path; ?>css/common.css"
    >

    <!-- Sidebar CSS. -->
    <link
        rel="stylesheet"
        href="<?php echo $base_path; ?>css/sidebar.css"
    >

    <!-- Dashboard CSS. -->
    <link
        rel="stylesheet"
        href="<?php echo $base_path; ?>css/dashboard.css"
    >

    <!-- Footer CSS. -->
    <link
        rel="stylesheet"
        href="<?php echo $base_path; ?>css/footer.css"
    >


    <?php if ($is_create_resume) { ?>

        <!-- Create Resume specific CSS. -->
        <link
            rel="stylesheet"
            href="<?php echo $base_path; ?>resume/create_resume.css"
        >

    <?php } ?>

</head>


<!-- =========================================================
     BODY
     ========================================================= -->

<body class="<?php echo $is_create_resume ? 'create-resume-page' : ''; ?>">


<?php if (!$is_create_resume) { ?>

    <!-- =====================================================
         SIDEBAR TOGGLE BUTTON
         ===================================================== -->

    <!--
        The toggle button is shown on dashboard pages.
        It is NOT shown on Create Resume.
    -->
    <button
        type="button"
        id="sidebarToggle"
        class="sidebar-toggle"
        aria-label="Toggle sidebar"
        title="Toggle Sidebar"
    >

        <!-- Sidebar menu icon. -->
        ☰

    </button>

<?php } ?>