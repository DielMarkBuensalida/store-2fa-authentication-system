<?php
session_start();

if(!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin'){
    die("Access denied.");
}

include 'db.php';




/* DATA */
$today = date('Y-m-d');
$next7 = date('Y-m-d', strtotime('+7 days'));
$next30 = date('Y-m-d', strtotime('+30 days'));

$expired_products = $conn->query("SELECT COUNT(*) as total FROM products WHERE expiration_date < '$today'")->fetch_assoc()['total'] ?? 0;
$expiring7_products = $conn->query("SELECT COUNT(*) as total FROM products WHERE expiration_date BETWEEN '$today' AND '$next7'")->fetch_assoc()['total'] ?? 0;
$expiring30_products = $conn->query("SELECT COUNT(*) as total FROM products WHERE expiration_date BETWEEN '$next7' AND '$next30'")->fetch_assoc()['total'] ?? 0;

$total_products = $conn->query("SELECT COUNT(*) as total FROM products")->fetch_assoc()['total'] ?? 0;
$low_stock = $conn->query("SELECT COUNT(*) as low FROM products WHERE stock < 5")->fetch_assoc()['low'] ?? 0;

/* CATEGORY */
$summary = $conn->query("SELECT category, COUNT(*) as total_products, SUM(stock) as total_stock FROM products GROUP BY category");

$categories=[]; $productCounts=[]; $stockCounts=[];
if($summary){
    while($row=$summary->fetch_assoc()){
        $categories[]=$row['category'];
        $productCounts[]=$row['total_products'];
        $stockCounts[]=$row['total_stock'];
    }
}
if(empty($categories)){ $categories=["No Data"]; $productCounts=[0]; $stockCounts=[0]; }


