<?php
session_start();
include("config.php");

// เชื่อมต่อฐานข้อมูล
$conn = mysqli_connect("localhost", "root", "", "araiini");
if (!$conn) die("Connection failed: " . mysqli_connect_error());

// ==========================================
// API: สำหรับบันทึกบิล (พักบิล / Unpaid) รับค่าจากปุ่ม Save Bill
// ==========================================
if (isset($_POST['action']) && $_POST['action'] == 'save_unpaid_bill') {
    header('Content-Type: application/json');
    $cart = json_decode($_POST['cart'], true);
    $cust_id = (isset($_POST['customer_id']) && $_POST['customer_id'] !== 'null' && $_POST['customer_id'] !== '') ? (int)$_POST['customer_id'] : "NULL";
    $emp_id = isset($_SESSION['employee_id']) ? (int)$_SESSION['employee_id'] : 1; 
    $subtotal = (float)$_POST['subtotal'];
    $discount = (float)$_POST['discount'];
    $special_discount = isset($_POST['special_discount']) ? (float)$_POST['special_discount'] : 0; // รับค่า special discount
    $total = (float)$_POST['total'];
    
    // เช็คว่ามี order_id ส่งมาเพื่อแก้ไขบิลเดิมหรือไม่
    $order_id_post = (isset($_POST['order_id']) && $_POST['order_id'] !== '') ? (int)$_POST['order_id'] : null;

    if ($order_id_post) {
        // อัปเดตบิลเดิม (เพิ่ม special_discount)
        $sql_update = "UPDATE sale_orders SET 
                        customer_id = $cust_id, 
                        employee_id = $emp_id, 
                        total_before_discount = $subtotal, 
                        membership_discount = $discount, 
                        special_discount = $special_discount,
                        total_after_discount = $total 
                       WHERE order_id = $order_id_post AND status = 'Unpaid'";
        
        if ($conn->query($sql_update)) {
            $order_id = $order_id_post;
            
            // ลบรายการสินค้าเดิมออกก่อน แล้วบันทึกใหม่
            $conn->query("DELETE FROM sale_order_details WHERE order_id = $order_id");
            
            foreach ($cart as $item) {
                $p_id = (int)$item['id'];
                $qty = (int)$item['qty'];
                $price = (float)$item['price'];
                $item_sub = $qty * $price;
                $conn->query("INSERT INTO sale_order_details (order_id, product_id, quantity, unit_price, subtotal) VALUES ($order_id, $p_id, $qty, $price, $item_sub)");
            }
            echo json_encode(['success' => true, 'order_id' => $order_id]);
        } else {
            echo json_encode(['success' => false, 'message' => $conn->error]);
        }
    } else {
        // สร้างรหัสอ้างอิงใหม่ เช่น SO20260228_130101
        $ref_id = 'SO' . date('Ymd_His');

        // บันทึกลงตาราง sale_orders โดยให้ status = 'Unpaid' (เพิ่ม special_discount)
        $sql_order = "INSERT INTO sale_orders (reference_id, order_date, customer_id, employee_id, total_before_discount, membership_discount, special_discount, total_after_discount, status) 
                      VALUES ('$ref_id', NOW(), $cust_id, $emp_id, $subtotal, $discount, $special_discount, $total, 'Unpaid')";
        
        if ($conn->query($sql_order)) {
            $order_id = $conn->insert_id;
            
            // บันทึกสินค้ารายตัวลง sale_order_details
            foreach ($cart as $item) {
                $p_id = (int)$item['id'];
                $qty = (int)$item['qty'];
                $price = (float)$item['price'];
                $item_sub = $qty * $price;
                $conn->query("INSERT INTO sale_order_details (order_id, product_id, quantity, unit_price, subtotal) VALUES ($order_id, $p_id, $qty, $price, $item_sub)");
            }
            echo json_encode(['success' => true, 'order_id' => $order_id]);
        } else {
            echo json_encode(['success' => false, 'message' => $conn->error]);
        }
    }
    exit;
}
// ==========================================

