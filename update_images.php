<?php
include "config.php";
$res = mysqli_query($conn, "SELECT product_id, material_id FROM products");
while ($row = mysqli_fetch_assoc($res)) {
    $files = glob(__DIR__ . "/pic/{$row['material_id']}.*");
    if (!$files) {
        echo "ไม่พบรูป: {$row['material_id']}<br>";
        continue;
    }
    $path = mysqli_real_escape_string($conn, "pic/" . basename($files[0]));
    mysqli_query($conn, "UPDATE products SET image='$path' WHERE product_id={$row['product_id']}");
    echo "อัปเดตแล้ว: {$row['material_id']}<br>";
}