<?php
// admin/includes/footer.php
?>
        </main> <!-- End Main Content Area -->
    </div> <!-- End Mobile Header & Content -->
</div> <!-- End Min-h-screen -->

<script>
document.addEventListener('DOMContentLoaded', function() {
    const menuToggle = document.getElementById('menu-toggle');
    const sidebar = document.getElementById('admin-sidebar');
    const mainContent = document.querySelector('main');

    if (menuToggle) {
        menuToggle.addEventListener('click', () => {
            sidebar.classList.toggle('-translate-x-full');
        });

        // Optional: Close sidebar when clicking main content on mobile
        mainContent.addEventListener('click', () => {
            if (!sidebar.classList.contains('-translate-x-full')) {
                sidebar.classList.add('-translate-x-full');
            }
        });
    }
});
</script>
</body>
</html>
