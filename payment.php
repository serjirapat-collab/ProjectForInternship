<?php
session_start();
include("config.php");

$conn = mysqli_connect("localhost", "root", "", "araiini");
if (!$conn) die("Connection failed");

// ==========================================
// ลอจิกบันทึกการชำระเงิน (เผื่อสำหรับการใช้งาน Direct POST ในหน้าเดียวกัน)
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['summary_data']) && $_SERVER['SCRIPT_NAME'] === '/payment.php') {
    $cart = json_decode($_POST['cart_data'], true);
    $summary = json_decode($_POST['summary_data'], true);
    $order_id_post = (isset($_POST['order_id']) && $_POST['order_id'] !== '') ? (int)$_POST['order_id'] : null;

    $emp_id = isset($_SESSION['employee_id']) ? (int)$_SESSION['employee_id'] : 1; 
    
    // หา customer_id ถ้ามี
    $cust_id = "NULL";
    if (!empty($summary['customerCode'])) {
        $c_code = $conn->real_escape_string($summary['customerCode']);
        $c_res = $conn->query("SELECT customer_id FROM customers WHERE customer_code = '$c_code'");
        if ($c_res && $c_res->num_rows > 0) {
            $c_row = $c_res->fetch_assoc();
            $cust_id = $c_row['customer_id'];
        }
    }

    $subtotal = (float)$summary['subtotal'];
    $member_discount = (float)$summary['memberDiscount'];
    $promo_discount = (float)$summary['promoDiscount']; 
    $total = (float)$summary['finalTotal'];

    if ($order_id_post) {
        $sql_update = "UPDATE sale_orders SET 
                        customer_id = $cust_id, 
                        employee_id = $emp_id, 
                        total_before_discount = $subtotal, 
                        membership_discount = $member_discount, 
                        special_discount = $promo_discount,
                        total_after_discount = $total,
                        status = 'Paid' 
                       WHERE order_id = $order_id_post";
        $conn->query($sql_update);
        $order_id = $order_id_post;
        $conn->query("DELETE FROM sale_order_details WHERE order_id = $order_id");
    } else {
        $ref_id = 'SO' . date('Ymd_His');
        $sql_insert = "INSERT INTO sale_orders (reference_id, order_date, customer_id, employee_id, total_before_discount, membership_discount, special_discount, total_after_discount, status) 
                       VALUES ('$ref_id', NOW(), $cust_id, $emp_id, $subtotal, $member_discount, $promo_discount, $total, 'Paid')";
        $conn->query($sql_insert);
        $order_id = $conn->insert_id;
    }

    foreach ($cart as $item) {
        $p_id = (int)$item['id'];
        $qty = (int)$item['qty'];
        $price = (float)$item['price'];
        $item_sub = $qty * $price;
        $conn->query("INSERT INTO sale_order_details (order_id, product_id, quantity, unit_price, subtotal) VALUES ($order_id, $p_id, $qty, $price, $item_sub)");
        $conn->query("UPDATE products SET amount = amount - $qty WHERE product_id = $p_id");
    }
    
    $inv_ref = 'INV' . date('Ymd_His');
    $conn->query("INSERT INTO invoices (reference_id, order_id, invoice_date, payment_method, total_amount) VALUES ('$inv_ref', $order_id, NOW(), 'Cash', $total)");

    echo "<script>
        localStorage.removeItem('pos_cart');
        localStorage.removeItem('pos_customer');
        localStorage.removeItem('pos_current_order_id');
        alert('ชำระเงินสำเร็จ! เรียบร้อยแล้ว');
        window.location.href='product.php';
    </script>";
    exit;
}

