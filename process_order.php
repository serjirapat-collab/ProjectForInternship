<?php
include("config.php");
session_start();
$cart = $_POST['cart'];
$cust_id = $_POST['customer_id'] ?: 'NULL';
$emp_id = $_SESSION['employee_id'] ?: 1;
$status = $_POST['status']; // 'Pending' หรือ 'Paid'

$ref = "SO" . date("YmdHis");
$total = 0;
foreach($cart as $i) { $total += ($i['price'] * $i['qty']); }

// บันทึก Sale Order
$sql = "INSERT INTO sale_orders (reference_id, customer_id, employee_id, total_after_discount) 
        VALUES ('$ref', $cust_id, $emp_id, $total)";
mysqli_query($conn, $sql);
$order_id = mysqli_insert_id($conn);

// บันทึก Details และตัดสต็อกสินค้าในตาราง products
foreach($cart as $item) {
    $subtotal = $item['price'] * $item['qty'];
    mysqli_query($conn, "INSERT INTO sale_order_details (order_id, product_id, quantity, unit_price, subtotal) 
                         VALUES ($order_id, {$item['id']}, {$item['qty']}, {$item['price']}, $subtotal)");
    
    // ตัดสต็อกสินค้า
    mysqli_query($conn, "UPDATE products SET amount = amount - {$item['qty']} WHERE product_id = {$item['id']}");
}
echo json_encode(['success' => true]);
?>