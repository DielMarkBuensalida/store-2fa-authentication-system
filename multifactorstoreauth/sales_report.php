<?php
session_start();
include 'db.php';

if(!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['admin','staff'])){
    die("Access denied.");
}

// ===== GLOBAL SUMMARY FILTERS =====
$global_start_date = $_GET['global_start_date'] ?? date('Y-m-01');
$global_end_date   = $_GET['global_end_date'] ?? date('Y-m-d');

// ===== TOTAL SALES FOR CSV DOWNLOAD =====
$total_sales_start = $_GET['total_sales_start'] ?? $global_start_date;
$total_sales_end = $_GET['total_sales_end'] ?? $global_end_date;

// ===== AJAX ENDPOINTS FOR LOAD MORE =====
if(isset($_GET['ajax'])) {
    header('Content-Type: application/json');
    
    if($_GET['ajax'] == 'sales_transactions') {
        $start_date = $_GET['sales_start_date'] ?? $global_start_date;
        $end_date = $_GET['sales_end_date'] ?? $global_end_date;
        $product = $_GET['product'] ?? '';
        $offset = intval($_GET['offset'] ?? 0);
        
        $trans_sql = "SELECT s.transaction_id, MIN(s.created_at) as created_at, SUM(s.quantity) as qty, SUM(s.total) as total FROM sales s JOIN products p ON s.product_id=p.id WHERE s.status='completed' AND DATE(s.created_at) BETWEEN ? AND ?";
        $params = [$start_date, $end_date];
        $types = "ss";
        
        if($product) {
            $trans_sql .= " AND (p.id = ? OR p.name LIKE ?)";
            $params[] = $product;
            $params[] = "%$product%";
            $types .= "ss";
        }
        
        $trans_sql .= " GROUP BY s.transaction_id ORDER BY created_at DESC LIMIT 5 OFFSET ?";
        $params[] = $offset;
        $types .= "i";
        
        $stmt = $conn->prepare($trans_sql);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $transactions = $stmt->get_result();
        
        $html = '';
        $count = 0;
        while($t = $transactions->fetch_assoc()) {
            $txn_id = $t['transaction_id'];
            $items = $conn->query("SELECT s.id, s.product_id, p.name, p.category, s.quantity, s.total, s.created_at FROM sales s JOIN products p ON s.product_id=p.id WHERE s.transaction_id='$txn_id' AND s.status='completed'");
            $count++;
            
            ob_start();
            ?>
            <tr data-txn-id="<?=$txn_id?>">
                <td><span class="toggle-btn-text" onclick="toggleDetails('details<?=$txn_id?>')" aria-expanded="false" tabindex="0"><?=$txn_id?></span></td>
                <td><?=date("M j, Y H:i",strtotime($t['created_at']))?></td>
                <td><strong class="text-success"><?=$t['qty']?></strong></td>
                <td><strong class="text-primary">₱<?=number_format($t['total'],2)?></strong></td>
                <td>
                    <?php if($_SESSION['role'] == 'admin'): ?>
                    <form method="POST" style="display:inline;">
                        <input type="hidden" name="txn" value="<?=$txn_id?>">
                        <button name="void" class="btn btn-danger btn-sm" onclick="return confirm('Void this transaction?')" aria-label="Void transaction <?=$txn_id?>">
                            <i class="fa fa-trash"></i>
                        </button>
                    </form>
                    <?php else: ?>
                    <span class="text-muted"><i class="fa fa-lock"></i> Admin Only</span>
                    <?php endif; ?>
                </td>
            </tr>
            <tr id="details<?=$txn_id?>" class="details-row" style="display:none;">
                <td colspan="5">
                    <div class="table-responsive">
                    <table class="table table-sm mb-0">
                        <thead class="table-light"><tr><th>Product</th><th>Category</th><th>Qty</th><th>Total</th><th>Time</th><th>Action</th></tr></thead>
                        <tbody>
                            <?php while($i=$items->fetch_assoc()): ?>
                            <tr>
                                <td class="fw-semibold"><?=$i['name']?></td>
                                <td><?=$i['category']?></td>
                                <td><span class="badge bg-success"><?=$i['quantity']?></span></td>
                                <td>₱<?=number_format($i['total'],2)?></td>
                                <td><?=date("H:i:s",strtotime($i['created_at']))?></td>
                                <td>
                                    <?php if($_SESSION['role'] == 'admin'): ?>
                                    <form method="POST" style="display:flex; gap:5px; align-items:center;" class="mb-0">
                                        <input type="hidden" name="sale_id" value="<?=$i['id']?>">
                                        <input type="hidden" name="product_id" value="<?=$i['product_id']?>">
                                        <input type="number" name="void_qty" min="1" max="<?=$i['quantity']?>" value="1" class="form-control form-control-sm" style="width:70px;" aria-label="Quantity to void">
                                        <button name="void_item" class="btn btn-warning btn-sm" onclick="return confirm('Void this item?')">
                                            <i class="fa fa-undo"></i> Void
                                        </button>
                                    </form>
                                    <?php else: ?>
                                    <span class="text-muted"><i class="fa fa-lock"></i> Admin Only</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                    </div>
                </td>
            </tr>
            <?php 
            $html .= ob_get_clean();
        }
        
        echo json_encode(['html' => $html, 'count' => $count]);
        exit;
    }
    
    if($_GET['ajax'] == 'refunds') {
        $start_date = $_GET['refunds_start_date'] ?? $global_start_date;
        $end_date = $_GET['refunds_end_date'] ?? $global_end_date;
        $product_id = $_GET['refund_product_id'] ?? '';
        $offset = intval($_GET['offset'] ?? 0);
        
        $refund_sql = "SELECT r.id AS refund_id, r.sale_id, r.product_id, p.name AS product_name, r.quantity, r.refunded_at FROM refunds r JOIN products p ON r.product_id = p.id WHERE DATE(r.refunded_at) BETWEEN ? AND ?";
        $params = [$start_date, $end_date];
        $types = "ss";
        
        if($product_id) {
            $refund_sql .= " AND r.product_id = ?";
            $params[] = $product_id;
            $types .= "s";
        }
        
        $refund_sql .= " ORDER BY r.refunded_at DESC LIMIT 5 OFFSET ?";
        $params[] = $offset;
        $types .= "i";
        
        $stmt = $conn->prepare($refund_sql);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $refunds = $stmt->get_result();
        
        $html = '';
        $count = 0;
        while($r = $refunds->fetch_assoc()) {
            $count++;
            $html .= '
            <tr>
                <td><span class="badge bg-warning text-dark fs-6">'.$r['refund_id'].'</span></td>
                <td>#'.$r['sale_id'].'</td>
                <td>'.$r['product_name'].'</td>
                <td><span class="badge bg-danger fs-6">'.$r['quantity'].'</span></td>
                <td>'.date("M j, Y H:i", strtotime($r['refunded_at'])).'</td>
            </tr>';
        }
        
        echo json_encode(['html' => $html, 'count' => $count]);
        exit;
    }
}

