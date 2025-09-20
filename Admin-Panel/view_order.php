<?php
// Your config file
include '../config.php';

// --- 1. PRE-PROCESSING AND SECURITY ---

// Check if an order ID is provided in the URL
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die("Error: No order ID specified.");
}
$orderId = (int)$_GET['id'];

$order = null;
$orderItems = [];
$status_update_message = '';

// --- 2. FETCH INITIAL ORDER DATA ---
// We need the current status before attempting an update.
$stmt_order_initial = $con->prepare("SELECT * FROM orders WHERE order_id = ?");
$stmt_order_initial->bind_param("i", $orderId);
$stmt_order_initial->execute();
$result_order_initial = $stmt_order_initial->get_result();
if ($result_order_initial->num_rows > 0) {
    $order = $result_order_initial->fetch_assoc();
}
$stmt_order_initial->close();

// If no order was found, stop execution
if (!$order) {
    die("Error: Order not found.");
}


// --- 3. HANDLE ORDER STATUS UPDATE (IF FORM IS SUBMITTED) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $newStatus = $_POST['order_status'];
    $currentStatus = $order['order_status'];
    $allowed_statuses = ['Pending', 'Shipped', 'Delivered', 'Cancelled'];

    if (in_array($newStatus, $allowed_statuses)) {

        // --- SPECIAL LOGIC FOR CANCELLATION ---
        // Check if status is changing TO 'Cancelled' FROM a non-cancelled state
        if ($newStatus === 'Cancelled' && $currentStatus !== 'Cancelled') {

            $con->begin_transaction(); // Start transaction for data safety

            try {
                // a) Get all items from the order to restock them
                $stmt_items_to_restock = $con->prepare("SELECT variant_id, quantity FROM order_items WHERE order_id = ?");
                $stmt_items_to_restock->bind_param("i", $orderId);
                $stmt_items_to_restock->execute();
                $items_result = $stmt_items_to_restock->get_result();
                $itemsToRestock = $items_result->fetch_all(MYSQLI_ASSOC);
                $stmt_items_to_restock->close();

                // b) Loop through items and update stock for each variant
                // ✅ *** FIX: Changed column name from 'stock' to 'stock_quantity' ***
                $stmt_stock_update = $con->prepare("UPDATE product_variants SET stock_quantity = stock_quantity + ? WHERE variant_id = ?");
                if ($stmt_stock_update === false) {
                    throw new Exception("Failed to prepare the stock update statement. Check table/column names.");
                }

                foreach ($itemsToRestock as $item) {
                    $stmt_stock_update->bind_param("ii", $item['quantity'], $item['variant_id']);
                    if (!$stmt_stock_update->execute()) {
                        throw new Exception("Failed to update stock for variant ID: " . $item['variant_id']);
                    }
                }
                $stmt_stock_update->close();

                // c) Update the order status to 'Cancelled'
                $stmt_status_update = $con->prepare("UPDATE orders SET order_status = ? WHERE order_id = ?");
                $stmt_status_update->bind_param("si", $newStatus, $orderId);
                if (!$stmt_status_update->execute()) {
                    throw new Exception("Failed to update order status.");
                }
                $stmt_status_update->close();

                // If all queries were successful, commit the transaction
                $con->commit();
                $status_update_message = '<div class="message success">Order cancelled and stock restored successfully!</div>';

            } catch (Exception $e) {
                // If any query failed, roll back all changes
                $con->rollback();
                $status_update_message = '<div class="message error">An error occurred during cancellation. Please try again.</div>';
                // For debugging: error_log($e->getMessage());
            }

        } else if ($newStatus !== $currentStatus) {
            // --- REGULAR STATUS UPDATE (NOT CANCELLATION) ---
            $stmt_update = $con->prepare("UPDATE orders SET order_status = ? WHERE order_id = ?");
            $stmt_update->bind_param("si", $newStatus, $orderId);
            if ($stmt_update->execute()) {
                $status_update_message = '<div class="message success">Order status updated successfully!</div>';
            } else {
                $status_update_message = '<div class="message error">Failed to update order status.</div>';
            }
            $stmt_update->close();
        }
    }

    // --- 4. RE-FETCH ORDER DATA AFTER UPDATE ---
    // This ensures the page displays the most current information
    $stmt_order_refetch = $con->prepare("SELECT * FROM orders WHERE order_id = ?");
    $stmt_order_refetch->bind_param("i", $orderId);
    $stmt_order_refetch->execute();
    $order = $stmt_order_refetch->get_result()->fetch_assoc();
    $stmt_order_refetch->close();
}


// --- 5. FETCH FULL ORDER DATA FOR DISPLAY ---

