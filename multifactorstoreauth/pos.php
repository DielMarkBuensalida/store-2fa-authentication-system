<?php
session_start();
if($_SESSION['role'] !== 'staff'){ die("Access denied."); }
include 'db.php';

header('Content-Type: text/plain');

if($_SERVER['REQUEST_METHOD'] === 'POST'){
    $items = $_POST['items'] ?? [];
    $cash = floatval($_POST['cash']);
    $staff_id = $_SESSION['user_id'];

    if(empty($items)){
        echo "Cart is empty!";
        exit;
    }

    $totalSale = 0;
    foreach($items as $i){
        $totalSale += $i['price'] * $i['quantity'];
    }

    if($cash < $totalSale){
        echo "Insufficient cash!";
        exit;
    }

    // Begin transaction
    $conn->begin_transaction();

    try{
        foreach($items as $i){
            // Fetch stock
            $stmt = $conn->prepare("SELECT stock FROM products WHERE id=?");
            $stmt->bind_param("i", $i['product_id']);
            $stmt->execute();
            $stock = $stmt->get_result()->fetch_assoc()['stock'];

            if($i['quantity'] > $stock){
                throw new Exception("Not enough stock for ".$i['name']);
            }

            // Insert sale
            $stmt = $conn->prepare("INSERT INTO sales 
                (product_id, category, quantity, price, total, cash, change_due, created_at, staff_id) 
                VALUES (?, ?, ?, ?, ?, ?, ?, NOW(), ?)");
            $change = $cash - $totalSale; // total change for entire sale
            $stmt->bind_param("isididdi", 
                $i['product_id'], $i['category'], $i['quantity'], $i['price'], $i['price']*$i['quantity'], 
                $cash, $change, $staff_id
            );
            $stmt->execute();

            // Update stock
            $stmt = $conn->prepare("UPDATE products SET stock = stock - ? WHERE id=?");
            $stmt->bind_param("ii", $i['quantity'], $i['product_id']);
            $stmt->execute();
        }

        $conn->commit();
        echo "Sale recorded! Total: ₱".number_format($totalSale,2)." | Change: ₱".number_format($cash - $totalSale,2);
    } catch(Exception $e){
        $conn->rollback();
        echo "Error: ".$e->getMessage();
    }
}