<?php
session_start();

$subtotal=0;
foreach($_SESSION['cart'] as $item){
    $subtotal += $item['price']*$item['qty'];
}

$discount_type = $_GET['discount_type'] ?? "";
$vat_type = $_GET['vat_type'] ?? "";
$cash = floatval($_GET['cash'] ?? 0);

$discount = 0;
if($discount_type=="senior" || $discount_type=="pwd"){
    $discount = $subtotal * 0.20;
}

$vat = 0;
if($vat_type=="add"){
    $vat = ($subtotal - $discount) * 0.12;
}

$total = $subtotal - $discount + $vat;
$change = $cash - $total;

echo '<table class="table">';
echo '<tr><th>Item</th><th>Qty</th><th>Total</th><th></th></tr>';

foreach($_SESSION['cart'] as $i=>$item){
    $item_total = $item['price']*$item['qty'];
    echo "<tr>
    <td>{$item['name']}</td>
    <td>
        <a href='?dec={$i}&ajax=1'>-</a> {$item['qty']} <a href='?inc={$i}&ajax=1'>+</a>
    </td>
    <td>{$item_total}</td>
    <td><a href='?remove={$i}&ajax=1'>X</a></td>
    </tr>";
}

echo '</table>';
echo "<p>Subtotal: ₱{$subtotal} | Discount: ₱{$discount} | VAT: ₱{$vat} | Total: ₱{$total}</p>";
echo "<p>Cash: ₱{$cash} | Change: ₱{$change}</p>";