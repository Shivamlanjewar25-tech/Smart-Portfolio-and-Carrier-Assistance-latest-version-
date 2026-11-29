<?php

// =========================================================
// SMART PORTFOLIO & CAREER ASSISTANT
// SIDEBAR
// =========================================================


// =========================================================
// GET CURRENT PAGE
// =========================================================

// Get the current PHP file name.
$current_page = basename($_SERVER["PHP_SELF"]);


// =========================================================
// CHECK RESUME PAGE
// =========================================================

// Check whether the current page belongs to Resume section.
$is_resume_page =
    $current_page === "create_resume.php" ||
    $current_page === "my_resumes.php" ||
    $current_page === "resume_preview.php" ||
    $current_page === "edit_resume.php" ||
    $current_page === "my_resumes.php";

?>

<!-- =========================================================
     SIDEBAR
     ========================================================= -->

<aside class="sidebar" id="sidebar">


    <!-- =====================================================
         SIDEBAR TOGGLE BUTTON
         ===================================================== -->

    <button
        type="button"
        class="spca-sidebar-toggle"
        id="sidebarToggle"
        aria-label="Toggle sidebar"
        aria-expanded="true"
    >

        <span
            class="spca-toggle-icon"
            aria-hidden="true"
        >☰</span>

    </button>


    <!-- =====================================================
         BRAND
         ===================================================== -->

    <div class="brand">

        <div class="brand-logo">
            SPCA
        </div>

        <div class="brand-name">
            Smart Portfolio

            <span>
                & Career Assistant
            </span>
        </div>

    </div>


    <!-- =====================================================
         MAIN MENU
         ===================================================== -->

    <div class="nav-title">
        MAIN MENU
    </div>


    <!-- =====================================================
         DASHBOARD
         ===================================================== -->

    <a
        href="dashboard.php"
        class="nav-item <?php echo ($current_page === 'dashboard.php') ? 'active' : ''; ?>"
    >

        <span class="nav-icon">
            ⌂
        </span>

        <span class="nav-text">
            Dashboard
        </span>

    </a>


    <!-- =====================================================
         PORTFOLIO
         ===================================================== -->

    <a
        href="portfolio.php"
        class="nav-item <?php echo ($current_page === 'portfolio.php') ? 'active' : ''; ?>"
    >

        <span class="nav-icon">
            ◉
        </span>

        <span class="nav-text">
            Portfolio
        </span>

    </a>


    <!-- =====================================================
         RESUME MENU
         ===================================================== -->

    <div
        class="resume-menu <?php echo $is_resume_page ? 'resume-open' : ''; ?>"
    >

        <!-- Resume main button -->

        <button
            type="button"
            class="nav-item resume-toggle"
            id="resumeToggle"
            aria-expanded="<?php echo $is_resume_page ? 'true' : 'false'; ?>"
        >

            <span class="nav-icon">
                📄
            </span>

            <span class="nav-text">
                Resume
            </span>

            <span
                class="resume-arrow"
                id="resumeArrow"
            >
                ›
            </span>

        </button>


        <!-- =================================================
             RESUME SUBMENU
             ================================================= -->

        <div
            class="resume-submenu"
            id="resumeSubmenu"
        >

            <!-- Create Resume -->

            <a
                href="resume/create_resume.php"
                class="submenu-item <?php echo ($current_page === 'create_resume.php') ? 'submenu-active' : ''; ?>"
            >

                <span class="submenu-icon">
                    +
                </span>

                <span class="submenu-text">
                    Create Resume
                </span>

            </a>


            <!-- My Resumes -->

            <a
                href="resume/my_resumes.php"
                class="submenu-item <?php echo ($current_page === 'my_resumes.php') ? 'submenu-active' : ''; ?>"
            >

                <span class="submenu-icon">
                    ▣
                </span>

                <span class="submenu-text">
                    My Resumes
                </span>

            </a>


            <!-- Upload Resume -->

            <a
                href="upload/resume_upload.php"
                class="submenu-item <?php echo ($current_page === 'resume_upload.php') ? 'submenu-active' : ''; ?>"
            >

                <span class="submenu-icon">
                    ↑
                </span>

                <span class="submenu-text">
                    Upload Resume
                </span>

            </a>

        </div>

    </div>


    <!-- =====================================================
         RESUME ANALYZER
         ===================================================== -->

    <a
        href="resume_analyzer.php"
        class="nav-item <?php echo ($current_page === 'resume_analyzer.php') ? 'active' : ''; ?>"
    >

        <span class="nav-icon">
            ◈
        </span>

        <span class="nav-text">
            Resume Analyzer
        </span>

    </a>


    <!-- =====================================================
         ATS SCORE
         ===================================================== -->

    <a
        href="ats_score.php"
        class="nav-item <?php echo ($current_page === 'ats_score.php') ? 'active' : ''; ?>"
    >

        <span class="nav-icon">
            ★
        </span>

        <span class="nav-text">
            ATS Score
        </span>

    </a>


    <!-- =====================================================
         JOBS
         ===================================================== -->

    <a
        href="jobs/index.php"
        class="nav-item <?php echo ($current_page === 'index.php' && strpos($_SERVER["PHP_SELF"], "/jobs/") !== false) ? 'active' : ''; ?>"
    >

        <span class="nav-icon">
            💼
        </span>

        <span class="nav-text">
            Jobs
        </span>

    </a>


    <!-- =================================================
         MOCK INTERVIEW
         ================================================= -->

    <a
        href="mock_interview/index.php"
        class="nav-item"
    >

        <span class="nav-icon">
            🎤
        </span>

        <span class="nav-text">
            Mock Interview
        </span>

    </a>


    <!-- =====================================================
         ACCOUNT
         ===================================================== -->

    <div class="nav-title account-title">
        ACCOUNT
    </div>


    <!-- =====================================================
         MY PROFILE
         ===================================================== -->

    <a
        href="profile/profile.php"
        class="nav-item <?php echo ($current_page === 'profile.php') ? 'active' : ''; ?>"
    >

        <span class="nav-icon">
            ○
        </span>

        <span class="nav-text">
            My Profile
        </span>

    </a>


    <!-- =====================================================
         LOGOUT
         ===================================================== -->

    <div class="sidebar-bottom">

        <a
            href="auth/logout.php"
            class="nav-item logout-item"
        >

            <span class="nav-icon">
                ↪
            </span>

            <span class="nav-text">
                Logout
            </span>

        </a>

    </div>

