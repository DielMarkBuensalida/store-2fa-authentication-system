<?php
session_start();
include 'db.php';

if(!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['admin','staff'])){
    die("Access denied.");
}

if(!isset($_SESSION['cart'])) $_SESSION['cart'] = [];
$message="";

/* ================= CART LOGIC ================= */
$action = $_GET['action'] ?? '';

if($action && isset($_GET['id'])){
    $id = intval($_GET['id']);
    $stmt = $conn->prepare("SELECT * FROM products WHERE id=?");
    $stmt->bind_param("i",$id);
    $stmt->execute();
    $p = $stmt->get_result()->fetch_assoc();

    if($p && $p['stock']>0){
        $found=false;
        foreach($_SESSION['cart'] as &$item){
            if($item['id']==$p['id']){
                if($item['qty']<$p['stock']) $item['qty']++;
                $found=true; break;
            }
        }
        if(!$found){
            $_SESSION['cart'][]=[
                'id'=>$p['id'],
                'name'=>$p['name'],
                'price'=>$p['price'],
                'category'=>$p['category'],
                'qty'=>1,
                'stock'=>$p['stock']
            ];
        }
    }
    if(isset($_GET['ajax'])){ echo 'ok'; exit; }
}

// Handle direct quantity update
if($action=='set_qty' && isset($_GET['idx']) && isset($_GET['qty'])){
    $idx = intval($_GET['idx']);
    $qty = intval($_GET['qty']);
    
    if(isset($_SESSION['cart'][$idx])){
        $stmt=$conn->prepare("SELECT stock FROM products WHERE id=?");
        $stmt->bind_param("i", $_SESSION['cart'][$idx]['id']);
        $stmt->execute();
        $stock = $stmt->get_result()->fetch_assoc()['stock'] ?? 0;
        
        $qty = max(0, min($qty, $stock));
        $_SESSION['cart'][$idx]['qty'] = $qty;
        
        if($qty <= 0){
            unset($_SESSION['cart'][$idx]);
        }
        
        $_SESSION['cart'] = array_values($_SESSION['cart']);
    }
    if(isset($_GET['ajax'])){ echo 'ok'; exit; }
}

if(($action=='inc' || $action=='dec') && isset($_GET['idx'])){
    $idx=intval($_GET['idx']);
    if(isset($_SESSION['cart'][$idx])){
        $stmt=$conn->prepare("SELECT stock FROM products WHERE id=?");
        $stmt->bind_param("i", $_SESSION['cart'][$idx]['id']);
        $stmt->execute();
        $stock = $stmt->get_result()->fetch_assoc()['stock'] ?? 0;

        $_SESSION['cart'][$idx]['qty'] += ($action=='inc'?1:-1);

        if($_SESSION['cart'][$idx]['qty']<=0) unset($_SESSION['cart'][$idx]);
        if(isset($_SESSION['cart'][$idx]) && $_SESSION['cart'][$idx]['qty']>$stock){
            $_SESSION['cart'][$idx]['qty']=$stock;
        }

        $_SESSION['cart']=array_values($_SESSION['cart']);
    }
    if(isset($_GET['ajax'])){ echo 'ok'; exit; }
}

if($action=='remove' && isset($_GET['idx'])){
    $idx=intval($_GET['idx']);
    if(isset($_SESSION['cart'][$idx])){
        unset($_SESSION['cart'][$idx]);
        $_SESSION['cart']=array_values($_SESSION['cart']);
    }
    if(isset($_GET['ajax'])){ echo 'ok'; exit; }
}

