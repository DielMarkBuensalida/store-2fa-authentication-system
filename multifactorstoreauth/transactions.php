<?php
session_start();
if($_SESSION['role'] !== 'staff'){ die("Access denied."); }
include 'db.php';
?>
<!DOCTYPE html>
<html>
<head>
    <title>Transactions</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
</head>
<body class="bg-light">
<div class="container mt-4">
    <h2>Transaction History</h2>
    <a href="staff_dashboard.php" class="btn btn-secondary mb-3">⬅ Back</a>
    <table class="table table-bordered table-striped">
        <thead>
            <tr>
                <th>Date</th>
                <th>Product</th>
                <th>Category</th>
                <th>Qty</th>
                <th>Price</th>
                <th>Total</th>
                <th>Cash</th>
                <th>Change</th>
                <th>Staff</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $transactions = $conn->query("
                SELECT s.*, u.username 
                FROM sales s 
                JOIN users u ON s.staff_id = u.id 
                ORDER BY s.created_at DESC
            ");
            while($t = $transactions->fetch_assoc()):
            ?>
                <tr>
                    <td><?= $t['created_at'] ?></td>
                    <td><?= htmlspecialchars($t['product_id']) ?></td>
                    <td><?= htmlspecialchars($t['category']) ?></td>
                    <td><?= $t['quantity'] ?></td>
                    <td>₱<?= number_format($t['price'],2) ?></td>
                    <td>₱<?= number_format($t['total'],2) ?></td>
                    <td>₱<?= number_format($t['cash'],2) ?></td>
                    <td>₱<?= number_format($t['change_due'],2) ?></td>
                    <td><?= htmlspecialchars($t['username']) ?></td>
                </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</div>
</body>
</html>