<?php
session_start();
include("config.php");

// บังคับตั้งค่าโซนเวลาเป็นของประเทศไทยเพื่อให้เวลาบนใบเสร็จตรง
date_default_timezone_set('Asia/Bangkok');

if (!isset($_POST['cart_data']) || !isset($_POST['summary_data'])) {
    die("ไม่มีข้อมูลออเดอร์ <a href='product.php'>กลับ</a>");
}

$cart = json_decode($_POST['cart_data'], true);
$summary = json_decode($_POST['summary_data'], true);

if (empty($cart)) {
    die("ตะกร้าว่าง <a href='product.php'>กลับ</a>");
}

/* =========================
   จัดการข้อมูลลูกค้า
========================= */
$customer_id = 'NULL';
$customer_name = "ลูกค้าทั่วไป (Walk-in)";

if (!empty($summary['customerCode'])) {
    $code = mysqli_real_escape_string($conn, $summary['customerCode']);
    $customer_name = mysqli_real_escape_string($conn, $summary['customerName']);

    $res = $conn->query("SELECT customer_id FROM customers WHERE customer_code = '$code'");

    if ($res && $res->num_rows > 0) {
        $row = $res->fetch_assoc();
        $customer_id = $row['customer_id'];
    }
}

/* =========================
   สร้าง PO Reference
========================= */
$date_prefix = date('dmY');

$sql_last_po = "SELECT po_reference FROM sale_orders 
                WHERE po_reference LIKE 'PO-$date_prefix%' 
                ORDER BY po_reference DESC LIMIT 1";

$res_last_po = $conn->query($sql_last_po);

if ($res_last_po && $res_last_po->num_rows > 0) {
    $row_po = $res_last_po->fetch_assoc();
    $last_number = (int)substr($row_po['po_reference'], -5);
    $new_number = str_pad($last_number + 1, 5, '0', STR_PAD_LEFT);
} else {
    $new_number = '00001';
}

$po_reference = 'PO-' . $date_prefix . $new_number;
$reference_id = 'SO' . date('Ymd_His');

// จัดการข้อมูลพนักงาน
$employee_id = isset($_SESSION['employee_id']) ? (int)$_SESSION['employee_id'] : 1;
$emp_name = "General Staff";

$sql_emp = "SELECT name FROM employees WHERE employee_id = $employee_id";
$res_emp = $conn->query($sql_emp);
if ($res_emp && $res_emp->num_rows > 0) {
    $row_emp = $res_emp->fetch_assoc();
    $emp_name = $row_emp['name'];
} elseif (isset($_SESSION['username'])) {
    $emp_name = $_SESSION['username'];
}

/* =========================
   สรุปยอด
========================= */
$total_before = (float)$summary['subtotal'];
$mem_discount = (float)$summary['memberDiscount'];
$auto_discount = isset($summary['autoDiscount']) ? (float)$summary['autoDiscount'] : 0;
$selected_promo = isset($summary['selectedPromo']) ? (float)$summary['selectedPromo'] : 0;
$sp_discount = $auto_discount + $selected_promo;
$total_after  = (float)$summary['finalTotal'];

/* =========================
   บันทึก Sale Order
========================= */
$status = 'Paid';
$order_id_post = (isset($_POST['order_id']) && $_POST['order_id'] !== '') ? (int)$_POST['order_id'] : null;

if ($order_id_post) {
    // ---------------------------------------------------------
    // 1. กรณีมาจากหน้าพักบิล (Unpaid) ให้อัปเดตบิลเดิมเป็น Paid
    // ---------------------------------------------------------
    $sql_order = "UPDATE sale_orders SET 
                    po_reference = '$po_reference',
                    customer_id = $customer_id, 
                    employee_id = $employee_id, 
                    total_before_discount = $total_before, 
                    membership_discount = $mem_discount, 
                    special_discount = $sp_discount,
                    total_after_discount = $total_after, 
                    status = '$status' 
                  WHERE order_id = $order_id_post";
                  
    if ($conn->query($sql_order) !== TRUE) {
        die("Error updating order: " . $conn->error);
    }
    
    $order_id = $order_id_post;
    
    // ลบรายการสินค้าเดิมออกก่อน เพื่อเตรียม Insert รายการล่าสุดลงไป
    $conn->query("DELETE FROM sale_order_details WHERE order_id = $order_id");

} else {
    // ---------------------------------------------------------
    // 2. กรณีลูกค้า Walk-in ซื้อเลย (ไม่ได้พักบิล) สร้างบิลใหม่
    // ---------------------------------------------------------
    $sql_order = "INSERT INTO sale_orders 
    (reference_id, po_reference, customer_id, employee_id,
     total_before_discount, membership_discount,
     special_discount, total_after_discount, status)
    VALUES
    ('$reference_id','$po_reference',$customer_id,$employee_id,
     $total_before,$mem_discount,$sp_discount,$total_after,'$status')";

    if ($conn->query($sql_order) !== TRUE) {
        die("Error saving order: " . $conn->error);
    }
    
    $order_id = $conn->insert_id;
}

