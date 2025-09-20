<?php
include 'auth.php';
include '../config.php'; // Database connection

// --- Fetching all data in one go for efficiency ---

// 1. Total Sales (MODIFIED: This query now excludes cancelled orders from the sum)
$sql_sales = "SELECT SUM(total_amount) AS total_sales FROM `orders` WHERE order_status != 'Cancelled'";
$res_sales = mysqli_query($con, $sql_sales);
$row_sales = mysqli_fetch_assoc($res_sales);
// Use 0 if there are no sales yet
$total_sales = $row_sales['total_sales'] ?? 0;

// 2. Total Orders
$sql_orders = "SELECT COUNT(*) AS total_orders FROM `orders`";
$res_orders = mysqli_query($con, $sql_orders);
$row_orders = mysqli_fetch_assoc($res_orders);
$total_orders = $row_orders['total_orders'] ?? 0;

// 3. Total Products
$sql_products = "SELECT COUNT(*) AS total_products FROM `products`";
$res_products = mysqli_query($con, $sql_products);
$row_products = mysqli_fetch_assoc($res_products);
$total_products = $row_products['total_products'] ?? 0;

// 4. Total Users
$sql_users = "SELECT COUNT(*) AS total_users FROM `user_data`";
$res_users = mysqli_query($con, $sql_users);
$row_users = mysqli_fetch_assoc($res_users);
$total_users = $row_users['total_users'] ?? 0;

// 5. Recent Orders
$sql_recent_orders = "SELECT order_id, full_name, order_status, total_amount FROM `orders` ORDER BY order_date DESC LIMIT 5";
$res_recent_orders = mysqli_query($con, $sql_recent_orders);

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Admin Panel</title>
    <link rel="stylesheet" href="style.css">k
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.0.0/css/all.min.css" integrity="sha512-DxV+EoADOkOygM4IR9yXP8Sb2qwgidEmeqAEmDKIOfPRQZOWbXCzLC6vjbZyy0vPisbH2SyW27+ddLVCN+OMzQ==" crossorigin="anonymous" referrerpolicy="no-referrer" />
</head>

<body>
    <div class="container">
        <?php
        $currentPage = 'dashboard';
        include 'sidebar.php';
        ?>

        <main class="main-content">
            <header class="header">
                <button id="menu-btn" class="menu-btn">
                    <i class="fas fa-bars"></i>
                </button>
                <h2 class="header-title">Dashboard</h2>
                <div class="header-profile">
                    <i class="fas fa-bell"></i>
                    <img src="https://placehold.co/40x40/9333ea/ffffff?text=A" alt="Admin" class="profile-img">
                </div>
            </header>

            <div class="page-content">
                <div class="stats-grid">
                    <div class="stat-card">
                        <div>
                            <p class="stat-label">Total Sales</p>
                            <p class="stat-value"><?php echo number_format($total_sales, 2); ?></p>
                        </div>
                        <div class="stat-icon-wrapper sales">
                            <i class="fas fa-dollar-sign"></i>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div>
                            <p class="stat-label">Total Orders</p>
                            <p class="stat-value"><?php echo $total_orders; ?></p>
                        </div>
                        <div class="stat-icon-wrapper orders">
                            <i class="fas fa-shopping-bag"></i>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div>
                            <p class="stat-label">Total Products</p>
                            <p class="stat-value"><?php echo $total_products; ?></p>
                        </div>
                        <div class="stat-icon-wrapper products">
                            <i class="fas fa-box"></i>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div>
                            <p class="stat-label">Total Users</p>
                             <p class="stat-value"><?php echo $total_users; ?></p>
                        </div>
                        <div class="stat-icon-wrapper users">
                            <i class="fas fa-users"></i>
                        </div>
                    </div>
                </div>

                <div class="content-card">
                    <h3 class="content-card-title">Recent Orders</h3>
                    <div class="table-wrapper">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Order ID</th>
                                    <th>Customer</th>
                                    <th>Status</th>
                                    <th>Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                if (mysqli_num_rows($res_recent_orders) > 0) {
                                    while ($row = mysqli_fetch_assoc($res_recent_orders)) {
                                        // Dynamically set the class for the status badge
                                        $status_class = strtolower(htmlspecialchars($row['order_status']));
                                        if ($status_class == 'pending') {
                                           $status_class = 'pending';
                                        } elseif($status_class == 'completed') {
                                            $status_class = 'completed';
                                        } else {
                                            $status_class = 'cancelled';
                                        }
                                ?>
                                        <tr>
                                            <td>#<?php echo htmlspecialchars($row['order_id']); ?></td>
                                            <td><?php echo htmlspecialchars($row['full_name']); ?></td>
                                            <td><span class="status-badge <?php echo $status_class; ?>"><?php echo htmlspecialchars($row['order_status']); ?></span></td>
                                            <td><?php echo number_format($row['total_amount'], 2); ?></td>
                                        </tr>
                                <?php
                                    }
                                } else {
                                    // Display a message if no orders are found
                                    echo '<tr><td colspan="4" style="text-align:center;">No recent orders found.</td></tr>';
                                }
                                ?>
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