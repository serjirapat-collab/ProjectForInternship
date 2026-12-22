<?php
session_start();
include("config.php");

$conn = mysqli_connect("localhost", "root", "", "araiini");
if (!$conn) die("Connection failed");

// =============================
// DELETE BILL
// =============================
if(isset($_GET['delete']) && isset($_GET['order_id'])){
    $order_id = (int)$_GET['order_id'];

    $conn->query("DELETE FROM sale_order_details WHERE order_id = $order_id");
    $conn->query("DELETE FROM sale_orders WHERE order_id = $order_id AND status='Unpaid'");

    header("Location: bill.php");
    exit();
}

// =============================
// RESUME BILL
// =============================
if(isset($_GET['action']) && isset($_GET['order_id'])){

    $order_id = (int)$_GET['order_id'];

    $order = $conn->query("SELECT * FROM sale_orders WHERE order_id = $order_id")->fetch_assoc();
    if(!$order) die("Order not found");

    $customer = null;
    if(!empty($order['customer_id'])){
        $cid = (int)$order['customer_id'];
        $customer = $conn->query("
            SELECT customer_id, customer_code, key_contact_name, membership_level, phone
            FROM customers WHERE customer_id = $cid
        ")->fetch_assoc();
    }

    $items = [];
    $result = $conn->query("
        SELECT d.product_id, d.quantity, d.unit_price, p.description
        FROM sale_order_details d
        LEFT JOIN products p ON d.product_id = p.product_id
        WHERE d.order_id = $order_id
    ");

    while($row = $result->fetch_assoc()){
        $items[] = [
            "id"=>$row['product_id'],
            "name"=>$row['description'],
            "price"=>$row['unit_price'],
            "qty"=>$row['quantity']
        ];
    }
?>
<!DOCTYPE html>
<html>
<body>
<script>
// จัดเก็บข้อมูลตะกร้า
localStorage.setItem("pos_cart", JSON.stringify(<?= json_encode($items) ?>));

// จัดเก็บรหัสบิลเดิม เพื่อให้ product.php รู้ว่าเป็นการแก้ไข
localStorage.setItem("pos_current_order_id", "<?= $order_id ?>");

<?php if($customer){ ?>
localStorage.setItem("pos_customer", JSON.stringify({
    id: <?= $customer['customer_id'] ?>,
    code: "<?= $customer['customer_code'] ?>",
    name: "<?= $customer['key_contact_name'] ?>",
    phone: "<?= $customer['phone'] ?>",
    level: "<?= $customer['membership_level'] ?>",
    discount: <?= ($customer['membership_level']=='Premium')?5:0 ?> /* แก้ไข Standard = 0% */
}));
<?php } else { ?>
localStorage.removeItem("pos_customer");
<?php } ?>

<?php if($_GET['action']=="bill"){ ?>
window.location.href="product.php";
<?php } else { ?>
window.location.href="payment.php";
<?php } ?>
</script>
</body>
</html>
<?php exit(); } ?>

<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Unpaid Bills</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">

<style>
body{
    background:linear-gradient(135deg,#eef2f7,#dbe6f6);
    min-height:100vh;
}
.main-card{
    background:white;
    border-radius:20px;
    padding:30px;
    box-shadow:0 15px 35px rgba(0,0,0,0.08);
}
h3{
    font-weight:700;
}
.table{
    border-radius:15px;
    overflow:hidden;
}
.table thead{
    background:#0d1b2a;
    color:white;
}
.table tbody tr:hover{
    background:#f1f5fb;
    transition:0.2s;
}
.action-btns a{
    border-radius:10px;
    padding:6px 12px;
    font-size:13px;
    font-weight:600;
}
.btn-warning{
    background:#ffc107;
    border:none;
}
.btn-success{
    background:#28a745;
    border:none;
}
.btn-danger{
    background:#dc3545;
    border:none;
}
.badge-status{
    background:#ffcc00;
    color:#333;
    font-weight:600;
    padding:4px 8px;
    border-radius:8px;
}
.empty-box{
    padding:50px;
    text-align:center;
    color:#777;
}
.header-top{
    display:flex;
    justify-content:space-between;
    align-items:center;
    margin-bottom:20px;
}
.refresh-btn{
    border-radius:12px;
}

/* --- CSS สำหรับปุ่ม Back สวยๆ --- */
.btn-back-top {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    padding: 10px 20px;
    background: white;
    color: #111;
    text-decoration: none;
    border-radius: 12px;
    font-weight: 600;
    font-size: 15px;
    box-shadow: 0 8px 20px rgba(0,0,0,0.06);
    transition: all 0.3s ease;
    border: 1px solid #eaeaea;
    margin-bottom: 20px;
}
.btn-back-top:hover {
    background: #002855;
    color: white;
    transform: translateX(-5px);
    box-shadow: 0 12px 25px rgba(0,40,85,0.2);
}
</style>
</head>

<body class="p-4">

<div class="container">
    
    <a href="product.php" class="btn-back-top">
        <i class="fa-solid fa-arrow-left"></i> กลับไปหน้าขายสินค้า
    </a>

    <div class="main-card">

        <div class="header-top">
            <h3><i class="fa-solid fa-receipt"></i> Unpaid Bills</h3>
            <a href="bill.php" class="btn btn-dark refresh-btn">
                <i class="fa-solid fa-rotate"></i> Refresh
            </a>
        </div>

        <table class="table table-hover align-middle text-center">
        <thead>
        <tr>
        <th>Reference</th>
        <th>Customer</th>
        <th>Date</th>
        <th>Total</th>
        <th>Status</th>
        <th width="250">Action</th>
        </tr>
        </thead>
        <tbody>

        <?php
        $sql = "SELECT so.order_id, so.reference_id, so.order_date,
                    so.total_after_discount, so.status,
                    c.key_contact_name
                FROM sale_orders so
                LEFT JOIN customers c ON so.customer_id = c.customer_id
                WHERE so.status='Unpaid'
                ORDER BY so.order_date DESC";

        $result = $conn->query($sql);

        if($result && $result->num_rows > 0):
        while($row = $result->fetch_assoc()):
        ?>

        <tr>
        <td><strong><?= htmlspecialchars($row['reference_id']) ?></strong></td>
        <td><?= $row['key_contact_name'] ? htmlspecialchars($row['key_contact_name']) : 'General' ?></td>
        <td><?= date("d M Y H:i", strtotime($row['order_date'])) ?></td>
        <td><strong>฿<?= number_format($row['total_after_discount'],2) ?></strong></td>
        <td><span class="badge-status">Unpaid</span></td>

        <td class="action-btns d-flex justify-content-center gap-2">

        <a href="bill.php?action=bill&order_id=<?= $row['order_id'] ?>" 
        class="btn btn-warning btn-sm">
        <i class="fa-solid fa-pen-to-square"></i> Edit
        </a>

        <a href="bill.php?action=payment&order_id=<?= $row['order_id'] ?>" 
        class="btn btn-success btn-sm">
        <i class="fa-solid fa-credit-card"></i> Pay
        </a>

        <a href="bill.php?delete=1&order_id=<?= $row['order_id'] ?>" 
        class="btn btn-danger btn-sm"
        onclick="return confirm('Delete this bill permanently?');">
        <i class="fa-solid fa-trash"></i>
        </a>

        </td>
        </tr>

        <?php endwhile; else: ?>

        <tr>
        <td colspan="6">
        <div class="empty-box">
        <i class="fa-regular fa-folder-open fa-3x mb-3"></i>
        <br>No unpaid bills found
        </div>
        </td>
        </tr>

        <?php endif; ?>

        </tbody>
        </table>

    </div>
</div>

</body>
</html>