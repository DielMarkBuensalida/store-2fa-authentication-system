<?php
include 'db.php';

// ✅ IMPORTANT: set timezone
date_default_timezone_set('Asia/Manila');

$query = $conn->query("
    SELECT SUM(total) AS today_sales
    FROM sales
    WHERE DATE(created_at) = CURDATE()
");

$row = $query->fetch_assoc();
$total = $row['today_sales'] ?? 0;
?>

<h5>Sales Today</h5>
<h3>₱<?php echo number_format($total,2); ?></h3>