if(isset($_GET['ajax_cart'])){
    $discount_type=$_GET['discount_type'] ?? "";
    $cash=floatval($_GET['cash'] ?? 0);

    $subtotal=0;
    foreach($_SESSION['cart'] as $item){
        $subtotal += $item['price'] * $item['qty'];
    }

    $isDiscounted = ($discount_type=="senior" || $discount_type=="pwd");
    $discount = 0;
    if($discount_type=="senior" || $discount_type=="pwd"){
        $discount = $subtotal * 0.20;
    }

    $vat = ($subtotal - $discount) * 0.12;
    $total = ($subtotal - $discount) + $vat;
    $change = ($cash >= $total) ? $cash - $total : 0;
    
    $html='<div class="table-responsive">
    <table class="table table-sm table-hover">
    <thead><tr><th>Item</th><th>Qty</th><th>Stock</th><th>Price</th><th>Total</th><th></th></tr></thead>
    <tbody>';

    foreach($_SESSION['cart'] as $idx=>$item){
        $item_total=$item['price']*$item['qty'];
        $stock_limit = $item['stock'] ?? 0;

        $html.="<tr>
            <td><strong>{$item['name']}</strong></td>
            <td class='qty-controls align-middle'>
                <div class='input-group input-group-sm qty-group' style='max-width: 150px;'>
                    <button class='btn btn-outline-secondary qty-btn qty-minus' onclick='changeQty($idx,-1)' style='width: 36px; height: 36px; padding: 0; font-size: 14px; font-weight: bold;'>−</button>
                    <input type='number' 
                           class='form-control qty-input text-center' 
                           id='qty_{$idx}'
                           value='{$item['qty']}' 
                           min='0' 
                           max='{$stock_limit}'
                           style='height: 36px; width: 70px; font-weight: bold; font-size: 14px;'
                           onchange='setQty($idx, this.value)'>
                    <button class='btn btn-outline-secondary qty-btn qty-plus' onclick='changeQty($idx,1)' style='width: 36px; height: 36px; padding: 0; font-size: 14px; font-weight: bold;'>+</button>
                </div>
            </td>
            <td class='align-middle'><span class='badge bg-info'>{$stock_limit}</span></td>
            <td class='align-middle'>₱".number_format($item['price'],2)."</td>
            <td class='align-middle fw-bold text-success'>₱".number_format($item_total,2)."</td>
            <td class='align-middle'>
                <button onclick='removeItem($idx)' class='btn btn-sm btn-danger' title='Remove' style='width: 36px; height: 36px; padding: 0;'>
                    <i class='fa fa-trash'></i>
                </button>
            </td>
        </tr>";
    }

    $html.='</tbody></table></div>';

    if(!empty($_SESSION['cart'])){
        $html .= '<hr>
        <div class="row text-end g-2">
            <div class="col-6">Subtotal:</div>
            <div class="col-6 fw-bold">₱'.number_format($subtotal,2).'</div>
            <div class="col-6">Discount:</div>
            <div class="col-6 fw-bold text-danger">-₱'.number_format($discount,2).'</div>
            <div class="col-6">VAT (12%):</div>
            <div class="col-6 fw-bold text-primary">+₱'.number_format($vat,2).'</div>
            <div class="col-6"><h5>Total:</h5></div>
            <div class="col-6"><h5 class="text-success">₱'.number_format($total,2).'</h5></div>
            <div class="col-6"><h6>Cash:</h6></div>
            <div class="col-6"><h6>₱'.number_format($cash,2).'</h6></div>';
            
        if($change > 0){
            $html .= '<div class="col-6"><h6>Change:</h6></div>
                      <div class="col-6"><h6 class="text-success">₱'.number_format($change,2).'</h6></div>';
        } else if($cash < $total) {
            $html .= '<div class="col-6"><h6>Due:</h6></div>
                      <div class="col-6"><h6 class="text-danger">₱'.number_format($total-$cash,2).'</h6></div>';
        }
        $html .= '</div>';
    }

    echo $html; exit;
}

