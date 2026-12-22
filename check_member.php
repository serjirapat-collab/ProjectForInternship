<?php
include("config.php");
$phone = $_POST['phone'];
$sql = "SELECT * FROM customers WHERE phone = '$phone' LIMIT 1";
$res = mysqli_query($conn, $sql);
if ($row = mysqli_fetch_assoc($res)) {
    echo json_encode(['success' => true, 'customer_id' => $row['customer_id'], 'name' => $row['key_contact_name'], 'level' => $row['membership_level']]);
} else {
    echo json_encode(['success' => false]);
}
?>