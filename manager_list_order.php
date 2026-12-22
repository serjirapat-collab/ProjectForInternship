<?php
// เริ่มประมวลผลก่อนดึง Header
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include("config.php");

$conn = mysqli_connect("localhost", "root", "", "araiini");
if (!$conn) die("Connection failed: " . mysqli_connect_error());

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

require_once "manager_header.php";
?>

<style>
    /* CSS ตารางหน้า List */
    .card-table { background: white; border-radius: 15px; box-shadow: 0 10px 25px rgba(0,0,0,0.05); overflow: hidden; margin-bottom: 30px; }
    table { width: 100%; border-collapse: collapse; }
    th { background: #002855; color: white; padding: 15px; text-align: center; font-size: 14px; }
    td { padding: 15px 20px; border-bottom: 1px solid #f1f5f9; text-align: center; color: #475569; font-size: 14px; }
    tr:hover { background: #f8fafc; }
    .badge-ref { background: #e6f2ff; color: #007BFF; padding: 6px 12px; border-radius: 8px; font-weight: 700; }

    /* Pop-up Overlay */
    #viewModal {
        display: none; position: fixed; inset: 0; 
        background: rgba(0, 0, 0, 0.75); 
        z-index: 9999; overflow-y: auto; align-items: flex-start; justify-content: center; padding: 40px 10px;
    }

    /* ตัวใบเสร็จขนาดใหญ่ขึ้น (450px) สไตล์ save_order */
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
    .r-total { font-weight: bold; font-size: 22px; margin-top: 15px; border-top: 1px solid #000; padding-top: 10px; }
    
    .r-btns { display: flex; gap: 15px; margin-top: 30px; }
    .r-btns button { flex: 1; padding: 12px; border: 2px solid #000; font-weight: bold; cursor: pointer; background: #fff; font-size: 16px; }
    .r-btns .btn-close { background: #000; color: #fff; }

    .action-btn { padding: 8px 16px; border: none; border-radius: 8px; cursor: pointer; font-weight: 600; font-size: 13px; background: #e2e8f0; color: #475569; }

    @media print {
        body * { visibility: hidden; }
        #viewModal, #viewModal .receipt-paper, #viewModal .receipt-paper * { visibility: visible; }
        #viewModal { position: absolute; left: 0; top: 0; width: 100%; background: white; padding: 0; display: block; }
        .r-btns { display: none !important; }
        .receipt-paper { box-shadow: none; margin: 0 auto; width: 100%; }
    }
</style>

<div class="wrapper">
    <h2 style="color: #002855; margin-bottom: 20px;">ประวัติคำสั่งซื้อ (Sale Orders - View Only)</h2>

    <div class="card-table" style="overflow-x: auto;">
        <table>
            <thead>
                <tr>
                    <th width="150">รหัสบิล (Order Ref)</th>
                    <th>วันที่ทำรายการ (Date)</th>
                    <th style="text-align: left;">ชื่อลูกค้า (Customer Name)</th>
                    <th>ยอดรวม (Grand Total)</th>
                    <th>พนักงาน (In-Charge)</th>
                    <th width="100">รายละเอียด</th>
                </tr>
            </thead>
            <tbody>
                <?php while($row = mysqli_fetch_assoc($result)){ 
                    // ดึงรายละเอียดสินค้าของแต่ละออเดอร์
                    $oid = $row['order_id'];
                    $it_sql = "SELECT sod.*, p.description FROM sale_order_details sod 
                              JOIN products p ON sod.product_id = p.product_id WHERE sod.order_id = $oid";
                    $it_res = mysqli_query($conn, $it_sql);
                    $items = [];
                    while($it = mysqli_fetch_assoc($it_res)) $items[] = $it;
                ?>
                <tr>
                    <td><span class="badge-ref"><?= $row['reference_id'] ?></span></td>
                    <td class="date-text"><?= date('d/m/Y H:i', strtotime($row['order_date'])) ?></td>
                    <td style="font-weight: 600; text-align: left; padding-left: 20px;">
                        <?= $row['key_contact_name'] ? htmlspecialchars($row['key_contact_name']) : '<span style="color:#cbd5e1">ลูกค้าทั่วไป (Walk-in)</span>' ?>
                    </td>
                    <td style="font-weight: 700; color: #007BFF;">฿<?= number_format($row['total_after_discount'], 2) ?></td>
                    <td><?= htmlspecialchars($row['employee_name']) ?></td>
                    <td>
                        <button class="action-btn" onclick='viewInvoice(<?= json_encode([
                            "ref" => $row["reference_id"],
                            "date" => date("d/m/Y H:i", strtotime($row["order_date"])),
                            "cust" => $row["key_contact_name"] ?? "ลูกค้าทั่วไป (Walk-in)",
                            "emp" => $row["employee_name"],
                            "sub" => (float)$row["total_before_discount"],
                            "sp" => (float)$row["special_discount"],
                            "mem" => (float)$row["membership_discount"],
                            "total" => (float)$row["total_after_discount"],
                            "items" => $items
                        ]) ?>)'>view</button>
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
            <button class="btn-close" onclick="closeModal()">Close</button>
        </div>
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

function closeModal(){
    document.getElementById("viewModal").style.display = "none";
}

window.onclick = function(event) {
    if (event.target == document.getElementById("viewModal")) {
        closeModal();
    }
}
</script>

<?php
require_once "manager_footer.php";
?>