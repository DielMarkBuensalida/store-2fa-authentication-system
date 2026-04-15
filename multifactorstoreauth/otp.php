<?php
session_start();
include 'db.php';

if(!isset($_SESSION['pending_user'])){
    header("Location: index.php");
    exit;
}

$debugOtp = '';
if (isset($_SESSION['otp_debug_code'])) {
    $debugOtp = $_SESSION['otp_debug_code'];
    unset($_SESSION['otp_debug_code']);
}

$message = "";

if($_SERVER['REQUEST_METHOD'] === 'POST'){

    $otp_input = trim($_POST['otp'] ?? '');
    $user_id = $_SESSION['pending_user'];

    // Get OTP info from database
    $stmt = $conn->prepare("SELECT otp_code, otp_expiry, role, username FROM users WHERE id=?");
    $stmt->bind_param("i",$user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();

    if(!$user){
        die("User not found.");
    }

    $ip = $_SERVER['REMOTE_ADDR'];

    if(empty($user['otp_code']) || empty($user['otp_expiry']) || strtotime($user['otp_expiry']) < time()){
        $message = "OTP expired. Please login again.";
        session_destroy();
    } elseif (!preg_match('/^\d{6}$/', $otp_input)) {
        $message = "OTP must be a 6-digit code.";
    } else {
        $_SESSION['otp_attempts'] = $_SESSION['otp_attempts'] ?? 0;

        if($_SESSION['otp_attempts'] >= 5){
            $message = "Too many OTP attempts. Please login again.";
            session_destroy();
        } elseif($otp_input === $user['otp_code']){

            // CREATE REAL LOGIN SESSION
            $_SESSION['user_id'] = $_SESSION['pending_user'];
            $_SESSION['role'] = $_SESSION['pending_role'];

            $clearOtp = $conn->prepare("UPDATE users SET otp_code=NULL, otp_expiry=NULL WHERE id=?");
            $clearOtp->bind_param("i", $user_id);
            $clearOtp->execute();

            // Remove temporary session
            unset($_SESSION['pending_user']);
            unset($_SESSION['pending_role']);
            unset($_SESSION['otp_attempts']);

            // Log success
            $status = "LOGIN_SUCCESS";
            $log = $conn->prepare("INSERT INTO login_logs(user_id,username,ip_address,status) VALUES(?,?,?,?)");
            $log->bind_param("isss",$user_id,$user['username'],$ip,$status);
            $log->execute();

            // Redirect based on role
            if($_SESSION['role'] === "admin"){
                header("Location: admin_dashboard.php");
            } else {
                header("Location: staff_dashboard.php");
            }

            exit;
        } else {

            $_SESSION['otp_attempts']++;

            // Log failed OTP
            $status = "OTP_FAILED";
            $log = $conn->prepare("INSERT INTO login_logs(user_id,username,ip_address,status) VALUES(?,?,?,?)");
            $log->bind_param("isss",$user_id,$user['username'],$ip,$status);
            $log->execute();

            $message = "Invalid OTP. Attempt ".$_SESSION['otp_attempts']." of 5.";
        }
    }

}
?>

<!DOCTYPE html>
<html>
<head>
<title>OTP Verification</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
body{
    background:#f4f6f9;
    display:flex;
    justify-content:center;
    align-items:center;
    height:100vh;
}
.card{
    width:400px;
    border:none;
    border-radius:10px;
    box-shadow:0 5px 15px rgba(0,0,0,0.1);
}
</style>
</head>

<body>

<div class="card">
<div class="card-body">

<h4 class="text-center mb-3">OTP Verification</h4>

<?php if($message): ?>
<div class="alert alert-danger"><?= htmlspecialchars($message) ?></div>
<?php endif; ?>

<?php if (!empty($debugOtp)): ?>
<div class="alert alert-warning">
    <strong>Debug OTP:</strong> <?= htmlspecialchars($debugOtp) ?>
    <br>
    This is shown because OTP email delivery is disabled or failed.
</div>
<?php endif; ?>

<form method="POST">

<div class="mb-3">
<label class="form-label">Enter OTP</label>
<input type="text" name="otp" class="form-control" required maxlength="6">
</div>

<button type="submit" class="btn btn-primary w-100">
Verify OTP
</button>

</form>

</div>
</div>

</body>
</html>