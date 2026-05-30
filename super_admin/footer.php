    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    function toggleSaSidebar() {
        document.getElementById('saSidebar').classList.toggle('open');
        document.getElementById('saSidebarOverlay').classList.toggle('active');
    }
    document.addEventListener('click', function(e) {
        if (window.innerWidth <= 768) {
            var sidebar = document.getElementById('saSidebar');
            var toggle = document.querySelector('.sa-sidebar-toggle');
            if (!sidebar.contains(e.target) && !toggle.contains(e.target)) {
                sidebar.classList.remove('open');
                document.getElementById('saSidebarOverlay').classList.remove('active');
            }
        }
    });
    </script>
</body>
</html>