if(isset($_POST['complete_sale'])){

    $cash = floatval($_POST['cash']);
    $discount_type = $_POST['discount_type'] ?? "";

    $subtotal = 0;

    foreach($_SESSION['cart'] as $item){
        $subtotal += $item['price'] * $item['qty'];
    }

    $discount = 0;
    if($discount_type=="senior" || $discount_type=="pwd"){
        $discount = $subtotal * 0.20;
    }

    $vat = ($subtotal - $discount) * 0.12;
    $total = ($subtotal - $discount) + $vat;
    $change = $cash - $total;

    if($cash < $total){
        $message = "Insufficient cash!";
    } else {

        $conn->begin_transaction();

        try{

            $transaction_id = 'TXN' . time();

            foreach($_SESSION['cart'] as $item){

                $remaining = $item['qty'];

                while($remaining > 0){

                    $stmt = $conn->prepare("
                        SELECT * FROM product_batches 
                        WHERE product_id=? AND quantity > 0
                        ORDER BY expiration_date ASC LIMIT 1
                    ");
                    $stmt->bind_param("i", $item['id']);
                    $stmt->execute();
                    $batch = $stmt->get_result()->fetch_assoc();
                    
                    if($batch){
                        $batch_id = $batch['id'];
                        $deduct = min($remaining, $batch['quantity']);
                    } else {
                        $batch_id = null;
                        $deduct = $remaining;
                    }

                    $item_total = $item['price'] * $deduct;
                    $item_discount = ($subtotal > 0) ? ($item_total / $subtotal) * $discount : 0;
                    $item_vat = ($subtotal > 0) ? ($item_total / $subtotal) * $vat : 0;
                    $item_final_total = ($item_total - $item_discount) + $item_vat;

                    $stmt2 = $conn->prepare("
                        INSERT INTO sales 
                        (transaction_id, product_id, category, quantity, price, total, cash, change_due, discount, vat, batch_id, status, created_at)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'completed', NOW())
                    ");

                    $stmt2->bind_param("sisiddddddi",
                        $transaction_id,
                        $item['id'],
                        $item['category'],
                        $deduct,
                        $item['price'],
                        $item_final_total,
                        $cash,
                        $change,
                        $item_discount,
                        $item_vat,
                        $batch_id
                    );

                    if(!$stmt2->execute()){
                        throw new Exception($stmt2->error);
                    }

                    if($batch_id){
                        $stmt3 = $conn->prepare("
                            UPDATE product_batches 
                            SET quantity = quantity - ? 
                            WHERE id = ?
                        ");
                        $stmt3->bind_param("ii", $deduct, $batch_id);
                        $stmt3->execute();
                    }

                    $remaining -= $deduct;
                }
            }

            foreach($_SESSION['cart'] as $item){
                $stmtStock = $conn->prepare("
                    UPDATE products 
                    SET stock = stock - ? 
                    WHERE id = ?
                ");
                $stmtStock->bind_param("ii", $item['qty'], $item['id']);
                $stmtStock->execute();
            }

            $conn->commit();

            $receipt_items = [];

            foreach($_SESSION['cart'] as $item){
                $item_total = $item['price'] * $item['qty'];
                $item_discount = ($subtotal > 0) ? ($item_total / $subtotal) * $discount : 0;
                $item_vat = ($subtotal > 0) ? ($item_total / $subtotal) * $vat : 0;

                $receipt_items[] = [
                    'product_name' => $item['name'],
                    'qty' => $item['qty'],
                    'price' => $item['price'],
                    'total' => $item_total,
                    'discount' => $item_discount,
                    'vat' => $item_vat,
                    'batch_id' => $item['batch_id'] ?? null
                ];
            }

            $_SESSION['receipt'] = [
                'date' => date("Y-m-d H:i:s"),
                'items' => $receipt_items,
                'subtotal' => $subtotal,
                'discount' => $discount,
                'vat' => $vat,
                'total' => $total,
                'cash' => $cash,
                'change' => $change
            ];

            $_SESSION['last_txn'] = $transaction_id;

            $_SESSION['cart'] = [];

            $message = "✅ Sale completed & saved!";

            echo "<script>
                window.open('print_receipt.php?txn=".$transaction_id."','Receipt','width=400,height=600');
            </script>";

        } catch(Exception $e){

            $conn->rollback();
            die("Transaction failed: " . $e->getMessage());
        }
    }
}

$search = $_GET['search'] ?? '';
$category = $_GET['category'] ?? '';

$sql = "SELECT * FROM products WHERE stock > 0";

if($search != ""){
    $sql .= " AND (name LIKE '%".$conn->real_escape_string($search)."%' 
              OR id LIKE '%".$conn->real_escape_string($search)."%')";
}

if($category != ""){
    $sql .= " AND category='".$conn->real_escape_string($category)."'";
}

$sql .= " ORDER BY name ASC";

$products = $conn->query($sql);
?>

<!DOCTYPE html>
<html>
    
<script>
if(localStorage.getItem("darkMode") === "true"){
    document.documentElement.classList.add("night");
}
</script>

<head> 
<title>Add Sale</title>

<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

<style>
:root{
    --bg:#F6FAFD;
    --text:#0A1931;
    --sidebar:#0A1931;
    --navbar:#ffffff;
    --card1-bg:#4A7FA7;
    --card2-bg:#6FA3C7;
    --card3-bg:#1A3D63;
    --card4-bg:#0A1931;
    --card-text:#ffffff;
    --alert-expired:#FDEAEA;
    --alert-7:#FFF6E5;
    --alert-30:#EAF3FB;
    --chart-text:#0A1931;
}
body.night{
    --bg:#121820;
    --text:#f1f5f9;
    --sidebar:#1a2538;
    --navbar:#1f2a3c;
    --card1-bg:#1e2b45;
    --card2-bg:#1e3b5c;
    --card3-bg:#2a5b80;
    --card4-bg:#1e2b45;
    --card-text:#ffffff;
    --alert-expired:#622222;
    --alert-7:#624B22;
    --alert-30:#224562;
    --chart-text:#f1f5f9;
}

/* FIX TEXT VISIBILITY IN DARK MODE */
body.night,
body.night .content,
body.night .navbar-custom,
body.night .navbar-custom a,
body.night h1, body.night h2, body.night h3,
body.night h4, body.night h5, body.night h6,
body.night p, body.night span {
    color: var(--text) !important;
}

/* FIX SIDEBAR TEXT */
body.night .sidebar a{
    color:#cbd5e1 !important;
}
body.night .sidebar a:hover{
    background:#2a3b55 !important;
    color:#fff !important;
}

body{
    background: var(--bg);
    color: var(--text);
    font-family: 'Segoe UI', sans-serif;
    transition: all 0.3s;
}

/* SIDEBAR */
.sidebar{
    height:100vh;
    background: var(--sidebar);
    position:fixed;
    width:250px;
    top:0;
    left:0;
    padding-top:10px;
    transition:.3s;
}
.sidebar.collapsed{width:70px;}
.sidebar-header{display:flex;justify-content:space-between;align-items:center;padding:10px 15px;color:white;}
.sidebar h4{margin:0;font-size:18px;}
.toggle-btn, .mode-btn{background:none;border:none;color:white;font-size:18px;cursor:pointer;}
.mode-btn{ color: var(--text);}
.mode-btn:hover{opacity:0.7;}
.sidebar a{color:#dbe9f4;display:flex;align-items:center;padding:12px 20px;margin:6px 10px;border-radius:10px;text-decoration:none;}
.sidebar a:hover{background: var(--card1-bg);}
.sidebar.collapsed span{display:none;}

/* NAVBAR */
.navbar-custom{
    height:60px;
    background: var(--navbar);
    box-shadow:0 2px 10px rgba(0,0,0,0.08);
    position:fixed;
    top:0;
    left:250px;
    right:0;
    display:flex;
    align-items:center;
    justify-content:space-between;
    padding:0 20px;
    transition:.3s;
}
.navbar-custom.collapsed{left:70px;}

/* CONTENT */
.content{margin-left:250px;margin-top:70px;padding:25px;transition:.3s;}
.content.collapsed{margin-left:70px;}

/* Content header with toggle button */
.content-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 20px;
}

.content-header h3 {
    font-weight: 600;
}

#toggleBtnContent {
    background: none;
    border: none;
    font-size:20px;
    cursor: pointer;
    color: var(--text);
}

#toggleBtnContent:hover {
    opacity: 0.7;
}

