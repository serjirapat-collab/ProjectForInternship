<?php
// รันประมวลผล PHP ก่อนที่จะโหลด Header
session_start();
include("config.php");

// เชื่อมต่อฐานข้อมูล
$conn = mysqli_connect("localhost", "root", "", "araiini");
if (!$conn) die("Connection failed: " . mysqli_connect_error());

// คอมเมนต์ไว้เผื่อใช้งานระบบ Login ของคุณ
/*
if(!isset($_SESSION['position']) || $_SESSION['position'] != "Manager"){
    header("Location: login.php");
    exit();
}
*/

$message = "";

/* ================= ADD ================= */
if(isset($_POST['add'])){
    $name = mysqli_real_escape_string($conn, $_POST['name']);
    $password = mysqli_real_escape_string($conn, $_POST['password']);
    $position = mysqli_real_escape_string($conn, $_POST['position']);
    $status = isset($_POST['status']) ? 'Active' : 'Inactive';

    mysqli_query($conn,"INSERT INTO employees(name,password,position,status)
                        VALUES('$name','$password','$position','$status')");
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
    $status = isset($_POST['status']) ? 'Active' : 'Inactive';

    mysqli_query($conn,"UPDATE employees SET
                        name='$name',
                        password='$password',
                        position='$position',
                        status='$status'
                        WHERE employee_id=$id");
    $message = "Employee updated successfully!";
}

// ดึงข้อมูลพนักงาน
$result = mysqli_query($conn,"SELECT * FROM employees ORDER BY employee_id DESC");

// ดึง Header มาแสดง (มี Navbar และ Sidebar)
require_once "header.php";
?>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<style>
    /* CSS เฉพาะสำหรับหน้านี้ */
    .card { background: white; padding: 25px; border-radius: 15px; box-shadow: 0 10px 25px rgba(0,0,0,0.05); margin-bottom: 25px; }
    
    /* Form & Buttons */
    .add-form { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 15px; align-items: end; }
    .add-form input[type="text"], .add-form input[type="password"], .add-form select { 
        padding: 12px; border: 1px solid #ddd; border-radius: 10px; width: 100%; box-sizing: border-box; outline: none; transition: 0.2s;
    }
    .add-form input:focus, .add-form select:focus { border-color: #007BFF; }
    
    .btn-add { background: #007BFF; color: white; padding: 12px; border: none; border-radius: 10px; cursor: pointer; font-weight: bold; transition: 0.2s; }
    .btn-add:hover { background: #0056b3; }
    
    label { display: block; margin-bottom: 5px; font-size: 13px; color: #64748b; font-weight: 600; }

    /* Table Design */
    table { width: 100%; border-collapse: collapse; }
    th { background: #002855; color: white; padding: 15px; text-align: center; font-weight: 600; }
    td { padding: 12px; border-bottom: 1px solid #f1f5f9; text-align: center; vertical-align: middle; }
    tr:hover { background: #f8fafc; }

    /* Table Inputs */
    td input[type="text"], td input[type="password"], td select {
        padding: 8px; border: 1px solid #e2e8f0; border-radius: 6px; width: 100%; box-sizing: border-box; outline: none; text-align: center;
    }
    td input:focus, td select:focus { border-color: #007BFF; }

    .action-group { display: flex; gap: 8px; justify-content: center; }
    .btn-action { padding: 8px 14px; border: none; border-radius: 8px; cursor: pointer; font-weight: 600; transition: 0.2s; }
    .btn-edit { background: #f59e0b; color: white; }
    .btn-delete { background: #fee2e2; color: #991b1b; }

    /* Custom Toggle Switch CSS */
    .status-switch { position: relative; display: inline-block; width: 46px; height: 24px; cursor: pointer; }
    .status-switch input { opacity: 0; width: 0; height: 0; }
    .slider { position: absolute; top: 0; left: 0; right: 0; bottom: 0; background-color: #cbd5e1; transition: .3s; border-radius: 24px; }
    .slider:before { position: absolute; content: ""; height: 18px; width: 18px; left: 3px; bottom: 3px; background-color: white; transition: .3s; border-radius: 50%; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
    input:checked + .slider { background-color: #007BFF; } /* เปลี่ยนสีเขียวเป็นสีน้ำเงินตามธีม */
    input:checked + .slider:before { transform: translateX(22px); }
</style>

<div class="wrapper">
    <h2 style="color: #002855; margin-bottom: 20px;">จัดการพนักงาน (Employees Management)</h2>

    <div class="card">
        <form method="POST" class="add-form">
            <div>
                <label>ชื่อ - นามสกุล (Full Name)</label>
                <input type="text" name="name" placeholder="ชื่อพนักงาน" required>
            </div>
            <div>
                <label>รหัสผ่าน (Password)</label>
                <input type="password" name="password" placeholder="ตั้งรหัสผ่าน" required>
            </div>
            <div>
                <label>ตำแหน่ง (Position)</label>
                <select name="position" required>
                    <option value="Sales">Sales (พนักงานขาย)</option>
                    <option value="Manager">Manager (ผู้จัดการ)</option>
                </select>
            </div>
            <input type="hidden" name="status" value="Active">
            <button name="add" class="btn-add">+ เพิ่มพนักงาน</button>
        </form>
    </div>

    <div class="card" style="overflow-x: auto; padding: 0;">
        <table>
            <thead>
                <tr>
                    <th style="width: 80px;">Status</th>
                    <th style="width: 60px;">ID</th>
                    <th>Name</th>
                    <th>Password</th>
                    <th>Position</th>
                    <th style="width: 180px;">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php while($row = mysqli_fetch_assoc($result)){ ?>
                <tr>
                    <form method="POST">
                        <td>
                            <label class="status-switch">
                                <input type="checkbox" name="status" value="Active" <?= $row['status'] == 'Active' ? 'checked' : '' ?>>
                                <span class="slider"></span>
                            </label>
                            <div style="font-size: 10px; margin-top: 3px; color: #94a3b8; font-weight: bold;">
                                <?= $row['status'] ?>
                            </div>
                        </td>
                        <td style="font-weight: bold; color: #1e293b;"><?= $row['employee_id'] ?></td>
                        <td><input type="text" name="name" value="<?= htmlspecialchars($row['name']) ?>"></td>
                        <td><input type="password" name="password" value="<?= htmlspecialchars($row['password']) ?>"></td>
                        <td>
                            <select name="position">
                                <option value="Manager" <?= $row['position']=="Manager"?"selected":"" ?>>Manager</option>
                                <option value="Sales" <?= $row['position']=="Sales"?"selected":"" ?>>Sales</option>
                            </select>
                        </td>
                        <td>
                            <div class="action-group">
                                <input type="hidden" name="employee_id" value="<?= $row['employee_id'] ?>">
                                <button name="update" class="btn-action btn-edit">Update</button>
                                <button type="button" class="btn-action btn-delete" onclick="confirmDelete(<?= $row['employee_id'] ?>)">Delete</button>
                            </div>
                        </td>
                    </form>
                </tr>
                <?php } ?>
                
                <?php if(mysqli_num_rows($result) == 0): ?>
                <tr>
                    <td colspan="6" style="padding: 30px; color: #999;">ยังไม่มีข้อมูลพนักงานในระบบ</td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
function confirmDelete(id){
    Swal.fire({
        title: 'ยืนยันการลบ?',
        text: "คุณต้องการลบข้อมูลพนักงานนี้ใช่หรือไม่? การกระทำนี้ไม่สามารถย้อนกลับได้!",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#dc2626',
        cancelButtonColor: '#94a3b8',
        confirmButtonText: 'ใช่, ลบเลย',
        cancelButtonText: 'ยกเลิก'
    }).then((result) => {
        if (result.isConfirmed) {
            window.location.href = "?delete=" + id;
        }
    });
}
</script>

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
// ดึง Footer มาแสดง (มี Bottom Nav และ Javascript ปิด/เปิดเมนู)
require_once "footer.php";
?>