// ==========================================
// ถ้ามี parameter order_id ส่งมาตอนโหลดหน้า (มาจากบิล)
// ==========================================
$order_id_get = isset($_GET['order_id']) ? (int)$_GET['order_id'] : 0;
if ($order_id_get > 0) {
    // ดึงสินค้า
    $details = $conn->query("
        SELECT d.*, p.description 
        FROM sale_order_details d
        JOIN products p ON d.product_id = p.product_id
        WHERE d.order_id = $order_id_get
    ");

    $cart_from_db = [];
    while($row = $details->fetch_assoc()){
        $cart_from_db[] = [
            "id" => $row['product_id'],
            "name" => $row['description'],
            "price" => $row['unit_price'],
            "qty" => $row['quantity']
        ];
    }

    echo "<script>
        localStorage.setItem('pos_cart', '".json_encode($cart_from_db)."');
    </script>";
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Araii Ni - Payment</title>
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">

<style>
*{margin:0;padding:0;box-sizing:border-box;font-family:system-ui}
body{background:linear-gradient(135deg,#eef2f7,#e3e9f2); position:relative; min-height: 100vh;}
.wrapper{display:flex;justify-content:center; align-items:center; min-height:100vh; padding:50px}
.checkout{
width:550px;
background:white;
border-radius:22px;
padding:30px;
box-shadow:0 25px 50px rgba(0,0,0,.1)
}
h2{text-align:center;margin-bottom:25px}

.cart-item{
display:flex;
justify-content:space-between;
background:#f4f6fa;
padding:14px;
border-radius:12px;
margin-bottom:10px;
font-weight:500
}

.summary{
margin-top:20px;
border-top:1px solid #eee;
padding-top:15px
}
.row{
display:flex;
justify-content:space-between;
margin-bottom:8px
}
.total{
font-weight:bold;
font-size:22px;
color:#111;
margin-top: 10px;
}

/* --- ส่วนของ UI เลือกโปรโมชั่น --- */
.promo-box{
margin-top:20px;
padding:18px;
background:#f9fbff;
border-radius:16px;
border: 1px solid #e2e8f0;
}
.promo-box label.title {
display: block;
font-size: 16px;
font-weight: bold;
color: #1e293b;
margin-bottom: 15px;
}
.promo-grid {
display: grid;
grid-template-columns: repeat(2, 1fr);
gap: 10px;
}
.promo-card {
cursor: pointer;
}
.promo-card input {
display: none; 
}
.promo-card .card-content {
display: flex;
flex-direction: column;
align-items: center;
justify-content: center;
text-align: center;
gap: 8px;
padding: 15px 10px;
border: 2px solid #eef2f7;
border-radius: 12px;
background: #ffffff;
transition: all 0.2s ease;
font-size: 13px;
font-weight: 600;
color: #64748b;
height: 100%;
}
.promo-card .card-content i {
font-size: 20px;
color: #94a3b8;
}
.promo-card input:checked + .card-content {
border-color: #2563eb;
background: #eff6ff;
color: #1e3a8a;
box-shadow: 0 4px 10px rgba(37, 99, 235, 0.1);
}
.promo-card input:checked + .card-content i {
color: #2563eb;
}

.pay-btn{
width:100%;
margin-top:25px;
padding:16px;
border:none;
border-radius:18px;
background:green;
color:white;
font-size:18px;
font-weight:bold;
cursor:pointer;
transition: transform 0.2s;
}
.pay-btn:hover {
transform: translateY(-2px);
box-shadow: 0 8px 15px rgba(0, 128, 0, 0.2);
}

/* MODAL */
.cash-modal{
position:fixed;
inset:0;
background:rgba(0,0,0,.45);
display:none;
align-items:center;
justify-content:center;
z-index: 2000;
}
.cash-box{
background:white;
width:430px;
border-radius:22px;
padding:30px;
box-shadow:0 30px 60px rgba(0,0,0,.25)
}
.cash-total{
text-align:center;
font-size:24px;
font-weight:bold;
margin-bottom:20px
}
.cash-input{
width:100%;
padding:16px;
font-size:20px;
border:1px solid #ddd;
border-radius:14px;
text-align:right;
margin-bottom:15px
}
.quick-buttons{
display:grid;
grid-template-columns:repeat(4,1fr);
gap:10px;
margin-bottom:15px
}
.quick-buttons button{
padding:12px;
border:none;
border-radius:12px;
background:#eef2f7;
font-weight:bold;
cursor:pointer
}
.cash-change{
text-align:center;
font-size:18px;
margin-bottom:20px;
min-height:24px
}
.cash-actions{
display:flex;
gap:12px
}
.cash-actions button{
flex:1;
padding:14px;
border:none;
border-radius:14px;
font-weight:bold;
cursor:pointer
}
.btn-cancel{background:#ddd}
.btn-confirm{background:green;color:white}
.btn-confirm:disabled{background:#aaa}

/* --- CSS สำหรับปุ่ม Back --- */
.btn-back-absolute {
    position: absolute;
    top: 30px;
    left: 30px;
    display: inline-flex;
    align-items: center;
    gap: 10px;
    padding: 12px 20px;
    background: white;
    color: #111;
    text-decoration: none;
    border-radius: 12px;
    font-weight: 600;
    font-size: 15px;
    box-shadow: 0 8px 20px rgba(0,0,0,0.06);
    transition: all 0.3s ease;
    border: 1px solid #eaeaea;
    z-index: 1000;
}
.btn-back-absolute:hover {
    background: #002855;
    color: white;
    transform: translateX(-5px);
    box-shadow: 0 12px 25px rgba(0,40,85,0.2);
}
@media (max-width: 768px) {
    .btn-back-absolute {
        top: 15px;
        left: 15px;
        padding: 10px 15px;
        font-size: 14px;
    }
}
</style>
</head>
<body>

<a href="product.php" class="btn-back-absolute">
    <i class="fa-solid fa-arrow-left"></i> กลับไปหน้าขายสินค้า
</a>

<div class="wrapper">
<div class="checkout">

<h2>สรุปการชำระเงิน</h2>

<div id="cart-items"></div>

<div class="summary">
    <div class="row"><span>Subtotal</span><span id="subtotal">฿0.00</span></div>
    <div class="row"><span>Member Discount</span><span id="memberDiscount">- ฿0.00</span></div>
    
    <div class="row" id="row-auto-discount" style="display:none; color:#f59e0b; font-weight:bold;">
        <span>Special Discount (5%)
 <small style="font-weight:normal; color:#64748b;">(ยอดซื้อ 10,000 ขึ้นไป)</small></span>
        <span id="autoDiscount">- ฿0 .00</span>
    </div>

    <div class="row" id="row-promo-discount" style="display:none; color:#2563eb; font-weight:bold;">
        <span>Promotion Discount</span>
        <span id="promoDiscount">- ฿0.00</span>
    </div>

    <div class="row total"><span>Total</span><span id="total">฿0.00</span></div>
</div>

<div class="promo-box">
    <label class="title"><i class="fa-solid fa-tags"></i> เลือกโปรโมชั่นพิเศษ</label>
    <div class="promo-grid">
        <label class="promo-card" style="grid-column: 1 / -1;">
            <input type="radio" name="promo_select" value="none" checked onchange="applyPromo()">
            <div class="card-content" style="flex-direction: row;">
                <i class="fa-solid fa-ban"></i>
                <span>ไม่ใช้โปรโมชั่นเสริม</span>
            </div>
        </label>
        <label class="promo-card">
            <input type="radio" name="promo_select" value="newyear" onchange="applyPromo()">
            <div class="card-content">
                <i class="fa-solid fa-gift"></i>
                <span>ปีใหม่ ลด 10%<br><small>(ตั้งแต่วันที่ 29 ธ.ค. - 2 ม.ค.)</small></span>
            </div>
        </label>
        <label class="promo-card">
            <input type="radio" name="promo_select" value="valentine" onchange="applyPromo()">
            <div class="card-content">
                <i class="fa-solid fa-heart"></i>
                <span>วาเลนไทน์ ลด 14%<br><small>(ซื้อรองเท้า 2 คู่ขึ้นไป)</small></span>
            </div>
        </label>
        <label class="promo-card">
            <input type="radio" name="promo_select" value="school" onchange="applyPromo()">
            <div class="card-content">
                <i class="fa-solid fa-id-card-clip"></i>
                <span>Back to School ลด 10%<br><small>(แสดงบัตร นร./นศ.)</small></span>
            </div>
        </label>
        <label class="promo-card">
            <input type="radio" name="promo_select" value="anniversary" onchange="applyPromo()">
            <div class="card-content">
                <i class="fa-solid fa-store"></i>
                <span>ครบรอบร้าน เดือน 9 ลด 9%<br><small>(ทุกรุ่น ตั้งแต่วันที่ 9 ก.ย.- 16 ก.ย.)</small></span>
            </div>
        </label>
    </div>
</div>

<button class="pay-btn" onclick="openModal()">Confirm & Receive Cash</button>

</div>
</div>

<div class="cash-modal" id="cashModal">
<div class="cash-box">
<div class="cash-total" id="modalTotal"></div>

<input type="number" id="cashReceived" class="cash-input" placeholder="รับเงินมาเท่าไหร่">

<div class="quick-buttons">
<button onclick="addCash(1000)">1000</button>
<button onclick="addCash(2000)">2000</button>
<button onclick="addCash(5000)">5000</button>
<button onclick="addCash(10000)">10000</button>
</div>

<div class="cash-change" id="cashChange"></div>

<div class="cash-actions">
<button class="btn-cancel" onclick="closeModal()">ยกเลิก</button>
<button class="btn-confirm" id="confirmBtn" onclick="submitCash()" disabled>ยืนยัน</button>
</div>

</div>
</div>

<script>
let cart = JSON.parse(localStorage.getItem('pos_cart')) || [];
let customer = JSON.parse(localStorage.getItem('pos_customer')) || null;

let subtotal=0;
let memberDiscount=0;
let promoDiscount=0; 
let selectedPromoAmount=0; 
let total=0;

updateUI();

function updateUI(){
    const container=document.getElementById('cart-items');
    container.innerHTML="";
    subtotal=0;

    cart.forEach(item=>{
        subtotal += item.price*item.qty;
        container.innerHTML+=`
        <div class="cart-item">
        <div>${item.name} x ${item.qty}</div>
        <div>฿${(item.price*item.qty).toLocaleString('th-TH', {minimumFractionDigits: 2})}</div>
        </div>`;
    });

    // 1. คำนวณ Membership Discount
    memberDiscount = customer ? subtotal*(customer.discount/100) : 0;

    // 2. คำนวณส่วนลดอัตโนมัติ 10% ถ้ายอด >= 10,000
    let autoSpecialDiscount = (subtotal >= 10000) ? subtotal * 0.05 : 0;
    
    let rowAuto = document.getElementById('row-auto-discount');
    if (autoSpecialDiscount > 0) {
        rowAuto.style.display = 'flex';
        document.getElementById('autoDiscount').innerText = "- ฿" + autoSpecialDiscount.toLocaleString('th-TH', {minimumFractionDigits: 2});
    } else {
        rowAuto.style.display = 'none';
    }

    // 3. จัดการแสดงผลส่วนลดจากโปรโมชั่นที่เลือก (4 โปร)
    let rowPromo = document.getElementById('row-promo-discount');
    if (selectedPromoAmount > 0) {
        rowPromo.style.display = 'flex';
        document.getElementById('promoDiscount').innerText = "- ฿" + selectedPromoAmount.toLocaleString('th-TH', {minimumFractionDigits: 2});
    } else {
        rowPromo.style.display = 'none';
    }

    // จับยอดลดสองตัวมารวมกันไว้ เพื่อรันตอน Submit เข้า Database
    promoDiscount = autoSpecialDiscount + selectedPromoAmount;

    // คำนวณยอดรวมสุดท้าย
    total = subtotal - memberDiscount - promoDiscount;

    // อัปเดต UI
    document.getElementById('subtotal').innerText = "฿" + subtotal.toLocaleString('th-TH', {minimumFractionDigits: 2});
    document.getElementById('memberDiscount').innerText = "- ฿" + memberDiscount.toLocaleString('th-TH', {minimumFractionDigits: 2});
    document.getElementById('total').innerText = "฿" + total.toLocaleString('th-TH', {minimumFractionDigits: 2});
}

function applyPromo(){
    let selected = document.querySelector('input[name="promo_select"]:checked').value;
    selectedPromoAmount = 0; // รีเซ็ตค่าก่อนคำนวณใหม่

    if (selected === "none") {
        selectedPromoAmount = 0;
    } 
    else if (selected === "newyear") {
        selectedPromoAmount = subtotal * 0.10;
    } 
    else if (selected === "valentine") {
        let totalQty = cart.reduce((sum, item) => sum + parseInt(item.qty), 0);
        if (totalQty >= 2) {
            selectedPromoAmount = subtotal * 0.14; 
        } else {
            alert("โปรโมชั่นวันวาเลนไทน์: ต้องซื้อสินค้ารวม 2 คู่ (ชิ้น) ขึ้นไป ถึงจะได้รับส่วนลด");
            document.querySelector('input[value="none"]').checked = true;
            selectedPromoAmount = 0;
        }
    } 
    else if (selected === "school") {
        selectedPromoAmount = subtotal * 0.10;
    } 
    else if (selected === "anniversary") {
        selectedPromoAmount = subtotal * 0.09;
    }

    updateUI();
}

function openModal(){
    if(cart.length===0){alert("ตะกร้าว่าง");return;}
    document.getElementById('modalTotal').innerText="ยอดสุทธิ ฿"+total.toLocaleString('th-TH', {minimumFractionDigits: 2});
    document.getElementById('cashModal').style.display="flex";
    document.getElementById('cashReceived').value="";
    document.getElementById('confirmBtn').disabled=true;
    document.getElementById('cashChange').innerText="";
}

document.getElementById('cashReceived').addEventListener('input',calculateChange);

function addCash(amount){
    let input=document.getElementById('cashReceived');
    input.value=(parseFloat(input.value||0)+amount);
    calculateChange();
}

function calculateChange(){
    let received=parseFloat(document.getElementById('cashReceived').value||0);
    let diff=received-total;

    if(diff>0){
        document.getElementById('cashChange').innerHTML="<span style='color:green;font-weight:bold'>เงินทอน: ฿"+diff.toLocaleString('th-TH', {minimumFractionDigits: 2})+"</span>";
        document.getElementById('confirmBtn').disabled=false;
    }
    else if(diff===0){
        document.getElementById('cashChange').innerHTML="<span style='color:green;font-weight:bold'>รับเงินครบพอดี</span>";
        document.getElementById('confirmBtn').disabled=false;
    }
    else{
        let shortage=Math.abs(diff);
        document.getElementById('cashChange').innerHTML="<span style='color:red;font-weight:bold'>เงินขาดอีก ฿"+shortage.toLocaleString('th-TH', {minimumFractionDigits: 2})+"</span>";
        document.getElementById('confirmBtn').disabled=true;
    }
}

function closeModal(){
    document.getElementById('cashModal').style.display="none";
}

function submitCash(){

    let received=parseFloat(document.getElementById('cashReceived').value||0);
    let diff=received-total;

    if(diff<0){ alert("เงินยังไม่พอ"); return; }

    let autoDiscount = (subtotal >= 10000) ? subtotal * 0.05 : 0;

    let summaryData={
        subtotal:subtotal,
        memberDiscount:memberDiscount,
        autoDiscount:autoDiscount,
        selectedPromo:selectedPromoAmount,
        finalTotal:total,
        customerCode: customer ? customer.code : "",
        customerName: customer ? customer.name : ""
    };

    let form=document.createElement("form");
    form.method="POST";
    
    // ชี้ Action ไปหน้า Receipt (save_order.php) เพื่อให้ออกใบเสร็จได้
    form.action="save_order.php";

    let cartInput=document.createElement("input");
    cartInput.type="hidden";
    cartInput.name="cart_data";
    cartInput.value=JSON.stringify(cart);
    form.appendChild(cartInput);

    let summaryInput=document.createElement("input");
    summaryInput.type="hidden";
    summaryInput.name="summary_data";
    summaryInput.value=JSON.stringify(summaryData);
    form.appendChild(summaryInput);

    // ตรวจสอบและส่ง order_id ของบิลเดิมกลับไปเพื่อให้อัปเดตสถานะ
    let currentOrderId = localStorage.getItem('pos_current_order_id') || "";
    let orderIdInput = document.createElement("input");
    orderIdInput.type = "hidden";
    orderIdInput.name = "order_id";
    orderIdInput.value = currentOrderId;
    form.appendChild(orderIdInput);

    document.body.appendChild(form);
    form.submit();
}
</script>

</body>
</html>