/* Navbar toggle button */
.navbar-custom .toggle-btn {
    background: none;
    border: none;
    font-size: 20px;
    cursor: pointer;
    color: var(--text);
}

.navbar-custom .toggle-btn:hover {
    opacity: 0.7;
}

/* SEARCH FORM - COMPACT & READABLE */
.search-section {
    background: var(--navbar);
    border-radius: 16px;
    padding: 25px;
    box-shadow: 0 4px 20px rgba(0,0,0,0.08);
    margin-bottom: 25px;
}

.search-section .form-control,
.search-section .form-select {
    border-radius: 10px;
    border: 2px solid #e9ecef;
    padding: 12px 16px;
    font-size: 0.9rem;
    font-weight: 500;
    height: 48px;
}

.search-section .form-control:focus,
.search-section .form-select:focus {
    border-color: var(--card1-bg);
    box-shadow: 0 0 0 0.2rem rgba(74,127,167,.25);
}

/* PRODUCTS GRID - DASHBOARD CARD STYLE */
.products-grid {
    background: var(--navbar);
    border-radius: 16px;
    padding: 25px;
    box-shadow: 0 4px 20px rgba(0,0,0,0.08);
    height: 100%;
}

.product-card {
    height: 140px;
    display: flex;
    justify-content: center;
    align-items: center;
    flex-direction: column;
    border-radius: 16px;
    color: var(--text);
    transition: all 0.3s;
    cursor: pointer;
    font-weight: 500;
    font-size: 0.85rem;
    text-align: center;
    padding: 20px 15px;
    border: 2px solid transparent;
    background: var(--bg);
}

.product-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 12px 30px rgba(0,0,0,0.15);
    border-color: var(--card1-bg);
    background: var(--navbar);
}

.product-card i {
    font-size: 1.8rem;
    margin-bottom: 10px;
    color: var(--card1-bg);
}

.product-card h6 {
    margin: 8px 0;
    font-size: 0.9rem;
    font-weight: 600;
    line-height: 1.3;
}

