<?php
session_start();
if($_SESSION['role'] !== 'staff'){ die("Access denied."); }
include 'db.php';

$preset = $_GET['preset'] ?? null;
$staff_id = $_SESSION['user_id'];

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename=sales_report.csv');

$output = fopen('php://output', 'w');
fputcsv($output, ['Date','Product','Category','Quantity','Price','Total','Cash','Change Due']);

$query = "SELECT s.created_at, p.name, s.category, s.quantity, s.price, s.total, s.cash, s.change_due
          FROM sales s 
          JOIN products p ON s.product_id=p.id
          WHERE s.staff_id=?";

if ($preset === 'today') {
    $query .= " AND DATE(s.created_at) = CURDATE()";
}

$stmt = $conn->prepare($query);
$stmt->bind_param("i", $staff_id);
$stmt->execute();
$result = $stmt->get_result();

$total_qty = 0;
$total_sales = 0;

while($row = $result->fetch_assoc()){
    fputcsv($output, $row);
    $total_qty += $row['quantity'];
    $total_sales += $row['total'];
}

// ✅ Add summary row at the bottom
fputcsv($output, []);
fputcsv($output, ['TOTAL','','',$total_qty,'',$total_sales,'','']);

fclose($output);
exit;
?>
