<?php
// เริ่ม Session และประมวลผลก่อนดึง Header
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include("config.php");

// เชื่อมต่อฐานข้อมูล
$conn = mysqli_connect("localhost", "root", "", "araiini");
if (!$conn) die("Connection failed: " . mysqli_connect_error());

/* ================= UPDATE ALL FIELDS ================= */
if(isset($_POST['update'])){
    $id = intval($_POST['order_id']);
    $customer_id = $_POST['customer_id'] != "" ? intval($_POST['customer_id']) : "NULL";
    $total = floatval($_POST['total_after_discount']);
    $employee_id = intval($_POST['employee_id']);

    $update_sql = "UPDATE sale_orders SET 
                    customer_id = $customer_id,
                    total_after_discount = $total,
                    employee_id = $employee_id
                    WHERE order_id = $id";
    
    if(mysqli_query($conn, $update_sql)){
        header("Location: ".$_SERVER['PHP_SELF']."?updated=1");
        exit();
    }
}

/* ================= LOAD DATA ================= */
$sql = "SELECT 
            so.*,
            c.key_contact_name,
            e.name AS employee_name
        FROM sale_orders so
        LEFT JOIN customers c ON so.customer_id = c.customer_id
        LEFT JOIN employees e ON so.employee_id = e.employee_id
        ORDER BY so.order_id DESC";

$result = mysqli_query($conn, $sql);

$customers_list = mysqli_query($conn, "SELECT customer_id, key_contact_name FROM customers");
$employees_list = mysqli_query($conn, "SELECT employee_id, name FROM employees");

