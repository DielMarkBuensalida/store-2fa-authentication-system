<?php
session_start();
include 'db.php';
include 'config.php';
include 'otp_mailer.php';

$username = $_POST['username'];
$password = $_POST['password'];
$email = trim($_POST['email'] ?? '');
$ip = $_SERVER['REMOTE_ADDR'];

// Fetch user by username only (role-agnostic)
$stmt = $conn->prepare("SELECT * FROM users WHERE username=?");
$stmt->bind_param("s", $username);
$stmt->execute();
$result = $stmt->get_result();

if($result->num_rows === 1){

    $user = $result->fetch_assoc();

    // AUTO UNLOCK AFTER 30 MINUTES
    if($user['failed_attempts'] >= 5){
        if($user['lock_time'] && strtotime($user['lock_time']) < strtotime("-30 minutes")){
            $conn->query("UPDATE users SET failed_attempts=0, lock_time=NULL WHERE id=".$user['id']);
        } else {
            $conn->query("INSERT INTO login_logs(user_id,username,ip_address,status)
            VALUES(".$user['id'].",'$username','$ip','LOCKED')");
            
            header("Location: index.php?error=Account locked. Try again later.");
            exit;
        }
    }

    if (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        header("Location: index.php?error=Invalid email address. Please enter a valid email.");
        exit;
    }

    if(password_verify($password, $user['password'])){
        $conn->query("UPDATE users SET failed_attempts=0, lock_time=NULL WHERE id=".$user['id']);

        if (!empty($email)) {
            $updateEmail = $conn->prepare("UPDATE users SET email=? WHERE id=?");
            $updateEmail->bind_param("si", $email, $user['id']);
            $updateEmail->execute();
            $user['email'] = $email;
        }

        // SESSION SECURITY
        session_regenerate_id(true);

        // Generate 6-digit OTP
        $otp = str_pad((string) mt_rand(0, 999999), 6, '0', STR_PAD_LEFT);
        $expiry = date("Y-m-d H:i:s", strtotime("+5 minutes"));

        $otpUpdate = $conn->prepare("UPDATE users SET otp_code=?, otp_expiry=? WHERE id=?");
        $otpUpdate->bind_param("ssi", $otp, $expiry, $user['id']);

        if (!$otpUpdate->execute()) {
            header("Location: index.php?error=Unable to generate OTP right now.");
            exit;
        }

        [$otpSent, $otpMessage] = sendOtpEmail($user['email'], $user['username'], $otp);

        if (!$otpSent) {
            $clearOtp = $conn->prepare("UPDATE users SET otp_code=NULL, otp_expiry=NULL WHERE id=?");
            $clearOtp->bind_param("i", $user['id']);
            $clearOtp->execute();
            header("Location: index.php?error=" . urlencode($otpMessage));
            exit;
        }

        $_SESSION['pending_user'] = $user['id'];
        $_SESSION['pending_role'] = $user['role']; // now works for both admin & staff
        $_SESSION['otp_attempts'] = 0;

        $conn->query("INSERT INTO login_logs(user_id,username,ip_address,status)
            VALUES(".$user['id'].",'$username','$ip','PASSWORD_OK')");

        header("Location: otp.php");
        exit;

    } else {
        // Increment failed attempts
        $conn->query("UPDATE users SET failed_attempts=failed_attempts+1, lock_time=NOW() WHERE id=".$user['id']);

        $conn->query("INSERT INTO login_logs(user_id,username,ip_address,status)
            VALUES(".$user['id'].",'$username','$ip','WRONG_PASSWORD')");

        header("Location: index.php?error=Invalid username or password.");
        exit;
    }

} else {
    // User not found
    $conn->query("INSERT INTO login_logs(user_id,username,ip_address,status)
        VALUES(NULL,'$username','$ip','USER_NOT_FOUND')");

    header("Location: index.php?error=Invalid username or password.");
    exit;
}
?>