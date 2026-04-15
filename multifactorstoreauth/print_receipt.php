<?php
include 'db.php';
session_start();

// Get transaction number (optional)
$txn = $_GET['txn'] ?? 'N/A';

// Validate session receipt
$receipt = $_SESSION['receipt'] ?? null;

if(!$receipt || empty($receipt['items'])){
    die("No receipt available.");
}

// Ensure all required values exist to prevent NaN
$receipt['total']  = $receipt['total'] ?? 0;
$receipt['cash']   = $receipt['cash'] ?? 0;
$receipt['change'] = $receipt['change'] ?? 0;
$receipt['date']   = $receipt['date'] ?? date('Y-m-d H:i:s');
?>

<!DOCTYPE html>
<html>
<head>
    <title>POS Receipt</title>
    <style>
        body { font-family: monospace; font-size: 12px; }
        .container { width: 280px; margin: auto; padding: 5px; border: 1px solid #000; }
        h2, h4 { text-align: center; margin: 0; }
        hr { border-top: 1px dashed #000; margin: 5px 0; }
        .table { width: 100%; border-collapse: collapse; margin-top: 5px; }
        .table th, .table td { padding: 2px; text-align: left; vertical-align: top; }
        .table th { border-bottom: 1px dashed #000; }
        .table td { border-bottom: 1px dashed #ccc; }
        .right { text-align: right; }
        .center { text-align: center; }
        .small { font-size: 10px; }
    </style>
    <script>
        // Auto-print on load
        window.onload = function(){
            window.print();
        }
    </script>
</head>
<body>
<div class="container">
    <!-- Company Info -->
    <h2>IMS TESTING COMPANY</h2>
    <p class="center small">
        Address: #69 Ang hirap naman street<br>
        Contact: (123) 456-7890<br>
        Email: info@mycompany.com<br>
        TIN: 123-456-789-000
    </p>
    <hr>

    <!-- Transaction Info -->
    <p class="small">Transaction #: <?php echo htmlspecialchars($txn); ?></p>
    <p class="small">Date/Time: <?php echo htmlspecialchars($receipt['date']); ?></p>

    <!-- Items Table -->
    <table class="table">
        <tr>
            <th>Product</th>
            <th class="right">Qty</th>
            <th class="right">Price</th>
            <th class="right">Total</th>
        </tr>
        <?php foreach($receipt['items'] as $item): ?>
        <tr>
            <td><?php echo htmlspecialchars($item['product_name']); ?> 
                <?php if(!empty($item['batch_id'])): ?>(Batch: <?php echo htmlspecialchars($item['batch_id']); ?>)<?php endif; ?>
            </td>
            <td class="right"><?php echo (int)($item['qty'] ?? 0); ?></td>
            <td class="right">₱<?php echo number_format($item['price'] ?? 0,2); ?></td>
            <td class="right">₱<?php echo number_format($item['total'] ?? 0,2); ?></td>
        </tr>
        <?php endforeach; ?>
    </table>
    <hr>

    <!-- Totals -->
    <table class="table">
        <tr>
            <td class="right">Total:</td>
            <td class="right">₱<?php echo number_format($receipt['total'],2); ?></td>
        </tr>
        <tr>
            <td class="right">Cash:</td>
            <td class="right">₱<?php echo number_format($receipt['cash'],2); ?></td>
        </tr>
        <tr>
            <td class="right">Change:</td>
            <td class="right">₱<?php echo number_format($receipt['change'],2); ?></td>
        </tr>
    </table>
    <hr>

    <p class="center">THANK YOU FOR YOUR PURCHASE!</p>
    <p class="center small">*** POS SYSTEM RECEIPT ***</p>
</div>
</body>
</html>