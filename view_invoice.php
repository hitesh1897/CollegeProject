<?php
include "header.php";
include "config.php";

// 1. Security: Redirect if user is not logged in
if (!isset($_SESSION['user_username'])) {
    header("Location: SignIn.php");
    exit;
}

// 2. Security: Ensure an order ID is provided and is numeric
if (!isset($_GET['order_id']) || !is_numeric($_GET['order_id'])) {
    die("Invalid Order ID.");
}
$orderId = (int)$_GET['order_id'];

// 3. Securely fetch the user's ID
$username = $_SESSION['user_username'];
$userId = null;
$stmt_user = $con->prepare("SELECT user_id FROM user_data WHERE username = ?");
$stmt_user->bind_param("s", $username);
$stmt_user->execute();
$result_user = $stmt_user->get_result();
if ($row_user = $result_user->fetch_assoc()) {
    $userId = $row_user['user_id'];
}
$stmt_user->close();

if (!$userId) {
    die("Could not verify user.");
}

// 4. Fetch the main order details, ensuring it belongs to the logged-in user
$order = null;
$stmt_order = $con->prepare("SELECT * FROM orders WHERE order_id = ? AND user_id = ?");
$stmt_order->bind_param("ii", $orderId, $userId);
$stmt_order->execute();
$result_order = $stmt_order->get_result();
if ($result_order->num_rows > 0) {
    $order = $result_order->fetch_assoc();
} else {
    // If no order is found, it's either invalid or doesn't belong to the user
    die("Order not found or you do not have permission to view it.");
}
$stmt_order->close();

