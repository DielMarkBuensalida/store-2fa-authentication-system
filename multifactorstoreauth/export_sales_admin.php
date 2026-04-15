<?php
session_start();
if($_SESSION['role'] !== 'admin'){ die("Access denied."); }
include 'db.php';

$preset = $_GET['preset'] ?? null;

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename=sales_report_admin.csv');

$output = fopen('php://output', 'w');
fputcsv($output, ['Date','Product','Category','Quantity','Price','Total','Cash','Change Due','Staff ID']);

$query = "SELECT s.created_at, p.name, s.category, s.quantity, s.price, s.total, s.cash, s.change_due, s.staff_id
          FROM sales s 
          JOIN products p ON s.product_id=p.id";

if ($preset === 'today') {
    $query .= " WHERE DATE(s.created_at) = CURDATE()";
} elseif ($preset === 'week') {
    $query .= " WHERE YEARWEEK(s.created_at, 1) = YEARWEEK(CURDATE(), 1)";
} elseif ($preset === 'month') {
    $query .= " WHERE YEAR(s.created_at) = YEAR(CURDATE()) AND MONTH(s.created_at) = MONTH(CURDATE())";
}

$result = $conn->query($query);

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
