<?php
session_start();
include 'db.php';

if(!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin'){
    die("Access denied.");
}

if(isset($_POST['update_batch'])){
    $batch_id = $_POST['batch_id'];
    $quantity = $_POST['quantity'];
    $expiration_date = $_POST['expiration_date'];
    $supplier_name = trim($_POST['supplier_name']);
    $contact_person = trim($_POST['contact_person']);
    $contact_number = trim($_POST['contact_number']);
    $transmittal_slip = trim($_POST['transmittal_slip']);

    // Get the old batch quantity
    $stmt = $conn->prepare("SELECT product_id, quantity FROM product_batches WHERE id=? LIMIT 1");
    $stmt->bind_param("i", $batch_id);
    $stmt->execute();
    $res = $stmt->get_result()->fetch_assoc();
    $product_id = $res['product_id'];
    $old_quantity = $res['quantity'];

    // Update batch
    $stmt = $conn->prepare("UPDATE product_batches SET quantity=?, expiration_date=?, supplier_name=?, contact_person=?, contact_number=?, transmittal_slip=? WHERE id=?");
    $stmt->bind_param("isssssi", $quantity, $expiration_date, $supplier_name, $contact_person, $contact_number, $transmittal_slip, $batch_id);
    $stmt->execute();

    // Update total product stock
    $stmt = $conn->prepare("SELECT SUM(quantity) AS total_stock FROM product_batches WHERE product_id=?");
    $stmt->bind_param("i", $product_id);
    $stmt->execute();
    $total_stock = $stmt->get_result()->fetch_assoc()['total_stock'];

    $stmt = $conn->prepare("UPDATE products SET stock=? WHERE id=?");
    $stmt->bind_param("ii", $total_stock, $product_id);
    $stmt->execute();

    header("Location:add_product.php");
    exit();
}
?>