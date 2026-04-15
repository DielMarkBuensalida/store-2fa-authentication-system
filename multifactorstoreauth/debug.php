<?php
include 'db.php';

/* ===== DEBUG START ===== */
$debug = $conn->query("
    SELECT s.product_id, p.name, SUM(s.quantity) as sold
    FROM sales s
    LEFT JOIN products p ON s.product_id = p.id
    GROUP BY s.product_id
");

while($row = $debug->fetch_assoc()){
    echo "Product ID: ".$row['product_id']." | Name: ".$row['name']." | Sold: ".$row['sold']."<br>";
}
/* ===== DEBUG END ===== */


?>