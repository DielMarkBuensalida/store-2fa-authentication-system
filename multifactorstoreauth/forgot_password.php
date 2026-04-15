<?php
include 'db.php';

if($_SERVER['REQUEST_METHOD'] == 'POST'){
    $username = $_POST['username'];

    $stmt = $conn->prepare("SELECT * FROM users WHERE username=?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();

    if($result->num_rows === 1){
        $user = $result->fetch_assoc();

        // Generate reset token
        $token = bin2hex(random_bytes(16));
        $expiry = date("Y-m-d H:i:s", strtotime("+15 minutes"));

        $conn->query("UPDATE users SET otp_code='$token', otp_expiry='$expiry' WHERE id=".$user['id']);

        // Normally send via email/SMS. For demo, display token.
        echo "Password reset token: ".$token."<br>Ask admin to approve reset.";
    } else {
        echo "User not found.";
    }
}
?>

<form method="POST">
    <label>Enter Username:</label>
    <input type="text" name="username" required>
    <button type="submit">Request Reset</button>
</form>
