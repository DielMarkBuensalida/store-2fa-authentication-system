<?php
include 'db.php';

header("Content-Type: application/vnd.ms-excel");
header("Content-Disposition: attachment; filename=report.xls");

echo "Product\tQuantity\tSales\n";

$result = $conn->query("SELECT p.name, SUM(t.quantity) as qty, SUM(t.total) as sales
                        FROM transactions t
                        JOIN products p ON t.product_id = p.product_id
                        GROUP BY p.name");

while($row = $result->fetch_assoc()){
    echo $row['name']."\t".$row['qty']."\t".$row['sales']."\n";
}
?>
