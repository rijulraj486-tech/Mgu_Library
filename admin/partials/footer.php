<?php
// admin/partials/footer.php
// This is the bottom part of every admin page. It closes the HTML structure.
?>
            </div> <!-- Closes the container-fluid from header.php -->
        </div> <!-- Closes page-content-wrapper from header.php -->
    </div> <!-- Closes wrapper from header.php -->

    <!-- JavaScript files -->
    <script src="../js/vendor/jquery-2.2.4.min.js"></script>
    <script src="../js/vendor/bootstrap.min.js"></script>
</body>
</html>
<?php
if (ob_get_level()) {
    ob_end_flush();
}
?>