// a) Join with user table for username
$stmt_order_display = $con->prepare("SELECT o.*, u.username FROM orders o JOIN user_data u ON o.user_id = u.user_id WHERE o.order_id = ?");
$stmt_order_display->bind_param("i", $orderId);
$stmt_order_display->execute();
$order = $stmt_order_display->get_result()->fetch_assoc();
$stmt_order_display->close();

// b) Fetch the items associated with this order
$stmt_items = $con->prepare("
    SELECT oi.quantity, oi.price, p.product_name, s.name as size_name, c.name as color_name,
           (SELECT image_url FROM variant_images WHERE variant_id = pv.variant_id LIMIT 1) as image_url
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
while ($row = $result_items->fetch_assoc()) {
    $orderItems[] = $row;
}
$stmt_items->close();

// c) Calculate totals and check if cancelled for form disabling
$grandTotal = $order['total_amount'];
$subtotal = $grandTotal / 1.18; // Assuming 18% tax was applied
$tax = $grandTotal - $subtotal;
$isCancelled = ($order['order_status'] === 'Cancelled'); // Flag to disable form

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Order #<?= htmlspecialchars($order['order_id']) ?> - Admin Panel</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <style>
        :root {
            --purple-primary: #8b5cf6;
            --purple-dark: #7c3aed;
            --white: #ffffff;
            --gray-light: #e5e7eb;
            --gray-lighter: #f3f4f6;
            --text-primary: #1f2937;
            --text-secondary: #6b7280;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Inter', sans-serif;
        }

        body {
            background-color: var(--gray-lighter);
            display: flex;
        }

        .container {
            display: flex;
            width: 100%;
        }

        .main-content {
            flex-grow: 1;
            padding: 1.5rem;
            transition: margin-left 0.3s ease;
        }

        .header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 2rem;
        }

        .menu-btn {
            background: none;
            border: none;
            font-size: 1.5rem;
            cursor: pointer;
        }

        .header-title {
            font-size: 1.75rem;
            font-weight: 700;
        }

        .header-profile {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .profile-img {
            width: 40px;
            height: 40px;
            border-radius: 50%;
        }

        .page-content {
            display: grid;
            gap: 1.5rem;
        }

        .content-card {
            background-color: var(--white);
            padding: 1.5rem;
            border-radius: 0.75rem;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
        }

        .content-card-title {
            font-size: 1.25rem;
            font-weight: 600;
            margin-bottom: 1rem;
        }

        .order-details-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
            margin-bottom: 1.5rem;
        }

        .detail-box h4 {
            font-size: 0.875rem;
            color: var(--text-secondary);
            font-weight: 500;
            margin-bottom: 0.5rem;
            text-transform: uppercase;
        }

        .detail-box p,
        .detail-box address {
            font-size: 1rem;
            color: var(--text-primary);
            font-style: normal;
            line-height: 1.6;
        }

        .status-update-form {
            display: flex;
            gap: 1rem;
            align-items: center;
        }

        .form-control {
            padding: 0.5rem 1rem;
            border-radius: 0.375rem;
            border: 1px solid var(--gray-light);
            background-color: var(--white);
        }

        .form-control:disabled {
            background-color: var(--gray-lighter);
            cursor: not-allowed;
        }

        .btn {
            padding: 0.5rem 1.25rem;
            font-weight: 500;
            border-radius: 0.375rem;
            cursor: pointer;
            text-decoration: none;
            border: 1px solid transparent;
            transition: background-color 0.2s;
        }

        .btn:disabled {
            background-color: #9ca3af;
            cursor: not-allowed;
        }

        .btn-primary {
            background-color: var(--purple-primary);
            color: var(--white);
        }

        .btn-primary:hover:not(:disabled) {
            background-color: var(--purple-dark);
        }

        .table-container {
            overflow-x: auto;
        }

        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 1rem;
        }

        .data-table th,
        .data-table td {
            padding: 0.75rem 1rem;
            border-bottom: 1px solid var(--gray-light);
            text-align: left;
        }

        .data-table thead {
            background-color: var(--gray-lighter);
        }

        .data-table img {
            width: 50px;
            height: 50px;
            object-fit: cover;
            border-radius: 0.375rem;
            margin-right: 1rem;
        }

        .product-info-cell {
            display: flex;
            align-items: center;
        }

        .order-totals {
            width: 100%;
            max-width: 350px;
            margin-left: auto;
            margin-top: 1.5rem;
        }

        .order-totals .total-row {
            display: flex;
            justify-content: space-between;
            padding: 0.75rem 0;
            border-bottom: 1px solid var(--gray-light);
        }

        .order-totals .grand-total {
            font-size: 1.25rem;
            font-weight: 700;
            padding-top: 1rem;
        }

        .status-badge {
            display: inline-block;
            padding: 0.25rem 0.75rem;
            border-radius: 9999px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: capitalize;
            color: var(--white);
        }

        .status-pending {
            background-color: #f59e0b;
        }

        .status-shipped {
            background-color: #3b82f6;
        }

        .status-delivered {
            background-color: #10b981;
        }

        .status-cancelled {
            background-color: #ef4444;
        }

        .message {
            padding: 1rem;
            border-radius: 0.5rem;
            margin-bottom: 1.5rem;
            font-weight: 500;
        }

        .success {
            background-color: #d1fae5;
            color: #065f46;
        }

        .error {
            background-color: #fee2e2;
            color: #991b1b;
        }
    </style>
