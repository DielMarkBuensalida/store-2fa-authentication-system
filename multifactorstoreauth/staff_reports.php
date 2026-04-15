<?php
session_start();
include 'db.php';

if(!isset($_SESSION['role']) || $_SESSION['role'] !== 'staff'){
    die("Access denied.");
}

$staff_id = $_SESSION['user_id'];

// ===== GLOBAL SUMMARY FILTERS =====
$global_start_date = $_GET['global_start_date'] ?? date('Y-m-01');
$global_end_date   = $_GET['global_end_date'] ?? date('Y-m-d');

// ===== TOTAL SALES FOR CSV DOWNLOAD =====
$total_sales_start = $_GET['total_sales_start'] ?? $global_start_date;
$total_sales_end = $_GET['total_sales_end'] ?? $global_end_date;

// ===== AJAX ENDPOINTS FOR LOAD MORE =====
if(isset($_GET['ajax'])) {
    header('Content-Type: application/json');
    
    if($_GET['ajax'] == 'staff_sales') {
        $start_date = $_GET['sales_start_date'] ?? $global_start_date;
        $end_date = $_GET['sales_end_date'] ?? $global_end_date;
        $product = $_GET['product'] ?? '';
        $offset = intval($_GET['offset'] ?? 0);
        
        $sales_sql = "SELECT s.id, p.name, s.category, s.quantity, s.price, s.total, DATE(s.created_at) as sale_date FROM sales s JOIN products p ON s.product_id=p.id WHERE s.staff_id=? AND DATE(s.created_at) BETWEEN ? AND ?";
        $params = [$staff_id, $start_date, $end_date];
        $types = "iss";
        
        if($product) {
            $sales_sql .= " AND (p.id = ? OR p.name LIKE ?)";
            $params[] = $product;
            $params[] = "%$product%";
            $types .= "ss";
        }
        
        $sales_sql .= " ORDER BY s.created_at DESC LIMIT 10 OFFSET ?";
        $params[] = $offset;
        $types .= "i";
        
        $stmt = $conn->prepare($sales_sql);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $sales = $stmt->get_result();
        
        $html = '';
        $count = 0;
        while($s = $sales->fetch_assoc()) {
            $count++;
            $html .= '
            <tr>
                <td>'.date("M j, Y", strtotime($s['sale_date'])).'</td>
                <td class="fw-semibold">'.$s['name'].'</td>
                <td>'.$s['category'].'</td>
                <td><span class="badge bg-success">'.$s['quantity'].'</span></td>
                <td>₱'.number_format($s['price'],2).'</td>
                <td><strong class="text-primary">₱'.number_format($staff_id['total'],2).'</strong></td>
            </tr>';
        }
        
        echo json_encode(['html' => $html, 'count' => $count]);
        exit;
    }
}

// ===== CSV DOWNLOAD - TOTAL SALES (FILTERED BY DATE RANGE) =====
if(isset($_GET['download_total_sales'])) {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="staff_sales_' . $total_sales_start . '_to_' . $total_sales_end . '.csv"');
    $out = fopen('php://output','w');
    fputcsv($out, ['Date','Product','Category','Quantity','Price','Total']);
    
    $stmt = $conn->prepare("SELECT p.name, s.category, s.quantity, s.price, s.total, DATE(s.created_at) AS sale_date FROM sales s JOIN products p ON s.product_id = p.id WHERE s.staff_id=? AND DATE(s.created_at) BETWEEN ? AND ? ORDER BY s.created_at DESC");
    $stmt->bind_param("iss", $staff_id, $total_sales_start, $total_sales_end);
    $stmt->execute();
    $res = $stmt->get_result();
    
    while($r = $res->fetch_assoc()){
        fputcsv($out, [$r['sale_date'], $r['name'], $r['category'], $r['quantity'], $r['price'], number_format($r['total'],2)]);
    }
    exit;
}

// ===== CSV DOWNLOAD - DETAILED =====
if(isset($_GET['download']) && $_GET['download']=="csv") {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename=staff_sales_report_' . $total_sales_start . '_to_' . $total_sales_end . '.csv');
    
    $output = fopen("php://output","w");
    fputcsv($output, ['Date','Product','Category','Quantity','Price','Total']);
    
    $stmt = $conn->prepare("SELECT p.name, s.category, s.quantity, s.price, s.total, DATE(s.created_at) AS sale_date FROM sales s JOIN products p ON s.product_id = p.id WHERE s.staff_id = ? AND DATE(s.created_at) BETWEEN ? AND ? ORDER BY s.created_at DESC");
    $stmt->bind_param("iss",$staff_id,$total_sales_start,$total_sales_end);
    $stmt->execute();
    $res = $stmt->get_result();
    
    while($row = $res->fetch_assoc()){
        fputcsv($output,[
            $row['sale_date'],
            $row['name'],
            $row['category'],
            $row['quantity'],
            $row['price'],
            $row['total']
        ]);
    }
    fclose($output);
    exit();
}

