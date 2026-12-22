<?php
// เริ่มประมวลผลก่อนเรียก header
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include("config.php");

$conn = mysqli_connect("localhost", "root", "", "araiini");
if (!$conn) die("Connection failed: " . mysqli_connect_error());

// คอมเมนต์ไว้เผื่อทดสอบระบบ หากใช้งานจริงสามารถเอาคอมเมนต์ออกได้
/*
if(!isset($_SESSION['position']) || $_SESSION['position'] != "Manager"){
    header("Location: login.php");
    exit();
}
*/

// 1. คำนวณยอดขายรวม
$sales_query = mysqli_query($conn, "SELECT SUM(total_after_discount) as total_sales FROM sale_orders");
$sales_data = mysqli_fetch_assoc($sales_query);
$total_sales = $sales_data['total_sales'] ?? 0;

// 2. คำนวณต้นทุนรวม (ถ้ามีคอลัมน์ cost ใน products)
// ใส่เงื่อนไขดักจับเผื่อกรณีฐานข้อมูลยังไม่มีคอลัมน์ cost ระบบจะได้ไม่ Error
$cost_query = mysqli_query($conn, "
    SELECT SUM(p.cost * sod.quantity) as total_cost 
    FROM sale_order_details sod 
    JOIN products p ON sod.product_id = p.product_id
");
if($cost_query){
    $cost_data = mysqli_fetch_assoc($cost_query);
    $total_cost = $cost_data['total_cost'] ?? 0;
} else {
    $total_cost = 0; // fallback กรณีไม่มีคอลัมน์ cost
}

// 3. กำไรสุทธิ
$total_profit = $total_sales - $total_cost;
$profit_margin = ($total_sales > 0) ? ($total_profit / $total_sales) * 100 : 0;

// 4. จำนวนออเดอร์
$order_count_query = mysqli_query($conn, "SELECT COUNT(*) as count FROM sale_orders");
$order_count = mysqli_fetch_assoc($order_count_query)['count'];

// โหลด Header ของ Manager (มี Navbar และ Sidebar)
require_once "manager_header.php";
?>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<style>
    /* CSS เฉพาะหน้า Dashboard ปรับให้เข้ากับธีมน้ำเงิน */
    :root {
        --primary: #007BFF;
        --primary-dark: #002855;
        --success: #10b981;
        --dark: #1e293b;
        --light: #f8fafc;
    }

    .header-flex {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 30px;
    }

    .header-flex h2 {
        color: var(--primary-dark);
        margin: 0;
        font-size: 24px;
    }

    /* Stats Cards */
    .stats-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
        gap: 25px;
        margin-bottom: 35px;
    }

    .stat-card {
        background: white;
        padding: 25px;
        border-radius: 20px;
        box-shadow: 0 4px 20px rgba(0,0,0,0.04);
        transition: 0.3s;
        border: 1px solid #f1f5f9;
    }
    .stat-card:hover { transform: translateY(-5px); border-color: var(--primary); }

    .label { font-size: 13px; font-weight: 700; color: #64748b; text-transform: uppercase; letter-spacing: 0.5px; }
    .value { font-size: 30px; font-weight: 800; margin: 8px 0; display: block; color: var(--primary-dark); }
    .trend { font-size: 13px; font-weight: 600; display: flex; align-items: center; gap: 5px; }
    .trend-up { color: var(--success); }

    /* Content Sections */
    .card {
        background: white;
        border-radius: 20px;
        box-shadow: 0 4px 20px rgba(0,0,0,0.04);
        padding: 25px;
    }

    .card-title { font-size: 18px; font-weight: 700; margin-bottom: 20px; display: flex; justify-content: space-between; color: var(--primary-dark); }

    /* Table */
    table { width: 100%; border-collapse: collapse; margin-top: 10px; }
    th { text-align: left; padding: 12px 15px; font-size: 12px; color: #94a3b8; text-transform: uppercase; border-bottom: 1px solid #f1f5f9; }
    td { padding: 15px; border-bottom: 1px solid #f1f5f9; font-size: 14px; }
    .cus-name { font-weight: 600; color: var(--dark); }
    .badge-ref { background: #e6f2ff; color: var(--primary); padding: 5px 10px; border-radius: 8px; font-size: 12px; font-weight: 700; }
</style>

<div class="wrapper">
    <div class="header-flex">
        <div>
            <h2>Executive Dashboard</h2>
            <p style="color: #64748b; margin: 5px 0 0;">ภาพรวมยอดขายและข้อมูลเชิงลึก</p>
        </div>
        <div style="text-align: right; color: var(--primary);">
            <span style="font-weight: 600;"><?= date('D, d M Y') ?></span>
        </div>
    </div>

    <div class="stats-grid">
        <div class="stat-card">
            <span class="label">Total Revenue</span>
            <span class="value">฿<?= number_format($total_sales, 2) ?></span>
            <div class="trend trend-up">● รายได้สะสม</div>
        </div>

        <div class="stat-card">
            <span class="label">Net Profit</span>
            <span class="value" style="color: var(--success);">฿<?= number_format($total_profit, 2) ?></span>
            <div class="trend trend-up">Margin: <?= number_format($profit_margin, 1) ?>%</div>
        </div>

        <div class="stat-card">
            <span class="label">Active Orders</span>
            <span class="value" style="color: var(--primary);"><?= number_format($order_count) ?></span>
            <div class="trend" style="color: #64748b;">รายการขายที่เกิดขึ้น</div>
        </div>
    </div>

    <div class="card" style="overflow-x: auto;">
        <div class="card-title">
            <span>Recent Transactions</span>
            <a href="manager_list_order.php" style="font-size: 13px; color: var(--primary); text-decoration: none;">View All</a>
        </div>
        <table>
            <thead>
                <tr>
                    <th>Ref ID</th>
                    <th>Customer Name</th>
                    <th>Date</th>
                    <th style="text-align: right;">Total Amount</th>
                </tr>
            </thead>
            <tbody>
                <?php
                // แก้ไข SQL โดยการ JOIN กับตาราง customers เพื่อเอาชื่อมาแสดง
                $recent_query = mysqli_query($conn, "
                    SELECT s.*, c.key_contact_name 
                    FROM sale_orders s
                    LEFT JOIN customers c ON s.customer_id = c.customer_id
                    ORDER BY s.order_date DESC 
                    LIMIT 8
                ");
                if(mysqli_num_rows($recent_query) > 0){
                    while($row = mysqli_fetch_assoc($recent_query)){
                ?>
                <tr>
                    <td><span class="badge-ref"><?= $row['reference_id'] ?></span></td>
                    <td>
                        <span class="cus-name">
                            <?= $row['key_contact_name'] ? htmlspecialchars($row['key_contact_name']) : '<span style="color:#94a3b8">Walk-in Customer</span>' ?>
                        </span>
                    </td>
                    <td style="color: #64748b;"><?= date('d/m/Y H:i', strtotime($row['order_date'])) ?></td>
                    <td style="text-align: right; font-weight: 700; color: var(--primary-dark);">฿<?= number_format($row['total_after_discount'], 2) ?></td>
                </tr>
                <?php 
                    }
                } else {
                    echo '<tr><td colspan="4" style="text-align:center; padding: 20px; color:#999;">ยังไม่มีประวัติการขาย</td></tr>';
                }
                ?>
            </tbody>
        </table>
    </div>
</div>

<?php
// โหลด Footer ของ Manager (มี Bottom Nav และเมนู)
require_once "manager_footer.php";
?>