/* TOP PRODUCTS BY CATEGORY — FINAL FIX */
$topProducts = $conn->query("
    SELECT s.category, p.name, SUM(s.quantity) as sold
    FROM sales s
    JOIN products p ON s.product_id = p.id
    GROUP BY s.category, p.id
    ORDER BY s.category, sold DESC
");

$topNames = [];
$topSales = [];
$seenCategory = [];

if($topProducts && $topProducts->num_rows > 0){
    while($row = $topProducts->fetch_assoc()){
        if(!in_array($row['category'], $seenCategory)){
            $topNames[] = $row['category'] . ' - ' . $row['name'];
            $topSales[] = (int)$row['sold'];
            $seenCategory[] = $row['category'];
        }
    }
}

if(empty($topNames)){
    $topNames = ["No Sales"];
    $topSales = [0];
}

/* HOURLY */
$salesHours=$conn->query("SELECT HOUR(created_at) as hour, SUM(total) as total FROM sales WHERE DATE(created_at)=CURDATE() GROUP BY hour");

$hours=[]; $hourTotals=[];
if($salesHours){
    while($row=$salesHours->fetch_assoc()){
        $hours[]=$row['hour'].':00';
        $hourTotals[]=$row['total'];
    }
}
if(empty($hours)){ $hours=["No Data"]; $hourTotals=[0]; }



?>

<!DOCTYPE html>
<html>
    
<script>
if(localStorage.getItem("darkMode") === "true"){
    document.documentElement.classList.add("night");
}
</script>

<head> 


</script>
<title>Admin Dashboard</title>

<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<span id="sales_today">0</span>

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
    --chart-grid:#E5E7EB;
    --chart-bg:#FFFFFF;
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
    --chart-grid:#374151;
    --chart-bg:#1f2937;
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
.sidebar a:hover{background: var(--card-bg);}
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
.alert-card{
    height:130px;
    display:flex;
    justify-content:center;
    align-items:center;
    flex-direction:column;
    border-radius:14px;
    color: var(--text);
    font-weight:bold;
    transition: all 0.3s;
}

/* STANDARDIZED CHART CONTAINERS - FIXED SIZE AND ALIGNMENT */
.chart-container {
    position: relative;
    height: 360px !important;
    width: 100% !important;
    margin-bottom: 25px !important;
    background: var(--chart-bg) !important;
    border-radius: 16px !important;
    padding: 25px !important;
    box-shadow: 0 4px 12px rgba(0,0,0,0.08) !important;
    transition: all 0.3s !important;
    display: flex !important;
    flex-direction: column !important;
    justify-content: center !important;
    align-items: center !important;
}

body.night .chart-container {
    box-shadow: 0 4px 20px rgba(0,0,0,0.4) !important;
}

.chart-container canvas {
    max-height: 320px !important;
    width: 100% !important;
    height: 320px !important;
}

/* Content header WITHOUT toggle button - removed duplicate */
.content-header {
    margin-bottom: 25px;
    padding-bottom: 15px;
    border-bottom: 2px solid var(--chart-grid);
}

.content-header h3 {
    font-weight: 600;
    margin: 0;
    font-size: 28px;
}

/* Navbar toggle button - ONLY ONE */
.navbar-custom .toggle-btn {
    background: none;
    border: none;
    font-size: 20px;
    cursor: pointer;
    color: var(--text);
    padding: 8px 12px;
    border-radius: 8px;
    transition: all 0.3s;
}

.navbar-custom .toggle-btn:hover {
    opacity: 0.7;
    background: rgba(0,0,0,0.1);
}

/* Responsive adjustments */
@media (max-width: 768px) {
    .chart-container {
        height: 300px !important;
        padding: 20px !important;
    }
    .chart-container canvas {
        max-height: 260px !important;
        height: 260px !important;
    }
}
</style>
</head>

<body>

<div class="sidebar" id="sidebar">
<div class="sidebar-header">
<h4>IMS</h4>
</div>
<a href="admin_dashboard.php"><i class="fa fa-gauge"></i><span> Dashboard</span></a>
<a href="admin_users.php"><i class="fa fa-users"></i><span> Manage Users</span></a>
<a href="add_product.php"><i class="fa fa-box"></i><span> Add Product</span></a>
<a href="add_sale.php"><i class="fa fa-cart-plus"></i><span> Add Sale</span></a>
<a href="sales_report.php"><i class="fa fa-file"></i><span> Sales Reports</span></a>
</div>

<div class="navbar-custom" id="navbar">
<div class="d-flex align-items-center gap-3">
    <button class="toggle-btn" id="toggleBtn"><i class="fa fa-bars"></i></button>
    <h5 class="mb-0">Dashboard</h5>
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

<div class="content" id="content">

<div class="row mt-4">
<div class="col-md-3"><div class="dashboard-card" style="background: var(--card1-bg);"><h6>Total</h6><h3><?php echo $total_products; ?></h3></div></div>
<div class="col-md-3"><div class="dashboard-card" style="background: var(--card2-bg);"><div id="salesTodayCard">Loading...</div></div></div>
<div class="col-md-3"><div class="dashboard-card" style="background: var(--card3-bg);"><h6>Low</h6><h3><?php echo $low_stock; ?></h3></div></div>
<div class="col-md-3"><div class="dashboard-card" style="background: var(--card4-bg);">
<h6>Top</h6>
<?php
$top=$conn->query("
    SELECT p.category, p.name, SUM(s.quantity) as sold
    FROM sales s
    JOIN products p ON s.product_id=p.id
    GROUP BY p.category, p.id
    ORDER BY sold DESC LIMIT 1
")->fetch_assoc();

echo $top ? "<h6>{$top['category']} - {$top['name']}</h6>" : "None";
?>
</div></div>
</div>

<div class="row mt-4">
<div class="col-md-4"><div class="alert-card" style="background:var(--alert-expired);"><h6>Expired</h6><h3><?php echo $expired_products; ?></h3></div></div>
<div class="col-md-4"><div class="alert-card" style="background:var(--alert-7);"><h6>7 Days</h6><h3><?php echo $expiring7_products; ?></h3></div></div>
<div class="col-md-4"><div class="alert-card" style="background:var(--alert-30);"><h6>30 Days</h6><h3><?php echo $expiring30_products; ?></h3></div></div>
</div>

<div class="row mt-4">
<div class="col-md-6">
    <div class="chart-container">
        <canvas id="categoryChart"></canvas>
    </div>
</div>
<div class="col-md-6">
    <div class="chart-container">
        <canvas id="stockChart"></canvas>
    </div>
</div>
</div>

<div class="row mt-4">
<div class="col-md-6">
    <div class="chart-container">
        <canvas id="topProductsChart"></canvas>
    </div>
</div>
<div class="col-md-6">
    <div class="chart-container">
        <canvas id="salesHourChart"></canvas>
    </div>
</div>
</div>

</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
let categoryChart, stockChart, topProductsChart, salesHourChart;

// SIDEBAR TOGGLE - ONLY NAVBAR BUTTON WORKS
document.getElementById("toggleBtn").onclick = function(){
    document.getElementById("sidebar").classList.toggle("collapsed");
    document.getElementById("content").classList.toggle("collapsed");
    document.getElementById("navbar").classList.toggle("collapsed");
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
    updateChartColors();
};

window.onload = function(){
    if(localStorage.getItem("darkMode") === "true"){
        document.body.classList.add("night");
    }
    updateIcon();
    createCharts();
    updateChartColors();
};

// ENHANCED STANDARDIZED CHART CONFIGURATION WITH FIXED FONT SIZES
function getChartConfig(type, title) {
    const textColor = getComputedStyle(document.body).getPropertyValue('--chart-text');
    const gridColor = getComputedStyle(document.body).getPropertyValue('--chart-grid');
    
    const baseConfig = {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                position: 'top',
                labels: {
                    color: textColor,
                    font: {
                        size: 11, // Smaller, consistent font
                        family: "'Segoe UI', sans-serif",
                        weight: '500'
                    },
                    padding: 12,
                    usePointStyle: true,
                    pointStyle: 'circle'
                }
            },
            title: {
                display: true,
                text: title,
                color: textColor,
                font: {
                    size: 14, // Smaller title
                    weight: '600',
                    family: "'Segoe UI', sans-serif"
                },
                padding: {
                    top: 0,
                    bottom: 15
                }
            },
            tooltip: {
                titleFont: {
                    size: 12
                },
                bodyFont: {
                    size: 11
                },
                cornerRadius: 8
            }
        },
        scales: {
            x: {
                ticks: {
                    color: textColor,
                    font: {
                        size: 10 // Smaller, readable ticks
                    },
                    maxRotation: 45,
                    maxTicksLimit: 8
                },
                grid: {
                    color: gridColor,
                    display: type === 'pie' ? false : true,
                    drawBorder: false
                },
                border: {
                    color: gridColor,
                    display: false
                }
            },
            y: {
                ticks: {
                    color: textColor,
                    font: {
                        size: 10
                    },
                    callback: function(value) {
                        return Number.isInteger(value) ? value : '';
                    },
                    maxTicksLimit: 6
                },
                grid: {
                    color: gridColor,
                    drawBorder: false
                },
                border: {
                    color: gridColor,
                    display: false
                }
            }
        },
        layout: {
            padding: {
                left: 15,
                right: 15,
                top: 10,
                bottom: 15
            }
        },
        animation: {
            duration: 800
        }
    };

    if (type === 'pie') {
        delete baseConfig.scales;
        baseConfig.plugins.legend.position = 'right';
    }

    return baseConfig;
}

