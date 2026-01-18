<?php
// Ensure no output before PDF generation
ob_start();

require 'vendor/autoload.php';
require_once 'config/database.php';

class PDF extends FPDF {
    // Gradient background
    function GradientBackground($r1, $g1, $b1, $r2, $g2, $b2) {
        $this->SetFillColor($r1, $g1, $b1);
        $this->Rect(0, 0, $this->w, $this->h, 'F');
    }

    // Header
    function Header() {
        // Gradient background
        $this->GradientBackground(240, 240, 240, 255, 255, 255);
        
        // Company Info
        $this->SetFont('Arial', 'B', 16);
        $this->SetTextColor(0, 0, 0);
        $this->Cell(0, 10, 'TechStore', 0, 1, 'C');
        $this->SetFont('Arial', '', 10);
        $this->Cell(0, 5, '123 Tech Street', 0, 1, 'C');
        $this->Cell(0, 5, 'Silicon Valley, CA 94025', 0, 1, 'C');
        $this->Cell(0, 5, 'Phone: (123) 456-7890', 0, 1, 'C');
        $this->Ln(10);
    }

    // Footer
    function Footer() {
        $this->SetY(-15);
        $this->SetFont('Arial', 'I', 8);
        $this->SetTextColor(128, 128, 128);
        $this->Cell(0, 10, 'Page ' . $this->PageNo() . '/{nb}', 0, 0, 'C');
    }
}

if (isset($_GET['order_id'])) {
    $order_id = $_GET['order_id'];
    
    // Get order details
    $stmt = $pdo->prepare("
        SELECT o.*, u.username, u.email,
               i.invoice_number, i.subtotal, i.tax, i.shipping_fee, i.total_amount
        FROM orders o 
        JOIN users u ON o.user_id = u.id
        LEFT JOIN invoices i ON o.id = i.order_id
        WHERE o.id = ?
    ");
    $stmt->execute([$order_id]);
    $order = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$order) {
        header('Location: orders.php');
        exit();
    }

    // Decode shipping address from JSON with null check
    $shipping_address = json_decode($order['shipping_address'] ?? '{}', true) ?? [];

    // Get order items and calculate totals
    $stmt = $pdo->prepare("
        SELECT oi.*, p.name, p.price, b.name as brand_name
        FROM order_items oi
        JOIN products p ON oi.product_id = p.id
        JOIN brands b ON p.brand_id = b.id
        WHERE oi.order_id = ?
    ");
    $stmt->execute([$order_id]);
    $items = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Calculate totals if not available in invoice
    $subtotal = 0;
    foreach ($items as $item) {
        $subtotal += $item['price'] * $item['quantity'];
    }

    // Use invoice totals if available, otherwise calculate
    $order['subtotal'] = $order['subtotal'] ?? $subtotal;
    $order['tax'] = $order['tax'] ?? ($subtotal * 0.10); // 10% tax
    $order['shipping_fee'] = $order['shipping_fee'] ?? 0;
    $order['total_amount'] = $order['total_amount'] ?? ($order['subtotal'] + $order['tax'] + $order['shipping_fee']);

    // Create PDF
    $pdf = new PDF();
    $pdf->AliasNbPages();
    $pdf->AddPage();
    
    // Invoice Title
    $pdf->SetFont('Arial', 'B', 20);
    $pdf->Cell(0, 10, 'INVOICE', 0, 1, 'C');
    $pdf->Ln(10);

    // Invoice Number and Date
    $pdf->SetFont('Arial', '', 12);
    $pdf->Cell(0, 10, 'Invoice #: ' . $order['invoice_number'], 0, 1);
    $pdf->Cell(0, 10, 'Date: ' . date('F d, Y', strtotime($order['created_at'])), 0, 1);
    $pdf->Ln(10);

    // Billing Information
    $pdf->SetFont('Arial', 'B', 12);
    $pdf->Cell(0, 10, 'Bill To:', 0, 1);
    $pdf->SetFont('Arial', '', 12);
    
    // Safely access shipping address fields with null checks
    $name = ($shipping_address['first_name'] ?? '') . ' ' . ($shipping_address['last_name'] ?? '');
    $pdf->Cell(0, 5, trim($name) ?: 'N/A', 0, 1);
    $pdf->Cell(0, 5, $order['email'] ?? 'N/A', 0, 1);
    $pdf->Cell(0, 5, $shipping_address['address_line1'] ?? 'N/A', 0, 1);
    if (!empty($shipping_address['address_line2'])) {
        $pdf->Cell(0, 5, $shipping_address['address_line2'], 0, 1);
    }
    $address = ($shipping_address['city'] ?? '') . ', ' . 
               ($shipping_address['state'] ?? '') . ' ' . 
               ($shipping_address['postal_code'] ?? '');
    $pdf->Cell(0, 5, trim($address, ', ') ?: 'N/A', 0, 1);
    $pdf->Cell(0, 5, $shipping_address['country'] ?? 'N/A', 0, 1);
    if (!empty($shipping_address['phone'])) {
        $pdf->Cell(0, 5, 'Phone: ' . $shipping_address['phone'], 0, 1);
    }
    $pdf->Ln(10);

    // Items Table
    $pdf->SetFont('Arial', 'B', 12);
    $pdf->Cell(80, 10, 'Product', 1, 0, 'C');
    $pdf->Cell(30, 10, 'Brand', 1, 0, 'C');
    $pdf->Cell(30, 10, 'Quantity', 1, 0, 'C');
    $pdf->Cell(30, 10, 'Price', 1, 0, 'C');
    $pdf->Cell(20, 10, 'Total', 1, 1, 'C');

    $pdf->SetFont('Arial', '', 12);
    foreach ($items as $item) {
        $pdf->Cell(80, 10, $item['name'], 1, 0, 'L');
        $pdf->Cell(30, 10, $item['brand_name'], 1, 0, 'C');
        $pdf->Cell(30, 10, $item['quantity'], 1, 0, 'C');
        $pdf->Cell(30, 10, '$' . number_format($item['price'], 2), 1, 0, 'C');
        $pdf->Cell(20, 10, '$' . number_format($item['price'] * $item['quantity'], 2), 1, 1, 'C');
    }

    // Summary
    $pdf->Ln(10);
    $pdf->SetFont('Arial', 'B', 12);
    $pdf->Cell(140, 10, 'Subtotal:', 0, 0, 'R');
    $pdf->Cell(50, 10, '$' . number_format($order['subtotal'], 2), 0, 1, 'R');
    
    $pdf->Cell(140, 10, 'Tax (10%):', 0, 0, 'R');
    $pdf->Cell(50, 10, '$' . number_format($order['tax'], 2), 0, 1, 'R');
    
    $pdf->Cell(140, 10, 'Shipping:', 0, 0, 'R');
    $pdf->Cell(50, 10, '$' . number_format($order['shipping_fee'], 2), 0, 1, 'R');
    
    $pdf->SetFont('Arial', 'B', 14);
    $pdf->Cell(140, 10, 'Total:', 0, 0, 'R');
    $pdf->Cell(50, 10, '$' . number_format($order['total_amount'], 2), 0, 1, 'R');

    // Clear any previous output
    ob_end_clean();
    
    // Output the PDF
    $pdf->Output('I', 'Invoice_' . ($order['invoice_number'] ?? 'INV-' . str_pad($order_id, 6, '0', STR_PAD_LEFT)) . '.pdf');
} else {
    header('Location: orders.php');
    exit();
} 