<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// เชื่อมต่อฐานข้อมูล
$conn = mysqli_connect("localhost", "root", "", "araiini");
if (!$conn) die("Connection failed: " . mysqli_connect_error());

// ระบบดึงข้อมูลผู้ใช้งานที่ Login 
$emp_name = 'Guest User';
$emp_position = 'Unknown';
$emp_initial = 'G';

if (isset($_SESSION['employee_id'])) {
    $emp_id = (int)$_SESSION['employee_id'];
    $emp_query = $conn->query("SELECT name, position FROM employees WHERE employee_id = $emp_id");
    if ($emp_query && $emp_query->num_rows > 0) {
        $emp_data = $emp_query->fetch_assoc();
        $emp_name = $emp_data['name'];
        $emp_position = $emp_data['position'];
        $emp_initial = strtoupper(substr($emp_name, 0, 1));
    }
} elseif (isset($_SESSION['username'])) {
    $username = $conn->real_escape_string($_SESSION['username']);
    $emp_query = $conn->query("SELECT name, position FROM employees WHERE name = '$username' OR employee_code = '$username'");
    if ($emp_query && $emp_query->num_rows > 0) {
        $emp_data = $emp_query->fetch_assoc();
        $emp_name = $emp_data['name'];
        $emp_position = $emp_data['position'];
        $emp_initial = strtoupper(substr($emp_name, 0, 1));
    } else {
        $emp_name = $_SESSION['username'];
        $emp_initial = strtoupper(substr($emp_name, 0, 1));
    }
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Araii Ni</title>
    <style>
        /* CSS โครงสร้างหลัก (ใช้ได้กับทุกหน้า) */
        * { margin:0; padding:0; box-sizing:border-box; font-family:'Segoe UI',sans-serif; }
        body { background:#f4f5f7; padding-bottom:80px; overflow-x:hidden; }
        .wrapper { padding:25px; max-width:1400px; margin:0 auto; }
        
        /* Top Navbar */
        .top-nav { display:flex; justify-content:space-between; align-items:center; padding:10px 25px; background:white; box-shadow:0 2px 10px rgba(0,0,0,0.05); position:sticky; top:0; z-index:100; }
        .logo { display:flex; align-items:center; text-decoration:none; }
        .logo img { height:50px; width:auto; object-fit:contain; }
        .user-profile { display:flex; align-items:center; gap:12px; }
        .user-info { text-align:right; }
        .user-name { font-size:14px; font-weight:700; color:#333; }
        .user-role { font-size:12px; color:#888; display:block; }
        .avatar { width:42px; height:42px; border-radius:50%; background:#e6f2ff; color:#007BFF; display:flex; align-items:center; justify-content:center; font-size:18px; font-weight:bold; }
        
        /* Sidebar Menu */
        .sidebar-overlay { position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.4); backdrop-filter:blur(3px); display:none; z-index:2000; }
        .sidebar { position:fixed; top:0; left:-300px; width:300px; height:100%; background:white; z-index:2001; transition:0.3s ease-in-out; padding:30px 20px; box-shadow:5px 0 20px rgba(0,0,0,0.1); display:flex; flex-direction:column; }
        .sidebar.active { left:0; }
        .sidebar-header { margin-bottom:25px; padding-bottom:15px; border-bottom:1px solid #eee; text-align:center; }
        .sidebar-header img { height:60px; object-fit:contain; }
        .sidebar-menu { display:flex; flex-direction:column; gap:8px; flex:1; }
        .menu-link { display:flex; align-items:center; padding:14px 18px; text-decoration:none; color:#444; border-radius:12px; transition:0.2s; font-weight:600; font-size:15px; }
        .menu-link:hover { background:#f4f5f7; color:#007BFF; }

        /* Bottom Nav */
        .bottom-nav { position:fixed; bottom:0; left:0; right:0; height:70px; background:white; display:flex; justify-content:space-around; align-items:center; box-shadow:0 -4px 15px rgba(0,0,0,0.08); z-index:1000; }
        .nav-item { display:flex; flex-direction:column; align-items:center; justify-content:center; text-decoration:none; color:#8e8e93; font-size:14px; font-weight:600; background:none; border:none; cursor:pointer; transition:0.2s; width:33%; height:100%; }
        .nav-item.active, .nav-item:hover { color:#007BFF; }
        .nav-item .icon { font-size:24px; margin-bottom:2px; }
    </style>
</head>
<body>

    <nav class="top-nav">
        <a href="product.php" class="logo">
            <img src="pic/logo.jpg" alt="araii ni" onerror="this.src='https://placehold.co/150x50/eef0f4/999999?text=Logo';">
        </a>
        <div class="user-profile">
            <div class="user-info">
                <div class="user-name"><?php echo htmlspecialchars($emp_name); ?></div>
                <span class="user-role"><?php echo htmlspecialchars($emp_position); ?></span>
            </div>
            <div class="avatar"><?php echo $emp_initial; ?></div>
        </div>
    </nav>

    <div class="sidebar-overlay" id="sidebarOverlay" onclick="toggleSidebar()"></div>
    <aside class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <img src="pic/logo.jpg" alt="araii ni" onerror="this.src='https://placehold.co/150x50/eef0f4/999999?text=Logo';">
        </div>
        <div class="sidebar-menu">
            <a href="product.php" class="menu-link">Product (Main page)</a>
            <a href="list_product.php" class="menu-link">Product Manage</a>
            <a href="customer.php" class="menu-link">Customer</a>
            <a href="employee.php" class="menu-link">Employee</a>
            <a href="stock.php" class="menu-link">Stock</a>
            <a href="list_order.php" class="menu-link">Sale Order</a>
            <div style="flex: 1;"></div>
            <a href="logout.php" class="menu-link" style="color: #ff3b30; background: #fff1f0; margin-top: 15px;">Logout</a>
        </div>
    </aside>