.product-card .price {
    font-size: 1rem;
    font-weight: bold;
    color: var(--card3-bg);
    margin: 6px 0;
}

.product-card .stock-info {
    font-size: 0.75rem;
    margin-top: 6px;
    opacity: 0.9;
}

.product-card .stock-badge {
    background: var(--card2-bg);
    color: white;
    font-size: 0.7rem;
    padding: 3px 7px;
    border-radius: 10px;
}

/* CART SECTION - DASHBOARD CARD STYLE */
.cart-section {
    background: var(--navbar);
    border-radius: 16px;
    padding: 25px;
    box-shadow: 0 4px 20px rgba(0,0,0,0.08);
    height: 100%;
    position: sticky;
    top: 90px;
}

/* TABLE STYLES - ENHANCED READABILITY & COMPACT */
.table {
    background: var(--bg);
    border-radius: 12px;
    overflow: hidden;
    font-size: 0.85rem;
    margin-bottom: 20px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.06);
}

.table th {
    background: var(--card1-bg);
    color: var(--card-text) !important;
    font-weight: 600;
    border: none;
    padding: 12px 10px;
    font-size: 0.8rem;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

body.night .table th {
    background: var(--card3-bg);
}

.table td {
    padding: 12px 10px;
    vertical-align: middle;
    border-color: rgba(0,0,0,0.05);
    font-size: 0.85rem;
}

.table tbody tr:hover {
    background: rgba(74,127,167,0.05);
}

/* QUANTITY CONTROLS - FIXED, VISIBLE, & RESPONSIVE */
.qty-group {
    max-width: 150px !important;
    flex-wrap: nowrap !important;
}

.qty-btn {
    width: 36px !important;
    height: 36px !important;
    padding: 0 !important;
    margin: 0 !important;
    font-weight: bold !important;
    font-size: 14px !important;
    border-radius: 8px !important;
    border: 2px solid #dee2e6 !important;
    line-height: 1 !important;
    display: flex !important;
    align-items: center !important;
    justify-content: center !important;
    transition: all 0.2s !important;
    flex-shrink: 0 !important;
}

.qty-btn:hover {
    background: var(--card1-bg) !important;
    border-color: var(--card1-bg) !important;
    color: white !important;
    transform: scale(1.02) !important;
}

.qty-btn:active {
    transform: scale(0.98) !important;
}

.qty-input {
    height: 36px !important;
    width: 70px !important;
    font-weight: 600 !important;
    font-size: 14px !important;
    border: 2px solid #dee2e6 !important;
    text-align: center !important;
    flex-shrink: 0 !important;
    margin: 0 2px !important;
}

.qty-input:focus {
    border-color: var(--card1-bg) !important;
    box-shadow: 0 0 0 0.2rem rgba(74,127,167,.25) !important;
    outline: none !important;
}

/* FORM ELEMENTS - CONSISTENT & READABLE */
.form-control, .form-select {
    border-radius: 10px;
    border: 2px solid #e9ecef;
    padding: 10px 14px;
    font-size: 0.9rem;
    font-weight: 500;
    transition: all 0.3s;
    height: 44px;
}

.form-control:focus, .form-select:focus {
    border-color: var(--card1-bg);
    box-shadow: 0 0 0 0.2rem rgba(74,127,167,.25);
}

/* BUTTONS - DASHBOARD CONSISTENT */
.btn {
    border-radius: 10px;
    padding: 10px 20px;
    font-weight: 600;
    font-size: 0.9rem;
    border-width: 2px;
    transition: all 0.3s;
    text-transform: none;
}

.btn-primary {
    background: var(--card1-bg);
    border-color: var(--card1-bg);
}

.btn-primary:hover {
    background: #3a6a8f;
    border-color: #3a6a8f;
    transform: translateY(-2px);
}

.btn-success {
    background: var(--card3-bg);
    border-color: var(--card3-bg);
}

.btn-success:hover {
    background: #152f50;
    border-color: #152f50;
    transform: translateY(-2px);
}

.btn-danger {
    background: #dc3545;
    border-color: #dc3545;
}

.btn-danger:hover {
    background: #c82333;
    border-color: #bd2130;
    transform: translateY(-2px);
}

.btn-outline-secondary {
    border-color: #dee2e6;
    color: var(--text);
}

.btn-outline-secondary:hover {
    background: var(--card1-bg);
    border-color: var(--card1-bg);
    color: white;
}

/* HEADERS - PROPER SIZING & READABLE */
h3 { font-size: 1.3rem; font-weight: 600; margin-bottom: 20px; }
h4 { font-size: 1rem; font-weight: 600; margin-bottom: 18px; }
h5 { font-size: 0.95rem; font-weight: 600; }
h6 { font-size: 0.85rem; font-weight: 600; }

/* ALERTS */
.alert {
    border-radius: 12px;
    border: none;
    font-size: 0.9rem;
    padding: 15px 20px;
}

/* EMPTY STATES */
.empty-state {
    text-align: center;
    padding: 60px 20px;
    color: var(--text);
    opacity: 0.7;
}

.empty-state i {
    font-size: 3.5rem;
    margin-bottom: 20px;
    opacity: 0.5;
}

/* RESPONSIVE */
@media (max-width: 768px) {
    .search-section .row > div {
        margin-bottom: 15px;
    }
    .qty-group {
        max-width: 130px !important;
    }
    .qty-input {
        width: 60px !important;
    }
    .product-card {
        height: 130px;
        padding: 15px 10px;
        font-size: 0.8rem;
    }
}
</style>
</head>

<body>

<!-- SIDEBAR - IDENTICAL TO DASHBOARD -->
<div class="sidebar" id="sidebar">
<div class="sidebar-header">
<h4>IMS</h4>
</div>
<a href="admin_dashboard.php"><i class="fa fa-gauge"></i><span> Dashboard</span></a>
<a href="admin_users.php"><i class="fa fa-users"></i><span> Manage Users</span></a>
<a href="add_product.php"><i class="fa fa-box"></i><span> Add Product</span></a>
<a href="add_sale.php" style="background: rgba(74,127,167,0.2);"><i class="fa fa-cart-plus"></i><span> Add Sale</span></a>
<a href="sales_report.php"><i class="fa fa-file"></i><span> Sales Reports</span></a>
</div>

<!-- NAVBAR - IDENTICAL TO DASHBOARD -->
<div class="navbar-custom" id="navbar">
<div class="d-flex align-items-center gap-3">
    <button class="toggle-btn" id="toggleBtn"><i class="fa fa-bars"></i></button>
    <h5 class="mb-0">Add Sale</h5>
</div>

<div style="display:flex; gap:10px; align-items:center;">
<button class="mode-btn" id="modeBtn">
<i class="fa fa-moon"></i>
</button>
<a href="logout.php" style="text-decoration:none; color:inherit;">
<i class="fa fa-right-from-bracket"></i> Logout
</a>
</div>
</div>

<!-- CONTENT - IDENTICAL LAYOUT -->
<div class="content" id="content">

<div class="content-header d-flex align-items-center justify-content-between mb-4">
    <h3 class="mb-0">Add Sale</h3>
    <button class="toggle-btn" id="toggleBtnContent"><i class="fa fa-bars"></i></button>
</div>

<?php if($message): ?>
<div class="alert alert-success alert-dismissible fade show" role="alert">
    <?php echo $message; ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<div class="row">
    <!-- SEARCH / FILTER -->
    <div class="col-12 mb-4">
        <div class="search-section">
            <form method="GET" class="row g-3">
                <div class="col-md-5 col-sm-12">
                    <input type="text" name="search" class="form-control" 
                           placeholder="🔍 Search product / ID..." 
                           value="<?php echo htmlspecialchars($_GET['search'] ?? ''); ?>">
                </div>
                <div class="col-md-3 col-sm-6">
                    <select name="category" class="form-select">
                        <option value="">All Categories</option>
                        <option value="Food" <?php echo ($_GET['category']??'')=='Food'?'selected':'';?>>Food</option>
                        <option value="Beverage" <?php echo ($_GET['category']??'')=='Beverage'?'selected':'';?>>Beverage</option>
                        <option value="Household" <?php echo ($_GET['category']??'')=='Household'?'selected':'';?>>Household</option>
                        <option value="Personal Care" <?php echo ($_GET['category']??'')=='Personal Care'?'selected':'';?>>Personal Care</option>
                        <option value="Others" <?php echo ($_GET['category']??'')=='Others'?'selected':'';?>>Others</option>
                    </select>
                </div>
                <div class="col-md-2 col-sm-6">
                    <button class="btn btn-primary w-100" style="height: 48px;"><i class="fa fa-search"></i> Filter</button>
                </div>
                <div class="col-md-2 col-sm-6">
                    <a href="add_sale.php" class="btn btn-outline-secondary w-100" style="height: 48px;">Reset</a>
                </div>
            </form>
        </div>
    </div>

    <!-- PRODUCTS GRID -->
    <div class="col-lg-8 mb-4">
        <div class="products-grid h-100">
            <h4 class="mb-4"><i class="fa fa-boxes"></i> Available Products (<?php echo $products->num_rows; ?>)</h4>
            
            <?php if($products->num_rows > 0): ?>
            <div class="row g-3">
                <?php 
                $products->data_seek(0);
                while($p=$products->fetch_assoc()): ?>
                <div class="col-xl-3 col-lg-4 col-md-6 col-sm-6">
                    <div class="product-card h-100" onclick="addProduct(<?php echo $p['id'];?>)">
                        <i class="fa fa-box"></i>
                        <h6><?php echo htmlspecialchars($p['name']);?></h6>
                        <div class="price">₱<?php echo number_format($p['price'],2);?></div>
                        <div class="stock-info">
                            Stock: <span class="stock-badge"><?php echo $p['stock'];?></span>
                        </div>
                        <small style="font-size: 0.75rem; opacity: 0.8;"><?php echo $p['category'];?></small>
                    </div>
                </div>
                <?php endwhile; ?>
            </div>
            <?php else: ?>
            <div class="empty-state">
                <i class="fa fa-inbox"></i>
                <h5>No products available</h5>
                <p style="font-size: 0.9rem;">Add products first or check your filters</p>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- CART -->
    <div class="col-lg-4">
        <div class="cart-section">
            <h4 class="mb-4"><i class="fa fa-shopping-cart"></i> Cart (<?php echo count($_SESSION['cart']); ?>)</h4>

            <form method="POST" id="saleForm">

                <div id="cart_content" class="mb-4">
                    <?php if(empty($_SESSION['cart'])): ?>
                    <div class="empty-state">
                        <i class="fa fa-shopping-cart"></i>
                        <h6>Cart is empty</h6>
                        <p style="font-size: 0.9rem;">Add products to get started</p>
                    </div>
                    <?php endif; ?>
                </div>

                <div class="mb-4">
                    <label class="form-label fw-bold mb-2" style="font-size: 0.9rem;">Discount Type</label>
                    <select name="discount_type" id="discount_type" class="form-select">
                        <option value="">No Discount</option>
                        <option value="senior">👴 Senior Citizen (20%)</option>
                        <option value="pwd">♿ PWD (20%)</option>
                    </select>
                </div>

                <div class="mb-4">
                    <label class="form-label fw-bold mb-2" style="font-size: 0.9rem;">Cash Amount</label>
                    <input type="number" name="cash" id="cash" class="form-control" 
                           placeholder="Enter amount" step="0.01" min="0" required 
                           value="<?php echo floatval($_POST['cash'] ?? ''); ?>">
                </div>

                <button type="submit" name="complete_sale" class="btn btn-success w-100 mb-3">
                    <i class="fa fa-check-circle"></i> Complete Sale
                </button>

                <?php if(isset($_SESSION['last_txn'])): ?>
                <button type="button" class="btn btn-outline-primary w-100" onclick="reprintReceipt()">
                    <i class="fa fa-print"></i> Reprint Last Receipt
                </button>
                <?php endif; ?>

            </form>
        </div>
    </div>
</div>

</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

<script>
// SIDEBAR TOGGLE - IDENTICAL TO DASHBOARD
document.getElementById("toggleBtn").onclick = function(){
    document.getElementById("sidebar").classList.toggle("collapsed");
    document.getElementById("content").classList.toggle("collapsed");
    document.getElementById("navbar").classList.toggle("collapsed");
};

// CONTENT TOGGLE BUTTON
document.getElementById("toggleBtnContent").onclick = function(){
    document.getElementById("sidebar").classList.toggle("collapsed");
    document.getElementById("content").classList.toggle("collapsed");
    document.getElementById("navbar").classList.toggle("collapsed");
};

// NIGHT/DAY MODE - IDENTICAL TO DASHBOARD
const modeBtn = document.getElementById("modeBtn");
const icon = modeBtn.querySelector("i");

function updateIcon(){
    if(document.body.classList.contains("night")){
        icon.classList.remove("fa-moon");
        icon.classList.add("fa-sun");
        icon.style.color = "#FFD700";
    } else {
        icon.classList.remove("fa-sun");
        icon.classList.add("fa-moon");
        icon.style.color = "#0A1931";
    }
}

modeBtn.onclick = function(){
    document.body.classList.toggle("night");
    localStorage.setItem("darkMode", document.body.classList.contains("night"));
    updateIcon();
};

window.onload = function(){
    if(localStorage.getItem("darkMode") === "true"){
        document.body.classList.add("night");
    }
    updateIcon();
    updateCart();
};

// FIXED QUANTITY BUTTONS & INPUT - VISIBLE & FUNCTIONAL
function addProduct(id){
    const card = event?.target.closest('.product-card');
    if(card){
        card.style.transform = 'scale(0.95)';
        card.style.opacity = '0.7';
        setTimeout(() => {
            card.style.transform = '';
            card.style.opacity = '';
        }, 200);
    }
    
    fetch(`?action=add&id=${id}&ajax=1`)
    .then(res => res.text())
        .then(() => updateCart())
    .catch(err => console.error('Add product error:', err));
}

function changeQty(idx, change){
    fetch(`?action=${change === 1 ? 'inc' : 'dec'}&idx=${idx}&ajax=1`)
    .then(res => res.text())
    .then(() => updateCart())
    .catch(err => console.error('Quantity change error:', err));
}

function setQty(idx, qtyValue){
    let qty = parseInt(qtyValue) || 0;
    const input = document.getElementById(`qty_${idx}`);
    if(input){
        if(qty < 0){
            input.value = 0;
            qty = 0;
        }
    }
    
    fetch(`?action=set_qty&idx=${idx}&qty=${qty}&ajax=1`)
    .then(res => res.text())
    .then(() => updateCart())
    .catch(err => {
        console.error('Set quantity error:', err);
        updateCart();
    });
}

function removeItem(idx){
    if(confirm('Remove this item from cart?')){
        fetch(`?action=remove&idx=${idx}&ajax=1`)
        .then(res => res.text())
        .then(() => updateCart())
        .catch(err => console.error('Remove item error:', err));
    }
}

function updateCart(){
    let cash = document.getElementById("cash").value || 0;
    let discount = document.getElementById("discount_type").value;

    fetch(`?ajax_cart=1&cash=${cash}&discount_type=${discount}`)
    .then(res => res.text())
    .then(html => {
        document.getElementById("cart_content").innerHTML = html;
        
        // Re-attach event listeners to new quantity inputs - FIXED
        document.querySelectorAll('.qty-input').forEach(input => {
            const idx = input.id.split('_')[1];
            
            // Input validation
            input.addEventListener('input', function() {
                let val = parseInt(this.value) || 0;
                let max = parseInt(this.max) || 0;
                if(val > max) {
                    this.value = max;
                    setQty(idx, max);
                } else if(val < 0) {
                    this.value = 0;
                    setQty(idx, 0);
                }
            });
            
            // Change event
            input.addEventListener('change', function() {
                setQty(idx, this.value);
            });
            
            // Enter key
            input.addEventListener('keypress', function(e) {
                if(e.key === 'Enter') {
                    e.preventDefault();
                    setQty(idx, this.value);
                }
            });
        });
    })
    .catch(err => {
        console.error('Cart update error:', err);
        document.getElementById("cart_content").innerHTML = 
            '<div class="alert alert-warning">Error loading cart. Please refresh.</div>';
    });
}

function reprintReceipt(){
    fetch('get_last_txn.php')
    .then(res => res.text())
    .then(txn => {
        if(txn && txn.trim()){
            window.open('print_receipt.php?txn=' + txn.trim(), 'Receipt', 'width=400,height=600');
        } else {
            alert("No recent receipt found!");
        }
    })
    .catch(() => alert("Error fetching last receipt!"));
}

// EVENT LISTENERS - IMPROVED CASH INPUT
document.getElementById("discount_type").addEventListener("change", updateCart);

document.getElementById("cash").addEventListener("input", function(e){
    let value = parseFloat(e.target.value) || 0;
    // Format to 2 decimal places
    e.target.value = value.toFixed(2);
    updateCart();
});

// Prevent negative cash
document.getElementById("cash").addEventListener("change", function(e){
    let value = parseFloat(e.target.value) || 0;
    if(value < 0) {
        e.target.value = "0.00";
    }
    updateCart();
});

// ENTER KEY SUBMIT
document.addEventListener('keydown', function(e){
    if(e.target.tagName === 'INPUT' || e.target.tagName === 'TEXTAREA' || e.target.tagName === 'SELECT') return;
    if(e.key === 'Enter' && document.querySelector('#saleForm button[type="submit"]')){
        e.preventDefault();
        document.querySelector('#saleForm').submit();
    }
});
</script>

</body>
</html>