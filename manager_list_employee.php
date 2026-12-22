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

/* ================= ADD (เผื่อมีการนำฟอร์มกลับมาใช้) ================= */
if(isset($_POST['add'])){
    $name = mysqli_real_escape_string($conn, $_POST['name']);
    $password = mysqli_real_escape_string($conn, $_POST['password']);
    $position = mysqli_real_escape_string($conn, $_POST['position']);
    // กำหนดค่าเริ่มต้นเป็น Active สำหรับการเพิ่มใหม่
    mysqli_query($conn,"INSERT INTO employees(name,password,position,status)
                        VALUES('$name','$password','$position','Active')");
    $message = "Employee added successfully!";
}

/* ================= DELETE ================= */
if(isset($_GET['delete'])){
    $id = intval($_GET['delete']);
    mysqli_query($conn,"DELETE FROM employees WHERE employee_id=$id");
    $message = "Employee deleted successfully!";
}

/* ================= UPDATE ================= */
if(isset($_POST['update'])){
    $id = intval($_POST['employee_id']);
    $name = mysqli_real_escape_string($conn, $_POST['name']);
    $password = mysqli_real_escape_string($conn, $_POST['password']);
    $position = mysqli_real_escape_string($conn, $_POST['position']);

    mysqli_query($conn,"UPDATE employees SET
                        name='$name',
                        password='$password',
                        position='$position'
                        WHERE employee_id=$id");
    $message = "Employee updated successfully!";
}

// ดึงข้อมูลพนักงาน
$result = mysqli_query($conn,"SELECT * FROM employees ORDER BY employee_id DESC");

// โหลด Header ของ Manager
require_once "manager_header.php";
?>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<style>
    /* CSS ปรับให้เข้ากับธีมหลัก */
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
        vertical-align: middle;
        color: #475569;
        font-size: 14px;
    }
    tr:last-child td { border-bottom: none; }
    tr:hover { background: #f8fafc; }

    /* ปรับช่อง Input ที่เป็น Readonly ให้สวยงาม */
    td input[type="text"], td input[type="password"] {
        width: 100%;
        text-align: center;
        padding: 8px;
        border: none;
        background: transparent;
        font-size: 14px;
        color: #1e293b;
        font-weight: 500;
        outline: none;
    }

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
        cursor: default;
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
    input:checked + .slider { background-color: #007BFF; } /* ปรับเป็นสีน้ำเงิน */
    input:checked + .slider:before { transform: translateX(22px); }
    .status-label-text { font-size: 11px; font-weight: 700; color: #94a3b8; }

    /* เผื่อฟอร์มด้านบนถูกเปิดใช้งาน */
    .card-form {
        background: white; padding: 25px; border-radius: 15px;
        box-shadow: 0 4px 15px rgba(0,0,0,0.05); margin-bottom: 20px;
        display: flex; gap: 12px; align-items: center; flex-wrap: wrap;
    }
    .card-form input, .card-form select {
        padding: 10px 12px; border: 1px solid #e2e8f0; border-radius: 8px; outline: none; transition: 0.2s;
    }
    .card-form input:focus, .card-form select:focus { border-color: #007BFF; }
    .btn-add { background: #10b981; color: white; border: none; padding: 10px 20px; border-radius: 8px; cursor: pointer; font-weight: bold; transition: 0.2s; }
    .btn-add:hover { background: #059669; }
</style>

<div class="wrapper">
    <h2 style="color: #002855; margin-bottom: 20px;">รายชื่อพนักงาน (Employee Management - View Only)</h2>

    <div class="card-table" style="overflow-x: auto;">
        <table>
            <thead>
                <tr>
                    <th width="100">Status</th>
                    <th width="80">ID</th>
                    <th>Name</th>
                    <th>Password</th>
                    <th width="150">Position</th>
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
                    <td style="font-weight: bold; color: #1e293b;"><?= $row['employee_id'] ?></td>
                    <td><input type="text" value="<?= htmlspecialchars($row['name']) ?>" readonly></td>
                    <td><input type="password" value="<?= htmlspecialchars($row['password']) ?>" readonly></td>
                    <td>
                        <span style="font-weight: 600; color: #002855; background: #e6f2ff; padding: 5px 12px; border-radius: 8px;">
                            <?= $row['position'] ?>
                        </span>
                    </td>
                </tr>
                <?php } ?>

                <?php if(mysqli_num_rows($result) == 0): ?>
                <tr>
                    <td colspan="5" style="padding: 30px; color: #999;">ยังไม่มีข้อมูลพนักงานในระบบ</td>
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
        title: 'Success',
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