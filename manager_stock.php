<?php
// เริ่มประมวลผลก่อนดึง Header
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include("config.php");

$conn = mysqli_connect("localhost", "root", "", "araiini");
if (!$conn) die("Connection failed: " . mysqli_connect_error());

// คอมเมนต์ไว้เผื่อเปิดใช้งานระบบเช็คสิทธิ์
/*
if(!isset($_SESSION['position']) || $_SESSION['position'] != "Manager"){
    echo "<script>alert('Access Denied'); window.location='index.php';</script>";
    exit();
}
*/

/* ================= SEARCH + FILTER ================= */
$search = "";
$filter = "";
$where = "1";

if(isset($_GET['search']) && $_GET['search'] != ""){
    $search = mysqli_real_escape_string($conn, $_GET['search']);
    $where .= " AND description LIKE '%$search%'";
}

if(isset($_GET['filter']) && $_GET['filter'] != ""){
    $filter = $_GET['filter'];

    if($filter == "low"){
        $where .= " AND amount <= reorder_point AND amount > 0";
    }
    elseif($filter == "out"){
        $where .= " AND amount = 0";
    }
}

// ดึงข้อมูลสินค้าเรียงตาม ID
$sql = "SELECT * FROM products WHERE $where ORDER BY product_id ASC";
$result = mysqli_query($conn, $sql);

/* ================= SUMMARY ================= */
$total_products = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM products"));
$low_stock = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM products WHERE amount <= reorder_point AND amount > 0"));
$out_stock = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM products WHERE amount = 0"));