// ดึงข้อมูลลูกค้าทั้งหมด เพื่อนำไปใช้ใน JavaScript
$sql_customers = "SELECT customer_id, customer_code, key_contact_name, phone, membership_level FROM customers";
$cust_result = $conn->query($sql_customers);
$customers = [];
if ($cust_result && mysqli_num_rows($cust_result) > 0) {
    while($c = mysqli_fetch_assoc($cust_result)) {
        $customers[] = $c;
    }
}

$active_type = isset($_GET['type']) ? (int)$_GET['type'] : 0;
$sql_types = "SELECT * FROM product_types";
$types_result = $conn->query($sql_types);

// กรองสินค้า 
if ($active_type > 0) {
    $sql_products = "SELECT * FROM products WHERE type_id = $active_type AND status = 'Active'";
} else {
    $sql_products = "SELECT * FROM products WHERE status = 'Active'";
}
$result = $conn->query($sql_products);

// ระบบดึงข้อมูลผู้ใช้งานที่ Login 
$emp_name = 'Guest User';
$emp_position = 'Unknown';
$emp_initial = 'G';

if (isset($_SESSION['employee_id'])) {
    $emp_id = (int)$_SESSION['employee_id'];
    $emp_query = $conn->query("SELECT name, position FROM employees WHERE employee_id = $emp_id");
    if ($emp_query && $emp_query->num_rows > 0) {
        $emp_data = $emp_query->fetch_assoc();
        $emp_name = $emp_data['name'];
        $emp_position = $emp_data['position'];
        $emp_initial = strtoupper(substr($emp_name, 0, 1));
    }
} elseif (isset($_SESSION['username'])) {
    $username = $conn->real_escape_string($_SESSION['username']);
    $emp_query = $conn->query("SELECT name, position FROM employees WHERE name = '$username' OR employee_code = '$username'");
    if ($emp_query && $emp_query->num_rows > 0) {
        $emp_data = $emp_query->fetch_assoc();
        $emp_name = $emp_data['name'];
        $emp_position = $emp_data['position'];
        $emp_initial = strtoupper(substr($emp_name, 0, 1));
    } else {
        $emp_name = $_SESSION['username'];
        $emp_initial = strtoupper(substr($emp_name, 0, 1));
    }
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Araii Ni - Products</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
    <style>
        * { margin:0; padding:0; box-sizing:border-box; font-family:'Segoe UI',sans-serif; }
        body { background:#f4f5f7; padding-bottom:80px; overflow-x:hidden; }
        
        .top-nav { display:flex; justify-content:space-between; align-items:center; padding:10px 25px; background:white; box-shadow:0 2px 10px rgba(0,0,0,0.05); position:sticky; top:0; z-index:100; }
        .logo { display:flex; align-items:center; text-decoration:none; }
        .logo img { height:50px; width:auto; object-fit:contain; }
        
        .user-profile { display:flex; align-items:center; gap:12px; }
        .user-info { text-align:right; }
        .user-name { font-size:14px; font-weight:700; color:#333; }
        .user-role { font-size:12px; color:#888; display:block; }
        .avatar { width:42px; height:42px; border-radius:50%; background:#e6f2ff; color:#007BFF; display:flex; align-items:center; justify-content:center; font-size:18px; font-weight:bold; }
        
        .sidebar-overlay { position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.4); backdrop-filter:blur(3px); display:none; z-index:2000; }
        .sidebar { position:fixed; top:0; left:-300px; width:300px; height:100%; background:white; z-index:2001; transition:0.3s ease-in-out; padding:30px 20px; box-shadow:5px 0 20px rgba(0,0,0,0.1); display:flex; flex-direction:column; }
        .sidebar.active { left:0; }
        .sidebar-header { margin-bottom:25px; padding-bottom:15px; border-bottom:1px solid #eee; text-align:center; }
        .sidebar-header img { height:60px; object-fit:contain; }
        .sidebar-menu { display:flex; flex-direction:column; gap:8px; flex:1; }
        .menu-link { display:flex; align-items:center; padding:14px 18px; text-decoration:none; color:#444; border-radius:12px; transition:0.2s; font-weight:600; font-size:15px; }
        .menu-link:hover { background:#f4f5f7; color:#007BFF; }
        
        .wrapper { display:flex; gap:25px; padding:25px; max-width:1400px; margin:0 auto; }
        .products { flex:1; }
        .categories { display:flex; gap:10px; margin-bottom:20px; flex-wrap:wrap; }
        .cat { border:none; padding:10px 18px; border-radius:20px; background:#e8e8ed; cursor:pointer; text-decoration:none; color:#333; font-size:14px; transition:0.2s; }
        .cat.active, .cat:hover { background:#007BFF; color:white; }
        
        /* 5 รายการต่อแถว */
        .grid { display:grid; grid-template-columns:repeat(5, 1fr); gap:20px; }
        .card { background:white; border-radius:18px; padding:15px; box-shadow:0 6px 14px rgba(0,0,0,0.05); display:flex; flex-direction:column; height:100%; cursor:pointer; transition:0.2s; border:1px solid transparent; position: relative; }
        .card:hover { transform:translateY(-4px); box-shadow:0 10px 20px rgba(0,0,0,0.1); border-color:#007BFF; }
        
        /* สไตล์สำหรับสินค้าหมดสต็อก */
        .card.out-of-stock {opacity: 0.5; cursor: not-allowed;}
        .card.out-of-stock:hover { transform: none; box-shadow: 0 6px 14px rgba(0,0,0,0.05); border-color: transparent; }
        .badge-out-of-stock { position: absolute; top: 10px; right: 10px; background-color: #dc2626; color: white; padding: 5px 10px; border-radius: 8px; font-size: 12px; font-weight: bold; z-index: 10; }

        .image { height:120px; background:#eef0f4; border-radius:12px; margin-bottom:12px; overflow:hidden; display:flex; align-items:center; justify-content:center; }
        .image img { width:100%; height:100%; object-fit:cover; }
        
        .product-name { font-size:14px; font-weight:600; color:#333; margin-bottom:6px; line-height:1.3; }
        
        /* จัด Layout ราคา และ จำนวนสต็อก ให้อยู่บรรทัดเดียวกัน */
        .product-price { 
            font-size: 16px; 
            color: #007BFF; 
            font-weight: bold; 
            margin-top: auto; 
            padding-top: 10px;
            display: flex;
            justify-content: space-between; /* ดันราคาไปซ้าย สต็อกไปขวา */
            align-items: center; /* ให้อยู่กึ่งกลางแนวตั้งพอดีกัน */
        }
        
        /* ดีไซน์ตัวเลขสต็อกหลังราคา */
        .stock-number {
            font-size: 12px;
            color: #d97706; /* สีส้มเข้ม */
            background: #fef3c7; /* พื้นหลังสีส้มอ่อน */
            padding: 3px 8px;
            border-radius: 12px;
            font-weight: 700;
            filter:grayscale(100);
        }
        
        .checkout { width:380px; background:white; border-radius:18px; padding:20px; height:fit-content; position:sticky; top:95px; box-shadow:0 10px 20px rgba(0,0,0,0.08); display:flex; flex-direction:column; max-height:calc(100vh - 120px); }
        .checkout h2 { margin-bottom:15px; font-size:20px; }
        
        #cart-items { flex:1; overflow-y:auto; padding-right:5px; min-height:150px; }
        .cart-item { display:flex; justify-content:space-between; align-items:center; background:#f8f9fa; border-radius:12px; padding:12px; margin-bottom:10px; border:1px solid #eee; }
        .cart-item-name { font-size:14px; font-weight:600; color:#333; margin-bottom:4px; }
        .cart-item-price { font-size:13px; color:#007BFF; font-weight:bold; }
        .qty-controls { display:flex; align-items:center; background:white; border-radius:8px; border:1px solid #ddd; overflow:hidden; }
        .qty-btn { background:white; border:none; width:28px; height:28px; font-size:16px; cursor:pointer; }
        .qty-btn:hover { background:#f0f0f0; }
        .cart-item-qty { font-size:14px; font-weight:bold; width:25px; text-align:center; }
        .empty-cart { text-align:center; color:#999; font-size:14px; padding:30px 0; }
        
        /* กล่องค้นหาลูกค้า */
        .customer-box { display:flex; gap:8px; margin-top:15px; margin-bottom:15px; }
        .customer-box input { flex:1; padding:10px 15px; border:1px solid #ddd; border-radius:10px; font-size:14px; outline:none; }
        .customer-box input:focus { border-color:#007BFF; }
        .customer-box button { background:#f4f5f7; border:1px solid #ddd; padding:0 15px; border-radius:10px; cursor:pointer; font-weight:bold; color:#333; transition:0.2s; }
        .customer-box button:hover { background:#e6f2ff; border-color:#007BFF; color:#007BFF; }
        
        /* ลูกค้าที่ค้นพบ (สีเขียว) */
        .customer-result { background:#ebfaeb; padding:12px; border-radius:10px; margin-top:15px; margin-bottom:15px; display:none; justify-content:space-between; align-items:center; border:1px solid #b3e6b3; }
        .cust-info-text { font-size:13px; color:#1e4620; }
        .cust-info-text strong { font-size:15px; color:#28a745; }
        .cust-level-badge { background:#28a745; color:white; padding:2px 6px; border-radius:4px; font-size:11px; margin-left:5px; }
        .remove-cust-btn { background:none; border:none; color:#ff3b30; font-weight:bold; cursor:pointer; font-size:16px; }

        .summary { padding-top:15px; border-top:1px solid #eee; }
        .row { display:flex; justify-content:space-between; margin-bottom:8px; color:#666; font-size:14px; }
        .discount-row { color:#ff3b30; font-weight:600; display:none; }
        .total { font-weight:bold; font-size:18px; color:#000; margin-top:5px; }
        
        /* --- 3 ปุ่ม Action ด้านล่าง ปรับเลย์เอาต์ --- */
        .action-top-row { display: flex; gap: 10px; margin-top: 15px; margin-bottom: 10px; }
        .action-top-row button { flex: 1; padding: 12px; border: none; border-radius: 12px; font-size: 14px; font-weight: bold; cursor: pointer; transition: 0.2s; color: white; }
        .btn-clear { background: #ff4d4f; }
        .btn-clear:hover { background: #d9363e; }
        .btn-save { background: #6c757d; }
        .btn-save:hover { background: #5a6268; }
        
        .btn-confirm { width: 100%; padding: 14px; border: none; border-radius: 14px; background: linear-gradient(90deg, #002855, #00152e); color: white; font-size: 16px; font-weight: bold; cursor: pointer; transition: 0.2s; }
        .btn-confirm:hover { opacity: 0.9; transform: scale(1.02); box-shadow: 0 5px 15px rgba(0,40,85,0.3); }

        .bottom-nav { position:fixed; bottom:0; left:0; right:0; height:70px; background:white; display:flex; justify-content:space-around; align-items:center; box-shadow:0 -4px 15px rgba(0,0,0,0.08); z-index:1000; }
        .nav-item { display:flex; flex-direction:column; align-items:center; justify-content:center; text-decoration:none; color:#8e8e93; font-size:14px; font-weight:600; background:none; border:none; cursor:pointer; transition:0.2s; width:33%; height:100%; }
        .nav-item.active { color:#007BFF; }
        .nav-item .icon { font-size:24px; margin-bottom:2px; }
        
        @media (max-width: 1200px) { .grid { grid-template-columns:repeat(4, 1fr); } }
        @media (max-width: 900px) { .grid { grid-template-columns:repeat(3, 1fr); } }
        @media (max-width: 600px) { .grid { grid-template-columns:repeat(2, 1fr); } }
    </style>
</head>
<body>

    <nav class="top-nav">
        <a href="product.php" class="logo">
            <img src="pic/logo.jpg" alt="araii ni" onerror="this.src='https://placehold.co/150x50/eef0f4/999999?text=Logo';">
        </a>
        <div class="user-profile">
            <div class="user-info">
                <div class="user-name"><?php echo htmlspecialchars($emp_name); ?></div>
                <span class="user-role"><?php echo htmlspecialchars($emp_position); ?></span>
            </div>
            <div class="avatar"><?php echo $emp_initial; ?></div>
        </div>
    </nav>

    <div class="sidebar-overlay" id="sidebarOverlay" onclick="toggleSidebar()"></div>
    <aside class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <img src="pic/logo.jpg" alt="araii ni" onerror="this.src='https://placehold.co/150x50/eef0f4/999999?text=Logo';">
        </div>
        <div class="sidebar-menu">
            <a href="list_product.php" class="menu-link">Product Manage</a>
            <a href="customer.php" class="menu-link">Customer</a>
            <a href="employee.php" class="menu-link">Employee</a>
            <a href="stock.php" class="menu-link">Stock</a>
            <a href="list_order.php" class="menu-link">Sale Order</a>
            <div style="flex: 1;"></div>
            <a href="logout.php" class="menu-link" style="color: #ff3b30; background: #fff1f0; margin-top: 15px;">Logout</a>
        </div>
    </aside>

    <div class="wrapper">
        <div class="products">
            <div class="categories">
                <a href="?type=0" class="cat <?php echo ($active_type == 0) ? 'active' : ''; ?>">All</a>
                <?php
                if ($types_result && mysqli_num_rows($types_result) > 0) {
                    while($type_row = mysqli_fetch_assoc($types_result)) {
                        $is_active = ($active_type == $type_row['type_id']) ? 'active' : '';
                        echo '<a href="?type=' . $type_row['type_id'] . '" class="cat ' . $is_active . '">' . htmlspecialchars($type_row['type_name']) . '</a>';
                    }
                }
                ?>
            </div>

            <div class="grid">
                <?php
                if ($result && mysqli_num_rows($result) > 0) {
                    while($row = mysqli_fetch_assoc($result)) {
                        $stock = (int)$row['amount']; 
                        $is_out_of_stock = ($stock <= 0);
                        // ถ้าของหมด ให้ใส่ class out-of-stock และเอา add-to-cart-btn ออก
                        $card_class = $is_out_of_stock ? "card out-of-stock" : "card add-to-cart-btn";
                ?>
                        <div class="<?php echo $card_class; ?>" 
                             data-id="<?php echo $row['product_id']; ?>" 
                             data-name="<?php echo htmlspecialchars($row['description']); ?>" 
                             data-price="<?php echo $row['selling_price']; ?>"
                             data-stock="<?php echo $stock; ?>">
                             
                            <?php if($is_out_of_stock): ?>
                                <div class="badge-out-of-stock">หมด (Out of Stock)</div>
                            <?php endif; ?>

                            <div class="image">
                                <?php 
                                    $img_src = (!empty($row['image'])) ? htmlspecialchars($row['image']) : 'https://placehold.co/400x300/eef0f4/999999?text=No+Image';
                                ?>
                                <img src="<?php echo $img_src; ?>" alt="product" onerror="this.src='https://placehold.co/400x300/eef0f4/999999?text=Error';">
                            </div> 
                            <div class="product-name"><?php echo htmlspecialchars($row['description']); ?></div>
                            
                            <div class="product-price">
                                <span>฿<?php echo number_format($row['selling_price'], 2); ?></span>
                                <span class="stock-number" title="จำนวนคงเหลือ"><?php echo $stock; ?></span>
                            </div>
                        </div>
                <?php
                    }
                } else {
                    echo '<div style="grid-column: 1/-1; text-align: center; padding: 100px 0; color: #999;">ไม่พบสินค้าที่พร้อมจำหน่าย</div>';
                }
                ?>
            </div>
        </div>

        <div class="checkout">
            <h2>Current Order</h2>

            <div id="cart-items">
                <div class="empty-cart">ยังไม่มีสินค้าในตะกร้า</div>
            </div>

            <div class="customer-box" id="customer-search-box">
                <input type="tel" id="customer-phone" placeholder="กรอกเบอร์โทรศัพท์..." autocomplete="off">
                <button onclick="checkCustomer()">ค้นหา</button>
            </div>
            
            <div class="customer-result" id="customer-result-box">
                <div class="cust-info-text">
                    <strong id="disp-cust-name">Name</strong> 
                    <span class="cust-level-badge" id="disp-cust-level">Level</span>
                    <br>เบอร์โทร: <span id="disp-cust-phone"></span> | ส่วนลด <span id="disp-cust-discount" style="color:#ff3b30; font-weight:bold;">0</span>%
                </div>
                <button class="remove-cust-btn" onclick="removeCustomer()">✖</button>
            </div>
            
            <div class="summary">
                <div class="row"><span>Subtotal</span><span id="cart-subtotal">฿0.00</span></div>
                <div class="row discount-row" id="discount-row">
                    <span>Member Discount (<span id="discount-percent-label">0</span>%)</span>
                    <span id="cart-discount">-฿0.00</span>
                </div>
                <div class="row" id="special-discount-row" style="display:none; color:#ff9800; font-weight:600;">
                    <span>Special Discount (5%)</span>
                    <span id="cart-special-discount">-฿0.00</span>
                </div>
                <div class="row total"><span>Total</span><span id="cart-total">฿0.00</span></div>
            </div>

            <div class="action-top-row">
                <button class="btn-clear" onclick="clearCart()">Clear</button>
                <button class="btn-save" onclick="saveBill()">Save Bill</button>
            </div>
            <button class="btn-confirm" onclick="goToPayment()">Confirm Payment</button>

        </div>
    </div>

    <nav class="bottom-nav">
        <button class="nav-item" onclick="toggleSidebar()">
            <div class="icon">☰</div>
            <span>Menu</span>
        </button>
        <a href="products.php" class="nav-item active">
            <span>All Products</span>
        </a>
        <a href="bill.php" class="nav-item">
            <span>Bill</span>
        </a>
    </nav>

    <script>

        const customersDB = <?php echo json_encode($customers); ?>;

        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            const overlay = document.getElementById('sidebarOverlay');
            if (sidebar.classList.contains('active')) {
                sidebar.classList.remove('active');
                overlay.style.display = 'none';
            } else {
                sidebar.classList.add('active');
                overlay.style.display = 'block';
            }
        }

        let currentCustomer = JSON.parse(localStorage.getItem('pos_customer')) || null;
        let cart = JSON.parse(localStorage.getItem('pos_cart')) || [];

        function checkCustomer() {
            const phoneInput = document.getElementById('customer-phone').value.trim();
            if(!phoneInput) { alert("กรุณากรอกเบอร์โทรศัพท์"); return; }

            const foundCustomer = customersDB.find(c => c.phone == phoneInput);

            if (foundCustomer) {
                let discPercent = (foundCustomer.membership_level === 'Premium') ? 5 : 0;
                
                currentCustomer = {
                    id: foundCustomer.customer_id,
                    code: foundCustomer.customer_code,
                    name: foundCustomer.key_contact_name,
                    phone: foundCustomer.phone,
                    level: foundCustomer.membership_level,
                    discount: discPercent
                };
                
                localStorage.setItem('pos_customer', JSON.stringify(currentCustomer));
                renderCustomer();
            } else {
                alert("ไม่พบข้อมูลลูกค้าจากเบอร์โทรศัพท์นี้");
                document.getElementById('customer-phone').value = '';
            }
        }

        function removeCustomer() {
            currentCustomer = null;
            localStorage.removeItem('pos_customer');
            document.getElementById('customer-phone').value = '';
            renderCustomer();
        }

        function renderCustomer() {
            const searchBox = document.getElementById('customer-search-box');
            const resultBox = document.getElementById('customer-result-box');
            const discountRow = document.getElementById('discount-row');

            if(currentCustomer) {
                searchBox.style.display = 'none';
                resultBox.style.display = 'flex';
                document.getElementById('disp-cust-name').innerText = currentCustomer.name;
                document.getElementById('disp-cust-phone').innerText = currentCustomer.phone;
                document.getElementById('disp-cust-level').innerText = currentCustomer.level;
                document.getElementById('disp-cust-discount').innerText = currentCustomer.discount;
                document.getElementById('discount-percent-label').innerText = currentCustomer.discount;
                discountRow.style.display = 'flex';
            } else {
                searchBox.style.display = 'flex';
                resultBox.style.display = 'none';
                discountRow.style.display = 'none';
            }
            updateCartUI();
        }

        document.querySelectorAll('.add-to-cart-btn').forEach(card => {
            card.addEventListener('click', function() {
                const id = this.getAttribute('data-id');
                const name = this.getAttribute('data-name');
                const price = parseFloat(this.getAttribute('data-price'));
                const maxStock = parseInt(this.getAttribute('data-stock')); // รับค่า Stock
                
                const existingItem = cart.find(item => item.id === id);
                if (existingItem) {
                    // เช็คว่าจำนวนที่จะบวกเกินสต็อกหรือไม่
                    if (existingItem.qty + 1 > maxStock) {
                        alert(`สินค้า "${name}" มีสต็อกคงเหลือเพียง ${maxStock} รายการ`);
                        return;
                    }
                    existingItem.qty = parseInt(existingItem.qty) + 1;
                } else {
                    if (maxStock < 1) {
                        alert("สินค้านี้หมดสต็อกแล้ว");
                        return;
                    }
                    // เก็บค่า maxStock ไว้ใน Object ของตะกร้าด้วย
                    cart.push({ id, name, price, qty: 1, maxStock: maxStock });
                }
                updateCartUI();
            });
        });

        window.changeQty = function(id, delta) {
            const item = cart.find(i => i.id === id);
            if (item) {
                const newQty = parseInt(item.qty) + delta;
                
                // ถ้ารหัสปุ่มกดบวก (+) ทำให้จำนวนเกินสต็อก ให้แจ้งเตือนและหยุดการทำงาน
                if (item.maxStock !== undefined && newQty > item.maxStock) {
                    alert(`สินค้า "${item.name}" มีสต็อกคงเหลือเพียง ${item.maxStock} รายการ`);
                    return;
                }
                
                item.qty = newQty;
                if (item.qty <= 0) cart = cart.filter(i => i.id !== id);
                updateCartUI();
            }
        };

        function updateCartUI() {
            localStorage.setItem('pos_cart', JSON.stringify(cart));
            const cartContainer = document.getElementById('cart-items');
            let subtotal = 0;
            cartContainer.innerHTML = '';

            if (cart.length === 0) {
                cartContainer.innerHTML = '<div class="empty-cart">ยังไม่มีสินค้าในตะกร้า</div>';
            } else {
                cart.forEach(item => {
                    subtotal += (item.price * item.qty);
                    cartContainer.innerHTML += `
                        <div class="cart-item">
                            <div class="cart-item-info">
                                <div class="cart-item-name">${item.name}</div>
                                <div class="cart-item-price">฿${item.price.toLocaleString('th-TH', {minimumFractionDigits: 2})}</div>
                            </div>
                            <div class="qty-controls">
                                <button class="qty-btn" onclick="changeQty('${item.id}', -1)">-</button>
                                <div class="cart-item-qty">${item.qty}</div>
                                <button class="qty-btn" onclick="changeQty('${item.id}', 1)">+</button>
                            </div>
                        </div>
                    `;
                });
            }

            // คำนวณ Membership Discount
            let discountAmount = 0;
            if (currentCustomer && subtotal > 0) {
                discountAmount = subtotal * (currentCustomer.discount / 100);
            }

            // คำนวณ Special Discount อัตโนมัติ (10% ถ้ายอดรวม > 10000)
            let specialDiscountAmount = 0;
            let specialRow = document.getElementById('special-discount-row');
            if (subtotal > 10000) {
                specialDiscountAmount = subtotal * 0.05;
                specialRow.style.display = 'flex';
                document.getElementById('cart-special-discount').innerText = '-฿' + specialDiscountAmount.toLocaleString('th-TH', {minimumFractionDigits: 2});
            } else {
                specialRow.style.display = 'none';
            }

            let total = subtotal - discountAmount - specialDiscountAmount;

            document.getElementById('cart-subtotal').innerText = '฿' + subtotal.toLocaleString('th-TH', {minimumFractionDigits: 2});
            document.getElementById('cart-discount').innerText = '-฿' + discountAmount.toLocaleString('th-TH', {minimumFractionDigits: 2});
            document.getElementById('cart-total').innerText = '฿' + total.toLocaleString('th-TH', {minimumFractionDigits: 2});
        }

        // --- 1. Clear Cart ---
        function clearCart() {
            if (cart.length === 0) return;
            if (confirm("คุณต้องการลบสินค้าทั้งหมดออกจากตะกร้าใช่หรือไม่?")) {
                cart = [];
                localStorage.removeItem('pos_current_order_id'); // ล้างรหัสบิลเดิมออกด้วย
                updateCartUI();
            }
        }

        // --- 2. Save Bill: ส่ง AJAX ไปบันทึกลง Database เป็น 'Unpaid' ---
        function saveBill() {
            if (cart.length === 0) {
                alert("ไม่มีสินค้าให้บันทึกบิล!");
                return;
            }

            // คำนวณยอดเพื่อส่ง
            let subtotal = 0;
            cart.forEach(item => subtotal += (item.price * item.qty));
            let discountAmount = currentCustomer ? subtotal * (currentCustomer.discount / 100) : 0;
            let specialDiscountAmount = (subtotal > 10000) ? (subtotal *0.05) : 0;
            let total = subtotal - discountAmount - specialDiscountAmount;
            let custId = currentCustomer ? currentCustomer.id : null;

            // เตรียมข้อมูลสำหรับส่ง POST Request
            let formData = new URLSearchParams();
            formData.append('action', 'save_unpaid_bill');
            formData.append('cart', JSON.stringify(cart));
            formData.append('customer_id', custId);
            formData.append('subtotal', subtotal);
            formData.append('discount', discountAmount);
            formData.append('special_discount', specialDiscountAmount); // แนบส่วนลดพิเศษไปเซฟ
            formData.append('total', total);

            // เช็คว่าแก้ไขบิลเดิมอยู่หรือไม่
            let currentOrderId = localStorage.getItem('pos_current_order_id');
            if (currentOrderId) {
                formData.append('order_id', currentOrderId);
            }

            fetch('product.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: formData.toString()
            })
            .then(res => res.json())
            .then(data => {
                if(data.success) {
                    alert("บันทึกบิลสำเร็จ! (สถานะ: พักบิล/ยังไม่ชำระเงิน)");
                    // ล้างตะกร้าหลังบันทึกเสร็จ
                    cart = [];
                    currentCustomer = null;
                    localStorage.removeItem('pos_cart');
                    localStorage.removeItem('pos_customer');
                    localStorage.removeItem('pos_current_order_id'); // ล้างรหัสบิลเดิมออก
                    updateCartUI();
                    renderCustomer();
                    
                    // เปลี่ยนไปหน้า bill.php
                    window.location.href = 'bill.php';
                } else {
                    alert("เกิดข้อผิดพลาด: " + data.message);
                }
            })
            .catch(err => {
                console.error(err);
                alert("ระบบขัดข้อง ไม่สามารถบันทึกบิลได้");
            });
        }

        // --- 3. Confirm Payment: นำตะกร้าที่เลือกไปหน้าคิดเงิน ---
        function goToPayment() {
            if(cart.length === 0) {
                alert("กรุณาเลือกสินค้าลงตะกร้าก่อนทำรายการต่อ!");
                return;
            }
            window.location.href = 'payment.php';
        }

        renderCustomer();
    </script>
</body>
</html>