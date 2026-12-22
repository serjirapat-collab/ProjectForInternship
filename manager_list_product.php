<?php
// เริ่มประมวลผลก่อนดึง Header
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include("config.php");

// คอมเมนต์ไว้เผื่อเปิดใช้งานระบบเช็คสิทธิ์
/*
if(!isset($_SESSION['position']) || $_SESSION['position'] != "Manager"){
    header("Location: login.php");
    exit();
}
*/

// ================= LOAD PRODUCTS =================
// เรียงลำดับตาม ID ของสินค้า
$sql = "SELECT * FROM products ORDER BY product_id ASC";
$result = mysqli_query($conn, $sql);

// โหลด Header ของ Manager
require_once "manager_header.php";
?>

<style>
    /* CSS ปรับให้เข้ากับธีมหลัก */
    .card-table {
        background: white;
        border-radius: 15px;
        box-shadow: 0 10px 25px rgba(0,0,0,0.05);
        overflow: hidden;
        margin-bottom: 30px;
    }
    table {
        width: 100%;
        border-collapse: collapse;
    }
    th {
        background: #002855;
        color: white;
        padding: 15px;
        text-align: center;
        font-size: 14px;
        font-weight: 600;
    }
    td {
        padding: 15px 20px;
        border-bottom: 1px solid #f1f5f9;
        text-align: center;
        vertical-align: middle;
        color: #475569;
        font-size: 14px;
    }
    tr:last-child td { border-bottom: none; }
    tr:hover { background: #f8fafc; }

    /* --- Status Toggle Style (Read Only - ธีมสีน้ำเงิน) --- */
    .status-container {
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 4px;
    }
    .status-switch {
        position: relative;
        display: inline-block;
        width: 44px;
        height: 22px;
        cursor: default; /* ให้รู้ว่ากดไม่ได้ */
    }
    .status-switch input { opacity: 0; width: 0; height: 0; }
    .slider {
        position: absolute;
        inset: 0;
        background-color: #cbd5e1;
        transition: .3s;
        border-radius: 20px;
    }
    .slider:before {
        position: absolute;
        content: "";
        height: 16px; width: 16px;
        left: 3px; bottom: 3px;
        background-color: white;
        transition: .3s;
        border-radius: 50%;
        box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    }
    input:checked + .slider { background-color: #007BFF; } /* เปลี่ยนเป็นสีน้ำเงินตามธีม */
    input:checked + .slider:before { transform: translateX(22px); }
    .status-label-text { font-size: 11px; font-weight: 700; color: #94a3b8; }

    /* ตกแต่งตัวเลขให้ดูอ่านง่าย */
    .qty-badge {
        background: #f1f5f9;
        color: #1e293b;
        padding: 5px 12px;
        border-radius: 8px;
        font-weight: 600;
    }
</style>

<div class="wrapper">
    <h2 style="color: #002855; margin-bottom: 20px;">รายการสินค้า (Product List - View Only)</h2>

    <div class="card-table" style="overflow-x: auto;">
        <table>
            <thead>
                <tr>
                    <th width="100">Status</th>
                    <th width="100">ID</th>
                    <th style="text-align: left;">ชื่อสินค้า / รายละเอียด (Description)</th>
                    <th>Price</th>
                    <th>Quantity</th>
                </tr>
            </thead>
            <tbody>
                <?php while($row = mysqli_fetch_assoc($result)){ ?>
                <tr>
                    <td>
                        <div class="status-container">
                            <label class="status-switch">
                                <input type="checkbox" <?= $row['status'] == 'Active' ? 'checked' : '' ?> disabled>
                                <span class="slider"></span>
                            </label>
                            <span class="status-label-text"><?= $row['status'] ?></span>
                        </div>
                    </td>
                    <td style="font-weight: bold; color: #1e293b;"><?= $row['product_id'] ?></td>
                    <td style="text-align: left; font-weight: 500; color: #002855;"><?= htmlspecialchars($row['description']) ?></td>
                    <td style="font-weight: bold; color: #007BFF;">฿<?= number_format($row['selling_price'], 2) ?></td>
                    <td>
                        <span class="qty-badge"><?= $row['amount'] ?></span>
                    </td>
                </tr>
                <?php } ?>

                <?php if(mysqli_num_rows($result) == 0): ?>
                <tr>
                    <td colspan="5" style="padding: 30px; color: #999;">ยังไม่มีข้อมูลสินค้าในระบบ</td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php
// โหลด Footer ของ Manager
require_once "manager_footer.php";
?>