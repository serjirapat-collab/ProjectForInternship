<nav class="bottom-nav">
        <button class="nav-item" onclick="toggleSidebar()">
            <div class="icon">☰</div>
        </button>
        
        <a href="manager_dashboard.php" class="nav-item <?php echo (basename($_SERVER['PHP_SELF']) == 'dashboard.php') ? 'active' : ''; ?>">
            <div class="icon"></div>
            <span>Dashboard</span>
        </a>
    </nav>

    <script>
        // โค้ดเปิดปิดเมนูด้านซ้าย
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            const overlay = document.getElementById('sidebarOverlay');
            if (sidebar.classList.contains('active')) {
                sidebar.classList.remove('active');
                overlay.style.display = 'none';
            } else {
                sidebar.classList.add('active');
                overlay.style.display = 'block';
            }
        }
    </script>
</body>
</html>