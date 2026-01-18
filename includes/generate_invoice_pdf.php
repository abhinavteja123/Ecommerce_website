<?php

function generateInvoicePDF($invoice_data, $output_path) {
    try {
        // Create HTML content with print-friendly styles
        $html = '
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset="UTF-8">
            <title>Invoice #' . $invoice_data['invoice_number'] . '</title>
            <style>
                @media print {
                    body { 
                        -webkit-print-color-adjust: exact;
                        print-color-adjust: exact;
                    }
                }
                body { 
                    font-family: Arial, sans-serif; 
                    margin: 40px;
                    line-height: 1.6;
                }
                .header { 
                    text-align: left; 
                    margin-bottom: 30px;
                    border-bottom: 2px solid #eee;
                    padding-bottom: 20px;
                }
                .company-name { 
                    font-size: 24px; 
                    font-weight: bold;
                    color: #0071e3;
                }
                .invoice-details { 
                    text-align: right; 
                    margin-bottom: 30px;
                    float: right;
                    margin-top: -120px;
                }
                .invoice-details h1 {
                    color: #0071e3;
                    margin: 0 0 10px 0;
                }
                .billing-info { 
                    margin-bottom: 30px;
                    clear: both;
                }
                .billing-info h3 {
                    color: #0071e3;
                    margin-bottom: 10px;
                }
                table { 
                    width: 100%; 
                    border-collapse: collapse; 
                    margin-bottom: 30px;
                }
                th { 
                    padding: 12px 10px;
                    text-align: left;
                    background-color: #f8f9fa;
                    border-bottom: 2px solid #0071e3;
                    color: #0071e3;
                }
                td { 
                    padding: 10px;
                    text-align: left;
                    border-bottom: 1px solid #ddd;
                }
                .totals { 
                    text-align: right;
                    margin-top: 20px;
                    padding-top: 20px;
                    border-top: 2px solid #eee;
                }
                .totals div {
                    margin: 5px 0;
                }
                .total-amount {
                    font-size: 18px;
                    font-weight: bold;
                    color: #0071e3;
                }
                .thank-you { 
                    text-align: center;
                    margin-top: 50px;
                    padding-top: 20px;
                    border-top: 2px solid #eee;
                    color: #666;
                }
            </style>
        </head>
        <body>
            <div class="header">
                <div class="company-name">TechStore</div>
                <div>123 Tech Street</div>
                <div>Toronto, ON M5V 2H1</div>
                <div>Canada</div>
                <div>Phone: +1 (123) 456-7890</div>
            </div>

            <div class="invoice-details">
                <h1>INVOICE</h1>
                <div>Invoice #: ' . $invoice_data['invoice_number'] . '</div>
                <div>Order #: ' . $invoice_data['order_id'] . '</div>
                <div>Date: ' . date('F j, Y', strtotime($invoice_data['order_date'])) . '</div>
            </div>

            <div class="billing-info">
                <h3>Bill To:</h3>';
                
        $address = $invoice_data['shipping_address'];
        $html .= '
                <div>' . htmlspecialchars($address['first_name'] . ' ' . $address['last_name']) . '</div>
                <div>' . htmlspecialchars($address['address_line1']) . '</div>';
        
        if (!empty($address['address_line2'])) {
            $html .= '<div>' . htmlspecialchars($address['address_line2']) . '</div>';
        }
        
        $html .= '
                <div>' . htmlspecialchars($address['city'] . ', ' . $address['state'] . ' ' . $address['postal_code']) . '</div>
                <div>' . htmlspecialchars($address['country']) . '</div>
            </div>

            <table>
                <thead>
                    <tr>
                        <th style="width: 40%">Product</th>
                        <th style="width: 20%">Quantity</th>
                        <th style="width: 20%">Price</th>
                        <th style="width: 20%">Total</th>
                    </tr>
                </thead>
                <tbody>';

        foreach ($invoice_data['items'] as $item) {
            $html .= '
                    <tr>
                        <td>' . htmlspecialchars($item['name']) . '</td>
                        <td>' . htmlspecialchars($item['quantity']) . '</td>
                        <td>$' . number_format($item['price'], 2) . '</td>
                        <td>$' . number_format($item['quantity'] * $item['price'], 2) . '</td>
                    </tr>';
        }

        $html .= '
                </tbody>
            </table>

            <div class="totals">
                <div>Subtotal: $' . number_format($invoice_data['subtotal'], 2) . '</div>
                <div>Tax (13%): $' . number_format($invoice_data['tax'], 2) . '</div>
                <div class="total-amount">Total: $' . number_format($invoice_data['total_amount'], 2) . '</div>
            </div>

            <div class="thank-you">
                <p>Thank you for shopping with TechStore!</p>
                <p>For any questions, please contact our support team.</p>
            </div>
        </body>
        </html>';

        // Create directory if it doesn't exist
        $dir = dirname($output_path);
        if (!file_exists($dir)) {
            if (!mkdir($dir, 0777, true)) {
                throw new Exception('Failed to create directory: ' . $dir);
            }
        }

        // Save the HTML file
        $html_path = str_replace('.pdf', '.html', $output_path);
        if (file_put_contents($html_path, $html) === false) {
            throw new Exception('Failed to write HTML file: ' . $html_path);
        }

        // For now, we'll just create a copy as PDF
        if (!copy($html_path, $output_path)) {
            throw new Exception('Failed to create PDF file: ' . $output_path);
        }

        return true;
    } catch (Exception $e) {
        error_log('Invoice Generation Error: ' . $e->getMessage());
        return false;
    }
} 