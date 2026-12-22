<?php
// ต้องรัน Logic การประมวลผลก่อนที่จะ include header เพื่อไม่ให้เกิด Error
session_start();
include("config.php");

// เชื่อมต่อฐานข้อมูล
$conn = mysqli_connect("localhost", "root", "", "araiini");
if (!$conn) die("Connection failed: " . mysqli_connect_error());

// คอมเมนต์ไว้เผื่อใช้งานระบบ Login ของคุณ
/* if(!isset($_SESSION['position']) || $_SESSION['position'] != "Sales"){
    header("Location: login.php");
    exit();
}
*/

$message = "";

/* ================= ADD ================= */
if(isset($_POST['add'])){
    $code = mysqli_real_escape_string($conn, $_POST['customer_code']);
    $name = mysqli_real_escape_string($conn, $_POST['key_contact_name']);
    $phone = mysqli_real_escape_string($conn, $_POST['phone']);
    $address = mysqli_real_escape_string($conn, $_POST['address']);
    $level = $_POST['membership_level'];

    $sql = "INSERT INTO customers (customer_code, key_contact_name, phone, address, membership_level) 
            VALUES ('$code', '$name', '$phone', '$address', '$level')";
    mysqli_query($conn, $sql);
    $message = "Customer added successfully!";
}

/* ================= UPDATE (MODAL) ================= */
if(isset($_POST['update'])){
    $id = intval($_POST['customer_id']);
    $code = mysqli_real_escape_string($conn, $_POST['customer_code']);
    $name = mysqli_real_escape_string($conn, $_POST['key_contact_name']);
    $phone = mysqli_real_escape_string($conn, $_POST['phone']);
    $address = mysqli_real_escape_string($conn, $_POST['address']);
    $level = $_POST['membership_level'];

    $sql = "UPDATE customers SET 
            customer_code='$code', 
            key_contact_name='$name', 
            phone='$phone', 
            address='$address', 
            membership_level='$level' 
            WHERE customer_id=$id";
    mysqli_query($conn, $sql);
    $message = "Customer updated successfully!";
}

/* ================= DELETE ================= */
if(isset($_GET['delete'])){
    $id = intval($_GET['delete']);
    mysqli_query($conn, "DELETE FROM customers WHERE customer_id=$id");
    $message = "Customer deleted successfully!";
}

// ดึงข้อมูลลูกค้ามาแสดง
$result = mysqli_query($conn, "SELECT * FROM customers ORDER BY customer_id DESC");

