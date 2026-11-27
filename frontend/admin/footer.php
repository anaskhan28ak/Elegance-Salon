    </div> <!-- End main-content -->
</div> <!-- End admin-wrapper -->

<!-- Scripts -->
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
$(document).ready(function() {
    // Auto-close sidebar on mobile when clicking a link
    $('.sidebar .nav-item a').on('click', function() {
        if (window.innerWidth < 992) {
            closeSidebar();
        }
    });

    // Refresh badge counts
    function updateBadges() {
        $.ajax({
            url: '../../backend/api/admin-stats.php',
            type: 'GET',
            success: function(data) {
                try {
                    let stats = typeof data === 'string' ? JSON.parse(data) : data;
                    $('.nav-item a .badge').each(function() {
                        let parent = $(this).closest('a');
                        if (parent.attr('href') === 'appointments.php') {
                            $(this).text(stats.pending || 0);
                            if (stats.pending > 0) $(this).show();
                            else $(this).hide();
                        }
                        if (parent.attr('href') === 'inventory.php') {
                            $(this).text(stats.low_stock || 0);
                            if (stats.low_stock > 0) $(this).show();
                            else $(this).hide();
                        }
                    });
                } catch(e) {}
            }
        });
    }
    updateBadges();
});
</script>
</body>
</html>