// ===== GLOBAL SUMMARY =====
$totalOverall = $conn->query("SELECT SUM(total) t FROM sales WHERE staff_id='$staff_id' AND DATE(created_at) BETWEEN '$global_start_date' AND '$global_end_date'")->fetch_assoc()['t'] ?? 0;
$todaySales = $conn->query("SELECT SUM(total) t FROM sales WHERE staff_id='$staff_id' AND DATE(created_at)=CURDATE()")->fetch_assoc()['t'] ?? 0;
$monthSales = $conn->query("SELECT SUM(total) t FROM sales WHERE staff_id='$staff_id' AND MONTH(created_at)=MONTH(CURDATE()) AND YEAR(created_at)=YEAR(CURDATE())")->fetch_assoc()['t'] ?? 0;
$sixMonthSales = $conn->query("SELECT SUM(total) t FROM sales WHERE staff_id='$staff_id' AND created_at >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)")->fetch_assoc()['t'] ?? 0;
$yearSales = $conn->query("SELECT SUM(total) t FROM sales WHERE staff_id='$staff_id' AND YEAR(created_at)=YEAR(CURDATE())")->fetch_assoc()['t'] ?? 0;

// Initial data for Sales (first 10)
$sales_start_date = $_GET['sales_start_date'] ?? $global_start_date;
$sales_end_date = $_GET['sales_end_date'] ?? $global_end_date;
$product_filter = $_GET['product'] ?? '';

$sales_sql = "SELECT s.id, p.name, s.category, s.quantity, s.price, s.total, DATE(s.created_at) as sale_date FROM sales s JOIN products p ON s.product_id=p.id WHERE s.staff_id=? AND DATE(s.created_at) BETWEEN ? AND ?";
$params = [$staff_id, $sales_start_date, $sales_end_date];
$types = "iss";
if($product_filter) {
    $sales_sql .= " AND (p.id = ? OR p.name LIKE ?)";
    $params[] = $product_filter;
    $params[] = "%$product_filter%";
    $types .= "ss";
}
$sales_sql .= " ORDER BY s.created_at DESC LIMIT 10";

$sales_stmt = $conn->prepare($sales_sql);
$sales_stmt->bind_param($types, ...$params);
$sales_stmt->execute();
$sales_result = $sales_stmt->get_result();