</aside>


<!-- =========================================================
     SIDEBAR CSS
     ========================================================= -->

<style>

/* =========================================================
   SIDEBAR VARIABLES
   ========================================================= */

:root {

    --spca-sidebar-width: 265px;

    --spca-collapsed-width: 76px;

}


/* =========================================================
   SIDEBAR TRANSITION
   ========================================================= */

.sidebar {

    transition:
        width 0.25s ease,
        min-width 0.25s ease,
        max-width 0.25s ease,
        transform 0.25s ease !important;

}


/* =========================================================
   MAIN CONTENT TRANSITION
   ========================================================= */

.main-content {

    transition:
        margin-left 0.25s ease,
        width 0.25s ease !important;

}


/* =========================================================
   TOGGLE BUTTON
   ========================================================= */

.spca-sidebar-toggle {

    position: fixed;

    top: 145px;

    left: var(--spca-sidebar-width);

    transform: translateX(-50%);

    width: 36px;

    height: 36px;

    padding: 0;

    border: 2px solid #ffffff;

    border-radius: 50%;

    background: linear-gradient(
        135deg,
        #6d28d9,
        #8b5cf6
    );

    color: #ffffff;

    display: flex;

    align-items: center;

    justify-content: center;

    cursor: pointer;

    z-index: 2147483647;

    box-shadow:
        0 4px 14px
        rgba(76, 29, 149, 0.30);

    transition:
        left 0.25s ease,
        transform 0.2s ease,
        box-shadow 0.2s ease;

}


/* =========================================================
   TOGGLE ICON
   ========================================================= */

.spca-toggle-icon {

    display: block;

    font-size: 19px;

    line-height: 1;

    font-weight: 700;

    pointer-events: none;

}


/* =========================================================
   TOGGLE HOVER
   ========================================================= */

.spca-sidebar-toggle:hover {

    transform:
        translateX(-50%)
        scale(1.08);

    box-shadow:
        0 6px 18px
        rgba(76, 29, 149, 0.40);

}


/* =========================================================
   COLLAPSED SIDEBAR
   ========================================================= */

body.spca-sidebar-collapsed .sidebar {

    width:
        var(--spca-collapsed-width) !important;

    min-width:
        var(--spca-collapsed-width) !important;

    max-width:
        var(--spca-collapsed-width) !important;

}


/* =========================================================
   COLLAPSED MAIN CONTENT
   ========================================================= */

body.spca-sidebar-collapsed .main-content {

    margin-left:
        var(--spca-collapsed-width) !important;

    width:
        calc(
            100% -
            var(--spca-collapsed-width)
        ) !important;

}


/* =========================================================
   MOVE TOGGLE
   ========================================================= */

body.spca-sidebar-collapsed
.spca-sidebar-toggle {

    left:
        var(--spca-collapsed-width);

}


/* =========================================================
   HIDE BRAND TEXT
   ========================================================= */

body.spca-sidebar-collapsed
.sidebar .brand-name,

body.spca-sidebar-collapsed
.sidebar .brand-subtitle,

body.spca-sidebar-collapsed
.sidebar .nav-title {

    display: none !important;

}


/* =========================================================
   HIDE NAVIGATION TEXT
   ========================================================= */

body.spca-sidebar-collapsed
.sidebar .nav-item {

    font-size: 0 !important;

    justify-content: center !important;

    padding-left: 8px !important;

    padding-right: 8px !important;

    gap: 0 !important;

}


/* =========================================================
   KEEP ICONS
   ========================================================= */

body.spca-sidebar-collapsed
.sidebar .nav-icon {

    display: inline-flex !important;

    font-size: 15px !important;

    margin: 0 !important;

}


/* =========================================================
   CENTER BRAND
   ========================================================= */

