<?php
session_start();
include("config.php");

$conn = mysqli_connect("localhost", "root", "", "araiini");

$order_id = (int)$_GET['order_id'];

$sql = "SELECT p.product_id,
               p.description,
               d.quantity,
               d.unit_price
        FROM sale_order_details d
        JOIN products p ON d.product_id = p.product_id
        WHERE d.order_id = $order_id";

$result = mysqli_query($conn, $sql);

$cart = [];

while($row = mysqli_fetch_assoc($result)){
    $cart[] = [
        "id" => $row['product_id'],
        "name" => $row['description'],
        "price" => $row['unit_price'],
        "qty" => $row['quantity']
    ];
}
?>

<script>
localStorage.setItem("pos_cart", JSON.stringify(<?= json_encode($cart) ?>));
window.location.href = "payment.php";
</script>