// 5. Fetch all items associated with this order
$orderItems = [];
$stmt_items = $con->prepare("
    SELECT oi.quantity, oi.price, p.product_name, s.name as size_name, c.name as color_name
    FROM order_items oi
    LEFT JOIN product_variants pv ON oi.variant_id = pv.variant_id
    LEFT JOIN products p ON pv.product_id = p.product_id
    LEFT JOIN sizes s ON pv.size_id = s.size_id
    LEFT JOIN colors c ON pv.color_id = c.color_id
    WHERE oi.order_id = ?
");
$stmt_items->bind_param("i", $orderId);
$stmt_items->execute();
$result_items = $stmt_items->get_result();
while ($item = $result_items->fetch_assoc()) {
    $orderItems[] = $item;
}
$stmt_items->close();

// 6. Calculate totals
$subtotal = 0;
foreach ($orderItems as $item) {
    $subtotal += $item['price'] * $item['quantity'];
}
$taxRate = 0.18; // 18%
$tax = $subtotal * $taxRate;
$grandTotal = $order['total_amount']; // Use the total from the order table for accuracy

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice #<?= htmlspecialchars($order['order_id']) ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>

    <style>
        body {
            font-family: "Arial", sans-serif;
            background: #1a1a1a;
            color: #e4e4e7;
        }
        .container {
            max-width: 800px;
            margin: 40px auto;
            padding: 20px;
        }
        .invoice-box {
            background: rgba(31, 41, 55, 0.8);
            border-radius: 20px;
            padding: 30px;
            border: 1px solid rgba(75, 85, 99, 0.3);
        }
        .invoice-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            padding-bottom: 20px;
            border-bottom: 2px solid #374151;
            margin-bottom: 30px;
        }
        .invoice-header h1 {
            font-size: 2.2rem;
            font-weight: bold;
            color: #fff;
        }
        .invoice-header .company-details p {
            text-align: right;
            color: #9ca3af;
            font-size: 0.9rem;
        }
        .customer-details {
            display: flex;
            justify-content: space-between;
            margin-bottom: 30px;
        }
        .detail-block h4 {
            font-size: 0.9rem;
            color: #9ca3af;
            text-transform: uppercase;
            margin-bottom: 8px;
        }
        .detail-block p, .detail-block address {
            font-style: normal;
            line-height: 1.6;
            color: #f9fafb;
        }
        .invoice-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 30px;
        }
        .invoice-table th, .invoice-table td {
            padding: 12px;
            border-bottom: 1px solid #374151;
        }
        .invoice-table th {
            text-align: left;
            background: rgba(55, 65, 81, 0.5);
            color: #f9fafb;
        }
        .invoice-table td {
            vertical-align: top;
        }
        .invoice-table .item-name {
            font-weight: 600;
        }
        .invoice-table .item-variant {
            font-size: 0.85rem;
            color: #9ca3af;
        }
        .invoice-totals {
            width: 50%;
            margin-left: auto;
        }
        .total-row {
            display: flex;
            justify-content: space-between;
            padding: 8px 0;
        }
        .total-row.grand-total {
            font-size: 1.2rem;
            font-weight: bold;
            color: #10b981;
            border-top: 2px solid #374151;
            margin-top: 10px;
            padding-top: 10px;
        }
        .invoice-footer {
            text-align: center;
            margin-top: 30px;
            color: #9ca3af;
            font-size: 0.9rem;
        }
        .print-button {
            text-align: center;
            margin-top: 30px;
        }
        .btn-print {
            padding: 12px 25px;
            background: #4a90e2;
            color: white;
            border: none;
            border-radius: 10px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            margin: 0 5px; /* Added margin for spacing */
        }
        .btn-print:hover {
            background: #3b82f6;
            transform: translateY(-2px);
        }
        @media print {
            body { background: #fff; color: #000; }
            .container { margin: 0; max-width: 100%; padding: 0; }
            .invoice-box { box-shadow: none; border: 1px solid #ddd; border-radius: 0; }
            .print-button, .header-container, .footer-container { display: none; } /* Hide header/footer/button */
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="invoice-box" id="invoice-to-download">
            <div class="invoice-header">
                <div>
                    <h1>Invoice</h1>
                    <p style="color: #9ca3af;">Order ID: #<?= htmlspecialchars($order['order_id']) ?></p>
                </div>
                <div class="company-details">
                    <p><strong>StyleHub Inc.</strong></p>
                    <p>123 Fashion Ave, Rajkot</p>
                    <p>Gujarat, India</p>
                </div>
            </div>

            <div class="customer-details">
                <div class="detail-block">
                    <h4>Bill To</h4>
                    <address>
                        <strong><?= htmlspecialchars($order['full_name']) ?></strong><br>
                        <?= htmlspecialchars($order['shipping_address']) ?><br>
                        <?= htmlspecialchars($order['city']) ?>, <?= htmlspecialchars($order['district']) ?><br>
                        <?= htmlspecialchars($order['state']) ?>, India
                    </address>
                </div>
                <div class="detail-block" style="text-align: right;">
                    <h4>Order Details</h4>
                    <p><strong>Date:</strong> <?= date('d M, Y', strtotime($order['order_date'])) ?></p>
                    <p><strong>Status:</strong> <?= htmlspecialchars($order['order_status']) ?></p>
                    <p><strong>Payment:</strong> <?= htmlspecialchars($order['payment_method']) ?></p>
                </div>
            </div>

            <table class="invoice-table">
                <thead>
                    <tr>
                        <th>Item</th>
                        <th style="text-align: center;">Qty</th>
                        <th style="text-align: right;">Price</th>
                        <th style="text-align: right;">Total</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($orderItems as $item): ?>
                    <tr>
                        <td>
                            <div class="item-name"><?= htmlspecialchars($item['product_name']) ?></div>
                            <div class="item-variant">Size: <?= htmlspecialchars($item['size_name']) ?>, Color: <?= htmlspecialchars($item['color_name']) ?></div>
                        </td>
                        <td style="text-align: center;"><?= htmlspecialchars($item['quantity']) ?></td>
                        <td style="text-align: right;">₹<?= number_format($item['price'], 2) ?></td>
                        <td style="text-align: right;">₹<?= number_format($item['price'] * $item['quantity'], 2) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <div class="invoice-totals">
                <div class="total-row">
                    <span>Subtotal</span>
                    <span>₹<?= number_format($subtotal, 2) ?></span>
                </div>
                <div class="total-row">
                    <span>Tax (18%)</span>
                    <span>₹<?= number_format($tax, 2) ?></span>
                </div>
                <div class="total-row grand-total">
                    <span>Grand Total</span>
                    <span>₹<?= number_format($grandTotal, 2) ?></span>
                </div>
            </div>

            <div class="invoice-footer">
                <p>Thank you for your purchase!</p>
            </div>
        </div>
        <div class="print-button">
            <button class="btn-print" onclick="window.print()"><i class="fas fa-print"></i> Print Invoice</button>
            <button class="btn-print" id="download-btn" style="background-color: #10b981;"><i class="fas fa-download"></i> Download PDF</button>
        </div>
    </div>

    <script>
        document.getElementById('download-btn').addEventListener('click', function () {
            const invoiceElement = document.getElementById('invoice-to-download');
            
            html2canvas(invoiceElement, { scale: 2 }).then(canvas => {
                const imgData = canvas.toDataURL('image/png');
                
                const { jsPDF } = window.jspdf;
                const pdf = new jsPDF({
                    orientation: 'p',
                    unit: 'mm',
                    format: 'a4'
                });

                const pdfWidth = pdf.internal.pageSize.getWidth();
                const pdfHeight = (canvas.height * pdfWidth) / canvas.width;

                pdf.addImage(imgData, 'PNG', 0, 0, pdfWidth, pdfHeight);
                pdf.save('Invoice-<?= $order['order_id'] ?>.pdf');
            });
        });
    </script>
</body>
</html>
<?php
$con->close();
include 'footer.php';
?>