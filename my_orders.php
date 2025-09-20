<?php
include "header.php";
?>
<?php
include "config.php";




// 2. Securely fetch user ID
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
    // Should not happen if session is valid, but good for security
    die("Could not find user. Please log in again.");
}

// 3. Fetch all orders for the logged-in user
$orders = [];
$stmt_orders = $con->prepare("SELECT * FROM orders WHERE user_id = ? ORDER BY order_date DESC");
$stmt_orders->bind_param("i", $userId);
$stmt_orders->execute();
$result_orders = $stmt_orders->get_result();

while ($order = $result_orders->fetch_assoc()) {
    // For each order, fetch its items
    $orderItems = [];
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
    $stmt_items->bind_param("i", $order['order_id']);
    $stmt_items->execute();
    $result_items = $stmt_items->get_result();
    while ($item = $result_items->fetch_assoc()) {
        $orderItems[] = $item;
    }
    $stmt_items->close();

    // Add the items array to the order
    $order['items'] = $orderItems;
    $orders[] = $order;
}
$stmt_orders->close();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Orders</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body {
            font-family: "Arial", sans-serif;
            background: #1a1a1a;
            color: #e4e4e7;
        }

        .container {
            max-width: 1000px;
            margin: 40px auto;
            padding: 20px;
        }

        .page-header {
            text-align: center;
            margin-bottom: 40px;
            padding-bottom: 20px;
            border-bottom: 2px solid #374151;
        }

        .page-header h1 {
            font-size: 2.5rem;
            font-weight: bold;
            color: #fff;
        }

        .order-card {
            background: rgba(31, 41, 55, 0.8);
            border-radius: 20px;
            margin-bottom: 30px;
            border: 1px solid rgba(75, 85, 99, 0.3);
            overflow: hidden;
        }

        .order-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            padding: 20px 25px;
            background: rgba(55, 65, 81, 0.5);
        }

        .order-header-info {
            font-size: 0.9rem;
            color: #9ca3af;
        }

        .order-header-info strong {
            color: #f9fafb;
            font-weight: 600;
        }

        .status-badge {
            display: inline-block;
            padding: 0.3rem 0.8rem;
            border-radius: 9999px;
            font-size: 0.8rem;
            font-weight: 600;
            text-transform: capitalize;
            color: #fff;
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

        .order-body {
            padding: 25px;
        }

        .order-item {
            display: flex;
            align-items: center;
            padding: 15px 0;
            border-bottom: 1px solid #374151;
        }

        .order-item:last-child {
            border-bottom: none;
        }

        .order-item-image {
            width: 80px;
            height: 80px;
            border-radius: 12px;
            object-fit: cover;
            margin-right: 20px;
        }

        .order-item-details {
            flex-grow: 1;
        }

        .order-item-name {
            font-size: 1.1rem;
            font-weight: 600;
            color: #f9fafb;
        }

        .order-item-variant {
            font-size: 0.9rem;
            color: #9ca3af;
            margin: 4px 0;
        }

        .order-item-price {
            font-size: 1rem;
            font-weight: 600;
            text-align: right;
        }

        .no-orders {
            text-align: center;
            padding: 60px 20px;
            background: rgba(31, 41, 55, 0.8);
            border-radius: 20px;
        }

        .no-orders i {
            font-size: 4rem;
            margin-bottom: 20px;
            opacity: 0.5;
        }

        .no-orders h3 {
            font-size: 1.5rem;
            margin-bottom: 10px;
        }

        .shop-now-btn {
            display: inline-block;
            margin-top: 25px;
            padding: 12px 25px;
            background: #4a90e2;
            color: white;
            text-decoration: none;
            border-radius: 10px;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .shop-now-btn:hover {
            background: #3b82f6;
            transform: translateY(-2px);
        }
        
        .order-footer {
            padding: 15px 25px;
            background: rgba(55, 65, 81, 0.5);
            text-align: right;
            border-top: 1px solid #374151;
            display: flex;
            justify-content: flex-end;
            gap: 15px;
            align-items: center;
        }

        .btn, .cancel-btn {
            padding: 8px 16px;
            color: white;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            font-size: 0.9rem;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .btn:hover, .cancel-btn:hover {
            transform: translateY(-2px);
        }
        
        .cancel-btn {
            background-color: #ef4444; /* Red */
        }

        .cancel-btn:hover {
            background-color: #dc2626; /* Darker Red */
        }

        .invoice-btn {
            background-color: #374151; /* Gray */
        }

        .invoice-btn:hover {
            background-color: #4b5563; /* Darker Gray */
        }
        /* --- START: Responsive CSS --- */

/* For tablets and smaller devices */
@media (max-width: 768px) {
    .order-header {
        /* Stack header items vertically */
        flex-direction: column;
        align-items: flex-start;
        gap: 10px;
    }

    .order-footer {
        /* Allow buttons to wrap and align them to the start */
        flex-direction: column;
        align-items: flex-start;
        gap: 10px;
    }

    .btn, .cancel-btn, .invoice-btn {
        /* Make buttons take up more width for easier tapping */
        width: 100%;
        justify-content: center; /* Center the text and icon */
        padding: 12px;
    }
}

/* For mobile devices */
@media (max-width: 576px) {
    .container {
        padding: 15px;
        margin: 20px auto;
    }

    .page-header h1 {
        font-size: 2rem;
    }

    .order-header, .order-body, .order-footer {
        padding: 20px;
    }

    .order-item-image {
        width: 60px;
        height: 60px;
        margin-right: 15px;
    }

    .order-item-name {
        font-size: 1rem;
    }

    .order-item-price {
        font-size: 0.9rem;
    }
}
/* --- END: Responsive CSS --- */

    </style>
</head>

<body>


    <div class="container">
        <div class="page-header">
            <h1><i class="fas fa-box-open"></i> My Orders</h1>
        </div>

        <?php if (empty($orders)): ?>
            <div class="no-orders">
                <i class="fas fa-receipt"></i>
                <h3>You haven't placed any orders yet.</h3>
                <p>All your future orders will be displayed here.</p>
                <a href="index.php" class="shop-now-btn">Start Shopping</a>
            </div>
        <?php else: ?>
            <?php foreach ($orders as $order): ?>
                
                <?php
                    // --- NEW: GENERATE THE UNIQUE ORDER CODE FOR DISPLAY ---
                    $order_prefix = "SH-"; // You can change this prefix
                    $padded_order_id = str_pad($order['order_id'], 6, '0', STR_PAD_LEFT);
                    $unique_order_code = $order_prefix . $padded_order_id;
                ?>

                <div class="order-card">
                    <div class="order-header">
                        <div class="order-header-info">
                            Order Code: <strong><?= htmlspecialchars($unique_order_code) ?></strong>
                        </div>
                        <div class="order-header-info">
                            Date: <strong><?= date('d M, Y', strtotime($order['order_date'])) ?></strong>
                        </div>
                        <div class="order-header-info">
                            Total: <strong>₹<?= number_format($order['total_amount'], 2) ?></strong>
                        </div>
                        <div class="status-badge status-<?= strtolower(htmlspecialchars($order['order_status'])) ?>">
                            <?= htmlspecialchars($order['order_status']) ?>
                        </div>
                    </div>
                    <div class="order-body">
                        <?php foreach ($order['items'] as $item): ?>
                            <div class="order-item">
                                <img src="./Admin-Panel/<?= htmlspecialchars($item['image_url'] ?? 'default.jpg') ?>" alt="<?= htmlspecialchars($item['product_name']) ?>" class="order-item-image">
                                <div class="order-item-details">
                                    <div class="order-item-name"><?= htmlspecialchars($item['product_name']) ?></div>
                                    <div class="order-item-variant">
                                        Size: <?= htmlspecialchars($item['size_name']) ?>,
                                        Color: <?= htmlspecialchars($item['color_name']) ?>
                                    </div>
                                    <div class="order-item-variant">
                                        Quantity: <?= htmlspecialchars($item['quantity']) ?>
                                    </div>
                                </div>
                                <div class="order-item-price">
                                    ₹<?= number_format($item['price'] * $item['quantity'], 2) ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <div class="order-footer">
                        <a href="view_invoice.php?order_id=<?= htmlspecialchars($order['order_id']) ?>" class="btn invoice-btn">
                            <i class="fas fa-receipt"></i> View Invoice
                        </a>
                        <?php if (strtolower($order['order_status']) === 'pending'): ?>
                            <form action="cancel_order.php" method="post" onsubmit="return confirm('Are you sure you want to cancel this order? This action cannot be undone.');" style="margin:0;">
                                <input type="hidden" name="order_id" value="<?= htmlspecialchars($order['order_id']) ?>">
                                <button type="submit" name="cancel_order" class="cancel-btn">
                                    <i class="fas fa-times-circle"></i> Cancel Order
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <?php include 'footer.php'; ?>
</body>

</html>