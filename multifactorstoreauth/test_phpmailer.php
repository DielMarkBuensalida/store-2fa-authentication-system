<?php
// Test 1: Composer
if (file_exists('vendor/autoload.php')) {
    echo "✅ Composer PHPMailer: FOUND<br>";
    require 'vendor/autoload.php';
    $mail = new PHPMailer\PHPMailer\PHPMailer();
    echo "✅ Composer works!<br>";
} else {
    echo "❌ Composer: NOT FOUND<br>";
}

// Test 2: Manual
if (file_exists('PHPMailer/src/PHPMailer.php')) {
    echo "✅ Manual PHPMailer: FOUND<br>";
    require 'PHPMailer/src/Exception.php';
    require 'PHPMailer/src/PHPMailer.php';
    require 'PHPMailer/src/SMTP.php';
    $mail = new PHPMailer\PHPMailer\PHPMailer();
    echo "✅ Manual works!<br>";
} else {
    echo "❌ Manual: NOT FOUND<br>";
}
?>