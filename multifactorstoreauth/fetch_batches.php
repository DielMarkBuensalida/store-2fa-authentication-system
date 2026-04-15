    <?php
include 'db.php';
$product_id = intval($_GET['product_id']);
$batches = [];

if($product_id){
    $res = $conn->query("SELECT * FROM product_batches WHERE product_id = $product_id ORDER BY expiration_date ASC");
    while($row = $res->fetch_assoc()){
        $batches[] = $row;
    }
}

header('Content-Type: application/json');
echo json_encode($batches);