<?php
// เริ่มประมวลผลก่อนดึง Header
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include("config.php");

// คอมเมนต์ไว้เผื่อเปิดใช้งาน
/*
if(!isset($_SESSION['position']) || $_SESSION['position'] != "Manager"){
    header("Location: login.php");
    exit();
}
*/

$message = "";

/* ================= ADD ================= */
if(isset($_POST['add'])){
    $code = mysqli_real_escape_string($conn, $_POST['customer_code']);
    $name = mysqli_real_escape_string($conn, $_POST['key_contact_name']);
    $address = mysqli_real_escape_string($conn, $_POST['address']);
    $level = mysqli_real_escape_string($conn, $_POST['membership_level']);

    mysqli_query($conn,"INSERT INTO customers(customer_code,key_contact_name,address,membership_level)
                        VALUES('$code','$name','$address','$level')");
    $message = "Customer added successfully!";
}

/* ================= DELETE ================= */
if(isset($_GET['delete'])){
    $id = intval($_GET['delete']);
    mysqli_query($conn,"DELETE FROM customers WHERE customer_id=$id");
    $message = "Customer deleted successfully!";
}

// ดึงข้อมูลลูกค้าเรียงจากใหม่ไปเก่า
$result = mysqli_query($conn,"SELECT * FROM customers ORDER BY customer_id DESC");

// โหลด Header ของ Manager
require_once "manager_header.php";
?>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<style>
    /* CSS ปรับให้เข้ากับธีม */
    .card-table {
        background: white;
        border-radius: 15px;
        box-shadow: 0 10px 25px rgba(0,0,0,0.05);
        margin-bottom: 30px;
        overflow: hidden;
        padding: 0;
    }
    
    table { width: 100%; border-collapse: collapse; }
    th {
        background: #002855;
        color: white;
        padding: 15px;
        text-align: center;
        font-weight: 600;
        font-size: 14px;
    }
    td {
        padding: 15px 20px;
        border-bottom: 1px solid #f1f5f9;
        text-align: center;
        color: #475569;
        font-size: 14px;
        vertical-align: middle;
    }
    tr:last-child td { border-bottom: none; }
    tr:hover { background: #f8fafc; }

    /* สไตล์สำหรับ Membership Badge ให้ดูทันสมัยขึ้น */
    .badge { padding: 6px 12px; border-radius: 20px; font-size: 12px; font-weight: 700; }
    .level-premium { background: #fef3c7; color: #b45309; }
    .level-standard { background: #e6f2ff; color: #007BFF; }

    /* ปรับแต่งฟอร์มเพิ่มข้อมูล (เผื่อนำกลับมาใช้) */
    .card-form {
        background: white; padding: 25px; border-radius: 15px;
        box-shadow: 0 4px 15px rgba(0,0,0,0.05); margin-bottom: 20px;
        display: flex; gap: 10px; align-items: center; flex-wrap: wrap;
    }
    .card-form input, .card-form select {
        padding: 10px 12px; border: 1px solid #e2e8f0; border-radius: 8px; outline: none; transition: 0.2s;
    }
    .card-form input:focus, .card-form select:focus { border-color: #007BFF; }
    .btn-add { background: #10b981; color: white; border: none; padding: 10px 20px; border-radius: 8px; cursor: pointer; font-weight: bold; transition: 0.2s; }
    .btn-add:hover { background: #059669; }
</style>

<div class="wrapper">
    <h2 style="color: #002855; margin-bottom: 20px;">รายชื่อลูกค้า (Customer List - View Only)</h2>

    <div class="card-table" style="overflow-x: auto;">
        <table>
            <thead>
                <tr>
                    <th width="80">ID</th>
                    <th width="120">Code</th>
                    <th style="text-align: left;">Name</th>
                    <th style="text-align: left;">Address</th>
                    <th width="150">Membership</th>
                </tr>
            </thead>
            <tbody>
                <?php while($row = mysqli_fetch_assoc($result)){ ?>
                <tr>
                    <td><?= $row['customer_id'] ?></td>
                    <td style="font-weight: 700; color: #1e293b;"><?= htmlspecialchars($row['customer_code']) ?></td>
                    <td style="text-align: left; font-weight: 500; color: #002855;"><?= htmlspecialchars($row['key_contact_name']) ?></td>
                    <td style="text-align: left; color: #64748b;"><?= htmlspecialchars($row['address']) ?></td>
                    <td>
                        <?php if($row['membership_level'] == "Premium"): ?>
                            <span class="badge level-premium">Premium</span>
                        <?php else: ?>
                            <span class="badge level-standard">Standard</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php } ?>

                <?php if(mysqli_num_rows($result) == 0): ?>
                <tr>
                    <td colspan="5" style="padding: 30px; color: #999;">ยังไม่มีข้อมูลลูกค้าในระบบ</td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php if($message != ""){ ?>
<script>
    Swal.fire({
        icon: 'success',
        title: 'สำเร็จ!',
        text: '<?= $message ?>',
        timer: 1500,
        showConfirmButton: false
    });
</script>
<?php } ?>

<?php
// โหลด Footer ของ Manager
require_once "manager_footer.php";
?>