// ===== VOID SINGLE ITEM (ADMIN ONLY) =====
if(isset($_POST['void_item']) && $_SESSION['role'] == 'admin'){
    $sale_id = $_POST['sale_id'];
    $product_id = $_POST['product_id'];
    $void_qty = intval($_POST['void_qty']);

    $res = $conn->query("SELECT quantity, total FROM sales WHERE id=$sale_id");
    $sale = $res->fetch_assoc();
    $current_qty = $sale['quantity'];

    if($void_qty > $current_qty){
        die("Invalid quantity");
    }

    $price_per_item = $sale['total'] / $current_qty;
    $void_total = $price_per_item * $void_qty;

    $stmt = $conn->prepare("INSERT INTO refunds (sale_id, product_id, quantity, refunded_at) VALUES (?, ?, ?, NOW())");
    $stmt->bind_param("iii", $sale_id, $product_id, $void_qty);
    $stmt->execute();

    if($void_qty == $current_qty){
        $conn->query("UPDATE sales SET status='voided' WHERE id=$sale_id");
    } else {
        $stmt = $conn->prepare("UPDATE sales SET quantity = quantity - ?, total = total - ? WHERE id = ?");
        $stmt->bind_param("idi", $void_qty, $void_total, $sale_id);
        $stmt->execute();
    }

    echo "<script>alert('Item voided successfully'); window.location='sales_report.php';</script>";
    exit;
}

// ===== REFUND / VOID TRANSACTION (ADMIN ONLY) =====
if(isset($_POST['void']) && $_SESSION['role'] == 'admin'){
    $txn = $_POST['txn'];
    
    $stmt = $conn->prepare("SELECT * FROM sales WHERE transaction_id=?");
    $stmt->bind_param("s",$txn);
    $stmt->execute();
    $items = $stmt->get_result();

    while($item = $items->fetch_assoc()){
        $stmt = $conn->prepare("INSERT INTO refunds (sale_id, product_id, quantity, refunded_at) VALUES (?,?,?,NOW())");
        $stmt->bind_param("iii", $item['id'], $item['product_id'], $item['quantity']);
        $stmt->execute();
    }

    $conn->query("UPDATE sales SET status='voided' WHERE transaction_id='$txn'");
    echo "<script>alert('Transaction voided successfully'); window.location='sales_report.php';</script>";
    exit;
}

// ===== CSV DOWNLOAD - TOTAL SALES (FILTERED BY DATE RANGE) =====
if(isset($_GET['download_total_sales'])) {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="total_sales_' . $total_sales_start . '_to_' . $total_sales_end . '.csv"');
    $out = fopen('php://output','w');
    fputcsv($out, ['Transaction ID','Date','Total Items','Total Amount']);
    
    $stmt = $conn->prepare("SELECT s.transaction_id, MIN(s.created_at) as created_at, SUM(s.quantity) as qty, SUM(s.total) as total FROM sales s WHERE s.status='completed' AND DATE(s.created_at) BETWEEN ? AND ? GROUP BY s.transaction_id ORDER BY created_at DESC");
    $stmt->bind_param("ss", $total_sales_start, $total_sales_end);
    $stmt->execute();
    $res = $stmt->get_result();
    
    $grand_total = 0;
    while($r = $res->fetch_assoc()){
        fputcsv($out, [$r['transaction_id'], $r['created_at'], $r['qty'], number_format($r['total'],2)]);
        $grand_total += $r['total'];
    }
    fputcsv($out, ['','',"GRAND TOTAL","",number_format($grand_total,2)]);
    exit;
}