// CREATE CHARTS
function createCharts(){
    // CATEGORY BAR CHART
    categoryChart = new Chart(document.getElementById('categoryChart'), {
        type: 'bar',
        data: {
            labels: <?php echo json_encode($categories); ?>,
            datasets: [{
                data: <?php echo json_encode($productCounts); ?>,
                                backgroundColor: 'rgba(74,127,167,0.8)',
                borderColor: 'rgba(74,127,167,1)',
                borderWidth: 2,
                borderRadius: 6,
                borderSkipped: false
            }]
        },
        options: getChartConfig('bar', 'Products per Category')
    });

    // STOCK PIE CHART
    stockChart = new Chart(document.getElementById('stockChart'), {
        type: 'pie',
        data: {
            labels: <?php echo json_encode($categories); ?>,
            datasets: [{
                data: <?php echo json_encode($stockCounts); ?>,
                backgroundColor: ['#4A7FA7','#6FA3C7','#1A3D63','#0A1931','#77DD77','#FFB347','#FF6961','#AEC6CF'],
                borderWidth: 2,
                borderColor: '#ffffff'
            }]
        },
        options: getChartConfig('pie', 'Stock per Category')
    });

    // TOP PRODUCTS BAR CHART
    topProductsChart = new Chart(document.getElementById('topProductsChart'), {
        type: 'bar',
        data: {
            labels: <?php echo json_encode($topNames); ?>,
            datasets: [{
                data: <?php echo json_encode($topSales); ?>,
                backgroundColor: 'rgba(74,127,167,0.8)',
                borderColor: 'rgba(74,127,167,1)',
                borderWidth: 2,
                borderRadius: 6,
                borderSkipped: false
            }]
        },
        options: getChartConfig('bar', 'Top Product per Category')
    });

    // SALES HOURLY LINE CHART
    salesHourChart = new Chart(document.getElementById('salesHourChart'), {
        type: 'line',
        data: {
            labels: <?php echo json_encode($hours); ?>,
            datasets: [{
                data: <?php echo json_encode($hourTotals); ?>,
                borderColor: 'rgba(74,127,167,1)',
                backgroundColor: 'rgba(74,127,167,0.1)',
                fill: true,
                tension: 0.4,
                pointRadius: 5,
                pointHoverRadius: 7,
                borderWidth: 3,
                pointBackgroundColor: 'rgba(74,127,167,1)',
                pointBorderColor: '#ffffff',
                pointBorderWidth: 2
            }]
        },
        options: getChartConfig('line', 'Sales Today by Hour')
    });
}

