<?php
session_start();
include 'db.php';

if(!isset($_SESSION['role'])) die("Access denied");

// ✅ Get total sales today
$res = $conn->query("
    SELECT SUM(total) AS today_sales 
    FROM sales 
    WHERE DATE(created_at) = CURDATE()
    AND status = 'completed'
");

$row = $res->fetch_assoc();
$todaySales = $row['today_sales'] ?? 0;

// ✅ Return JSON
echo json_encode([
    'today_sales' => number_format($todaySales, 2)
]);