// ดึง Header มาแสดง (มี Navbar และ Sidebar)
require_once "header.php";
?>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<style>
    .card { background: white; padding: 25px; border-radius: 15px; box-shadow: 0 10px 25px rgba(0,0,0,0.05); margin-bottom: 25px; }
    
    .form-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(160px, 1fr)); gap: 15px; align-items: end; }
    .form-grid input, .form-grid select { padding: 12px; border: 1px solid #ddd; border-radius: 10px; width: 100%; box-sizing: border-box; outline: none; transition: 0.2s; }
    .form-grid input:focus, .form-grid select:focus { border-color: #007BFF; }
    
    table { width: 100%; border-collapse: collapse; }
    th { background: #002855; color: white; padding: 15px; text-align: center; }
    td { padding: 15px; border-bottom: 1px solid #f1f5f9; text-align: center; color: #475569; }
    
    .badge { padding: 5px 12px; border-radius: 20px; font-size: 12px; font-weight: 600; }
    .premium { background: #fef3c7; color: #92400e; }
    .standard { background: #e6f2ff; color: #007BFF; }

    .action-group { display: flex; gap: 8px; justify-content: center; }
    .btn-action { padding: 8px 14px; border: none; border-radius: 8px; cursor: pointer; font-weight: 600; transition: 0.2s; }
    
    .btn-add { background: #007BFF; color: white; padding: 12px; border: none; border-radius: 10px; cursor: pointer; font-weight: bold; transition: 0.2s; }
    .btn-add:hover { background: #0056b3; }
    .btn-edit { background: #f59e0b; color: white; }
    .btn-delete { background: #fee2e2; color: #991b1b; }

    /* Modal Styles */
    .modal { display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.5); justify-content: center; align-items: center; z-index: 3000; }
    .modal-box { background: white; padding: 30px; width: 450px; border-radius: 20px; position: relative; }
    .modal-box input, .modal-box select { padding: 10px; border: 1px solid #ddd; border-radius: 8px; width: 100%; box-sizing: border-box; margin-bottom: 15px; outline: none; }
    .modal-box input:focus, .modal-box select:focus { border-color: #007BFF; }
    .modal-box label { font-size: 13px; font-weight: 600; color: #64748b; margin-bottom: 5px; display: block; }
</style>

<div class="wrapper">
    <h2 style="color: #002855; margin-bottom: 20px;">จัดการลูกค้า (Customer Management)</h2>

    <div class="card">
        <form method="POST" class="form-grid">
            <div>
                <label style="font-size: 12px; color: #666; margin-bottom: 4px; display: block;">รหัสลูกค้า</label>
                <input type="text" name="customer_code" placeholder="เช่น CUS001" required>
            </div>
            <div>
                <label style="font-size: 12px; color: #666; margin-bottom: 4px; display: block;">ชื่อลูกค้า</label>
                <input type="text" name="key_contact_name" placeholder="ชื่อ-นามสกุล" required>
            </div>
            <div>
                <label style="font-size: 12px; color: #666; margin-bottom: 4px; display: block;">เบอร์โทรศัพท์</label>
                <input type="tel" name="phone" placeholder="เบอร์โทรศัพท์" required>
            </div>
            <div>
                <label style="font-size: 12px; color: #666; margin-bottom: 4px; display: block;">ที่อยู่</label>
                <input type="text" name="address" placeholder="ที่อยู่" required>
            </div>
            <div>
                <label style="font-size: 12px; color: #666; margin-bottom: 4px; display: block;">ระดับสมาชิก</label>
                <select name="membership_level" required>
                    <option value="Premium">Premium</option>
                    <option value="Standard" selected>Standard</option>
                </select>
            </div>
            <button name="add" class="btn-add">+ เพิ่มลูกค้า</button>
        </form>
    </div>

    <div class="card" style="overflow-x: auto; padding: 0;">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Code</th>
                    <th>Name</th>
                    <th>Phone</th>
                    <th>Membership</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php while($row = mysqli_fetch_assoc($result)){ ?>
                <tr>
                    <td><?= $row['customer_id'] ?></td>
                    <td style="font-weight: 700; color: #1e293b;"><?= htmlspecialchars($row['customer_code']) ?></td>
                    <td style="text-align: left; padding-left: 20px; font-weight: 500;"><?= htmlspecialchars($row['key_contact_name']) ?></td>
                    <td><?= htmlspecialchars($row['phone']) ?></td>
                    <td><span class="badge <?= strtolower($row['membership_level']) ?>"><?= $row['membership_level'] ?></span></td>
                    <td>
                        <div class="action-group">
                            <button class="btn-action btn-edit" onclick="openEditModal(
                                '<?= $row['customer_id'] ?>',
                                '<?= htmlspecialchars($row['customer_code']) ?>',
                                '<?= htmlspecialchars($row['key_contact_name']) ?>',
                                '<?= htmlspecialchars($row['phone']) ?>',
                                '<?= htmlspecialchars($row['address']) ?>',
                                '<?= $row['membership_level'] ?>'
                            )">Edit</button>
                            <button class="btn-action btn-delete" onclick="confirmDelete(<?= $row['customer_id'] ?>)">Delete</button>
                        </div>
                    </td>
                </tr>
                <?php } ?>
                
                <?php if(mysqli_num_rows($result) == 0): ?>
                <tr>
                    <td colspan="6" style="padding: 30px; color: #999;">ยังไม่มีข้อมูลลูกค้าในระบบ</td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<div id="editModal" class="modal">
    <div class="modal-box">
        <h3 style="color: #002855; margin-bottom: 20px;">แก้ไขข้อมูลลูกค้า</h3>
        <form method="POST">
            <input type="hidden" name="customer_id" id="e_id">
            
            <label>รหัสลูกค้า</label>
            <input type="text" name="customer_code" id="e_code" required>
            
            <label>ชื่อลูกค้า</label>
            <input type="text" name="key_contact_name" id="e_name" required>
            
            <label>เบอร์โทรศัพท์</label>
            <input type="tel" name="phone" id="e_phone" required>
            
            <label>ที่อยู่</label>
            <input type="text" name="address" id="e_address" required>
            
            <label>ระดับสมาชิก</label>
            <select name="membership_level" id="e_level">
                <option value="Premium">Premium</option>
                <option value="Standard">Standard</option>
            </select>
            
            <div style="display: flex; gap: 10px; margin-top: 20px;">
                <button type="submit" name="update" class="btn-add" style="flex: 1;">บันทึกการแก้ไข</button>
                <button type="button" onclick="closeModal()" class="btn-action" style="flex: 1; background: #e2e8f0; color: #475569;">ยกเลิก</button>
            </div>
        </form>
    </div>
</div>

<script>
function openEditModal(id, code, name, phone, address, level) {
    document.getElementById('editModal').style.display = 'flex';
    document.getElementById('e_id').value = id;
    document.getElementById('e_code').value = code;
    document.getElementById('e_name').value = name;
    document.getElementById('e_phone').value = phone;
    document.getElementById('e_address').value = address;
    document.getElementById('e_level').value = level;
}

function closeModal() { 
    document.getElementById('editModal').style.display = 'none'; 
}

function confirmDelete(id) {
    Swal.fire({
        title: 'ยืนยันการลบ?',
        text: 'คุณต้องการลบข้อมูลลูกค้านี้ใช่หรือไม่?',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#dc2626',
        cancelButtonColor: '#94a3b8',
        confirmButtonText: 'ใช่, ลบเลย',
        cancelButtonText: 'ยกเลิก'
    }).then((result) => { 
        if (result.isConfirmed) window.location.href = "?delete=" + id; 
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