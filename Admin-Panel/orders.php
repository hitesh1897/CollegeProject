<?php
include '../config.php';
include 'auth.php';
// Fetch all orders from the database
// We join with the user_data table to get the customer's username
$orders = [];
$sql = "SELECT 
            o.order_id, 
            o.order_date, 
            o.total_amount, 
            o.order_status, 
            u.username 
        FROM orders AS o
        JOIN user_data AS u ON o.user_id = u.user_id
        ORDER BY o.order_date DESC"; // Show the most recent orders first

$result = $con->query($sql);

if ($result) {
    // Fetch all results into an associative array
    $orders = $result->fetch_all(MYSQLI_ASSOC);
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Orders - Admin Panel</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <style>
        /* --- Base Admin Panel Styles (Assumed from your style.css) --- */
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
        }

        .container {
            display: flex;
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

        /* --- Table Styles --- */
        .table-container {
            overflow-x: auto;
            /* Makes table responsive on small screens */
        }

        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 1.5rem;
            background-color: var(--white);
            border-radius: 0.5rem;
            overflow: hidden;
        }

        .data-table thead {
            background-color: var(--gray-lighter);
        }

        .data-table th {
            padding: 0.75rem 1rem;
            text-align: left;
            font-weight: 600;
            font-size: 0.875rem;
            color: var(--text-secondary);
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }

        .data-table td {
            padding: 0.75rem 1rem;
            border-bottom: 1px solid var(--gray-light);
            color: var(--text-primary);
            vertical-align: middle;
        }

        .data-table tbody tr:last-child td {
            border-bottom: none;
        }

        .data-table tbody tr:hover {
            background-color: var(--gray-lighter);
        }

        /* --- Status Badge Styles --- */
        .status-badge {
            display: inline-block;
            padding: 0.25rem 0.75rem;
            border-radius: 9999px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: capitalize;
            color: var(--white);
            white-space: nowrap;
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

        /* --- Button Styles for Table Actions --- */
        .btn-sm {
            padding: 0.375rem 0.75rem;
            font-size: 0.875rem;
            border-radius: 0.375rem;
            display: inline-flex;
            align-items: center;
            gap: 0.375rem;
            text-decoration: none;
            border: 1px solid transparent;
            cursor: pointer;
            transition: all 0.2s ease-in-out;
        }

        .btn-primary {
            background-color: var(--purple-primary);
            color: var(--white);
        }

        .btn-primary:hover {
            background-color: var(--purple-dark);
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
                <button id="menu-btn" class="menu-btn">
                    <i class="fas fa-bars"></i>
                </button>
                <h2 class="header-title">Orders</h2>
                <div class="header-profile">
                    <i class="fas fa-bell"></i>
                    <img src="https://placehold.co/40x40/9333ea/ffffff?text=A" alt="Admin" class="profile-img">
                </div>
            </header>

            <div class="page-content">
                <div class="content-card">
                    <h3 class="content-card-title">All Orders</h3>

                    <div class="table-container">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Order ID</th>
                                    <th>Customer</th>
                                    <th>Date</th>
                                    <th>Total Amount</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($orders)): ?>
                                    <?php foreach ($orders as $order): ?>
                                        <tr>
                                            <td>#<?= htmlspecialchars($order['order_id']) ?></td>
                                            <td><?= htmlspecialchars($order['username']) ?></td>
                                            <td><?= date('d M, Y', strtotime($order['order_date'])) ?></td>
                                            <td>₹<?= number_format($order['total_amount'], 2) ?></td>
                                            <td>
                                                <span class="status-badge status-<?= strtolower(htmlspecialchars($order['order_status'])) ?>">
                                                    <?= htmlspecialchars($order['order_status']) ?>
                                                </span>
                                            </td>
                                            <td>
                                                <a href="view_order.php?id=<?= $order['order_id'] ?>" class="btn-primary btn-sm">
                                                    <i class="fas fa-eye"></i> View
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="6" style="text-align: center; padding: 2rem;">No orders found.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                </div>
            </div>
        </main>
    </div>

    <div id="sidebar-overlay" class="sidebar-overlay"></div>
    <script src="script.js"></script>
</body>

</html>