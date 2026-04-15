<?php
session_start();

if(!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin'){
    die("Access denied.");
}

include 'db.php';

$message = "";

// ========================
// ADD OR UPDATE PRODUCT
// ========================
if(isset($_POST['add_product']) || isset($_POST['update_product'])){
    $id = $_POST['id'] ?? null;
    $name = trim($_POST['name']);
    $category = $_POST['category'];
    $srp_pack = $_POST['srp_pack'];
    $price_piece = $_POST['price_piece'];
    $pieces_per_pack = $_POST['pieces_per_pack'];
    $packs = $_POST['quantity'];
    $expiration = $_POST['expiration'];

    $supplier_name = $_POST['supplier_name'];
    $contact_person = $_POST['contact_person'];
    $contact_number = $_POST['contact_number'];
    $transmittal_slip = $_POST['transmittal_slip'];

    $total_pieces = $packs * $pieces_per_pack;

    if($id){ // Update
        $stmt=$conn->prepare("UPDATE products
            SET name=?, category=?, srp=?, price=?, stock=?, expiration_date=?, pieces_per_pack=?
            WHERE id=?");
        $stmt->bind_param("ssddisii",$name,$category,$srp_pack,$price_piece,$total_pieces,$expiration,$pieces_per_pack,$id);
        $stmt->execute();
        $message = "Product updated successfully!";
    } else { // Add
        $check = $conn->prepare("SELECT id FROM products WHERE name=? AND category=? LIMIT 1");
        $check->bind_param("ss",$name,$category);
        $check->execute();
        $res = $check->get_result();

        if($res->num_rows > 0){
            $message="Product already exists.";
        } else {
            $stmt = $conn->prepare("INSERT INTO products
                (name, category, srp, price, stock, expiration_date, pieces_per_pack)
                VALUES (?,?,?,?,?,?,?)");
            $stmt->bind_param("ssddisi",$name,$category,$srp_pack,$price_piece,$total_pieces,$expiration,$pieces_per_pack);
            $stmt->execute();
            $product_id = $stmt->insert_id;

            $batch = $conn->prepare("INSERT INTO product_batches
                (product_id, quantity, expiration_date, supplier_name, contact_person, contact_number, transmittal_slip)
                VALUES (?,?,?,?,?,?,?)");
            $batch->bind_param("iisssss",$product_id,$total_pieces,$expiration,$supplier_name,$contact_person,$contact_number,$transmittal_slip);
            $batch->execute();

            // ========================
            // NEW: AUTOMATICALLY ADD SUPPLIER TO SUPPLIER CONTACTS
            // ========================
            // Check if supplier already exists
            $supplier_check = $conn->prepare("SELECT id FROM supplier_contacts WHERE supplier_name = ? AND contact_person = ? AND contact_number = ? LIMIT 1");
            $supplier_check->bind_param("sss", $supplier_name, $contact_person, $contact_number);
            $supplier_check->execute();
            $supplier_res = $supplier_check->get_result();

            if($supplier_res->num_rows > 0) {
                // Supplier exists, get the existing ID and link product
                $supplier_row = $supplier_res->fetch_assoc();
                $supplier_id = $supplier_row['id'];
                
                // Update supplier with product reference
                $update_supplier = $conn->prepare("UPDATE supplier_contacts SET products_served = CONCAT(COALESCE(products_served, ''), ?, ', ') WHERE id = ?");
                $update_supplier->bind_param("si", $name, $supplier_id);
                $update_supplier->execute();
            } else {
                // New supplier, create new record
                $new_supplier = $conn->prepare("INSERT INTO supplier_contacts (supplier_name, contact_person, contact_number, products_served, date_added) VALUES (?, ?, ?, ?, NOW())");
                $products_served = $name; // Start with this product
                $new_supplier->bind_param("ssss", $supplier_name, $contact_person, $contact_number, $products_served);
                $new_supplier->execute();
                $supplier_id = $new_supplier->insert_id;
            }

            $message = "Product added successfully! Supplier information automatically linked.";
        }
    }
}

// DELETE PRODUCT
if(isset($_GET['delete'])){
    $id = intval($_GET['delete']);
    $check = $conn->prepare("SELECT id FROM sales WHERE product_id=? LIMIT 1");
    $check->bind_param("i",$id);
    $check->execute();
    $res = $check->get_result();

    if($res->num_rows > 0){
        $message = "Cannot delete product. Sales record exists.";
    } else {
        $conn->query("DELETE FROM product_batches WHERE product_id=".$id);
        $stmt = $conn->prepare("DELETE FROM products WHERE id=?");
        $stmt->bind_param("i",$id);
        $stmt->execute();
        header("Location:add_product.php");
        exit();
    }
}

// ========================
// FIXED EXPIRATION LOGIC - CORRECTED DATE RANGES
// ========================
$today = date('Y-m-d');
$next7 = date('Y-m-d', strtotime('+7 days'));
$next30 = date('Y-m-d', strtotime('+30 days'));

// ✅ FIXED: Proper date range logic
$expired = $conn->query("SELECT * FROM products WHERE expiration_date < '$today'");
$exp7 = $conn->query("SELECT * FROM products WHERE expiration_date >= '$today' AND expiration_date <= '$next7'");
$exp30 = $conn->query("SELECT * FROM products WHERE expiration_date > '$next7' AND expiration_date <= '$next30'");

// ========================
// FILTER VARIABLES
// ========================
$search = $_GET['search'] ?? '';
$filter_category = $_GET['category'] ?? '';
$exp_filter = $_GET['exp_filter'] ?? '';

$query = "SELECT p.*, pb.supplier_name, pb.contact_person, pb.contact_number 
          FROM products p 
          LEFT JOIN product_batches pb ON p.id = pb.product_id 
          WHERE 1=1";

if($search != ""){
    $query .= " AND p.name LIKE '%".$conn->real_escape_string($search)."%' ";
}

if($filter_category != ""){
    $query .= " AND p.category='".$conn->real_escape_string($filter_category)."' ";
}

// ✅ FIXED: Consistent expiration filter logic matching card logic
if($exp_filter == "expired"){
    $query .= " AND p.expiration_date < '$today'";
}
elseif($exp_filter == "7days"){
    $query .= " AND p.expiration_date >= '$today' AND p.expiration_date <= '$next7'";
}
elseif($exp_filter == "30days"){
    $query .= " AND p.expiration_date > '$next7' AND p.expiration_date <= '$next30'";
}

$query .= " ORDER BY p.expiration_date ASC, p.category, p.name ASC";

$products = $conn->query($query);
?>

<!DOCTYPE html>
<html>
<script>
if(localStorage.getItem("darkMode") === "true"){
    document.documentElement.classList.add("night");
}
</script>
<head> 
<title>Add Product</title>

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
    z-index: 1000;
}
.navbar-custom.collapsed{left:70px;}

/* CONTENT */
.content{margin-left:250px;margin-top:70px;padding:25px;transition:.3s;}
.content.collapsed{margin-left:70px;}

/* CARDS */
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

/* Content sections */
.section-header {
    display: flex;
    align-items: center;
    margin-bottom: 20px;
    padding-bottom: 10px;
    border-bottom: 2px solid rgba(74, 127, 167, 0.2);
}

.section-header h3 {
    font-weight: 600;
    font-size: 22px;
    margin: 0;
}

/* FORM STYLING - Match dashboard consistency */
.form-control {
    border-radius: 8px;
    border: 1px solid #ddd;
    font-size: 14px;
    padding: 10px 12px;
    transition: all 0.3s;
    background: var(--navbar);
    color: var(--text);
}

body.night .form-control {
    background: #2a3b55;
    border-color: #4a5568;
    color: var(--text);
}

.form-control:focus {
    box-shadow: 0 0 0 0.2rem rgba(74, 127, 167, 0.25);
    border-color: #4A7FA7;
}

.form-label {
    font-weight: 500;
    font-size: 13px;
    color: var(--text);
}

.btn {
    border-radius: 8px;
    font-weight: 500;
    font-size: 14px;
    padding: 10px 20px;
    transition: all 0.3s;
}

.btn-primary {
    background: #4A7FA7;
    border-color: #4A7FA7;
}

.btn-primary:hover {
    background: #3b6589;
    border-color: #3b6589;
}

.btn-secondary {
    background: #6c757d;
    border-color: #6c757d;
}

.btn-warning {
    background: #ffc107;
    border-color: #ffc107;
    color: #212529;
}

.btn-danger {
    background: #dc3545;
    border-color: #dc3545;
}

.table {
    border-radius: 10px;
    overflow: hidden;
    font-size: 14px;
    background: var(--navbar);
}

.table th {
    font-weight: 600;
    font-size: 13px;
    padding: 12px 8px;
}

.table td {
    padding: 12px 8px;
    vertical-align: middle;
}

.table-responsive {
    border-radius: 10px;
}

/* Alert message */
.alert {
    border-radius: 10px;
    font-size: 14px;
    border: none;
    font-weight: 500;
}

/* Supplier card */
.supplier-card {
    background: var(--navbar);
    border-radius: 12px;
    padding: 25px;
    border: 1px solid rgba(74, 127, 167, 0.1);
}

body.night .supplier-card {
    border-color: rgba(255, 255, 255, 0.1);
}

/* Badge improvements */
.badge {
    font-size: 12px;
    padding: 6px 12px;
}

/* Supplier info in table */
.supplier-info {
    font-size: 12px;
    line-height: 1.4;
}
.supplier-info strong {
    color: #4A7FA7;
}
body.night .supplier-info strong {
    color: #6FA3C7;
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
<a href="add_product.php" class="active"><i class="fa fa-box"></i><span> Add Product</span></a>
<a href="add_sale.php"><i class="fa fa-cart-plus"></i><span> Add Sale</span></a>
<a href="sales_report.php"><i class="fa fa-file"></i><span> Sales Reports</span></a>
</div>

<div class="navbar-custom" id="navbar">
<div class="d-flex align-items-center gap-3">
    <button class="toggle-btn" id="toggleBtn"><i class="fa fa-bars"></i></button>
    <h5 class="mb-0">Add Product</h5>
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

<!-- ✅ Expiration Cards - Using dashboard alert-card styling -->
<div class="row mb-4">
    <div class="col-md-4">
        <div class="alert-card" style="background:var(--alert-expired);">
            <i class="fa fa-exclamation-triangle fa-2x mb-2"></i>
            <h6>Expired</h6>
            <h3><?php echo $expired->num_rows; ?></h3>
        </div>
    </div>
    <div class="col-md-4">
        <div class="alert-card" style="background:var(--alert-7);">
            <i class="fa fa-clock fa-2x mb-2"></i>
            <h6>7 Days</h6>
            <h3><?php echo $exp7->num_rows; ?></h3>
        </div>
    </div>
    <div class="col-md-4">
        <div class="alert-card" style="background:var(--alert-30);">
            <i class="fa fa-calendar-check fa-2x mb-2"></i>
            <h6>30 Days</h6>
            <h3><?php echo $exp30->num_rows; ?></h3>
        </div>
    </div>
</div>

<?php if($message): ?>
<div class="alert alert-warning"><?php echo $message; ?></div>
<?php endif; ?>

<!-- ADD PRODUCT FORM -->
<div class="section-header">
    <h3><i class="fa fa-plus-circle me-2"></i>Add New Product</h3>
</div>
<form method="POST" class="row g-3 mb-5" id="productForm">
<input type="hidden" name="id" id="productId">
<div class="col-md-4">
    <label class="form-label">Product Name</label>
    <input type="text" name="name" id="name" class="form-control" required>
</div>
<div class="col-md-4">
    <label class="form-label">Category</label>
    <select name="category" id="category" class="form-control" required>
        <option value="">Select</option>
        <option>Food</option><option>Beverage</option><option>Household</option><option>Personal Care</option><option>Others</option>
    </select>
</div>
<div class="col-md-4">
    <label class="form-label">SRP (per pack)</label>
    <input type="number" step="0.01" name="srp_pack" id="srp_pack" class="form-control" required>
</div>
<div class="col-md-4">
    <label class="form-label">Price per Piece</label>
    <input type="number" step="0.01" name="price_piece" id="price_piece" class="form-control" required>
</div>
<div class="col-md-4">
    <label class="form-label">Pieces per Pack</label>
    <input type="number" name="pieces_per_pack" id="pieces_per_pack" class="form-control" required>
</div>
<div class="col-md-4">
    <label class="form-label">Quantity (packs)</label>
    <input type="number" name="quantity" id="quantity" class="form-control" required>
</div>
<div class="col-md-4">
    <label class="form-label">Expiration Date</label>
    <input type="date" name="expiration" id="expiration" class="form-control" required>
</div>

<div class="col-12">
    <div class="supplier-card">
        <h5 class="mb-4"><i class="fa fa-building me-2"></i>Supplier Information <small class="text-muted">(Auto-linked to Supplier Contacts)</small></h5>
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label">Supplier Name</label>
                <input type="text" name="supplier_name" id="supplier_name" class="form-control" required>
            </div>
            <div class="col-md-6">
                <label class="form-label">Contact Person</label>
                <input type="text" name="contact_person" id="contact_person" class="form-control" required>
            </div>
            <div class="col-md-6">
                <label class="form-label">Contact Number</label>
                <input type="text" name="contact_number" id="contact_number" class="form-control" required>
            </div>
            <div class="col-md-6">
                <label class="form-label">Transmittal Slip</label>
                <input type="text" name="transmittal_slip" id="transmittal_slip" class="form-control" required>
            </div>
        </div>
    </div>
</div>
<div class="col-12 mt-3">
    <button type="submit" name="add_product" class="btn btn-primary" id="submitBtn">
        <i class="fa fa-floppy-disk me-1"></i> Save Product
    </button>
    <button type="button" class="btn btn-secondary ms-2" id="cancelEdit" style="display:none;">
        <i class="fa fa-times me-1"></i> Cancel Edit
    </button>
</div>
</form>

<!-- PRODUCT FILTER -->
<div class="section-header">
    <h3><i class="fa fa-filter me-2"></i>Product Filters</h3>
</div>
<form method="GET" class="row g-3 mb-4">
    <div class="col-md-3">
        <input type="text" name="search" class="form-control" placeholder="Search product..." value="<?php echo htmlspecialchars($search); ?>">
    </div>
    <div class="col-md-2">
        <select name="category" class="form-control">
            <option value="">All Categories</option>
            <option value="Food" <?php if($filter_category=="Food") echo "selected"; ?>>Food</option>
            <option value="Beverage" <?php if($filter_category=="Beverage") echo "selected"; ?>>Beverage</option>
            <option value="Household" <?php if($filter_category=="Household") echo "selected"; ?>>Household</option>
            <option value="Personal Care" <?php if($filter_category=="Personal Care") echo "selected"; ?>>Personal Care</option>
            <option value="Others" <?php if($filter_category=="Others") echo "selected"; ?>>Others</option>
        </select>
    </div>
    <div class="col-md-2">
        <select name="exp_filter" class="form-control">
            <option value="">All Expiration</option>
            <option value="expired" <?php if($_GET['exp_filter']??''=="expired") echo "selected"; ?>>Expired</option>
            <option value="7days" <?php if($_GET['exp_filter']??''=="7days") echo "selected"; ?>>Expiring in 7 Days</option>
            <option value="30days" <?php if($_GET['exp_filter']??''=="30days") echo "selected"; ?>>Expiring in 30 Days</option>
        </select>
    </div>
    <div class="col-md-2">
        <button class="btn btn-primary w-100" type="submit">
            <i class="fa fa-search me-1"></i> Filter
        </button>
    </div>
    <div class="col-md-2">
        <a href="add_product.php" class="btn btn-secondary w-100">
            <i class="fa fa-refresh me-1"></i> Reset
        </a>
    </div>
</form>

<!-- PRODUCT TABLE -->
<div class="section-header">
    <h3><i class="fa fa-list me-2"></i>Product List <small class="text-muted">(with Supplier Info)</small></h3>
</div>
<div class="table-responsive">
<table class="table table-bordered table-striped table-hover" id="productTable">
<thead class="table-dark">
    <tr>
        <th style="width: 8%;">ID</th>
        <th style="width: 18%;">Name</th>
        <th style="width: 12%;">Category</th>
        <th style="width: 10%;">SRP</th>
        <th style="width: 10%;">Price</th>
        <th style="width: 10%;">Stock</th>
        <th style="width: 15%;">Expiration</th>
        <th style="width: 17%;">Supplier</th>
        <th style="width: 10%;">Actions</th>
    </tr>
</thead>
<tbody>
<?php while($row=$products->fetch_assoc()):
    $row_class = "";
    $days_until_exp = strtotime($row['expiration_date']) - strtotime($today);
    
    // ✅ FIXED: Consistent logic matching card queries
    if($row['expiration_date'] < $today) {
        $row_class = "table-danger";
    } elseif(strtotime($row['expiration_date']) <= strtotime($next7)) {
        $row_class = "table-warning";
    } elseif(strtotime($row['expiration_date']) <= strtotime($next30)) {
        $row_class = "table-info";
    }
?>
<tr class="<?php echo $row_class; ?>" data-product='<?php echo json_encode($row); ?>'>
    <td><strong><?php echo $row['id']; ?></strong></td>
    <td><?php echo htmlspecialchars($row['name']); ?></td>
    <td><span class="badge bg-secondary"><?php echo $row['category']; ?></span></td>
    <td>₱<?php echo number_format($row['srp'],2); ?></td>
    <td>₱<?php echo number_format($row['price'],2); ?></td>
    <td>
        <span class="badge <?php echo $row['stock'] < 5 ? 'bg-danger' : 'bg-success'; ?>">
            <?php echo $row['stock']; ?>
        </span>
    </td>
    <td>
        <span class="<?php 
            if($row['expiration_date'] < $today) echo 'text-danger fw-bold';
            elseif(strtotime($row['expiration_date']) <= strtotime($next7)) echo 'text-warning fw-bold';
            elseif(strtotime($row['expiration_date']) <= strtotime($next30)) echo 'text-info fw-bold';
            else echo 'text-success';
        ?>">
            <?php echo date('M j, Y', strtotime($row['expiration_date'])); ?>
            <?php if($row['expiration_date'] < $today): ?>
                <br><small class="text-danger">EXPIRED</small>
            <?php elseif(strtotime($row['expiration_date']) <= strtotime($next7)): ?>
                <br><small class="text-warning"><?php echo max(0, floor($days_until_exp / 86400)); ?> days left</small>
            <?php endif; ?>
        </span>
    </td>
    <td>
        <?php if($row['supplier_name']): ?>
        <div class="supplier-info">
            <strong><?php echo htmlspecialchars($row['supplier_name']); ?></strong><br>
            <small><?php echo htmlspecialchars($row['contact_person']); ?></small><br>
            <small><?php echo htmlspecialchars($row['contact_number']); ?></small>
        </div>
        <?php else: ?>
        <span class="text-muted">No supplier data</span>
        <?php endif; ?>
    </td>
    <td>
        <button class="btn btn-sm btn-warning editBtn me-1">
            <i class="fa fa-edit"></i>
        </button>
        <a href="add_product.php?delete=<?php echo $row['id']; ?>" 
           class="btn btn-danger btn-sm" 
           onclick="return confirm('Delete product? This cannot be undone.')">
            <i class="fa fa-trash"></i>
        </a>
    </td>
</tr>
<?php endwhile; ?>
</tbody>
</table>
</div>

</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
// SIDEBAR TOGGLE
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
};

window.onload = function(){
    if(localStorage.getItem("darkMode") === "true"){
        document.body.classList.add("night");
    }
    updateIcon();
};

// ===================
// EDIT PRODUCT FUNCTIONALITY
// ===================
const form = document.getElementById("productForm");
const submitBtn = document.getElementById("submitBtn");
const cancelEdit = document.getElementById("cancelEdit");

document.querySelectorAll(".editBtn").forEach(btn=>{
    btn.onclick=function(){
        const tr = this.closest("tr");
        const data = JSON.parse(tr.dataset.product);
        
        // Populate form fields
        document.getElementById('productId').value = data.id;
        document.getElementById('name').value = data.name;
        document.getElementById('category').value = data.category;
        document.getElementById('srp_pack').value = data.srp;
        document.getElementById('price_piece').value = data.price;
        document.getElementById('pieces_per_pack').value = data.pieces_per_pack;
        document.getElementById('quantity').value = Math.floor(data.stock / data.pieces_per_pack);
        document.getElementById('expiration').value = data.expiration_date;
        
        // Populate supplier fields if available (for reference)
        if(data.supplier_name) {
            document.getElementById('supplier_name').value = data.supplier_name;
            document.getElementById('contact_person').value = data.contact_person || '';
            document.getElementById('contact_number').value = data.contact_number || '';
            document.getElementById('transmittal_slip').value = '';
        }
        
        // Update button
        submitBtn.name = "update_product";
        submitBtn.innerHTML = '<i class="fa fa-floppy-disk me-1"></i> Update Product';
        cancelEdit.style.display = "inline-block";
        
        // Scroll to top
        window.scrollTo({top: 0, behavior: "smooth"});
    }
});

cancelEdit.onclick = function(){
    form.reset();
    document.getElementById('productId').value = "";
    submitBtn.name = "add_product";
    submitBtn.innerHTML = '<i class="fa fa-floppy-disk me-1"></i> Save Product';
    cancelEdit.style.display = "none";
};
</script>

</body>
</html>