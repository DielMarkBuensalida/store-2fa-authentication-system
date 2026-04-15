<?php
session_start();
include 'db.php';

// Access control
if(!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['admin','staff'])){
    die("Access denied.");
}

// ===== FETCH SUPPLIERS WITH PRODUCTS =====
$supplier_sql = "
    SELECT sup.supplier_id, sup.supplier_name, sup.contact_number, sup.email,
           GROUP_CONCAT(p.name SEPARATOR ', ') AS products
    FROM suppliers sup
    LEFT JOIN products p ON sup.supplier_id = p.supplier_id
    GROUP BY sup.supplier_id
    ORDER BY sup.supplier_name ASC
";
$suppliers = $conn->query($supplier_sql);
?>

<!DOCTYPE html>
<html>
<head>
<title>Supplier Contacts</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
<style>
:root{--bg:#F6FAFD; --text:#0A1931; --sidebar:#0A1931; --navbar:#ffffff; --card-bg:#ffffff;}
body.night{--bg:#121820; --text:#f1f5f9; --sidebar:#1a2538; --navbar:#1f2a3c; --card-bg:#1f2a3c;}
body{background: var(--bg); color: var(--text); font-family:'Segoe UI';}
.sidebar{height:100vh;background: var(--sidebar);position:fixed;width:250px;top:0;left:0;padding-top:10px;transition:.3s;}
.sidebar.collapsed{width:70px;}
.sidebar a{color:#dbe9f4;display:flex;padding:12px 20px;margin:6px 10px;border-radius:10px;text-decoration:none;}
.sidebar a:hover{background:#2a3b55;}
.sidebar.collapsed span{display:none;}
.navbar-custom{height:60px;background: var(--navbar);position:fixed;top:0;left:250px;right:0;display:flex;justify-content:space-between;align-items:center;padding:0 20px;transition:.3s;}
.navbar-custom.collapsed{left:70px;}
.content{margin-left:250px;margin-top:70px;padding:25px;transition:.3s;}
.content.collapsed{margin-left:70px;}
.card{background:var(--card-bg);padding:15px;border-radius:12px;margin-bottom:15px;}
</style>
</head>
<body>

<!-- SIDEBAR -->
<div class="sidebar" id="sidebar">
<h4 class="text-white text-center">IMS</h4>
<a href="admin_dashboard.php"><i class="fa fa-gauge"></i><span> Dashboard</span></a>
<a href="admin_users.php"><i class="fa fa-users"></i><span> Manage Users</span></a>
<a href="add_product.php"><i class="fa fa-box"></i><span> Add Product</span></a>
<a href="add_sale.php"><i class="fa fa-cart-plus"></i><span> Add Sale</span></a>
<a href="sales_report.php"><i class="fa fa-file"></i><span> Sales Reports</span></a>
<a href="supplier_contact.php"><i class="fa fa-building"></i><span> Supplier Contacts</span></a>
</div>

<!-- NAVBAR -->
<div class="navbar-custom" id="navbar">
<div style="display:flex; gap:10px;">
<button id="toggleBtn">☰</button>
<h5>Supplier Contacts</h5>
</div>
<div>
<button id="modeBtn">🌙</button>
<a href="logout.php" class="btn btn-sm btn-danger">Logout</a>
</div>
</div>

<div class="content" id="content">

<!-- SUPPLIERS TABLE -->
<div class="card">
<h5>Supplier Contacts</h5>
<table class="table table-striped">
<tr>
<th>ID</th>
<th>Name</th>
<th>Contact Number</th>
<th>Email</th>
<th>Products Supplied</th>
</tr>
<?php while($s = $suppliers->fetch_assoc()): ?>
<tr>
<td><?=$s['supplier_id']?></td>
<td><?=$s['supplier_name']?></td>
<td><?=$s['contact_number']?></td>
<td><?=$s['email']?></td>
<td><?=$s['products'] ?? '-'?></td>
</tr>
<?php endwhile; ?>
</table>
</div>

<script>
const sidebar=document.getElementById('sidebar');
const content=document.getElementById('content');
const navbar=document.getElementById('navbar');

document.getElementById('toggleBtn').onclick=()=>{
    sidebar.classList.toggle('collapsed');
    content.classList.toggle('collapsed');
    navbar.classList.toggle('collapsed');
}
document.getElementById('modeBtn').onclick=()=>{
    document.body.classList.toggle('night');
}
</script>

</div>
</body>
</html>