// โหลด Header ของ Manager
require_once "manager_header.php";
?>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<style>
    /* CSS ปรับให้เข้ากับธีมหลัก */
    .dashboard { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 25px; }
    .card-dash { background: white; padding: 25px; border-radius: 15px; text-align: center; box-shadow: 0 4px 15px rgba(0,0,0,0.05); border: 1px solid #eee; }
    
    .card-dash h3 { font-size: 32px; margin-bottom: 5px; color: #002855; }
    .card-dash p { color: #64748b; font-weight: 600; font-size: 14px; }
    
    .dash-low h3 { color: #f59e0b; }
    .dash-out h3 { color: #dc2626; }

    /* ตาราง */
    .card-table { background: white; border-radius: 15px; box-shadow: 0 10px 25px rgba(0,0,0,0.05); overflow: hidden; padding: 0; margin-bottom: 30px;}
    table { width: 100%; border-collapse: collapse; }
    th { background: #002855; color: white; padding: 15px; text-align: center; font-weight: 600; }
    td { padding: 12px 15px; border-bottom: 1px solid #f1f5f9; text-align: center; vertical-align: middle; }
    
    tr.low { background: #fffbeb; }
    tr.out { background: #fef2f2; }
    tr.normal:hover { background: #f8fafc; }

    /* Badge & Button */
    .badge-status { padding: 5px 10px; border-radius: 20px; font-size: 12px; font-weight: bold; }
    .status-normal { background: #e6f2ff; color: #007BFF; }
    .status-low { background: #fef3c7; color: #b45309; }
    .status-out { background: #fee2e2; color: #b91c1c; }

    .search-bar { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
    .btn-search { background: #007BFF; color: white; padding: 10px 20px; border-radius: 8px; text-decoration: none; font-weight: bold; border: none; cursor: pointer; transition: 0.2s; }
    .btn-search:hover { background: #0056b3; }
</style>

<div class="wrapper">
    <div class="search-bar">
        <h2 style="color: #002855;">ภาพรวมสต็อก (Stock Overview)</h2>
        <button onclick="openSearch()" class="btn-search">🔍 ค้นหา / ตัวกรอง</button>
    </div>

    <div class="dashboard">
        <div class="card-dash">
            <h3><?php echo $total_products; ?></h3>
            <p>สินค้าทั้งหมด (Total Products)</p>
        </div>
        <div class="card-dash dash-low">
            <h3><?php echo $low_stock; ?></h3>
            <p>สินค้าใกล้หมด (Low Stock)</p>
        </div>
        <div class="card-dash dash-out">
            <h3><?php echo $out_stock; ?></h3>
            <p>สินค้าหมด (Out of Stock)</p>
        </div>
    </div>

    <div class="card-table" style="overflow-x: auto;">
        <table>
            <thead>
                <tr>
                    <th width="100">ID สินค้า</th>
                    <th style="text-align: left;">ชื่อสินค้า (Name)</th>
                    <th>คงเหลือ (Stock)</th>
                    <th>จุดสั่งซื้อ (Reorder)</th>
                    <th width="150">สถานะ (Status)</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                if (mysqli_num_rows($result) > 0) {
                    while($row = mysqli_fetch_assoc($result)){ 
                        $status = "";
                        $class = "";
                        $badge = "";

                        if($row['amount'] == 0){
                            $status = "หมด (Out of Stock)";
                            $class = "out";
                            $badge = "status-out";
                        } elseif($row['amount'] <= $row['reorder_point']) {
                            $status = "ใกล้หมด (Low Stock)";
                            $class = "low";
                            $badge = "status-low";
                        } else {
                            $status = "ปกติ (Normal)";
                            $class = "normal";
                            $badge = "status-normal";
                        }
                ?>
                <tr class="<?php echo $class; ?>">
                    <td style="font-weight: bold; color: #1e293b;"><?php echo $row['product_id']; ?></td>
                    <td style="text-align: left; font-weight: 500;"><?php echo htmlspecialchars($row['description']); ?></td>
                    <td style="font-size: 16px; font-weight: bold;"><?php echo $row['amount']; ?></td>
                    <td style="color: #64748b;"><?php echo $row['reorder_point']; ?></td>
                    <td><span class="badge-status <?php echo $badge; ?>"><?php echo $status; ?></span></td>
                </tr>
                <?php 
                    }
                } else {
                    echo '<tr><td colspan="5" style="padding: 30px; color: #999;">ไม่พบข้อมูลสินค้า</td></tr>';
                }
                ?>
            </tbody>
        </table>
    </div>
</div>

<script>
// ฟังก์ชันค้นหาและตัวกรอง
function openSearch(){
    Swal.fire({
        title: 'ค้นหาและตัวกรอง',
        html: `
            <input id="swal-search" class="swal2-input" placeholder="พิมพ์ชื่อสินค้า..." value="<?php echo htmlspecialchars($search); ?>">
            <select id="swal-filter" class="swal2-select">
                <option value="">-- สินค้าทั้งหมด --</option>
                <option value="low" ${"<?php if($filter=='low') echo 'selected'; ?>"}>สินค้าใกล้หมด (Low Stock)</option>
                <option value="out" ${"<?php if($filter=='out') echo 'selected'; ?>"}>สินค้าหมด (Out of Stock)</option>
            </select>
        `,
        confirmButtonText: 'ค้นหา',
        showCancelButton: true,
        confirmButtonColor: '#007BFF',
        preConfirm: () => {
            const search = document.getElementById('swal-search').value;
            const filter = document.getElementById('swal-filter').value;

            let url = "?";
            if(search !== ""){
                url += "search=" + encodeURIComponent(search) + "&";
            }
            if(filter !== ""){
                url += "filter=" + filter;
            }

            window.location.href = url;
        }
    });
}
</script>

<?php
// แสดงแจ้งเตือน Alert (เฉพาะกรณีที่ไม่ได้ตั้งใจ Filter)
if($filter == ""){
    if($out_stock > 0){
?>
    <script>
    Swal.fire({
        icon: 'error',
        title: 'แจ้งเตือนสต็อกหมด!',
        text: 'มีสินค้าจำนวน <?php echo $out_stock; ?> รายการที่หมดสต็อกแล้ว',
        confirmButtonColor: '#dc2626'
    });
    </script>
<?php
    } elseif($low_stock > 0){
?>
    <script>
    Swal.fire({
        icon: 'warning',
        title: 'แจ้งเตือนสต็อกต่ำ!',
        text: 'มีสินค้าจำนวน <?php echo $low_stock; ?> รายการที่ใกล้หมดสต็อก',
        confirmButtonColor: '#f59e0b'
    });
    </script>
<?php
    }
}
?>

<?php
// โหลด Footer ของ Manager
require_once "manager_footer.php";
?>