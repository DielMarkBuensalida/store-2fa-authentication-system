<?php
session_start();

/* Clear the cart */
unset($_SESSION['cart']);

/* Redirect to dashboard */
header("Location: admin_dashboard.php");
exit();
?>