// UPDATE CHART TEXT COLORS FOR MODE CHANGES
function updateChartColors(){
    const textColor = getComputedStyle(document.body).getPropertyValue('--chart-text');
    const gridColor = getComputedStyle(document.body).getPropertyValue('--chart-grid');
    
    const charts = [categoryChart, stockChart, topProductsChart, salesHourChart];
    
    charts.forEach(chart => {
        if (!chart) return;
        
        // Update title color
        if (chart.options.plugins && chart.options.plugins.title) {
            chart.options.plugins.title.color = textColor;
        }
        
        // Update legend colors
        if (chart.options.plugins && chart.options.plugins.legend && chart.options.plugins.legend.labels) {
            chart.options.plugins.legend.labels.color = textColor;
        }
        
        // Update scale colors
        if (chart.options.scales) {
            if (chart.options.scales.x) {
                if (chart.options.scales.x.ticks) chart.options.scales.x.ticks.color = textColor;
                if (chart.options.scales.x.grid) chart.options.scales.x.grid.color = gridColor;
            }
            if (chart.options.scales.y) {
                if (chart.options.scales.y.ticks) chart.options.scales.y.ticks.color = textColor;
                if (chart.options.scales.y.grid) chart.options.scales.y.grid.color = gridColor;
            }
        }
        
        chart.update('none'); // Fast update without animation
    });
}

function fetchLiveSales() {
    fetch('ajax_sales_summary.php')
    .then(res => res.json())
    .then(data => {
        if(!data.error){
            document.getElementById('salesTodayCard').innerHTML = `
                <h6>Sales Today</h6>
                <h3>₱${parseFloat(data.salesToday).toFixed(2)}</h3>
                <h6>Top: ${data.topProduct}</h6>
            `;
        }
    });
}

// Poll every 5 seconds
setInterval(fetchLiveSales, 5000);

// Initial load
fetchLiveSales();
</script>
</body>
</html>