// CHART DATA
$chart = $conn->query("
    SELECT p.name, SUM(s.quantity) as total_qty, SUM(s.total) as total_sales
    FROM sales s
    JOIN products p ON s.product_id = p.id
    WHERE s.staff_id = '$staff_id'
    GROUP BY p.name
    ORDER BY total_sales DESC
    LIMIT 5
");
$chart_names = [];
$chart_totals = [];
while($c = $chart->fetch_assoc()){
    $chart_names[] = $c['name'];
    $chart_totals[] = $c['total_sales'];
}
?>

<!DOCTYPE html>
<html>
<script>
if(localStorage.getItem("darkMode") === "true"){
    document.documentElement.classList.add("night");
}
</script>

<head> 
<title>Staff Sales Report</title>

<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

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

/* CHART STYLES */
.chart-container {
    background: var(--navbar);
    border-radius:14px;
    padding:20px;
    box-shadow:0 2px 10px rgba(0,0,0,0.08);
    margin-bottom:20px;
    border:1px solid rgba(0,0,0,0.08);
    height: 400px;
}
body.night .chart-container {border-color:rgba(255,255,255,0.1);}

/* RESPONSIVE - IDENTICAL */
@media (max-width:992px){
    .sidebar{transform:translateX(-100);}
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

<!-- SIDEBAR - STAFF VERSION -->
<div class="sidebar" id="sidebar">
<div class="sidebar-header">
<h4>IMS</h4>
</div>
<a href="staff_dashboard.php"><i class="fa fa-gauge"></i><span> POS Dashboard</span></a>
<a href="staff_reports.php" class="active"><i class="fa fa-file"></i><span> My Reports</span></a>
<a href="logout.php"><i class="fa fa-right-from-bracket"></i><span> Logout</span></a>
</div>

<!-- NAVBAR - STAFF VERSION -->
<div class="navbar-custom" id="navbar">
<div class="d-flex align-items-center gap-3">
    <button class="toggle-btn" id="toggleBtn"><i class="fa fa-bars"></i></button>
    <h5 class="mb-0">Staff Sales Reports</h5>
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

<!-- CONTENT -->
<div class="content" id="content">

<div class="content-header d-flex align-items-center justify-content-between mb-4">
    <h3 class="mb-0">My Sales Reports</h3>
    <button class="toggle-btn" id="toggleBtnContent"><i class="fa fa-bars"></i></button>
</div>

<!-- SUMMARY CARDS -->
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

<!-- TOP PRODUCTS CHART -->
<div class="table-section">
<h5><i class="fa fa-chart-bar me-2"></i>Top Selling Products</h5>
<div class="chart-container">
<canvas id="salesChart"></canvas>
</div>
</div>

<!-- SALES TRANSACTIONS -->
<div class="table-section">
<h5><i class="fa fa-shopping-cart me-2"></i>My Sales Transactions</h5>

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
    <a href="?download=csv&total_sales_start=<?=$sales_start_date?>&total_sales_end=<?=$sales_end_date?>&product=<?=$product_filter?>" class="btn btn-download">
        <i class="fa fa-download me-1"></i>Detailed CSV
    </a>
</div>
</div>

<div class="table-responsive">
<table class="table table-hover align-middle" id="salesTable">
<thead class="table-dark">
<tr>
    <th style="width: 15%;">Date</th>
    <th style="width: 25%;">Product</th>
    <th style="width: 20%;">Category</th>
    <th style="width: 10%;">Qty</th>
    <th style="width: 15%;">Price</th>
    <th style="width: 15%;">Total</th>
</tr>
</thead>
<tbody id="salesTableBody">
<?php while($s=$sales_result->fetch_assoc()): ?>
<tr>
    <td><?=date("M j, Y", strtotime($s['sale_date']))?></td>
    <td class="fw-semibold"><?=$s['name']?></td>
    <td><?=$s['category']?></td>
    <td><span class="badge bg-success"><?=$s['quantity']?></span></td>
    <td>₱<?=number_format($s['price'],2)?></td>
    <td><strong class="text-primary">₱<?=number_format($s['total'],2)?></strong></td>
</tr>
<?php endwhile; ?>
<tr class="total-row">
    <td colspan="5" class="text-end pe-3">Total for period:</td>
    <td><strong>₱<?=number_format($totalOverall,2)?></strong></td>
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

</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
// CHART
const ctx = document.getElementById('salesChart').getContext('2d');
new Chart(ctx, {
    type: 'bar',
    data: {
        labels: <?= json_encode($chart_names) ?>,
        datasets: [{
            label: 'Sales Amount',
            data: <?= json_encode($chart_totals) ?>,
            backgroundColor: [
                'rgba(74, 127, 167, 0.8)',
                'rgba(111, 163, 199, 0.8)',
                'rgba(26, 61, 99, 0.8)',
                'rgba(10, 25, 49, 0.8)',
                'rgba(16, 185, 129, 0.8)'
            ],
            borderColor: [
                'rgba(74, 127, 167, 1)',
                'rgba(111, 163, 199, 1)',
                'rgba(26, 61, 99, 1)',
                'rgba(10, 25, 49, 1)',
                'rgba(16, 185, 129, 1)'
            ],
            borderWidth: 2
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        scales: {
            y: {
                beginAtZero: true,
                ticks: { color: 'var(--chart-text)' },
                grid: { color: 'rgba(0,0,0,0.1)' }
            },
            x: {
                ticks: { color: 'var(--chart-text)' },
                grid: { color: 'rgba(0,0,0,0.1)' }
            }
        },
        plugins: {
            legend: { labels: { color: 'var(--chart-text)' } }
        }
    }
});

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
    
    // Update chart colors
    if(window.myChart) {
        window.myChart.update('none');
    }
};

window.onload = function(){
    if(localStorage.getItem("darkMode") === "true"){
        document.body.classList.add("night");
    }
    updateIcon();
};

// LOAD MORE SALES
let salesOffset = 10;
async function loadMoreSales(){
    const btn = document.getElementById('salesLoadMoreBtn');
    const container = document.getElementById('salesLoadMore');

    btn.disabled = true;
    btn.innerHTML = '<i class="fa fa-spinner fa-spin me-2"></i>Loading...';

    try{
        const params = new URLSearchParams(new FormData(document.getElementById('salesFilterForm')));
        params.append('ajax','staff_sales');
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

// RESET OFFSETS ON FILTER
document.getElementById('salesFilterForm').onsubmit = function() {
    salesOffset = 10;
    document.getElementById('salesLoadMore').innerHTML = `
        <button class="btn btn-load-more" onclick="loadMoreSales()" id="salesLoadMoreBtn">
            <i class="fa fa-plus me-2"></i>Load More Transactions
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
</script>
</body>
</html>