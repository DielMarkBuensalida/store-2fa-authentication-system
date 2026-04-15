<?php
include 'db.php';

$product_id = $_GET['product_id'];

$stmt = $conn->prepare("
    SELECT id, expiration_date, supplier_name 
    FROM product_batches 
    WHERE product_id = ? AND quantity > 0
    ORDER BY expiration_date ASC
");
$stmt->bind_param("i",$product_id);
$stmt->execute();
$result = $stmt->get_result();

$batches = [];

while($row = $result->fetch_assoc()){
    $batches[] = $row;
}

echo json_encode($batches);