/* =========================
   บันทึกรายการสินค้า + ตัดสต๊อก
========================= */
foreach ($cart as $item) {

    $p_id = (int)$item['id'];
    $qty = (int)$item['qty'];
    $price = (float)$item['price'];
    $subtotal_item = $qty * $price;

    // บันทึกลง Detail
    $sql_detail = "INSERT INTO sale_order_details
        (order_id, product_id, quantity, unit_price, subtotal)
        VALUES
        ($order_id, $p_id, $qty, $price, $subtotal_item)";
    $conn->query($sql_detail);

    // ตัดสต๊อกสินค้า
    $sql_update_stock = "UPDATE products
                         SET amount = amount - $qty
                         WHERE product_id = $p_id";
    $conn->query($sql_update_stock);
}

/* =========================
   บันทึกข้อมูลลงตาราง Invoices (ดึงมาจากระบบเดิม)
========================= */
$inv_ref = 'INV' . date('Ymd_His');
$conn->query("INSERT INTO invoices (reference_id, order_id, invoice_date, payment_method, total_amount) 
              VALUES ('$inv_ref', $order_id, NOW(), 'Cash', $total_after)");

?>
<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="UTF-8">
<title>Araii Ni - Receipt</title>
<style>
body{
background:#f4f5f7;
font-family:'Courier New',monospace;
display:flex;
justify-content:center;
padding:40px 20px
}
.receipt{
background:white;
max-width:380px;
width:100%;
padding:25px;
border-radius:8px;
box-shadow:0 10px 25px rgba(0,0,0,.1)
}
.logo-container {
text-align:center;
margin-bottom:15px;
}
.logo-container img {
max-width:120px;
height:auto;
object-fit:contain;
}
h1{text-align:center;font-size:22px;margin-bottom:5px}
.small{text-align:center;font-size:12px;color:#666;margin-bottom:20px}
.line{display:flex;justify-content:space-between;font-size:13px;margin-bottom:4px}
.divider{border-top:1px dashed #ccc;margin:15px 0}
.item{display:flex;justify-content:space-between;font-size:14px;margin-bottom:8px}
.total{font-weight:bold;font-size:18px;margin-top:10px}
.btns{display:flex;gap:10px;margin-top:25px}
button,a{
flex:1;
padding:10px;
border-radius:6px;
font-weight:bold;
text-align:center;
text-decoration:none;
border:2px solid #111;
cursor:pointer
}
.btn-done{background:#111;color:white}
@media print{
body{background:white;padding:0}
.receipt{box-shadow:none}
.btns{display:none}
}
</style>
</head>
<body>

<div class="receipt">
<div class="logo-container">
    <img src="pic/logo.jpg" alt="araii ni" onerror="this.src='https://placehold.co/150x50/eef0f4/999999?text=Logo';">
</div>

<h1>Invoice/Receipt</h1>
<div class="small">Sport Equipment & Accessories</div>

<div class="line"><span>SO:</span><strong><?php echo $reference_id; ?></strong></div>
<div class="line"><span>Date:</span><span><?php echo date('d/m/Y H:i'); ?></span></div>
<div class="line"><span>Customer:</span><span><?php echo htmlspecialchars($customer_name); ?></span></div>
<div class="line"><span>Cashier:</span><span><?php echo htmlspecialchars($emp_name); ?></span></div>

<div class="divider"></div>

<?php foreach ($cart as $item): ?>
<div class="item">
<span><?php echo htmlspecialchars($item['name']); ?> x<?php echo $item['qty']; ?></span>
<span><?php echo number_format($item['price']*$item['qty'],2); ?></span>
</div>
<?php endforeach; ?>

<div class="divider"></div>

<div class="line">
<span>Subtotal</span>
<span><?php echo number_format($total_before,2); ?></span>
</div>

<?php if($auto_discount>0): ?>
<div class="line">
<span>Discount (5%)</span>
<span>-<?php echo number_format($auto_discount,2); ?></span>
</div>
<?php endif; ?>

<?php if($selected_promo>0): ?>
<div class="line">
<span>Promotion Discount</span>
<span>-<?php echo number_format($selected_promo,2); ?></span>
</div>
<?php endif; ?>

<?php if($mem_discount>0): ?>
<div class="line">
<span>Member Discount</span>
<span>-<?php echo number_format($mem_discount,2); ?></span>
</div>
<?php endif; ?>

<div class="line total">
<span>TOTAL</span>
<span>฿<?php echo number_format($total_after,2); ?></span>
</div>

<div style="text-align:center;margin-top:20px">
Thank you for your purchase!
</div>

<div class="btns">
<button onclick="window.print()">Print</button>
<a href="#" class="btn-done" onclick="finishOrder()">Done</a>

<script>
function finishOrder(){
    localStorage.removeItem("pos_cart");
    localStorage.removeItem("pos_customer");
    localStorage.removeItem("pos_current_order_id");
    window.location.href="product.php";
}
</script>
</div>

</div>

</body>
</html>