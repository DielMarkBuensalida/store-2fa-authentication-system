<?php
include 'db.php';

// TOTAL SALES TODAY
$res = $conn->query("
    SELECT SUM(total) AS total 
    FROM sales 
    WHERE DATE(created_at) = CURDATE()
    AND status = 'completed'
");
$row = $res->fetch_assoc();
$salesToday = $row['total'] ?? 0;

// TOP PRODUCT TODAY
$top = $conn->query("
    SELECT p.name, SUM(s.quantity) as sold
    FROM sales s
    JOIN products p ON s.product_id = p.id
    WHERE DATE(s.created_at) = CURDATE()
    AND s.status = 'completed'
    GROUP BY s.product_id
    ORDER BY sold DESC
    LIMIT 1
")->fetch_assoc();

$topProduct = $top ? $top['name'] : 'None';

// ✅ RETURN CLEAN JSON ONLY
echo json_encode([
    'salesToday' => $salesToday,
    'topProduct' => $topProduct
]);