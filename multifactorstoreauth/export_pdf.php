<?php
require('fpdf/fpdf.php');
include 'db.php';

$pdf = new FPDF();
$pdf->AddPage();
$pdf->SetFont('Arial','B',16);
$pdf->Cell(40,10,'Sales Report');

// Example: Daily Sales
$result = $conn->query("SELECT SUM(total) as total FROM transactions WHERE DATE(created_at)=CURDATE()");
$data = $result->fetch_assoc();
$pdf->Ln(20);
$pdf->Cell(40,10,'Daily Sales: ₱'.$data['total']);

$pdf->Output();
?>
