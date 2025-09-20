<?php
include "header.php";
include "config.php";

if (!isset($_SESSION['user_username']) || !isset($_GET['order_id'])) {
    header("Location: index.php");
    exit;
}

$orderId = (int)$_GET['order_id'];
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Confirmed</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body {
            font-family: "Arial", sans-serif;
            background: #1a1a1a;
            color: #e4e4e7;
        }

        .container {
            max-width: 800px;
            margin: 60px auto;
            text-align: center;
        }

        .confirmation-box {
            background: rgba(31, 41, 55, 0.8);
            padding: 50px;
            border-radius: 20px;
            border: 1px solid rgba(75, 85, 99, 0.3);
        }

        .icon-success {
            font-size: 5rem;
            color: #10b981;
            margin-bottom: 20px;
        }

        h1 {
            font-size: 2.5rem;
            margin-bottom: 15px;
            color: #fff;
        }

        p {
            color: #9ca3af;
            font-size: 1.1rem;
            line-height: 1.6;
        }

        .order-id {
            font-weight: bold;
            color: #f59e0b;
            font-size: 1.2rem;
        }

        .action-buttons {
            display: flex;
            justify-content: center;
            gap: 20px;
            margin-top: 40px;
            flex-wrap: wrap;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 12px 25px;
            color: white;
            text-decoration: none;
            border-radius: 10px;
            font-weight: 600;
            transition: all 0.3s ease;
            border: none;
        }

        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(0,0,0,0.3);
        }

        .home-btn {
            background: #4a90e2;
        }
        .home-btn:hover {
            background: #3b82f6;
        }

        .invoice-btn {
            background: #374151;
        }
        .invoice-btn:hover {
            background: #4b5563;
        }
        /* --- START: Responsive CSS --- */

/* For mobile devices */
@media (max-width: 576px) {
    .container {
        /* Reduce container margins for a better fit on small screens */
        margin: 40px 15px;
    }

    .confirmation-box {
        /* Decrease padding to give content more room */
        padding: 30px 25px;
    }

    .icon-success {
        /* Make the success icon a bit smaller */
        font-size: 4rem;
    }

    h1 {
        /* Reduce the heading font size */
        font-size: 2rem;
    }

    p {
        /* Adjust paragraph font size for readability */
        font-size: 1rem;
    }

    .action-buttons {
        /* Stack the buttons vertically for a cleaner mobile layout */
        flex-direction: column;
        gap: 15px;
    }

    .btn {
        /* Make buttons full-width for easier tapping */
        width: 100%;
        padding: 15px;
    }
}
/* --- END: Responsive CSS --- */
    </style>
</head>

<body>
    <div class="container">
        <div class="confirmation-box">
            <i class="fas fa-check-circle icon-success"></i>
            <h1>Thank You For Your Order!</h1>
            <p>Your order has been placed successfully. Your order ID is <span class="order-id">#<?= htmlspecialchars($orderId) ?></span>.</p>
            <p>You will pay upon delivery. We will notify you once your items have been shipped.</p>
            
            <div class="action-buttons">
                <a href="view_invoice.php?order_id=<?= htmlspecialchars($orderId) ?>" class="btn invoice-btn"><i class="fas fa-receipt"></i> View Invoice</a>
                <a href="index.php" class="btn home-btn"><i class="fas fa-shopping-bag"></i> Continue Shopping</a>
            </div>

        </div>
    </div>
    <?php include 'footer.php'; ?>
</body>

</html>
