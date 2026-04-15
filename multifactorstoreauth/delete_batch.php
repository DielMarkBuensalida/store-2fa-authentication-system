<?php
session_start();
include 'db.php';

if(!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin'){
    die("Access denied.");
}

if(isset($_GET['id'])){
    $batch_id = intval($_GET['id']);

    // Get product ID before deleting
    $stmt = $conn->prepare("SELECT product_id FROM product_batches WHERE id=? LIMIT 1");
    $stmt->bind_param("i", $batch_id);
    $stmt->execute();
    $product_id = $stmt->get_result()->fetch_assoc()['product_id'];

    // Delete batch
    $stmt = $conn->prepare("DELETE FROM product_batches WHERE id=?");
    $stmt->bind_param("i", $batch_id);
    $stmt->execute();

    // Update total product stock
    $stmt = $conn->prepare("SELECT SUM(quantity) AS total_stock FROM product_batches WHERE product_id=?");
    $stmt->bind_param("i", $product_id);
    $stmt->execute();
    $total_stock = $stmt->get_result()->fetch_assoc()['total_stock'] ?? 0;

    $stmt = $conn->prepare("UPDATE products SET stock=? WHERE id=?");
    $stmt->bind_param("ii", $total_stock, $product_id);
    $stmt->execute();

    header("Location:add_product.php");
    exit();
}
?>