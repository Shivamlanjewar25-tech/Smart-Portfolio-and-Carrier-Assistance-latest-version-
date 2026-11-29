<!-- =====================================================
     FOOTER
     ===================================================== -->

<footer class="site-footer">

    <!-- Footer left side. -->
    <div class="footer-left">

        <!-- Display the current year automatically. -->
        © <?php echo date("Y"); ?>

        <!-- Display the project name. -->
        Smart Portfolio & Career Assistant

    </div>


    <!-- Footer right side. -->
    <div class="footer-right">

        <!-- Display project information. -->
        B.Tech Artificial Intelligence Project

    </div>

</footer>


<!-- =====================================================
     CLOSE MAIN CONTENT CONTAINERS
     ===================================================== -->

</main>

</div>


<!-- =====================================================
     SIDEBAR JAVASCRIPT
     ===================================================== -->

<script>

/*
 * Find the sidebar toggle button from the page.
 */
const sidebarToggle =
    document.getElementById("sidebarToggle");


/*
 * Check whether the toggle button exists.
 * This prevents JavaScript errors on pages
 * that do not have the sidebar.
 */
if (sidebarToggle) {


    /*
     * Check the browser's localStorage.
     *
     * localStorage allows us to remember
     * the user's sidebar preference.
     */
    const savedSidebarState =
        localStorage.getItem("sidebarState");


    /*
     * Check whether the saved state is "collapsed".
     */
    if (savedSidebarState === "collapsed") {


        /*
         * Add the collapsed class to the body.
         *
         * CSS will automatically make the
         * sidebar smaller and show only icons.
         */
        document.body.classList.add(
            "sidebar-collapsed"
        );


        /*
         * Change the button tooltip.
         */
        sidebarToggle.title =
            "Expand Sidebar";


    } else {


        /*
         * If there is no saved collapsed state,
         * keep the sidebar expanded.
         */
        document.body.classList.remove(
            "sidebar-collapsed"
        );


        /*
         * Change the button tooltip.
         */
        sidebarToggle.title =
            "Collapse Sidebar";

    }


    /*
     * Listen for a click on the sidebar button.
     */
    sidebarToggle.addEventListener(
        "click",
        function () {


            /*
             * Add or remove the collapsed class.
             */
            document.body.classList.toggle(
                "sidebar-collapsed"
            );


            /*
             * Check the current sidebar state.
             */
            const isCollapsed =
                document.body.classList.contains(
                    "sidebar-collapsed"
                );


            /*
             * If the sidebar is collapsed,
             * save "collapsed" in localStorage.
             */
            if (isCollapsed) {


                localStorage.setItem(
                    "sidebarState",
                    "collapsed"
                );


                /*
                 * Update the tooltip.
                 */
                sidebarToggle.title =
                    "Expand Sidebar";


            } else {


                /*
                 * If the sidebar is expanded,
                 * save "expanded" in localStorage.
                 */
                localStorage.setItem(
                    "sidebarState",
                    "expanded"
                );


                /*
                 * Update the tooltip.
                 */
                sidebarToggle.title =
                    "Collapse Sidebar";

            }


        }
    );

}

</script>


<!-- =====================================================
     CLOSE HTML DOCUMENT
     ===================================================== -->

</body>

</html>