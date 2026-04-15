<?php
session_start();
if($_SESSION['role'] !== 'admin'){ die("Access denied."); }
include 'db.php';

// Fetch staff list
$staff_list = $conn->query("SELECT id, username FROM users WHERE role='staff'");
?>
<!DOCTYPE html>
<html>
<head>
    <title>Admin Reports</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
</head>
<body class="bg-light">
<div class="container mt-4">
    <h2>Admin Reports</h2>
    <div class="alert alert-info">Export sales data by staff or all sales.</div>

    <!-- Export All Sales -->
    <div class="mb-3">
        <h5>Export All Sales</h5>
        <a href="export_sales_admin.php?preset=today" class="btn btn-primary">Export Today</a>
        <a href="export_sales_admin.php?preset=week" class="btn btn-info">Export This Week</a>
        <a href="export_sales_admin.php?preset=month" class="btn btn-warning">Export This Month</a>
    </div>

    <!-- Export By Staff with Date Range -->
    <div class="mb-3">
        <h5>Export Sales By Staff (Custom Date Range)</h5>
        <form method="GET" action="export_sales_by_staff.php" class="row g-3">
            <div class="col-md-4">
                <label>Select Staff</label>
                <select name="staff_id" class="form-control" required>
                    <option value="">Choose Staff</option>
                    <?php while($staff = $staff_list->fetch_assoc()): ?>
                        <option value="<?php echo $staff['id']; ?>">
                            <?php echo $staff['username']; ?> (ID: <?php echo $staff['id']; ?>)
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label>Start Date</label>
                <input type="date" name="start_date" class="form-control" required>
            </div>
            <div class="col-md-3">
                <label>End Date</label>
                <input type="date" name="end_date" class="form-control" required>
            </div>
            <div class="col-md-2 d-flex align-items-end">
                <button type="submit" class="btn btn-success w-100">Download CSV</button>
            </div>
        </form>
    </div>

    <!-- Back Button -->
    <a href="admin_dashboard.php" class="btn btn-secondary mt-3">⬅ Back to Admin Dashboard</a>
</div>
</body>
</html>