// ===== CSV DOWNLOAD - PER TABLE =====
if(isset($_GET['download'])) {
    $table = $_GET['table'];
    $start_date = $_GET['start_date'] ?? date('Y-m-01');
    $end_date = $_GET['end_date'] ?? date('Y-m-d');
    
    if($table == 'sales'){
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="sales_' . $start_date . '_to_' . $end_date . '.csv"');
        $out = fopen('php://output','w');
        fputcsv($out, ['Transaction ID','Date','Product','Category','Qty','Total']);
        
        $stmt = $conn->prepare("SELECT s.transaction_id, s.created_at, p.name, p.category, s.quantity, s.total FROM sales s JOIN products p ON s.product_id = p.id WHERE s.status='completed' AND DATE(s.created_at) BETWEEN ? AND ? ORDER BY s.created_at DESC");
        $stmt->bind_param("ss", $start_date, $end_date);
        $stmt->execute();
        $res = $stmt->get_result();
        
        while($r = $res->fetch_assoc()){
            fputcsv($out, [$r['transaction_id'], $r['created_at'], $r['name'], $r['category'], $r['quantity'], number_format($r['total'],2)]);
        }
        exit;
    }
    
    if($table == 'refunds'){
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="refunds_' . $start_date . '_to_' . $end_date . '.csv"');
        $out = fopen('php://output','w');
        fputcsv($out,['Refund ID','Sale ID','Product','Qty','Refund Date']);
        
        $stmt = $conn->prepare("SELECT r.id, r.sale_id, p.name, r.quantity, r.refunded_at FROM refunds r JOIN products p ON r.product_id = p.id WHERE DATE(r.refunded_at) BETWEEN ? AND ? ORDER BY r.refunded_at DESC");
        $stmt->bind_param("ss", $start_date, $end_date);
        $stmt->execute();
        $res = $stmt->get_result();
        
        while($r = $res->fetch_assoc()){
            fputcsv($out, [$r['id'], $r['sale_id'], $r['name'], $r['quantity'], $r['refunded_at']]);
        }
        exit;
    }
    
    if($table == 'stock'){
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="stock_report_' . date('Y-m-d') . '.csv"');
        $out = fopen('php://output','w');
        fputcsv($out, ['ID','Name','Category','Stock']);
        
        $stock_sql = "SELECT id,name,category,stock FROM products ORDER BY name ASC";
        $res = $conn->query($stock_sql);
        
        while($p = $res->fetch_assoc()){
            fputcsv($out, [$p['id'], $p['name'], $p['category'], $p['stock']]);
        }
        exit;
    }
}

// ===== GLOBAL SUMMARY =====
$totalOverall = $conn->query("SELECT SUM(total) t FROM sales WHERE status='completed' AND DATE(created_at) BETWEEN '$global_start_date' AND '$global_end_date'")->fetch_assoc()['t'] ?? 0;
$todaySales = $conn->query("SELECT SUM(total) t FROM sales WHERE status='completed' AND DATE(created_at)=CURDATE()")->fetch_assoc()['t'] ?? 0;
$monthSales = $conn->query("SELECT SUM(total) t FROM sales WHERE status='completed' AND MONTH(created_at)=MONTH(CURDATE()) AND YEAR(created_at)=YEAR(CURDATE())")->fetch_assoc()['t'] ?? 0;
$sixMonthSales = $conn->query("SELECT SUM(total) t FROM sales WHERE status='completed' AND created_at >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)")->fetch_assoc()['t'] ?? 0;
$yearSales = $conn->query("SELECT SUM(total) t FROM sales WHERE status='completed' AND YEAR(created_at)=YEAR(CURDATE())")->fetch_assoc()['t'] ?? 0;

// Initial data for Transactions (first 5) - FIXED PARAMETER NAMES
$sales_start_date = $_GET['sales_start_date'] ?? $global_start_date;
$sales_end_date = $_GET['sales_end_date'] ?? $global_end_date;
$product_filter = $_GET['product'] ?? '';

$trans_sql = "SELECT s.transaction_id, MIN(s.created_at) as created_at, SUM(s.quantity) as qty, SUM(s.total) as total FROM sales s JOIN products p ON s.product_id=p.id WHERE s.status='completed' AND DATE(s.created_at) BETWEEN ? AND ?";
$params = [$sales_start_date, $sales_end_date];
$types = "ss";
if($product_filter) {
    $trans_sql .= " AND (p.id = ? OR p.name LIKE ?)";
    $params[] = $product_filter;
    $params[] = "%$product_filter%";
    $types .= "ss";
}
$trans_sql .= " GROUP BY s.transaction_id ORDER BY created_at DESC LIMIT 5";