require_once "header.php";
?>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<style>
    /* คงรูปแบบโดยรวมของหน้า List Order */
    .card-table { background: white; border-radius: 15px; box-shadow: 0 10px 25px rgba(0,0,0,0.05); overflow: hidden; padding: 0; margin-top: 20px;}
    table { width: 100%; border-collapse: collapse; }
    th { background: #002855; color: white; padding: 16px; text-align: center; font-size: 14px; }
    td { padding: 16px; border-bottom: 1px solid #f1f5f9; text-align: center; color: #475569; }
    .badge-ref { background: #e6f2ff; color: #007BFF; padding: 6px 12px; border-radius: 8px; font-weight: 700; }
    .btn-action { padding: 8px 16px; border: none; border-radius: 8px; cursor: pointer; font-weight: 600; font-size: 13px; margin: 2px; }
    .btn-view { background: #e2e8f0; color: #475569; }
    .btn-edit { background: #f59e0b; color: white; }

    /* Overlay สำหรับ Pop-up ใบเสร็จ */
    #viewModal {
        display: none; position: fixed; inset: 0; 
        background: rgba(0, 0, 0, 0.75); 
        z-index: 9999; overflow-y: auto; align-items: flex-start; justify-content: center; padding: 40px 10px;
    }

    /* ปรับขนาดบิลให้ใหญ่ขึ้นนิดนึง (จาก 380px เป็น 450px) */
    .receipt-paper { 
        background: white; width: 450px; padding: 35px; 
        font-family: 'Courier New', monospace; color: #000;
        box-shadow: 0 5px 30px rgba(0,0,0,0.5);
    }
    .r-center { text-align: center; }
    .r-logo { max-width: 140px; margin-bottom: 15px; }
    .r-title { font-size: 26px; font-weight: bold; margin: 0; }
    .r-small { font-size: 14px; color: #333; margin-bottom: 25px; }
    .r-line { display: flex; justify-content: space-between; font-size: 15px; margin-bottom: 6px; }
    .r-divider { border-top: 1px dashed #000; margin: 18px 0; }
    .r-item { display: flex; justify-content: space-between; font-size: 16px; margin-bottom: 10px; }
    .r-total { font-weight: bold; font-size: 22px; margin-top: 15px; }
    
    .r-btns { display: flex; gap: 15px; margin-top: 30px; }
    .r-btns button { 
        flex: 1; padding: 12px; border: 2px solid #000; font-weight: bold; cursor: pointer; background: #fff; font-size: 16px;
    }
    .r-btns .btn-close { background: #000; color: #fff; }

    /* Modal แก้ไข (คงรูปแบบเดิมไว้) */
    #editModal { display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.5); z-index: 9998; justify-content: center; align-items: center; }
    .edit-box { background: white; padding: 30px; width: 400px; border-radius: 15px; position: relative; }

    @media print {
        body * { visibility: hidden; }
        #viewModal, #viewModal .receipt-paper, #viewModal .receipt-paper * { visibility: visible; }
        #viewModal { position: absolute; left: 0; top: 0; width: 100%; background: white; padding: 0; display: block; }
        .r-btns { display: none !important; }
        .receipt-paper { box-shadow: none; margin: 0 auto; width: 100%; }
    }
</style>

<div class="wrapper">
    <h2 style="color: #002855; margin-bottom: 20px;">จัดการคำสั่งซื้อ (Sale Orders Management)</h2>

    <div class="card-table">
        <table>
            <thead>
                <tr>
                    <th>รหัสบิล (Ref)</th>
                    <th>วันที่ (Date)</th>
                    <th>ลูกค้า (Customer)</th>
                    <th>ยอดรวม (Total)</th>
                    <th>พนักงาน (Staff)</th>
                    <th>จัดการ (Action)</th>
                </tr>
            </thead>
            <tbody>
                <?php while($row = mysqli_fetch_assoc($result)){ 
                    // ดึงรายละเอียดสินค้า
                    $oid = $row['order_id'];
                    $it_sql = "SELECT sod.*, p.description FROM sale_order_details sod 
                              JOIN products p ON sod.product_id = p.product_id WHERE sod.order_id = $oid";
                    $it_res = mysqli_query($conn, $it_sql);
                    $items = [];
                    while($it = mysqli_fetch_assoc($it_res)) $items[] = $it;
                ?>
                <tr>
                    <td><span class="badge-ref"><?= $row['reference_id'] ?></span></td>
                    <td><?= date('d/m/Y H:i', strtotime($row['order_date'])) ?></td>
                    <td style="text-align:left;"><?= $row['key_contact_name'] ?? 'ลูกค้าทั่วไป (Walk-in)' ?></td>
                    <td style="font-weight:bold; color:#007BFF;">฿<?= number_format($row['total_after_discount'], 2) ?></td>
                    <td><?= $row['employee_name'] ?></td>
                    <td>
                        <button class="btn-action btn-view" onclick='viewInvoice(<?= json_encode([
                            "ref" => $row["reference_id"],
                            "date" => date("d/m/Y H:i", strtotime($row["order_date"])),
                            "cust" => $row["key_contact_name"] ?? "ลูกค้าทั่วไป (Walk-in)",
                            "emp" => $row["employee_name"],
                            "sub" => (float)$row["total_before_discount"],
                            "sp" => (float)$row["special_discount"],
                            "mem" => (float)$row["membership_discount"],
                            "total" => (float)$row["total_after_discount"],
                            "items" => $items
                        ]) ?>)'>View</button>
                        <!-- <button class="btn-action btn-edit" onclick="openEdit('<?= $row['order_id'] ?>', '<?= $row['customer_id'] ?>', '<?= $row['total_after_discount'] ?>', '<?= $row['employee_id'] ?>')">Edit</button> -->
                    </td>
                </tr>
                <?php } ?>
            </tbody>
        </table>
    </div>
</div>

<div id="viewModal">
    <div class="receipt-paper">
        <div class="r-center">
            <img src="pic/logo.jpg" class="r-logo" onerror="this.src='https://placehold.co/150x60?text=LOGO'">
            <p class="r-title">Invoice/Receipt</p>
            <p class="r-small">Sport Equipment & Accessories</p>
        </div>

        <div class="r-line"><span>SO:</span><strong id="v_ref"></strong></div>
        <div class="r-line"><span>Date:</span><span id="v_date"></span></div>
        <div class="r-line"><span>Customer:</span><span id="v_cust"></span></div>
        <div class="r-line"><span>Cashier:</span><span id="v_emp"></span></div>

        <div class="r-divider"></div>
        <div id="v_items"></div>
        <div class="r-divider"></div>

        <div class="r-line"><span>Subtotal</span><span id="v_sub"></span></div>
        <div class="r-line" id="v_row_sp"><span>Special Discount</span><span id="v_sp"></span></div>
        <div class="r-line" id="v_row_mem"><span>Member Discount</span><span id="v_mem"></span></div>
        <div class="r-line r-total"><span>TOTAL</span><span id="v_total"></span></div>

        <p class="r-center" style="margin-top:30px; font-size:14px;">Thank you for your purchase!</p>

        <div class="r-btns">
            <button onclick="window.print()">Print Receipt</button>
            <button class="btn-close" onclick="closeModal('viewModal')">Close</button>
        </div>
    </div>
</div>

<div id="editModal">
    <div class="edit-box">
        <span style="position:absolute;right:15px;top:10px;cursor:pointer;font-size:24px;" onclick="closeModal('editModal')">&times;</span>
        <h3 style="margin-top:0">แก้ไขข้อมูลออเดอร์</h3>
        <form method="POST">
            <input type="hidden" name="order_id" id="e_id">
            <div style="margin-bottom:15px;">
                <label style="display:block; font-size:13px; font-weight:bold; margin-bottom:5px;">ลูกค้า</label>
                <select name="customer_id" id="e_customer" style="width:100%; padding:10px; border-radius:8px; border:1px solid #ccc;">
                    <option value="">ลูกค้าทั่วไป (Walk-in)</option>
                    <?php mysqli_data_seek($customers_list, 0); while($c = mysqli_fetch_assoc($customers_list)) echo "<option value='".$c['customer_id']."'>".$c['key_contact_name']."</option>"; ?>
                </select>
            </div>
            <div style="margin-bottom:15px;">
                <label style="display:block; font-size:13px; font-weight:bold; margin-bottom:5px;">ยอดรวมชำระ (฿)</label>
                <input type="number" step="0.01" name="total_after_discount" id="e_total" style="width:100%; padding:10px; border-radius:8px; border:1px solid #ccc;" required>
            </div>
            <div style="margin-bottom:20px;">
                <label style="display:block; font-size:13px; font-weight:bold; margin-bottom:5px;">พนักงาน</label>
                <select name="employee_id" id="e_emp" style="width:100%; padding:10px; border-radius:8px; border:1px solid #ccc;" required>
                    <?php mysqli_data_seek($employees_list, 0); while($e = mysqli_fetch_assoc($employees_list)) echo "<option value='".$e['employee_id']."'>".$e['name']."</option>"; ?>
                </select>
            </div>
            <button type="submit" name="update" style="width:100%; background:#007BFF; color:white; border:none; padding:12px; border-radius:8px; font-weight:bold; cursor:pointer;">Update Order</button>
        </form>
    </div>
</div>

<script>
function viewInvoice(data) {
    document.getElementById("viewModal").style.display = "flex";
    document.getElementById("v_ref").innerText = data.ref;
    document.getElementById("v_date").innerText = data.date;
    document.getElementById("v_cust").innerText = data.cust;
    document.getElementById("v_emp").innerText = data.emp;
    document.getElementById("v_sub").innerText = data.sub.toLocaleString(undefined, {minimumFractionDigits: 2});
    document.getElementById("v_total").innerText = "฿" + data.total.toLocaleString(undefined, {minimumFractionDigits: 2});

    let itemsHtml = "";
    data.items.forEach(item => {
        itemsHtml += `<div class="r-item">
            <span>${item.description} x${item.quantity}</span>
            <span>${(item.unit_price * item.quantity).toLocaleString(undefined, {minimumFractionDigits: 2})}</span>
        </div>`;
    });
    document.getElementById("v_items").innerHTML = itemsHtml;

    document.getElementById("v_row_sp").style.display = data.sp > 0 ? "flex" : "none";
    document.getElementById("v_sp").innerText = "-" + data.sp.toLocaleString(undefined, {minimumFractionDigits: 2});
    
    document.getElementById("v_row_mem").style.display = data.mem > 0 ? "flex" : "none";
    document.getElementById("v_mem").innerText = "-" + data.mem.toLocaleString(undefined, {minimumFractionDigits: 2});
}

function openEdit(id, customer_id, total, employee_id){
    document.getElementById("editModal").style.display = "flex";
    document.getElementById("e_id").value = id;
    document.getElementById("e_customer").value = customer_id;
    document.getElementById("e_total").value = total;
    document.getElementById("e_emp").value = employee_id;
}

function closeModal(id){ document.getElementById(id).style.display = "none"; }

window.onclick = function(event) {
    if (event.target == document.getElementById("viewModal") || event.target == document.getElementById("editModal")) {
        closeModal("viewModal");
        closeModal("editModal");
    }
}
</script>

<?php if(isset($_GET['updated'])){ ?>
    <script>Swal.fire({ icon: 'success', title: 'อัปเดตสำเร็จ!', text: 'ข้อมูลได้รับการแก้ไขแล้ว', timer: 1500, showConfirmButton: false });</script>
<?php } ?>

<?php require_once "footer.php"; ?>