body.spca-sidebar-collapsed
.sidebar .brand {

    justify-content: center !important;

    padding-left: 0 !important;

    padding-right: 0 !important;

}


/* =========================================================
   CENTER BOTTOM
   ========================================================= */

body.spca-sidebar-collapsed
.sidebar .sidebar-bottom {

    left: 10px !important;

    right: 10px !important;

}


/* =========================================================
   TABLET
   ========================================================= */

@media (min-width: 701px) and (max-width: 1000px) {

    :root {

        --spca-sidebar-width: 205px;

    }

}


/* =========================================================
   MOBILE
   ========================================================= */

@media (max-width: 700px) {

    .spca-sidebar-toggle {

        display: none !important;

    }

}

</style>


<!-- =========================================================
     SIDEBAR JAVASCRIPT
     ========================================================= -->

<script>

/*
=============================================================
SMART PORTFOLIO SIDEBAR
ROBUST TOGGLE SCRIPT
=============================================================
*/

(function () {

    /*
    ---------------------------------------------------------
    TOGGLE SIDEBAR FUNCTION
    ---------------------------------------------------------
    */

    function toggleSidebar(event) {

        /*
        Stop the click from affecting another element.
        */

        if (event) {

            event.preventDefault();

            event.stopPropagation();

        }


        /*
        Add/remove collapsed class from BODY.
        */

        const isCollapsed =
            document.body.classList.toggle(
                "spca-sidebar-collapsed"
            );


        /*
        Save the state in browser storage.
        */

        try {

            localStorage.setItem(
                "spcaSidebarCollapsed",
                isCollapsed ? "true" : "false"
            );

        } catch (error) {

            // Ignore storage errors.

        }


        /*
        Find toggle button.
        */

        const button =
            document.getElementById(
                "sidebarToggle"
            );


        /*
        Update accessibility attribute.
        */

        if (button) {

            button.setAttribute(
                "aria-expanded",
                isCollapsed ? "false" : "true"
            );

        }

    }


    /*
    ---------------------------------------------------------
    RESUME MENU FUNCTION
    ---------------------------------------------------------
    */

    function toggleResume(event) {

        if (event) {

            event.preventDefault();

            event.stopPropagation();

        }


        const resumeMenu =
            document.querySelector(
                ".resume-menu"
            );


        const resumeToggle =
            document.getElementById(
                "resumeToggle"
            );


        const resumeArrow =
            document.getElementById(
                "resumeArrow"
            );


        if (
            !resumeMenu ||
            !resumeToggle
        ) {

            return;

        }


        /*
        Open/close Resume menu.
        */

        resumeMenu.classList.toggle(
            "resume-open"
        );


        /*
        Check current state.
        */

        const isOpen =
            resumeMenu.classList.contains(
                "resume-open"
            );


        /*
        Update accessibility.
        */

        resumeToggle.setAttribute(
            "aria-expanded",
            isOpen ? "true" : "false"
        );


        /*
        Rotate arrow.
        */

        if (resumeArrow) {

            resumeArrow.style.transform =
                isOpen
                    ? "rotate(90deg)"
                    : "rotate(0deg)";

        }

    }


    /*
    ---------------------------------------------------------
    EVENT DELEGATION
    ---------------------------------------------------------

    Instead of attaching the click directly to the button,
    we listen on the document.

    This makes the toggle work even when sidebar.php
    is included dynamically or more than once.
    ---------------------------------------------------------
    */

    document.addEventListener(
        "click",
        function (event) {

            /*
            Check sidebar toggle.
            */

            const sidebarButton =
                event.target.closest(
                    "#sidebarToggle"
                );


            if (sidebarButton) {

                toggleSidebar(event);

                return;

            }


            /*
            Check Resume button.
            */

            const resumeButton =
                event.target.closest(
                    "#resumeToggle"
                );


            if (resumeButton) {

                toggleResume(event);

                return;

            }

        },
        true
    );


    /*
    ---------------------------------------------------------
    RESTORE SAVED SIDEBAR STATE
    ---------------------------------------------------------
    */

    function restoreSidebar() {

        let savedState = null;


        try {

            savedState =
                localStorage.getItem(
                    "spcaSidebarCollapsed"
                );

        } catch (error) {

            savedState = null;

        }


        /*
        Restore collapsed state.
        */

        if (savedState === "true") {

            document.body.classList.add(
                "spca-sidebar-collapsed"
            );

        } else {

            document.body.classList.remove(
                "spca-sidebar-collapsed"
            );

        }


        /*
        Update button accessibility.
        */

        const button =
            document.getElementById(
                "sidebarToggle"
            );


        if (button) {

            button.setAttribute(
                "aria-expanded",
                savedState === "true"
                    ? "false"
                    : "true"
            );

        }

    }


    /*
    ---------------------------------------------------------
    INITIALIZE
    ---------------------------------------------------------
    */

    if (
        document.readyState === "loading"
    ) {

        document.addEventListener(
            "DOMContentLoaded",
            restoreSidebar
        );

    } else {

        restoreSidebar();

    }

})();

</script>