<?php
// รันประมวลผล PHP ก่อนที่จะโหลด Header
session_start();
include("config.php");

$conn = mysqli_connect("localhost", "root", "", "araiini");
if (!$conn) die("Connection failed: " . mysqli_connect_error());

$message = "";

// ================= UPDATE STOCK =================
if(isset($_POST['adjust_stock'])){
    $id = (int)$_POST['id'];
    $qty = (int)$_POST['qty'];
    $type = $_POST['type'];

    if($type == "add"){
        $sql = "UPDATE products 
                SET amount = amount + $qty 
                WHERE product_id = $id";
    }else{
        $sql = "UPDATE products 
                SET amount = IF(amount - $qty < 0, 0, amount - $qty)
                WHERE product_id = $id";
    }

    mysqli_query($conn, $sql);
    $message = "Stock updated successfully!";
}

// ================= SEARCH + FILTER =================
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

// แก้ไขการเรียงลำดับตรงนี้ เป็น ORDER BY product_id ASC
$sql = "SELECT * FROM products WHERE $where ORDER BY product_id ASC";
$result = mysqli_query($conn, $sql);

// ================= SUMMARY =================
$total_products = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM products"));
$low_stock = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM products WHERE amount <= reorder_point AND amount > 0"));
$out_stock = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM products WHERE amount = 0"));

// โหลด Header (Navbar + Sidebar)
require_once "header.php";
?>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<style>
    /* CSS เฉพาะหน้านี้ */
    .dashboard { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 25px; }
    .card-dash { background: white; padding: 25px; border-radius: 15px; text-align: center; box-shadow: 0 4px 15px rgba(0,0,0,0.05); border: 1px solid #eee; }
    
    .card-dash h3 { font-size: 32px; margin-bottom: 5px; color: #002855; }
    .card-dash p { color: #64748b; font-weight: 600; font-size: 14px; }
    
    /* กล่องแจ้งเตือนสีพิเศษ */
    .dash-low h3 { color: #f59e0b; }
    .dash-out h3 { color: #dc2626; }

    .card-table { background: white; border-radius: 15px; box-shadow: 0 10px 25px rgba(0,0,0,0.05); overflow: hidden; padding: 0; }
    table { width: 100%; border-collapse: collapse; }
    th { background: #002855; color: white; padding: 15px; text-align: center; font-weight: 600; }
    td { padding: 12px 15px; border-bottom: 1px solid #f1f5f9; text-align: center; vertical-align: middle; }
    
    /* แถบสีเมื่อของใกล้หมด / หมด */
    tr.low { background: #fffbeb; }
    tr.out { background: #fef2f2; }
    tr.normal:hover { background: #f8fafc; }

    .badge-status { padding: 5px 10px; border-radius: 20px; font-size: 12px; font-weight: bold; }
    .status-normal { background: #e6f2ff; color: #007BFF; }
    .status-low { background: #fef3c7; color: #b45309; }
    .status-out { background: #fee2e2; color: #b91c1c; }

    .adjust-form { display: inline-flex; align-items: center; gap: 5px; }
    .adjust-form input[type="number"] { padding: 8px; border: 1px solid #cbd5e1; border-radius: 6px; width: 60px; text-align: center; outline: none; }
    .adjust-form input[type="number"]:focus { border-color: #007BFF; }
    
    .btn { padding: 8px 12px; border: none; border-radius: 6px; cursor: pointer; font-weight: bold; color: white; transition: 0.2s; }
    .add { background: #10b981; }
    .add:hover { background: #059669; }
    .minus { background: #ef4444; }
    .minus:hover { background: #dc2626; }

    .search-bar { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
    .btn-search { background: #007BFF; color: white; padding: 10px 20px; border-radius: 8px; text-decoration: none; font-weight: bold; border: none; cursor: pointer; transition: 0.2s; }
    .btn-search:hover { background: #0056b3; }
</style>

<div class="wrapper">
    <div class="search-bar">
        <h2 style="color: #002855;">จัดการสต็อก (Stock Management)</h2>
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
                    <th style="width: 60px;">ID</th>
                    <th style="text-align: left;">ชื่อสินค้า (Name)</th>
                    <th>คงเหลือ (Stock)</th>
                    <th>จุดสั่งซื้อ (Reorder)</th>
                    <th>สถานะ (Status)</th>
                    <th>ปรับสต็อก (Adjust)</th>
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
                    <td>
                        <div style="display: flex; gap: 10px; justify-content: center;">
                            <form method="POST" class="adjust-form">
                                <input type="hidden" name="id" value="<?php echo $row['product_id']; ?>">
                                <input type="hidden" name="type" value="add">
                                <input type="number" name="qty" required min="1" placeholder="จำนวน">
                                <button name="adjust_stock" type="submit" class="btn add" title="เพิ่มสต็อก">+</button>
                            </form>
                            
                            <form method="POST" class="adjust-form">
                                <input type="hidden" name="id" value="<?php echo $row['product_id']; ?>">
                                <input type="hidden" name="type" value="minus">
                                <input type="number" name="qty" required min="1" placeholder="จำนวน">
                                <button name="adjust_stock" type="submit" class="btn minus" title="ลดสต็อก">-</button>
                            </form>
                        </div>
                    </td>
                </tr>
            <?php 
                } 
            } else {
                echo '<tr><td colspan="6" style="padding: 30px; color: #999;">ไม่พบข้อมูลสินค้า</td></tr>';
            }
            ?>
            </tbody>
        </table>
    </div>
</div>

<script>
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

<?php if($message != ""){ ?>
<script>
Swal.fire({
    icon: 'success',
    title: 'สำเร็จ',
    text: '<?php echo $message; ?>',
    timer: 1500,
    showConfirmButton: false
});
</script>
<?php } ?>

<?php
// แสดงแจ้งเตือน Alert กรณีมีของหมด หรือใกล้หมด (เช็คแค่ถ้าไม่ได้ตั้งใจ Filter มาเพื่อดู)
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
// โหลด Footer
require_once "footer.php";
?>