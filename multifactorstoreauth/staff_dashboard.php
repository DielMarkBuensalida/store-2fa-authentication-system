<?php
session_start();
include 'db.php';

if(!isset($_SESSION['role']) || $_SESSION['role'] !== 'staff'){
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
                $item['qty'] = ($item['qty'] ?? 0) + 1;
                if($item['qty'] > $p['stock']) $item['qty'] = $p['stock'];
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
        $cart_item_id = $_SESSION['cart'][$idx]['id'];  // ✅ Extracted
        
        $stmt=$conn->prepare("SELECT stock FROM products WHERE id=?");
        $stmt->bind_param("i", $cart_item_id);  // ✅ Fixed
        $stmt->execute();
        $stock = $stmt->get_result()->fetch_assoc()['stock'] ?? 0;
        
        $qty = max(0, min($qty, $stock));
        $_SESSION['cart'][$idx]['qty'] = $qty;
        
        if($qty <= 0){
            unset($_SESSION['cart'][$idx]);
            $_SESSION['cart'] = array_values($_SESSION['cart']);
        }
    }
    if(isset($_GET['ajax'])){ echo 'ok'; exit; }
}

if(($action=='inc' || $action=='dec') && isset($_GET['idx'])){
    $idx=intval($_GET['idx']);
    if(isset($_SESSION['cart'][$idx])){
        $cart_item_id = $_SESSION['cart'][$idx]['id'];  // ✅ Extracted
        
        $stmt=$conn->prepare("SELECT stock FROM products WHERE id=?");
        $stmt->bind_param("i", $cart_item_id);  // ✅ Fixed
        $stmt->execute();
        $stock = $stmt->get_result()->fetch_assoc()['stock'] ?? 0;

        $_SESSION['cart'][$idx]['qty'] += ($action=='inc'?1:-1);

        if($_SESSION['cart'][$idx]['qty']<=0) {
            unset($_SESSION['cart'][$idx]);
        } elseif(isset($_SESSION['cart'][$idx]) && $_SESSION['cart'][$idx]['qty']>$stock){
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
        $subtotal += $item['price'] * ($item['qty'] ?? 0);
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
        $item_total=$item['price']*($item['qty'] ?? 0);
        $stock_limit = $item['stock'] ?? 0;

        $html.="<tr>
            <td><strong>{$item['name']}</strong></td>
            <td class='qty-controls align-middle'>
                <div class='input-group input-group-sm qty-group' style='max-width: 150px;'>
                    <button class='btn btn-outline-secondary qty-btn qty-minus' onclick='changeQty($idx,-1)' style='width: 36px; height: 36px; padding: 0; font-size: 14px; font-weight: bold;'>−</button>
                    <input type='number' 
                           class='form-control qty-input text-center' 
                           id='qty_{$idx}'
                           value='".($item['qty'] ?? 0)."' 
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
        $html .= '<hr class="my-3">
        <div class="row text-end g-2 sales-summary">
            <div class="col-7"><strong>Subtotal:</strong></div>
            <div class="col-5 fw-bold text-dark">₱<span id="subtotal-display">'.number_format($subtotal,2).'</span></div>
            
            <div class="col-7">Discount:</div>
            <div class="col-5 fw-bold text-danger">-₱<span id="discount-display">'.number_format($discount,2).'</span></div>
            
            <div class="col-7"><strong>VAT (12%):</strong></div>
            <div class="col-5 fw-bold text-primary">+₱<span id="vat-display">'.number_format($vat,2).'</span></div>
            
            <div class="col-7"><h5><strong>Total:</strong></h5></div>
            <div class="col-5"><h5 class="text-success"><strong>₱<span id="total-display">'.number_format($total,2).'</span></strong></h5></div>
            
            <div class="col-7"><h6>Cash:</h6></div>
            <div class="col-5"><h6>₱'.number_format($cash,2).'</h6></div>';
            
        if($change > 0){
            $html .= '<div class="col-7"><h6><strong>Change:</strong></h6></div>
                      <div class="col-5"><h6 class="text-success"><strong>₱'.number_format($change,2).'</strong></h6></div>';
        } else if($cash < $total) {
            $html .= '<div class="col-7"><h6><strong>Due:</strong></h6></div>
                      <div class="col-5"><h6 class="text-danger"><strong>₱'.number_format($total-$cash,2).'</strong></h6></div>';
        }
        $html .= '</div>';
    } else {
        $html .= '<div class="empty-state">
            <i class="fa fa-shopping-cart"></i>
            <h6>Cart is empty</h6>
            <p>Click any product above to add to cart</p>
        </div>';
    }

    echo $html; exit;
}

if(isset($_POST['complete_sale'])){
    $cash = floatval($_POST['cash']);
    $discount_type = $_POST['discount_type'] ?? "";

    $subtotal = 0;
    foreach($_SESSION['cart'] as $item){
        $qty = $item['qty'] ?? 0;
        $subtotal += $item['price'] * $qty;
    }

    $discount = 0;
    if($discount_type=="senior" || $discount_type=="pwd"){
        $discount = $subtotal * 0.20;
    }

    $vat = ($subtotal - $discount) * 0.12;
    $total = ($subtotal - $discount) + $vat;
    $change = $cash - $total;

    if($cash < $total){
        $message = "Insufficient cash! Please enter sufficient amount.";
    } elseif(empty($_SESSION['cart'])){
        $message = "Cart is empty! Please add items before completing sale.";
    } else {
        $staff_id = $_SESSION['user_id'] ?? null;

        $conn->begin_transaction();

        try{
            $transaction_id = 'TXN' . date("YmdHis") . rand(100,999);

            foreach($_SESSION['cart'] as $item){
                $product_id = $item['id'];  // ✅ EXTRACTED to local variable
                $qty = $item['qty'] ?? 0;
                $price = $item['price'];
                $category = $item['category'];
                
                // Get batch for this product
                $stmt_batch = $conn->prepare("
                    SELECT * FROM product_batches 
                    WHERE product_id=? AND quantity > 0
                    ORDER BY expiration_date ASC LIMIT 1
                ");
                $stmt_batch->bind_param("i", $product_id);  // ✅ Using local variable
                $stmt_batch->execute();
                $batch = $stmt_batch->get_result()->fetch_assoc();
                $batch_id = $batch ? $batch['id'] : null;
                
                $item_total = $price * $qty;
                $item_discount = ($subtotal > 0) ? ($item_total / $subtotal) * $discount : 0;
                $item_vat = ($subtotal > 0) ? ($item_total / $subtotal) * $vat : 0;
                $item_final_total = ($item_total - $item_discount) + $item_vat;

                $stmt_sale = $conn->prepare("
                    INSERT INTO sales 
                    (transaction_id, product_id, category, quantity, price, total, cash, change_due, discount, vat, batch_id, status, created_at, staff_id)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'completed', NOW(), ?)
                ");

                // ✅ FIXED: All variables extracted to local scope
                $stmt_sale->bind_param(
                    "sisidddddiii",
                    $transaction_id,
                    $product_id,
                    $category,
                    $qty,
                    $price,
                    $item_final_total,
                    $cash,
                    $change,
                    $item_discount,
                    $item_vat,
                    $batch_id,
                    $staff_id
                );

                if(!$stmt_sale->execute()){
                    throw new Exception("Sale insert failed: " . $stmt_sale->error);
                }

                // Update batch quantity if batch exists
                if($batch_id && $qty > 0){
                    $stmt_batch_update = $conn->prepare("
                        UPDATE product_batches 
                        SET quantity = GREATEST(0, quantity - ?) 
                        WHERE id = ?
                    ");
                    $stmt_batch_update->bind_param("ii", $qty, $batch_id);
                    $stmt_batch_update->execute();
                }
            }

            // Update product stock - ✅ ALSO FIXED
            foreach($_SESSION['cart'] as $item){
                $product_qty = $item['qty'] ?? 0;  // ✅ Extracted
                $product_id = $item['id'];         // ✅ Extracted
                
                $stmt_stock = $conn->prepare("
                    UPDATE products 
                    SET stock = GREATEST(0, stock - ?) 
                    WHERE id = ?
                ");
                $stmt_stock->bind_param("ii", $product_qty, $product_id);  // ✅ Fixed
                $stmt_stock->execute();
            }

            $conn->commit();

            // Generate receipt data
            $receipt_items = [];
            foreach($_SESSION['cart'] as $item){
                $item_total = $item['price'] * ($item['qty'] ?? 0);
                $item_discount = ($subtotal > 0) ? ($item_total / $subtotal) * $discount : 0;
                $item_vat = ($subtotal > 0) ? ($item_total / $subtotal) * $vat : 0;

                $receipt_items[] = [
                    'product_name' => $item['name'],
                    'qty' => $item['qty'] ?? 0,
                    'price' => $item['price'],
                    'total' => $item_total,
                    'discount' => $item_discount,
                    'vat' => $item_vat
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
                'change' => $change,
                'transaction_id' => $transaction_id,
                'staff_id' => $staff_id
            ];

            $_SESSION['last_txn'] = $transaction_id;
            $_SESSION['cart'] = [];

            $message = "✅ Sale completed successfully! Receipt generated.";

            echo "<script>
                setTimeout(() => {
                    window.open('print_receipt.php?txn=".$transaction_id."','Receipt','width=400,height=600,scrollbars=yes');
                    window.location.reload();
                }, 500);
            </script>";

        } catch(Exception $e){
            $conn->rollback();
            $message = "❌ Transaction failed: " . $e->getMessage();
        }
    }
}

// Products query
$search = $_GET['search'] ?? '';
$category = $_GET['category'] ?? '';

$sql = "SELECT * FROM products WHERE stock > 0";
$params = [];
$types = "";

if($search != ""){
    $sql .= " AND (name LIKE ? OR id LIKE ?)";
    $params[] = "%{$search}%";
    $params[] = "%{$search}%";
    $types .= "ss";
}

if($category != ""){
    $sql .= " AND category = ?";
    $params[] = $category;
    $types .= "s";
}

$sql .= " ORDER BY name ASC";

$stmt_products = $conn->prepare($sql);
if(!empty($params)){
    $stmt_products->bind_param($types, ...$params);
}
$stmt_products->execute();
$products = $stmt_products->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head> 
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Staff Dashboard - POS System</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        :root {
            /* Light Theme */
            --bg-primary: #F8FAFC;
            --bg-secondary: #FFFFFF;
            --bg-tertiary: #F1F5F9;
            --text-primary: #1E293B;
            --text-secondary: #64748B;
            --text-muted: #94A3B8;
            --border-color: #E2E8F0;
            --border-light: #F1F5F9;
            --shadow-sm: 0 1px 2px 0 rgb(0 0 0 / 0.05);
            --shadow-md: 0 4px 6px -1px rgb(0 0 0 / 0.1), 0 2px 4px -2px rgb(0 0 0 / 0.1);
            --shadow-lg: 0 10px 15px -3px rgb(0 0 0 / 0.1), 0 4px 6px -4px rgb(0 0 0 / 0.1);
            --shadow-xl: 0 20px 25px -5px rgb(0 0 0 / 0.1), 0 8px 10px -6px rgb(0 0 0 / 0.1);
            
            /* Brand Colors */
            --primary: #3B82F6;
            --primary-hover: #2563EB;
            --primary-light: #DBEAFE;
            --success: #10B981;
            --success-hover: #059669;
            --danger: #EF4444;
            --warning: #F59E0B;
            --info: #3B82F6;
            
            /* Sidebar */
            --sidebar-bg: #0F172A;
            --sidebar-active: #1E293B;
            --sidebar-text: #F1F5F9;
            --sidebar-text-muted: #94A3B8;
            
            /* Cart */
            --cart-bg: #FFFFFF;
            --cart-border: #E2E8F0;
        }

        [data-theme="dark"] {
            /* Dark Theme */
            --bg-primary: #0F172A;
            --bg-secondary: #1E293B;
            --bg-tertiary: #334155;
            --text-primary: #F1F5F9;
            --text-secondary: #CBD5E1;
            --text-muted: #94A3B8;
            --border-color: #334155;
            --border-light: #475569;
            --shadow-sm: 0 1px 3px 0 rgb(0 0 0 / 0.3);
            --shadow-md: 0 4px 6px -1px rgb(0 0 0 / 0.4);
            --shadow-lg: 0 10px 15px -3px rgb(0 0 0 / 0.4);
            --shadow-xl: 0 20px 25px -5px rgb(0 0 0 / 0.4);
            
            --sidebar-bg: #020617;
            --sidebar-active: #0F172A;
            --sidebar-text: #F8FAFC;
            --sidebar-text-muted: #64748B;
            
            --cart-bg: #1E293B;
            --cart-border: #475569;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            background: var(--bg-primary);
            color: var(--text-primary);
            line-height: 1.6;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        /* SIDEBAR */
        .sidebar {
            position: fixed;
            left: 0;
            top: 0;
            width: 280px;
            height: 100vh;
            background: var(--sidebar-bg);
            z-index: 1000;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            border-right: 1px solid var(--border-color);
            overflow: hidden;
        }

        .sidebar.collapsed {
            width: 80px;
        }

        .sidebar-header {
            padding: 1.5rem 1.5rem 1rem;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }

        .sidebar-header h4 {
            color: var(--sidebar-text);
            font-size: 1.5rem;
            font-weight: 700;
            margin: 0;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .toggle-btn {
            background: none;
            border: none;
            color: var(--sidebar-text-muted);
            font-size: 1.25rem;
            cursor: pointer;
            padding: 0.5rem;
            border-radius: 0.5rem;
            transition: all 0.2s;
            width: 44px;
            height: 44px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .toggle-btn:hover {
            background: rgba(255,255,255,0.1);
            color: var(--sidebar-text);
        }

        .sidebar a {
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: 1rem 1.5rem;
            color: var(--sidebar-text-muted);
            text-decoration: none;
            transition: all 0.2s;
            border-left: 3px solid transparent;
            font-weight: 500;
        }

        .sidebar a:hover,
        .sidebar a.active {
            background: rgba(255,255,255,0.1);
            color: var(--sidebar-text);
            border-left-color: var(--primary);
        }

        .sidebar.collapsed .sidebar-header h4 span {
            display: none;
        }

        .sidebar.collapsed a span {
            display: none;
        }

        /* NAVBAR */
        .navbar-custom {
            position: fixed;
            top: 0;
            left: 280px;
            right: 0;
            height: 70px;
            background: var(--bg-secondary);
            backdrop-filter: blur(20px);
            border-bottom: 1px solid var(--border-color);
            z-index: 999;
            padding: 0 2rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            box-shadow: var(--shadow-sm);
        }

        .navbar-custom.collapsed {
            left: 80px;
        }

        .mode-btn {
            background: var(--bg-tertiary);
            border: 1px solid var(--border-color);
            color: var(--text-secondary);
            width: 44px;
            height: 44px;
            border-radius: 0.75rem;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.2s;
        }

        .mode-btn:hover {
            background: var(--primary-light);
            color: var(--primary);
            transform: scale(1.05);
        }

        /* CONTENT */
        .content {
            margin-left: 280px;
            margin-top: 70px;
            padding: 2rem;
            min-height: calc(100vh - 70px);
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .content.collapsed {
            margin-left: 80px;
        }

        .content-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 2rem;
        }

        .content-header h3 {
            font-size: 1.75rem;
            font-weight: 700;
            color: var(--text-primary);
            margin: 0;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        /* SEARCH SECTION */
        .search-section {
            background: var(--bg-secondary);
            border-radius: 1rem;
            padding: 1.75rem;
            box-shadow: var(--shadow-md);
            border: 1px solid var(--border-color);
        }

        .search-section .form-control,
        .search-section .form-select {
            border: 2px solid var(--border-light);
            border-radius: 0.75rem;
            padding: 0.875rem 1.25rem;
            font-size: 0.95rem;
            transition: all 0.2s;
            background: var(--bg-tertiary);
            color: var(--text-primary);
        }

        .search-section .form-control:focus,
        .search-section .form-select:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 0.25rem rgba(59, 130, 246, 0.1);
            background: var(--bg-secondary);
        }

        .search-section .btn {
            border-radius: 0.75rem;
            padding: 0.875rem 1.5rem;
            font-weight: 600;
            font-size: 0.95rem;
            height: 52px;
            transition: all 0.2s;
        }

        /* PRODUCTS GRID */
        .products-grid {
            background: var(--bg-secondary);
            border-radius: 1rem;
            padding: 2rem;
            height: 100%;
            box-shadow: var(--shadow-lg);
            border: 1px solid var(--border-color);
        }

        .products-grid h4 {
            font-size: 1.25rem;
            font-weight: 700;
            margin-bottom: 1.5rem;
            color: var(--text-primary);
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .product-card {
            background: linear-gradient(145deg, var(--bg-secondary), var(--bg-tertiary));
            border: 2px solid var(--border-light);
            border-radius: 1rem;
            padding: 1.5rem 1rem;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            height: 100%;
            position: relative;
            overflow: hidden;
            box-shadow: var(--shadow-md);
        }

        .product-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.3), transparent);
            transition: left 0.5s;
        }

        .product-card:hover {
            transform: translateY(-12px) scale(1.02);
            border-color: var(--primary);
            box-shadow: var(--shadow-xl);
        }

        .product-card:hover::before {
            left: 100%;
        }

        .product-card i {
            font-size: 3rem;
            color: var(--primary);
            margin-bottom: 1rem;
            display: block;
        }

        .product-card h6 {
            font-size: 1.1rem;
            font-weight: 700;
            margin-bottom: 0.75rem;
            color: var(--text-primary);
            line-height: 1.3;
        }

        .product-card .price {
            font-size: 1.25rem;
            font-weight: 800;
            color: var(--success);
            margin-bottom: 1rem;
        }

        .stock-info {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            font-size: 0.9rem;
            color: var(--text-secondary);
            margin-bottom: 0.5rem;
        }

        .stock-badge {
            background: var(--primary-light);
            color: var(--primary);
            padding: 0.25rem 0.75rem;
            border-radius: 1rem;
            font-size: 0.8rem;
            font-weight: 700;
        }

        /* CART SECTION */
        .cart-section {
            background: var(--cart-bg);
            border-radius: 1rem;
            padding: 2rem;
            height: 100%;
            box-shadow: var(--shadow-lg);
            border: 1px solid var(--cart-border);
            position: sticky;
            top: 2rem;
        }

        .cart-section h4 {
            font-size: 1.25rem;
            font-weight: 700;
            margin-bottom: 1.5rem;
            color: var(--text-primary);
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        /* Cart Table */
        .cart-table {
            font-size: 0.9rem;
        }

        .qty-group {
            max-width: 140px !important;
        }

        .qty-btn {
            width: 36px !important;
            height: 36px !important;
            padding: 0 !important;
            font-size: 14px !important;
            font-weight: bold !important;
            border: 1px solid var(--border-color) !important;
            background: var(--bg-tertiary) !important;
            color: var(--text-primary) !important;
        }

        .qty-btn:hover {
            background: var(--primary) !important;
            border-color: var(--primary) !important;
            color: white !important;
            transform: scale(1.05);
        }

        .qty-input {
            height: 36px !important;
            width: 65px !important;
            font-weight: bold !important;
            font-size: 14px !important;
            border: 2px solid var(--border-color) !important;
            background: var(--bg-secondary) !important;
        }

        /* Sales Summary */
        .sales-summary {
            background: linear-gradient(145deg, var(--bg-secondary), var(--bg-tertiary));
            border-radius: 1rem;
            padding: 1.5rem;
            border: 1px solid var(--border-color);
            margin-top: 1.5rem;
        }

        .sales-summary div {
            font-size: 0.95rem;
            font-weight: 500;
        }

        .sales-summary h5,
        .sales-summary h6 {
            font-size: 1.1rem;
        }

        /* Buttons */
        .btn {
            font-weight: 600;
            border-radius: 0.75rem;
            padding: 0.875rem 1.5rem;
            transition: all 0.2s;
            border: none;
            font-size: 0.95rem;
        }

        .btn-success {
            background: linear-gradient(135deg, var(--success), #059669);
            box-shadow: var(--shadow-md);
        }

        .btn-success:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-lg);
        }

        .btn-outline-secondary {
            border-color: var(--border-color);
            color: var(--text-secondary);
        }

        .btn-outline-secondary:hover {
            background: var(--primary);
            border-color: var(--primary);
            color: white;
            transform: translateY(-1px);
        }

        /* Empty States */
        .empty-state {
            text-align: center;
            padding: 3rem 1rem;
            color: var(--text-muted);
        }

        .empty-state i {
            font-size: 4rem;
            margin-bottom: 1rem;
            opacity: 0.5;
        }

        .empty-state h5,
        .empty-state h6 {
            color: var(--text-secondary);
            margin-bottom: 0.5rem;
        }

        /* Alerts */
        .alert {
            border: none;
            border-radius: 1rem;
            padding: 1rem 1.5rem;
            box-shadow: var(--shadow-md);
            font-weight: 500;
        }

        /* Responsive */
        @media (max-width: 1200px) {
            .col-xl-8 { flex: 0 0 100%; max-width: 100%; }
            .col-xl-4 { flex: 0 0 100%; max-width: 100%; margin-top: 2rem; }
        }

        @media (max-width: 768px) {
            .content { margin-left: 0; padding: 1rem; }
            .navbar-custom { left: 0; padding: 0 1rem; }
            .sidebar { transform: translateX(-100%); }
            .sidebar.active { transform: translateX(0); }
            .content.collapsed { margin-left: 0; }
            .navbar-custom.collapsed { left: 0; }
        }

        /* Animations */
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

                .products-grid,
        .cart-section,
        .search-section {
            animation: fadeInUp 0.6s cubic-bezier(0.4, 0, 0.2, 1);
        }

        /* Loading Animation */
        .loading {
            display: inline-block;
            width: 20px;
            height: 20px;
            border: 3px solid var(--border-light);
            border-radius: 50%;
            border-top-color: var(--primary);
            animation: spin 1s ease-in-out infinite;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }

        /* Badge Styles */
        .badge {
            font-size: 0.75rem;
            font-weight: 700;
            padding: 0.5rem 0.875rem;
            border-radius: 1rem;
        }

        /* Receipt Button */
        .receipt-btn {
            background: linear-gradient(135deg, var(--info), #2563EB);
            border: none;
            color: white;
        }

        .receipt-btn:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-lg);
        }

        /* Custom Scrollbar */
        ::-webkit-scrollbar {
            width: 8px;
        }

        ::-webkit-scrollbar-track {
            background: var(--border-light);
        }

        ::-webkit-scrollbar-thumb {
            background: var(--text-muted);
            border-radius: 4px;
        }

        ::-webkit-scrollbar-thumb:hover {
            background: var(--text-secondary);
        }
    </style>
</head>

<body data-theme="light">
<script>
if(localStorage.getItem("darkMode") === "true"){
    document.documentElement.setAttribute("data-theme", "dark");
}
</script>

<!-- SIDEBAR -->
<div class="sidebar" id="sidebar">
    <div class="sidebar-header">
        <h4>
            <i class="fa fa-store"></i>
            <span>IMS POS</span>
        </h4>
        <button class="toggle-btn" id="toggleBtnNav" title="Toggle Sidebar">
            <i class="fa fa-bars"></i>
        </button>
    </div>
    <a href="staff_dashboard.php" class="active">
        <i class="fa fa-gauge-high me-3"></i><span>Dashboard</span>
    </a>
    <a href="sales_report.php">
        <i class="fa fa-chart-line me-3"></i><span>Sales Report</span>
    </a>
</div>

<!-- NAVBAR -->
<div class="navbar-custom" id="navbar">
    <div class="d-flex align-items-center gap-3">
        <button class="toggle-btn" id="toggleBtn" title="Toggle Sidebar">
            <i class="fa fa-bars"></i>
        </button>
        <h5 class="mb-0 fw-bold">
            <i class="fa fa-cash-register text-primary me-2"></i>
            Staff POS Dashboard
        </h5>
    </div>

    <div class="d-flex align-items-center gap-3">
        <span class="badge bg-primary px-3 py-2 fs-6 fw-bold rounded-pill">
            <i class="fa fa-user me-1"></i>
            Staff Mode
        </span>
        <button class="mode-btn" id="modeBtn" title="Toggle Dark Mode">
            <i class="fa fa-moon"></i>
        </button>
        <a href="logout.php" class="btn btn-outline-danger btn-sm">
            <i class="fa fa-right-from-bracket me-1"></i> Logout
        </a>
    </div>
</div>

<!-- MAIN CONTENT -->
<div class="content" id="content">
    <div class="content-header">
        <h3>
            <i class="fa fa-cash-register text-primary"></i>
            Quick POS Terminal
        </h3>
        <button class="toggle-btn d-lg-none" id="toggleBtnContent">
            <i class="fa fa-bars"></i>
        </button>
    </div>

    <?php if($message): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <i class="fa fa-check-circle me-2"></i>
        <?php echo htmlspecialchars($message); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <div class="row">
        <!-- SEARCH & FILTER -->
        <div class="col-12 mb-5">
            <div class="search-section">
                <form method="GET" class="row g-3 align-items-end">
                    <div class="col-lg-5 col-md-6 col-sm-12">
                        <label class="form-label fw-semibold mb-2">Search Products</label>
                        <input type="text" name="search" class="form-control" 
                               placeholder="🔍 Search by name or ID..." 
                               value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                    <div class="col-lg-3 col-md-6 col-sm-6">
                        <label class="form-label fw-semibold mb-2">Category</label>
                        <select name="category" class="form-select">
                            <option value="">All Categories</option>
                            <option value="Food" <?php echo ($category=='Food')?'selected':'';?>>🍕 Food</option>
                            <option value="Beverage" <?php echo ($category=='Beverage')?'selected':'';?>>🥤 Beverage</option>
                            <option value="Household" <?php echo ($category=='Household')?'selected':'';?>>🏠 Household</option>
                            <option value="Personal Care" <?php echo ($category=='Personal Care')?'selected':'';?>>🧴 Personal Care</option>
                            <option value="Others" <?php echo ($category=='Others')?'selected':'';?>>📦 Others</option>
                        </select>
                    </div>
                    <div class="col-lg-2 col-md-6 col-sm-3">
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="fa fa-search me-2"></i>
                            Filter
                        </button>
                    </div>
                    <div class="col-lg-2 col-md-6 col-sm-3">
                        <a href="staff_dashboard.php" class="btn btn-outline-secondary w-100">
                            <i class="fa fa-refresh me-2"></i>
                            Reset
                        </a>
                    </div>
                </form>
            </div>
        </div>

        <!-- PRODUCTS GRID -->
        <div class="col-xl-8 mb-4">
            <div class="products-grid">
                <h4>
                    <i class="fa fa-boxes-stacked"></i>
                    Available Products (<?php echo $products->num_rows; ?>)
                </h4>
                
                <?php if($products->num_rows > 0): ?>
                <div class="row g-4">
                    <?php while($p = $products->fetch_assoc()): ?>
                    <div class="col-xl-3 col-lg-4 col-md-6 col-sm-6">
                        <div class="product-card" onclick="addProduct(<?php echo $p['id'];?>)">
                            <i class="fa fa-box-open"></i>
                            <h6><?php echo htmlspecialchars($p['name']);?></h6>
                            <div class="price">₱<?php echo number_format($p['price'],2);?></div>
                            <div class="stock-info">
                                Stock: <span class="stock-badge"><?php echo $p['stock'];?></span>
                            </div>
                            <small class="text-muted d-block mt-1">
                                <?php echo htmlspecialchars($p['category']);?>
                            </small>
                        </div>
                    </div>
                    <?php endwhile; ?>
                </div>
                <?php else: ?>
                <div class="empty-state">
                    <i class="fa fa-inbox"></i>
                    <h5>No products available</h5>
                    <p class="mb-0">Add products first or adjust your search filters</p>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- SHOPPING CART -->
        <div class="col-xl-4">
            <div class="cart-section">
                <h4>
                    <i class="fa fa-shopping-cart"></i>
                    Shopping Cart (<?php echo count($_SESSION['cart']); ?> items)
                </h4>

                <form method="POST" id="saleForm">
                    <div id="cart_content" class="mb-4">
                        <?php if(empty($_SESSION['cart'])): ?>
                        <div class="empty-state">
                            <i class="fa fa-shopping-cart fa-3x"></i>
                            <h6>Your cart is empty</h6>
                            <p class="mb-0">Click any product above to get started</p>
                        </div>
                        <?php endif; ?>
                    </div>

                    <div class="mb-4">
                        <label class="form-label fw-bold mb-3">
                            <i class="fa fa-tags me-2 text-warning"></i>
                            Discount Type
                        </label>
                        <select name="discount_type" id="discount_type" class="form-select">
                            <option value="">No Discount</option>
                            <option value="senior">👴 Senior Citizen (20%)</option>
                            <option value="pwd">♿ PWD (20%)</option>
                        </select>
                    </div>

                    <div class="mb-4">
                        <label class="form-label fw-bold mb-3">
                            <i class="fa fa-money-bill-wave me-2 text-success"></i>
                            Cash Amount
                        </label>
                        <input type="number" name="cash" id="cash" class="form-control" 
                               placeholder="Enter cash amount" step="0.01" min="0" required 
                               value="<?php echo floatval($_POST['cash'] ?? 0); ?>">
                    </div>

                    <button type="submit" name="complete_sale" class="btn btn-success w-100 mb-3 fs-6 py-3 shadow-lg">
                        <i class="fa fa-check-circle me-2"></i>
                        <strong>Complete Sale & Print Receipt</strong>
                    </button>

                    <?php if(isset($_SESSION['last_txn'])): ?>
                    <button type="button" class="btn btn-info w-100 receipt-btn" onclick="reprintReceipt()">
                        <i class="fa fa-print me-2"></i>
                        <strong>Reprint Last Receipt</strong>
                    </button>
                    <?php endif; ?>

                    <?php if(!empty($_SESSION['cart'])): ?>
                    <div class="mt-4 p-3 bg-light rounded-3 small">
                        <strong>💡 Pro Tip:</strong> Press <kbd>Enter</kbd> to complete sale
                    </div>
                    <?php endif; ?>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Scripts -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

<script>
// [Your existing JavaScript remains EXACTLY THE SAME - enhanced with better error handling]
document.getElementById("toggleBtn").onclick = toggleSidebar;
document.getElementById("toggleBtnNav").onclick = toggleSidebar;
document.getElementById("toggleBtnContent").onclick = toggleSidebar;

function toggleSidebar() {
    const sidebar = document.getElementById("sidebar");
    const content = document.getElementById("content");
    const navbar = document.getElementById("navbar");
    
    sidebar.classList.toggle("collapsed");
    content.classList.toggle("collapsed");
    navbar.classList.toggle("collapsed");
}

// Enhanced Dark Mode Toggle
const modeBtn = document.getElementById("modeBtn");
const icon = modeBtn.querySelector("i");

function updateModeIcon() {
    const isDark = document.documentElement.getAttribute("data-theme") === "dark";
    if (isDark) {
        icon.className = "fa fa-sun";
        icon.style.color = "#FFD700";
    } else {
        icon.className = "fa fa-moon";
        icon.style.color = "#3B82F6";
    }
}

modeBtn.onclick = function() {
    const isDark = document.documentElement.getAttribute("data-theme") === "dark";
    const newTheme = isDark ? "light" : "dark";
    
    document.documentElement.setAttribute("data-theme", newTheme);
    localStorage.setItem("darkMode", newTheme === "dark");
    updateModeIcon();
};

// [All your existing cart functions remain EXACTLY THE SAME]
function addProduct(id) {
    const card = event.currentTarget;
    
    // Enhanced visual feedback
    card.style.transform = 'scale(0.95)';
    card.style.opacity = '0.7';
    card.style.borderColor = 'var(--primary)';
    
    fetch(`?action=add&id=${id}&ajax=1`)
    .then(res => res.text())
    .then(result => {
        if(result.trim() === 'ok'){
            updateCart();
            // Success animation
            setTimeout(() => {
                card.style.transform = 'scale(1.05)';
                card.style.boxShadow = 'var(--shadow-xl)';
            }, 150);
            setTimeout(() => {
                card.style.transform = '';
                card.style.opacity = '';
                card.style.borderColor = '';
                card.style.boxShadow = '';
            }, 400);
        } else {
            alert('Failed to add product. Please try again.');
            resetCardStyle(card);
        }
    })
    .catch(err => {
        console.error('Add product error:', err);
        alert('Network error. Please check your connection.');
        resetCardStyle(card);
    });
}

function resetCardStyle(card) {
    card.style.transform = '';
    card.style.opacity = '';
    card.style.borderColor = '';
    card.style.boxShadow = '';
}

// [Keep all your other existing functions: changeQty, setQty, removeItem, updateCart, reprintReceipt]
// ... (all unchanged)

function changeQty(idx, change){
    fetch(`?action=${change === 1 ? 'inc' : 'dec'}&idx=${idx}&ajax=1`)
    .then(res => res.text())
    .then(() => updateCart())
    .catch(err => {
        console.error('Quantity change error:', err);
        updateCart();
    });
}

function setQty(idx, qtyValue){
    let qty = parseInt(qtyValue) || 0;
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
        .catch(err => {
            console.error('Remove item error:', err);
            updateCart();
        });
    }
}

function updateCart(){
    const cash = document.getElementById("cash").value || 0;
    const discount = document.getElementById("discount_type").value || '';

    fetch(`?ajax_cart=1&cash=${cash}&discount_type=${encodeURIComponent(discount)}`)
    .then(res => res.text())
    .then(html => {
        document.getElementById("cart_content").innerHTML = html;
        
        // Re-attach event listeners to new quantity inputs
        document.querySelectorAll('.qty-input').forEach(input => {
            const idx = input.id.split('_')[1];
            
            input.addEventListener('input', function() {
                let val = parseInt(this.value) || 0;
                let max = parseInt(this.max) || 0;
                if(val > max) this.value = max;
                if(val < 0) this.value = 0;
            });
            
            input.addEventListener('change', function() {
                setQty(idx, this.value);
            });
            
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
            '<div class="empty-state"><i class="fa fa-exclamation-triangle text-warning"></i><h6>Cart update failed</h6><p>Please refresh the page</p></div>';
    });
}

function reprintReceipt(){
    const lastTxn = '<?php echo $_SESSION['last_txn'] ?? ''; ?>';
    if(lastTxn){
        window.open(`print_receipt.php?txn=${lastTxn}`, 'Receipt', 'width=420,height=650,scrollbars=yes');
    } else {
        alert("No recent receipt found!");
    }
}

// Initialize on page load
document.addEventListener('DOMContentLoaded', function(){
    updateModeIcon();
    updateCart(); // Initial cart load
});

// Event Listeners
document.getElementById("discount_type").addEventListener("change", updateCart);

document.getElementById("cash").addEventListener("input", function(e){
    let value = parseFloat(e.target.value) || 0;
    e.target.value = value.toFixed(2);
    updateCart();
});

document.getElementById("cash").addEventListener("change", function(e){
    let value = parseFloat(e.target.value) || 0;
    if(value < 0) {
        e.target.value = "0.00";
    } else {
        e.target.value = value.toFixed(2);
    }
    updateCart();
});

// Enhanced Enter key submit
document.addEventListener('keydown', function(e){
    if(e.target.tagName === 'INPUT' || e.target.tagName === 'TEXTAREA' || e.target.tagName === 'SELECT') return;
    if(e.key === 'Enter' && document.querySelector('#saleForm button[type="submit"]')){
        e.preventDefault();
        document.querySelector('#saleForm button[type="submit"]').click();
    }
});

// Mobile sidebar toggle
const sidebar = document.getElementById('sidebar');
document.querySelectorAll('.toggle-btn').forEach(btn => {
    btn.addEventListener('click', function() {
        if (window.innerWidth <= 768) {
            sidebar.classList.toggle('active');
        }
    });
});
</script>

</body>
</html>