</head>

<body>
    <div class="container">
        <?php
        $currentPage = 'orders';
        include 'sidebar.php';
        ?>

        <main class="main-content">
            <header class="header">
                <button id="menu-btn" class="menu-btn"><i class="fas fa-bars"></i></button>
                <h2 class="header-title">Order Details</h2>
                <div class="header-profile">
                    <i class="fas fa-bell"></i>
                    <img src="https://placehold.co/40x40/9333ea/ffffff?text=A" alt="Admin" class="profile-img">
                </div>
            </header>

            <div class="page-content">
                <?= $status_update_message ?>

                <div class="content-card">
                    <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 1rem;">
                        <h3 class="content-card-title" style="margin-bottom: 0;">Order #<?= htmlspecialchars($order['order_id']) ?></h3>
                        <span class="status-badge status-<?= strtolower(htmlspecialchars($order['order_status'])) ?>">
                            <?= htmlspecialchars($order['order_status']) ?>
                        </span>
                    </div>

                    <div class="order-details-grid">
                        <div class="detail-box">
                            <h4>Customer</h4>
                            <p><?= htmlspecialchars($order['username']) ?></p>
                        </div>
                        <div class="detail-box">
                            <h4>Order Date</h4>
                            <p><?= date('d M, Y, h:i A', strtotime($order['order_date'])) ?></p>
                        </div>
                        <div class="detail-box">
                            <h4>Payment Method</h4>
                            <p><?= htmlspecialchars($order['payment_method']) ?></p>
                        </div>
                        <div class="detail-box">
                            <h4>Shipping Address</h4>
                            <address>
                                <strong><?= htmlspecialchars($order['full_name']) ?></strong><br>
                                <?= htmlspecialchars($order['shipping_address']) ?><br>
                                <?= htmlspecialchars($order['city']) ?>, <?= htmlspecialchars($order['district']) ?><br>
                                <?= htmlspecialchars($order['state']) ?>, India
                            </address>
                        </div>
                    </div>
                </div>

                <div class="content-card">
                    <h4 class="content-card-title">Update Order Status</h4>
                    <?php if ($isCancelled) : ?>
                        <p style="color: var(--text-secondary); margin-bottom: 1rem;">This order has been cancelled and cannot be modified further.</p>
                    <?php endif; ?>
                    <form method="POST" action="" class="status-update-form">
                        <select name="order_status" class="form-control" <?= $isCancelled ? 'disabled' : '' ?>>
                            <option value="Pending" <?= $order['order_status'] == 'Pending' ? 'selected' : '' ?>>Pending</option>
                            <option value="Shipped" <?= $order['order_status'] == 'Shipped' ? 'selected' : '' ?>>Shipped</option>
                            <option value="Delivered" <?= $order['order_status'] == 'Delivered' ? 'selected' : '' ?>>Delivered</option>
                            <option value="Cancelled" <?= $order['order_status'] == 'Cancelled' ? 'selected' : '' ?>>Cancelled</option>
                        </select>
                        <button type="submit" name="update_status" class="btn btn-primary" <?= $isCancelled ? 'disabled' : '' ?>>Update Status</button>
                    </form>
                </div>

                <div class="content-card">
                    <h4 class="content-card-title">Order Items</h4>
                    <div class="table-container">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Product</th>
                                    <th>Quantity</th>
                                    <th>Price</th>
                                    <th>Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($orderItems as $item) : ?>
                                    <tr>
                                        <td>
                                            <div class="product-info-cell">
                                                <img src="./<?= htmlspecialchars($item['image_url'] ?? 'placeholder.jpg') ?>" alt="<?= htmlspecialchars($item['product_name']) ?>">
                                                <div>
                                                    <strong><?= htmlspecialchars($item['product_name']) ?></strong><br>
                                                    <small>Size: <?= htmlspecialchars($item['size_name']) ?>, Color: <?= htmlspecialchars($item['color_name']) ?></small>
                                                </div>
                                            </div>
                                        </td>
                                        <td><?= htmlspecialchars($item['quantity']) ?></td>
                                        <td>₹<?= number_format($item['price'], 2) ?></td>
                                        <td>₹<?= number_format($item['price'] * $item['quantity'], 2) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <div class="order-totals">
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
                </div>
            </div>
        </main>
    </div>

    <div id="sidebar-overlay" class="sidebar-overlay"></div>
    <script src="script.js"></script>
</body>

</html>
