<?php
session_start();
$timeout = 600; // 10 minutes

if(isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity']) > $timeout){
    session_unset();
    session_destroy();
    die("Session expired. Please login again.");
}
$_SESSION['last_activity'] = time();
?>