$stmt = $conn->prepare($trans_sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$transactions = $stmt->get_result();

// Initial data for Refunds (first 5)
$refunds_start_date = $_GET['refunds_start_date'] ?? $global_start_date;
$refunds_end_date = $_GET['refunds_end_date'] ?? $global_end_date;
$refund_product_id = $_GET['refund_product_id'] ?? '';

$refund_sql = "SELECT r.id AS refund_id, r.sale_id, r.product_id, p.name AS product_name, r.quantity, r.refunded_at FROM refunds r JOIN products p ON r.product_id = p.id WHERE DATE(r.refunded_at) BETWEEN ? AND ?";
$params = [$refunds_start_date, $refunds_end_date];
$types = "ss";
if($refund_product_id) {
    $refund_sql .= " AND r.product_id = ?";
    $params[] = $refund_product_id;
    $types .= "s";
}
$refund_sql .= " ORDER BY r.refunded_at DESC LIMIT 5";

$ref_stmt = $conn->prepare($refund_sql);
$ref_stmt->bind_param($types, ...$params);
$ref_stmt->execute();
$ref_result = $ref_stmt->get_result();

// STOCK DATA
$stock_filter_id = $_GET['stock_id'] ?? '';
$stock_filter_name = $_GET['stock_name'] ?? '';
$stock_filter_category = $_GET['stock_category'] ?? '';

$stock_sql = "SELECT id,name,category,stock FROM products WHERE 1=1";
$params = []; $types = "";
if($stock_filter_id){ $stock_sql .= " AND id = ?"; $types.="s"; $params[] = $stock_filter_id;}
if($stock_filter_name){ $stock_sql .= " AND name LIKE ?"; $types.="s"; $params[] = "%$stock_filter_name%"; }
if($stock_filter_category){ $stock_sql .= " AND category LIKE ?"; $types.="s"; $params[] = "%$stock_filter_category%"; }
$stock_sql .= " ORDER BY name ASC";

$stock_stmt = $conn->prepare($stock_sql);
if($params){
    $stock_stmt->bind_param($types,...$params);
}
$stock_stmt->execute();
$all_products = $stock_stmt->get_result();
?>

<!DOCTYPE html>
<html>
<script>
if(localStorage.getItem("darkMode") === "true"){
    document.documentElement.classList.add("night");
}
</script>

<head> 
<title>Sales Report</title>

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
.sidebar a.active{background: var(--card1-bg); color:white;}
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

/* CARDS */
.dashboard-card{
    height:150px;
    display:flex;
    justify-content:center;
    align-items:center;
    flex-direction:column;
    border-radius:16px;
    color: var(--card-text);
    transition: all 0.3s;
    font-weight:bold;
}
.dashboard-card h6{margin:0 0 8px 0; font-size:14px; opacity:0.9; text-transform:uppercase;}
.dashboard-card h3{margin:0; font-size:32px; font-weight:800;}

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
    font-size: 20px;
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

/* TABLE SECTIONS - OPTIMIZED FOR READABILITY & CONSISTENCY */
.table-section {
    background: var(--navbar);
    border-radius:14px;
    box-shadow:0 4px 20px rgba(0,0,0,0.08);
    margin-bottom:25px;
    border:1px solid rgba(0,0,0,0.08);
    overflow: hidden;
}
body.night .table-section {border-color:rgba(255,255,255,0.1);}

.table-section h5 {
    background:linear-gradient(135deg, var(--card1-bg), var(--card2-bg));
    color:white;
    padding:20px;
    margin:0;
    font-weight:700;
    font-size:16px;
    border-radius:14px 14px 0 0;
}

/* FILTER CARDS - MATCHING DESIGN */
.filter-card {
    background: var(--navbar);
    border-radius:14px;
    padding:20px;
    box-shadow:0 2px 10px rgba(0,0,0,0.08);
    margin-bottom:20px;
    border:1px solid rgba(0,0,0,0.08);
}
body.night .filter-card {border-color:rgba(255,255,255,0.1);}

/* BUTTONS - CONSISTENT WITH DASHBOARD */
.btn-primary {
    background:linear-gradient(135deg, var(--card1-bg), var(--card3-bg));
    border:none;
    color:white;
    font-weight:600;
    border-radius:10px;
    padding:10px 20px;
    transition: all 0.3s;
}
.btn-primary:hover {
    background:linear-gradient(135deg, var(--card3-bg), var(--card1-bg));
    transform:translateY(-2px);
    box-shadow:0 4px 12px rgba(74,127,167,0.3);
}

.btn-download {
    background:linear-gradient(135deg, #10B981, #059669);
    border:none;
    color:white;
    font-weight:600;
    padding:10px 20px;
    border-radius:10px;
    transition: all 0.3s;
}
.btn-download:hover {
    background:linear-gradient(135deg, #059669, #047857);
    transform:translateY(-2px);
    box-shadow:0 4px 12px rgba(16,185,129,0.3);
}

.btn-load-more {
    background:linear-gradient(135deg, var(--card1-bg), var(--card2-bg));
    border:none;
    color:white;
    font-weight:600;
    padding:12px 24px;
    border-radius:10px;
    width:100%;
    transition:all 0.3s;
}
.btn-load-more:hover:not(:disabled) {
    transform:translateY(-2px);
    box-shadow:0 8px 25px rgba(74,127,167,0.3);
}
.btn-load-more:disabled{opacity:0.6; cursor:not-allowed;}

.load-more-container {
    text-align:center;
    padding:25px;
    background:rgba(0,0,0,0.02);
    border-top:1px solid rgba(0,0,0,0.08);
}
body.night .load-more-container {background:rgba(255,255,255,0.02); border-color:rgba(255,255,255,0.1);}

/* TABLE STYLES - READABLE FONT SIZES & CONTRAST */
.table{font-size:0.875rem; margin-bottom:0;}
.table-dark{--bs-table-bg:var(--sidebar); color:white;}
body.night .table-light{--bs-table-bg:rgba(30,41,59,0.6); color:var(--text);}
.details-row{background:rgba(0,0,0,0.02); transition: all 0.3s;}
body.night .details-row{background:rgba(255,255,255,0.02);}
.toggle-btn-text{cursor:pointer; color:var(--card1-bg); text-decoration:underline; font-weight:600; padding:4px 8px; border-radius:4px; display:inline-block; transition: all 0.2s; font-size:0.9rem;}
body.night .toggle-btn-text{color:#6FA3C7;}
.toggle-btn-text:hover{background:rgba(74,127,167,0.1);}
.table tbody tr:hover{background:rgba(74,127,167,0.05);}
body.night .table tbody tr:hover{background:rgba(74,127,167,0.2);}

.total-row {
    background: linear-gradient(135deg, #d4edda, #c3e6cb) !important;
    font-weight:700 !important;
    border-top: 3px solid #28a745;
    font-size: 1rem;
}
body.night .total-row {
    background: linear-gradient(135deg, #2d5a3a, #1e402e) !important;
    color: white !important;
}

.stock-status {font-weight:600; padding:6px 12px; border-radius:6px; font-size:0.875rem; min-width:90px; text-align:center; display:inline-block;}
.status-in-stock {background:#d4edda; color:#155724;}
body.night .status-in-stock {background:#2d5a3a; color:#90ee90;}
.status-low {background:#fff3cd; color:#856404;}
body.night .status-low {background:#624B22; color:#ffd700;}
.status-out {background:#f8d7da; color:#721c24;}
body.night .status-out {background:#622222; color:#ff6b6b;}

/* ADMIN ONLY INDICATOR */
.admin-only {
    background: rgba(220, 53, 69, 0.1);
    border: 1px solid rgba(220, 53, 69, 0.3);
    color: #dc3545;
    padding: 4px 8px;
    border-radius: 4px;
    font-size: 0.8rem;
}

/* RESPONSIVE - IDENTICAL */
@media (max-width:992px){
    .sidebar{transform:translateX(-100%);}
    .content{margin-left:0; padding:15px;}
    .navbar-custom{left:0; padding:0 15px;}
}
@media (max-width:768px){
    .content{padding:10px;}
    .filter-card{padding:15px;}
    .dashboard-card{height:130px;}
    .dashboard-card h3{font-size:26px;}
    .table-responsive {font-size:0.8rem;}
}
</style>
</head>

<body>

<!-- SIDEBAR - CONNECTED TO STAFF DASHBOARD -->
<div class="sidebar" id="sidebar">
<div class="sidebar-header">
<h4>IMS</h4>
</div>
<a href="staff_dashboard.php"><i class="fa fa-gauge"></i><span> Dashboard</span></a>
<a href="sales_report.php" class="active"><i class="fa fa-file"></i><span> Sales Reports</span></a>
</div>

<!-- NAVBAR - STAFF DASHBOARD STYLE -->
<div class="navbar-custom" id="navbar">
<div class="d-flex align-items-center gap-3">
    <button class="toggle-btn" id="toggleBtn"><i class="fa fa-bars"></i></button>
    <h5 class="mb-0">Sales Reports</h5>
</div>

<div style="display:flex; gap:10px; align-items:center;">
<button class="mode-btn" id="modeBtn">
<i class="fa fa-moon"></i>
</button>

<span class="badge bg-<?=$_SESSION['role']=='admin' ? 'primary' : 'success'?> me-2"><?=$_SESSION['role']?></span>
<a href="logout.php" style="text-decoration:none; color:inherit;">
<i class="fa fa-right-from-bracket"></i> Logout
</a>
</div>
</div>

<!-- CONTENT - IDENTICAL -->
<div class="content" id="content">

<div class="content-header d-flex align-items-center justify-content-between mb-4">
    <h3 class="mb-0">Sales Reports</h3>
    <button class="toggle-btn" id="toggleBtnContent"><i class="fa fa-bars"></i></button>
</div>

<!-- SUMMARY CARDS - IDENTICAL LAYOUT -->
<div class="row mt-4">
<div class="col-md-3"><div class="dashboard-card" style="background: var(--card1-bg);"><h6>Today</h6><h3>₱<?=number_format($todaySales, 2)?></h3></div></div>
<div class="col-md-3"><div class="dashboard-card" style="background: var(--card2-bg);"><h6>This Month</h6><h3>₱<?=number_format($monthSales, 2)?></h3></div></div>
<div class="col-md-3"><div class="dashboard-card" style="background: var(--card3-bg);"><h6>6 Months</h6><h3>₱<?=number_format($sixMonthSales, 2)?></h3></div></div>
<div class="col-md-3"><div class="dashboard-card" style="background: var(--card4-bg);"><h6>This Year</h6><h3>₱<?=number_format($yearSales, 2)?></h3></div></div>
</div>

<!-- TOTAL SALES DOWNLOAD -->
<div class="filter-card">
<h6 style="margin-bottom:20px;"><i class="fa fa-download me-2"></i>Total Sales Report (Filtered)</h6>
<form method="GET" class="row g-3 align-items-end" id="totalSalesFilter">
    <input type="hidden" name="global_start_date" value="<?=$global_start_date?>">
    <div class="col-md-4">
        <label class="form-label fw-bold mb-2">Start Date</label>
        <input type="date" name="total_sales_start" value="<?=$total_sales_start?>" class="form-control" required>
    </div>
    <div class="col-md-4">
        <label class="form-label fw-bold mb-2">End Date</label>
        <input type="date" name="total_sales_end" value="<?=$total_sales_end?>" class="form-control" required>
    </div>
    <div class="col-md-4">
        <button type="submit" name="download_total_sales" value="1" class="btn btn-download w-100">
            <i class="fa fa-download me-2"></i>Download Filtered CSV
        </button>  
    </div>
</form>
</div>

<!-- SALES TRANSACTIONS -->
<div class="table-section">
<h5><i class="fa fa-shopping-cart me-2"></i>Sales Transactions (Latest 5)</h5>

<div class="filter-card">
<form method="GET" class="row g-3 mb-3" id="salesFilterForm">
<input type="hidden" name="global_start_date" value="<?=$global_start_date?>">
<div class="col-md-3">
    <label class="form-label fw-bold mb-2">Start</label>
    <input type="date" name="sales_start_date" value="<?=$sales_start_date?>" class="form-control">
</div>
<div class="col-md-3">
    <label class="form-label fw-bold mb-2">End</label>
    <input type="date" name="sales_end_date" value="<?=$sales_end_date?>" class="form-control">
</div>
<div class="col-md-4">
    <label class="form-label fw-bold mb-2">Product</label>
    <input type="text" name="product" value="<?=$product_filter?>" placeholder="ID/Name" class="form-control">
</div>
<div class="col-md-2 d-flex align-items-end">
    <button type="submit" class="btn btn-primary w-100">
        <i class="fa fa-filter me-1"></i>Filter
    </button>
</div>
</form>
<div class="d-flex gap-2 flex-wrap">
    <a href="?global_start_date=<?=$global_start_date?>&global_end_date=<?=$global_end_date?>" class="btn btn-outline-secondary btn-sm">Clear Filters</a>
    <a href="?download=sales&start_date=<?=$sales_start_date?>&end_date=<?=$sales_end_date?>&product=<?=$product_filter?>" class="btn btn-download">
        <i class="fa fa-download me-1"></i>Detailed CSV
    </a>
</div>
</div>

<div class="table-responsive">
<table class="table table-hover align-middle" id="salesTable">
<thead class="table-dark">
<tr>
    <th style="width: 20%;">Transaction</th>
    <th style="width: 20%;">Date</th>
    <th style="width: 15%;">Items</th>
    <th style="width: 20%;">Amount</th>
    <th style="width: 15%;">Action</th>
</tr>
</thead>
<tbody id="salesTableBody">
<?php while($t=$transactions->fetch_assoc()): 
$txn_id = $t['transaction_id'];
$items = $conn->query("SELECT s.id, s.product_id, p.name, p.category, s.quantity, s.total, s.created_at FROM sales s JOIN products p ON s.product_id=p.id WHERE s.transaction_id='$txn_id' AND s.status='completed'");
?>
<tr data-txn-id="<?=$txn_id?>">
    <td><span class="toggle-btn-text" onclick="toggleDetails('details<?=$txn_id?>')" aria-expanded="false" tabindex="0"><?=$txn_id?></span></td>
    <td><?=date("M j, Y H:i",strtotime($t['created_at']))?></td>
    <td><strong class="text-success"><?=$t['qty']?></strong></td>
    <td><strong class="text-primary">₱<?=number_format($t['total'],2)?></strong></td>
    <td>
        <?php if($_SESSION['role'] == 'admin'): ?>
        <form method="POST" style="display:inline;">
            <input type="hidden" name="txn" value="<?=$txn_id?>">
            <button name="void" class="btn btn-danger btn-sm" onclick="return confirm('Void transaction <?=$txn_id?>?')" aria-label="Void transaction">
                <i class="fa fa-trash"></i>
            </button>
        </form>
        <?php else: ?>
        <span class="admin-only"><i class="fa fa-lock"></i> Admin</span>
        <?php endif; ?>
    </td>
</tr>
<tr id="details<?=$txn_id?>" class="details-row" style="display:none;">
    <td colspan="5">
        <div class="p-3">
            <table class="table table-sm mb-0">
                <thead class="table-light">
                <tr>
                    <th style="width:25%;">Product</th>
                    <th style="width:15%;">Category</th>
                    <th style="width:10%;">Qty</th>
                    <th style="width:15%;">Total</th>
                    <th style="width:15%;">Time</th>
                    <th style="width:20%;">Action</th>
                </tr>
                </thead>
                <tbody>
                <?php while($i=$items->fetch_assoc()): ?>
                <tr>
                    <td class="fw-semibold"><?=$i['name']?></td>
                    <td><?=$i['category']?></td>
                    <td><span class="badge bg-success"><?=$i['quantity']?></span></td>
                    <td>₱<?=number_format($i['total'],2)?></td>
                    <td><?=date("H:i:s",strtotime($i['created_at']))?></td>
                    <td>
                        <?php if($_SESSION['role'] == 'admin'): ?>
                        <form method="POST" style="display:flex;gap:5px;align-items:center;" class="mb-0">
                            <input type="hidden" name="sale_id" value="<?=$i['id']?>">
                            <input type="hidden" name="product_id" value="<?=$i['product_id']?>">
                            <input type="number" name="void_qty" min="1" max="<?=$i['quantity']?>" value="1" class="form-control form-control-sm" style="width:70px;" aria-label="Quantity to void">
                            <button name="void_item" class="btn btn-warning btn-sm" onclick="return confirm('Void <?=htmlspecialchars($i['name'])?> item?')">
                                <i class="fa fa-undo"></i>
                            </button>
                        </form>
                        <?php else: ?>
                        <span class="admin-only"><i class="fa fa-lock"></i> Admin</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </td>
</tr>
<?php endwhile; ?>
<tr class="total-row">
    <td colspan="3" class="text-end pe-3">Total for period:</td>
    <td><strong>₱<?=number_format($totalOverall,2)?></strong></td>
    <td></td>
</tr>
</tbody>
</table>
</div>

<div class="load-more-container" id="salesLoadMore">
<button class="btn btn-load-more" onclick="loadMoreSales()" id="salesLoadMoreBtn">
<i class="fa fa-plus me-2"></i>Load More Transactions
</button>
</div>
</div>

<!-- REFUNDS TABLE -->
<div class="table-section">
<h5><i class="fa fa-undo me-2"></i>Recent Refunds (Latest 5)</h5>

<div class="filter-card">
<form method="GET" class="row g-3 mb-3" id="refundsFilterForm">
<input type="hidden" name="global_start_date" value="<?=$global_start_date?>">
<div class="col-md-3">
    <label class="form-label fw-bold mb-2">Start</label>
    <input type="date" name="refunds_start_date" value="<?=$refunds_start_date?>" class="form-control">
</div>
<div class="col-md-3">
    <label class="form-label fw-bold mb-2">End</label>
    <input type="date" name="refunds_end_date" value="<?=$refunds_end_date?>" class="form-control">
</div>
<div class="col-md-4">
    <label class="form-label fw-bold mb-2">Product ID</label>
    <input type="text" name="refund_product_id" value="<?=$refund_product_id?>" class="form-control">
</div>
<div class="col-md-2 d-flex align-items-end">
    <button type="submit" class="btn btn-primary w-100">
        <i class="fa fa-filter me-1"></i>Filter
    </button>
</div>
</form>
<div class="d-flex gap-2 flex-wrap">
    <a href="?global_start_date=<?=$global_start_date?>&global_end_date=<?=$global_end_date?>" class="btn btn-outline-secondary btn-sm">Clear</a>
    <a href="?download=refunds&start_date=<?=$refunds_start_date?>&end_date=<?=$refunds_end_date?>&refund_product_id=<?=$refund_product_id?>" class="btn btn-download">Refunds CSV</a>
</div>
</div>

<div class="table-responsive">
<table class="table table-hover align-middle" id="refundsTable">
<thead class="table-dark">
<tr>
    <th style="width:15%;">ID</th>
    <th style="width:15%;">Sale</th>
    <th style="width:30%;">Product</th>
    <th style="width:10%;">Qty</th>
    <th style="width:30%;">Date</th>
</tr>
</thead>
<tbody id="refundsTableBody">
<?php while($r=$ref_result->fetch_assoc()): ?>
<tr>
    <td><span class="badge bg-warning text-dark fs-6"><?=$r['refund_id']?></span></td>
    <td>#<?=$r['sale_id']?></td>
    <td><?=$r['product_name']?></td>
    <td><span class="badge bg-danger fs-6"><?=$r['quantity']?></span></td>
    <td><?=date("M j, Y H:i", strtotime($r['refunded_at']))?></td>
</tr>
<?php endwhile; ?>
</tbody>
</table>
</div>

<div class="load-more-container" id="refundsLoadMore">
<button class="btn btn-load-more" onclick="loadMoreRefunds()" id="refundsLoadMoreBtn">
<i class="fa fa-plus me-2"></i>Load More Refunds
</button>
</div>
</div>

<!-- STOCK TABLE -->
<div class="table-section">
<h5><i class="fa fa-boxes me-2"></i>Stock Overview</h5>

<div class="filter-card">
<form method="GET" class="row g-3 mb-3">
<input type="hidden" name="global_start_date" value="<?=$global_start_date?>">
<div class="col-md-3">
    <input type="text" name="stock_id" value="<?=$stock_filter_id?>" placeholder="ID" class="form-control">
</div>
<div class="col-md-3">
    <input type="text" name="stock_name" value="<?=$stock_filter_name?>" placeholder="Name" class="form-control">
</div>
<div class="col-md-3">
    <input type="text" name="stock_category" value="<?=$stock_filter_category?>" placeholder="Category" class="form-control">
</div>
<div class="col-md-2">
    <button type="submit" class="btn btn-primary w-100">Filter</button>
</div>
<div class="col-md-1">
    <a href="?" class="btn btn-outline-secondary w-100">Clear</a>
</div>
</form>
<a href="?download=stock" class="btn btn-download ms-2">Stock CSV</a>
</div>

<div class="table-responsive">
<table class="table table-hover align-middle">
<thead class="table-dark">
<tr>
    <th style="width:10%;">ID</th>
    <th style="width:35%;">Name</th>
    <th style="width:20%;">Category</th>
    <th style="width:15%;">Stock</th>
    <th style="width:20%;">Status</th>
</tr>
</thead>
<tbody>
<?php while($p=$all_products->fetch_assoc()): 
$stock_qty = $p['stock'];
if($stock_qty > 0) {
    $status_class = $stock_qty <= 5 ? 'status-low' : 'status-in-stock';
    $status_text = $stock_qty <= 5 ? 'Low Stock' : 'In Stock';
} else {
    $status_class = 'status-out';
    $status_text = 'Out of Stock';
}
?>
<tr class="<?=$stock_qty==0 ? 'table-danger' : ($stock_qty<=5 ? 'table-warning' : '')?>">
    <td><?=$p['id']?></td>
    <td><?=$p['name']?></td>
    <td><?=$p['category']?></td>
    <td><strong class="<?=$stock_qty==0 ? 'text-danger' : ($stock_qty<=5 ? 'text-warning' : 'text-success')?>"><?=$stock_qty?></strong></td>
    <td><span class="stock-status <?=$status_class?>"><?=$status_text?></span></td>
</tr>
<?php endwhile; ?>
</tbody>
</table>
</div>
</div>

</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
// IDENTICAL JAVASCRIPT FROM DASHBOARD

// SIDEBAR TOGGLE
document.getElementById("toggleBtn").onclick = function(){
    document.getElementById("sidebar").classList.toggle("collapsed");
    document.getElementById("content").classList.toggle("collapsed");
    document.getElementById("navbar").classList.toggle("collapsed");
};

// CONTENT TOGGLE
document.getElementById("toggleBtnContent").onclick = function(){
    document.getElementById("toggleBtn").click();
};

// NIGHT/DAY MODE
const modeBtn = document.getElementById("modeBtn");
const icon = modeBtn.querySelector("i");

function updateIcon(){
    if(document.body.classList.contains("night")){
        icon.classList.remove("fa-moon");
        icon.classList.add("fa-sun");
        icon.style.color = "#FFD700"; // yellow sun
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
};

// LOAD MORE SALES
let salesOffset = 5;
async function loadMoreSales(){
    const btn = document.getElementById('salesLoadMoreBtn');
    const container = document.getElementById('salesLoadMore');

    btn.disabled = true;
    btn.innerHTML = '<i class="fa fa-spinner fa-spin me-2"></i>Loading...';

    try{
        const params = new URLSearchParams(new FormData(document.getElementById('salesFilterForm')));
        params.append('ajax','sales_transactions');
        params.append('offset',salesOffset);

        const response = await fetch('?' + params.toString());
        const data = await response.json();

        if(data.count > 0){
            const tbody = document.getElementById('salesTableBody');
            const totalRow = tbody.querySelector('.total-row');
            const temp = document.createElement('tbody');
            temp.innerHTML = data.html;

            while(temp.firstChild){
                tbody.insertBefore(temp.firstChild,totalRow);
            }
            salesOffset += data.count;
        }else{
            container.innerHTML =
            '<div class="text-muted p-3"><i class="fa fa-check-circle me-2"></i>No more transactions</div>';
        }
    }catch(e){
        container.innerHTML =
        '<div class="alert alert-danger p-3"><i class="fa fa-exclamation-triangle me-2"></i>Error loading transactions</div>';
    }

    btn.disabled = false;
    btn.innerHTML = '<i class="fa fa-plus me-2"></i>Load More Transactions';
}

// LOAD MORE REFUNDS
let refundsOffset = 5;
async function loadMoreRefunds(){
    const btn = document.getElementById('refundsLoadMoreBtn');
    const container = document.getElementById('refundsLoadMore');
    
    btn.disabled = true;
    btn.innerHTML = '<i class="fa fa-spinner fa-spin me-2"></i>Loading...';
    
    try{
        const formData = new FormData(document.getElementById('refundsFilterForm'));
        formData.append('ajax', 'refunds');
        formData.append('offset', refundsOffset);
        
        const response = await fetch('?' + new URLSearchParams(formData));
        const data = await response.json();
        
        if(data.count > 0){
            document.getElementById('refundsTableBody').insertAdjacentHTML('beforeend', data.html);
            refundsOffset += data.count;
        } else {
            container.innerHTML = '<div class="text-muted p-3"><i class="fa fa-check-circle me-2"></i>No more refunds</div>';
        }
    } catch(e){
        console.error(e);
        container.innerHTML = '<div class="alert alert-danger p-3"><i class="fa fa-exclamation-triangle me-2"></i>Error loading refunds</div>';
    } finally {
        btn.disabled = false;
        if(btn.innerHTML.includes('Loading')) {
            btn.innerHTML = '<i class="fa fa-plus me-2"></i>Load More Refunds';
        }
    }
}

// TOGGLE DETAILS
function toggleDetails(id){
    const row = document.getElementById(id);
    const isVisible = row.style.display === 'table-row';
    
    row.style.display = isVisible ? 'none' : 'table-row';
    
    const toggleBtn = document.querySelector(`[onclick="toggleDetails('${id}')"]`);
    if(toggleBtn) {
        toggleBtn.setAttribute('aria-expanded', (!isVisible).toString());
    }
}

// RESET OFFSETS ON FILTER
document.getElementById('salesFilterForm').onsubmit = function() {
    salesOffset = 5;
    document.getElementById('salesLoadMore').innerHTML = `
        <button class="btn btn-load-more" onclick="loadMoreSales()" id="salesLoadMoreBtn">
            <i class="fa fa-plus me-2"></i>Load More Transactions
        </button>
    `;
};
document.getElementById('refundsFilterForm').onsubmit = function() {
    refundsOffset = 5;
    document.getElementById('refundsLoadMore').innerHTML = `
        <button class="btn btn-load-more" onclick="loadMoreRefunds()" id="refundsLoadMoreBtn">
            <i class="fa fa-plus me-2"></i>Load More Refunds
        </button>
    `;
};

// DATE VALIDATION
document.querySelectorAll('input[type="date"]').forEach(input => {
    input.addEventListener('change', function(){
        const form = this.closest('form');
        const startInput = form.querySelector('input[name*="start_date"], input[name*="start"]');
        const endInput = form.querySelector('input[name*="end_date"], input[name*="end"]');
        
        if(startInput && endInput && startInput.value && endInput.value && startInput.value > endInput.value){
            alert('Start date cannot be after end date');
            this.value = '';
        }
    });
});

// KEYBOARD ACCESSIBILITY
document.addEventListener('keydown', function(e) {
    if(e.key === 'Enter' && e.target.classList.contains('toggle-btn-text')) {
        e.target.click();
    }
});

document.querySelectorAll('input[type="number"]').forEach(input => {
    input.addEventListener('keypress', function(e) {
        if(e.key === 'Enter') {
            e.preventDefault();
        }
    });
});
</script>
</body>
</html>