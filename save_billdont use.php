<?php
session_start();
include("config.php");

header('Content-Type: application/json');

if(isset($_POST['action']) && $_POST['action'] == 'save_unpaid_bill'){

    $cart = json_decode($_POST['cart'], true);
    $customer_id = !empty($_POST['customer_id']) ? (int)$_POST['customer_id'] : "NULL";
    $subtotal = (float)$_POST['subtotal'];
    $discount = (float)$_POST['discount'];
    $total = (float)$_POST['total'];

    $employee_id = isset($_SESSION['employee_id']) 
                   ? (int)$_SESSION['employee_id'] 
                   : 1;

    $reference_id = "SO" . date("YmdHis");
    $po_reference = "PO-" . date("YmdHis");

    $sql = "INSERT INTO sale_orders
    (reference_id, po_reference, customer_id, employee_id,
     total_before_discount, membership_discount, total_after_discount, status)
    VALUES
    ('$reference_id','$po_reference',$customer_id,$employee_id,
     $subtotal,$discount,$total,'Unpaid')";

    if(mysqli_query($conn, $sql)){
        $order_id = mysqli_insert_id($conn);

        foreach($cart as $item){
            $product_id = (int)$item['id'];
            $qty = (int)$item['qty'];
            $price = (float)$item['price'];

            mysqli_query($conn, "INSERT INTO sale_order_details
            (order_id, product_id, quantity, price)
            VALUES
            ($order_id,$product_id,$qty,$price)");
        }

        echo json_encode(['success'=>true]);
    }else{
        echo json_encode([
            'success'=>false,
            'message'=>mysqli_error($conn)
        ]);
    }
    exit;
}

echo json_encode(['success'=>false,'message'=>'Invalid Action']);