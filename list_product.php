<?php
// ต้องรัน Session และประมวลผลก่อนดึง Header
session_start();
include("config.php");

// เชื่อมต่อฐานข้อมูล
$conn = mysqli_connect("localhost", "root", "", "araiini");
if (!$conn) die("Connection failed: " . mysqli_connect_error());

// ================= ADD PRODUCT (เพิ่มใหม่ตาม database) =================
if(isset($_POST['add_product'])){
    $material_id   = mysqli_real_escape_string($conn, $_POST['material_id']);
    $description   = mysqli_real_escape_string($conn, $_POST['description']);
    $type_id       = intval($_POST['type_id']);
    $cost          = (float)$_POST['cost'];
    $selling_price = (float)$_POST['selling_price'];
    $amount        = (int)$_POST['amount'];
    $reorder_point = 10;
    $status        = isset($_POST['status']) ? 'Active' : 'Inactive';
    $image         = mysqli_real_escape_string($conn, $_POST['image']);

    $sql = "INSERT INTO products (material_id, description, type_id, cost, selling_price, amount, reorder_point, status, image) 
            VALUES ('$material_id', '$description', $type_id, $cost, $selling_price, $amount, $reorder_point, '$status', '$image')";

    if(mysqli_query($conn, $sql)){
        header("Location: ".$_SERVER['PHP_SELF']."?added=1");
        exit();
    }
}

// ================= AJAX UPDATE STATUS (หน้าตาราง) - คงเดิม =================
if (isset($_POST['ajax_update_status'])) {
    $product_id = intval($_POST['product_id']);
    $status = mysqli_real_escape_string($conn, $_POST['status']); 
    
    $sql = "UPDATE products SET status = '$status' WHERE product_id = $product_id";
    mysqli_query($conn, $sql);
    exit; 
}

// ================= UPDATE PRODUCT INFO (จาก Modal) - คงเดิม =================
if(isset($_POST['update'])){
    $product_id   = intval($_POST['product_id']);
    $material_id  = mysqli_real_escape_string($conn, $_POST['material_id']);
    $description  = mysqli_real_escape_string($conn, $_POST['description']);
    $selling_price= (float)$_POST['selling_price'];
    $amount       = (int)$_POST['amount'];

    $update_sql = "UPDATE products SET
                    material_id='$material_id',
                    description='$description',
                    selling_price='$selling_price',
                    amount='$amount'
                   WHERE product_id='$product_id'";
    mysqli_query($conn, $update_sql);

    header("Location: ".$_SERVER['PHP_SELF']."?success=1");
    exit();
}

