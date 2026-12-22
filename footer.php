<nav class="bottom-nav">
        <button class="nav-item" onclick="toggleSidebar()">
            <div class="icon">☰</div>
            <span></span>
        </button>
        <a href="product.php" class="nav-item <?php echo (basename($_SERVER['PHP_SELF']) == 'product.php') ? 'active' : ''; ?>">
            <div class="icon"></div>
            <span>Products</span>
        </a>
        <a href="bill.php" class="nav-item <?php echo (basename($_SERVER['PHP_SELF']) == 'bill.php') ? 'active' : ''; ?>">
            <div class="icon"></div>
            <span>Bill</span>
        </a>
    </nav>

    <script>
        // โค้ดสำหรับเปิดปิด Sidebar Menu (ใช้ร่วมกันทุกหน้า)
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