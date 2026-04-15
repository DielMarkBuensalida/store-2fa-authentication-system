<?php
include 'db.php';

if(isset($_POST['user_id'])){
    $user_id = $_POST['user_id'];

    $stmt = $conn->prepare("UPDATE users SET is_archived=0 WHERE id=?");
    $stmt->bind_param("i", $user_id);

    if($stmt->execute()){
        echo "success";
    } else {
        echo "error";
    }
}
?>