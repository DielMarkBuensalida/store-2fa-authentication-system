<?php
session_start();
if($_SESSION['role'] !== 'admin'){ die("Access denied."); }
include 'db.php';

$staff_id   = $_GET['staff_id'] ?? null;
$start_date = $_GET['start_date'] ?? null;
$end_date   = $_GET['end_date'] ?? null;

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename=sales_report_staff_'.$staff_id.'.csv');

$output = fopen('php://output', 'w');
fputcsv($output, ['Date','Product','Category','Quantity','Price','Total','Cash','Change Due','Staff ID']);

$query = "SELECT s.created_at, p.name, s.category, s.quantity, s.price, s.total, s.cash, s.change_due, s.staff_id
          FROM sales s 
          JOIN products p ON s.product_id=p.id
          WHERE s.staff_id=?";

if ($start_date && $end_date) {
    $query .= " AND DATE(s.created_at) BETWEEN ? AND ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("iss", $staff_id, $start_date, $end_date);
} else {
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $staff_id);
}

$stmt->execute();
$result = $stmt->get_result();

$total_qty = 0;
$total_sales = 0;

while($row = $result->fetch_assoc()){
    fputcsv($output, $row);
    $total_qty += $row['quantity'];
    $total_sales += $row['total'];
}

fputcsv($output, []);
fputcsv($output, ['TOTAL','','',$total_qty,'',$total_sales,'','',$staff_id]);

fclose($output);
exit;
?>