$result = mysqli_query($conn, "SELECT * FROM products ORDER BY product_id ASC");
require_once "header.php";
?>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<style>
    /* CSS เดิมทั้งหมดของคุณ */
    .card { background: white; padding: 25px; border-radius: 15px; box-shadow: 0 10px 25px rgba(0,0,0,0.05); margin-bottom: 25px; }
    table { width: 100%; border-collapse: collapse; }
    th { background: #002855; color: white; padding: 15px; text-align: center; font-weight: 600; }
    td { padding: 15px; text-align: center; border-bottom: 1px solid #f1f5f9; vertical-align: middle; }
    tr:hover { background: #f8fafc; }

    /* CSS สำหรับส่วน Add Product ใหม่ */
    .add-form-container { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; align-items: end; }
    .add-form-container .input-group { display: flex; flex-direction: column; gap: 5px; }
    .add-form-container label { font-size: 12px; font-weight: bold; color: #64748b; }
    .add-form-container input, .add-form-container select { padding: 10px; border-radius: 10px; border: 1px solid #e2e8f0; outline: none; }
    .btn-add-submit { background: #1d72e8; color: white; border: none; padding: 12px; border-radius: 10px; font-weight: bold; cursor: pointer; transition: 0.2s; }
    .btn-add-submit:hover { background: #0056b3; }

    /* สไตล์เดิมของคุณ */
    .status-container { display: flex; flex-direction: column; align-items: center; gap: 4px; }
    .status-switch { position: relative; display: inline-block; width: 46px; height: 24px; cursor: pointer; }
    .status-switch input { opacity: 0; width: 0; height: 0; }
    .slider { position: absolute; inset: 0; background-color: #cbd5e1; transition: .3s; border-radius: 34px; }
    .slider:before { position: absolute; content: ""; height: 18px; width: 18px; left: 3px; bottom: 3px; background-color: white; transition: .3s; border-radius: 50%; }
    input:checked + .slider { background-color: #007BFF; }
    input:checked + .slider:before { transform: translateX(22px); }
    .status-label-text { font-size: 11px; font-weight: bold; color: #64748b; }
    .btn-edit { background: #f59e0b; color: white; border: none; padding: 8px 16px; border-radius: 8px; cursor: pointer; font-weight: 600; }
    .modal { display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.4); backdrop-filter: blur(2px); justify-content: center; align-items: center; z-index: 3000; }
    .modal-content { background: white; padding: 30px; width: 400px; border-radius: 20px; }
</style>

<div class="wrapper">
    <h2 style="color: #002855; margin-bottom: 20px;">จัดการข้อมูลสินค้า (Product Management)</h2>
    
    <div class="card">
        <h3 style="margin-top:0; color: #002855; font-size: 18px; margin-bottom: 15px;">+ เพิ่มสินค้าใหม่</h3>
        <form method="POST" class="add-form-container">
            <div class="input-group">
                <label>Material ID</label>
                <input type="text" name="material_id" placeholder="รหัสวัตถุดิบ" required>
            </div>
            <div class="input-group">
                <label>Description</label>
                <input type="text" name="description" placeholder="ชื่อสินค้า" required>
            </div>
            <div class="input-group">
                <label>Type ID</label>
                <input type="number" name="type_id" value="1" required>
            </div>
            <div class="input-group">
                <label>Cost (ต้นทุน)</label>
                <input type="number" step="0.01" name="cost" placeholder="0.00" required>
            </div>
            <div class="input-group">
                <label>Selling Price</label>
                <input type="number" step="0.01" name="selling_price" placeholder="0.00" required>
            </div>
            <div class="input-group">
                <label>Amount (จำนวน)</label>
                <input type="number" name="amount" placeholder="0" required>
            </div>
            <!-- <div class="input-group">
                <label>Reorder Point</label>
                <input type="number" name="reorder_point" value="10" required>
            </div> -->
            <div class="input-group">
                <label>Image URL</label>
                <input type="text" name="image" placeholder="https://...">
            </div>
            <div class="input-group" style="align-items: center;">
                <label>สถานะ</label>
                <label class="status-switch">
                    <input type="checkbox" name="status" checked>
                    <span class="slider"></span>
                </label>
            </div>
            <button type="submit" name="add_product" class="btn-add-submit">บันทึกสินค้าใหม่</button>
        </form>
    </div>

    <div class="card" style="overflow-x: auto; padding: 0;">
        <table>
            <thead>
                <tr>
                    <th style="width: 100px;">สถานะ (Status)</th>
                    <th>ID สินค้า</th>
                    <th style="text-align: left;">ชื่อสินค้า / รายละเอียด (Description)</th>
                    <th>ราคาขาย (Price)</th>
                    <th>จำนวน (QTY)</th>
                    <th style="width: 120px;">จัดการ</th>
                </tr>
            </thead>
            <tbody>
                <?php while($row = mysqli_fetch_assoc($result)){ ?>
                <tr>
                    <td>
                        <div class="status-container">
                            <label class="status-switch">
                                <input type="checkbox" class="ajax-toggle" 
                                       data-id="<?= $row['product_id'] ?>" 
                                       <?= $row['status'] == 'Active' ? 'checked' : '' ?>>
                                <span class="slider"></span>
                            </label>
                            <span class="status-label-text" id="label-<?= $row['product_id'] ?>"><?= $row['status'] ?></span>
                        </div>
                    </td>
                    <td style="font-weight: bold; color: #1e293b;"><?= $row['product_id'] ?></td>
                    <td style="text-align: left; font-weight: 500;"><?= htmlspecialchars($row['description']) ?></td>
                    <td style="color: #007BFF; font-weight: bold;">฿<?= number_format($row['selling_price'], 2) ?></td>
                    <td><?= $row['amount'] ?></td>
                    <td>
                        <button class="btn-edit" onclick="openModal('<?= $row['product_id'] ?>','<?= $row['material_id'] ?>','<?= htmlspecialchars($row['description'], ENT_QUOTES) ?>','<?= $row['selling_price'] ?>','<?= $row['amount'] ?>')">Edit</button>
                    </td>
                </tr>
                <?php } ?>
            </tbody>
        </table>
    </div>
</div>

<div class="modal" id="editModal">
    <div class="modal-content">
        <h3 style="margin-top:0; color: #002855; font-size: 20px;">แก้ไขข้อมูลสินค้า</h3>
        <form method="POST">
            <input type="hidden" name="product_id" id="m_id">
            <label>Material ID (รหัสอ้างอิงวัตถุดิบ)</label>
            <input type="text" name="material_id" id="m_mat" required>
            <label>รายละเอียดสินค้า (Description)</label>
            <input type="text" name="description" id="m_desc" required>
            <label>ราคาขาย (Selling Price)</label>
            <input type="number" step="0.01" name="selling_price" id="m_price" required>
            <label>จำนวนคงเหลือ (Stock Qty)</label>
            <input type="number" name="amount" id="m_qty" required>
            <button type="submit" name="update" class="btn-save">บันทึกการเปลี่ยนแปลง</button>
            <button type="button" onclick="closeModal()" class="btn-close">ยกเลิก</button>
        </form>
    </div>
</div>

<script>
// AJAX และ Modal Script เดิมของคุณ
document.querySelectorAll('.ajax-toggle').forEach(checkbox => {
    checkbox.addEventListener('change', function() {
        const productId = this.getAttribute('data-id');
        const isChecked = this.checked;
        const statusValue = isChecked ? 'Active' : 'Inactive';
        const labelText = document.getElementById('label-' + productId);
        labelText.innerText = 'Updating...';
        const formData = new FormData();
        formData.append('ajax_update_status', '1');
        formData.append('product_id', productId);
        formData.append('status', statusValue);
        fetch(window.location.href, { method: 'POST', body: formData })
        .then(response => { if(response.ok) labelText.innerText = statusValue; })
        .catch(error => { alert('Error updating status'); });
    });
});

function openModal(id, mat, desc, price, qty){
    document.getElementById('editModal').style.display = 'flex';
    document.getElementById('m_id').value = id;
    document.getElementById('m_mat').value = mat;
    document.getElementById('m_desc').value = desc;
    document.getElementById('m_price').value = price;
    document.getElementById('m_qty').value = qty;
}
function closeModal(){ document.getElementById('editModal').style.display = 'none'; }
</script>

<?php if(isset($_GET['success'])){ ?><script>Swal.fire({ icon: 'success', title: 'สำเร็จ!', text: 'อัปเดตข้อมูลเรียบร้อย', timer: 1500, showConfirmButton: false });</script><?php } ?>
<?php if(isset($_GET['added'])){ ?><script>Swal.fire({ icon: 'success', title: 'เพิ่มสำเร็จ!', text: 'เพิ่มสินค้าใหม่เรียบร้อยแล้ว', timer: 1500, showConfirmButton: false });</script><?php } ?>

<?php require_once "footer.php"; ?>