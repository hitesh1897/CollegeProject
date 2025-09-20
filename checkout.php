<?php
include "header.php";
include "config.php";

if (!isset($_SESSION['user_username'])) {
    header("Location: SignIn.php");
    exit;
}


$username = $_SESSION['user_username'];
$userId = null;
$stmt = $con->prepare("SELECT user_id FROM user_data WHERE username = ?");
$stmt->bind_param("s", $username);
$stmt->execute();
$result = $stmt->get_result();
if ($row = $result->fetch_assoc()) {
    $userId = $row['user_id'];
}
$stmt->close();

if (!$userId) {
    header("Location: SignIn.php");
    exit;
}
$lastAddress = [];
$query_addr = "SELECT full_name, shipping_address, city, district, state, pincode FROM orders WHERE user_id = ? ORDER BY order_id DESC LIMIT 1";
$stmt_addr = $con->prepare($query_addr);

// --- ADD THIS CHECK ---
if ($stmt_addr === false) {
    // This will stop the script and show you the exact SQL error.
    die("Error preparing query: " . htmlspecialchars($con->error));
}
// --- END CHECK ---

$stmt_addr->bind_param("i", $userId);
$stmt_addr->execute();
$res_addr = $stmt_addr->get_result();
if ($row_addr = $res_addr->fetch_assoc()) {
    $lastAddress = $row_addr;
}
$stmt_addr->close();


// 3. Fetch items for the order summary
$cartItems = [];
$subtotal = 0;
$totalItems = 0;
$taxRate = 0.18; // 18% Tax

// Check if a 'buy now' item exists in the session
if (isset($_SESSION['buy_now_item']) && !empty($_SESSION['buy_now_item'])) {
    $buyNowItem = $_SESSION['buy_now_item'];
    $variantId = $buyNowItem['variant_id'];
    $quantity = $buyNowItem['quantity'];

    $query = "
        SELECT
            p.product_name, pv.price,
            s.name AS size_name, cl.name AS color_name,
            (SELECT image_url FROM variant_images vi WHERE vi.variant_id = pv.variant_id LIMIT 1) AS image_url
        FROM product_variants pv
        JOIN products p ON pv.product_id = p.product_id
        JOIN sizes s ON pv.size_id = s.size_id
        JOIN colors cl ON pv.color_id = cl.color_id
        WHERE pv.variant_id = ?
    ";
    $stmt_cart = $con->prepare($query);
    $stmt_cart->bind_param("i", $variantId);
    $stmt_cart->execute();
    $res = $stmt_cart->get_result();

    if ($item = $res->fetch_assoc()) {
        $item['quantity'] = $quantity; // Add quantity to the item array
        $cartItems[] = $item;
        $subtotal = $item['price'] * $quantity;
        $totalItems = $quantity;
    }
    $stmt_cart->close();
    
    if (empty($cartItems)) unset($_SESSION['buy_now_item']);
} else {
    // Fetch the entire cart
    $query = "
        SELECT
            c.quantity, p.product_name, pv.price,
            s.name AS size_name, cl.name AS color_name,
            (SELECT image_url FROM variant_images vi WHERE vi.variant_id = pv.variant_id LIMIT 1) AS image_url
        FROM cart c
        JOIN product_variants pv ON c.variant_id = pv.variant_id
        JOIN products p ON pv.product_id = p.product_id
        JOIN sizes s ON pv.size_id = s.size_id
        JOIN colors cl ON pv.color_id = cl.color_id
        WHERE c.user_id = ?
    ";
    $stmt_cart = $con->prepare($query);
    $stmt_cart->bind_param("i", $userId);
    $stmt_cart->execute();
    $res = $stmt_cart->get_result();

    while ($item = $res->fetch_assoc()) {
        $cartItems[] = $item;
        $subtotal += $item['price'] * $item['quantity'];
        $totalItems += $item['quantity'];
    }
    $stmt_cart->close();
}

// 4. Redirect to cart if it's empty
if (empty($cartItems)) {
    header("Location: cart.php");
    exit;
}

$tax = $subtotal * $taxRate;
$grandTotal = $subtotal + $tax;
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        /* Your existing CSS remains the same */
        body {
            font-family: "Arial", sans-serif;
            background: #1a1a1a;
            color: #e4e4e7;
        }

        .container {
            max-width: 1200px;
            margin: 40px auto;
            padding: 20px;
        }

        .checkout-header {
            text-align: center;
            margin-bottom: 40px;
        }

        .checkout-header h1 {
            font-size: 2.5rem;
            color: #fff;
        }

        .checkout-layout {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 40px;
        }

        .form-section,
        .summary-section {
            background: rgba(31, 41, 55, 0.8);
            padding: 30px;
            border-radius: 20px;
            border: 1px solid rgba(75, 85, 99, 0.3);
        }

        .form-section h2,
        .summary-section h2 {
            font-size: 1.5rem;
            margin-bottom: 25px;
            border-bottom: 1px solid #374151;
            padding-bottom: 15px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #9ca3af;
        }

        .form-group input,
        .form-group select {
            width: 100%;
            padding: 12px;
            background: #374151;
            border: 1px solid #4b5563;
            border-radius: 8px;
            color: #e4e4e7;
            font-size: 1rem;
        }

        .form-group input:focus,
        .form-group select:focus {
            outline: none;
            border-color: #4a90e2;
            box-shadow: 0 0 0 3px rgba(74, 144, 226, 0.3);
        }
        
        /* Style for invalid form fields */
        .form-group input:invalid {
            border-color: #ef4444;
        }

        .summary-item {
            display: flex;
            align-items: center;
            margin-bottom: 15px;
        }

        .summary-item img {
            width: 60px;
            height: 60px;
            border-radius: 8px;
            object-fit: cover;
            margin-right: 15px;
        }

        .summary-item-details {
            flex-grow: 1;
        }

        .summary-item-name {
            font-weight: 600;
        }
        
        /* ADDED: Style for size and color */
        .summary-item-variant {
            color: #9ca3af;
            font-size: 0.85rem;
            margin-top: 4px;
        }

        .summary-item-qty {
            color: #9ca3af;
            font-size: 0.9rem;
        }

        .summary-item-price {
            font-weight: 600;
        }

        .summary-totals {
            margin-top: 20px;
            padding-top: 20px;
            border-top: 1px solid #374151;
        }

        .summary-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
        }

        .summary-grand-total {
            font-size: 1.3rem;
            font-weight: bold;
            margin-top: 15px;
            padding-top: 15px;
            border-top: 2px solid #4b5563;
        }

        .place-order-btn {
            width: 100%;
            padding: 15px;
            background: #10b981;
            border: none;
            border-radius: 12px;
            color: white;
            font-size: 1.1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-top: 25px;
        }

        .place-order-btn:hover {
            background: #059669;
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(16, 185, 129, 0.3);
        }
        /* --- START: Responsive CSS for Checkout Page --- */

/* For tablets and smaller devices (stacks the main layout) */
@media (max-width: 992px) {
    .checkout-layout {
        /* Switch to a single-column layout */
        grid-template-columns: 1fr;
        gap: 30px; /* Reduce gap for stacked layout */
    }

    .form-section,
    .summary-section {
        /* Adjust padding for smaller screens */
        padding: 25px;
    }

    .checkout-header h1 {
        font-size: 2.2rem;
    }
}

/* For mobile devices (adjusts fonts and spacing for a better fit) */
@media (max-width: 576px) {
    .container {
        /* Reduce padding on the main container */
        padding: 10px;
        margin: 20px auto;
    }

    .checkout-layout {
        gap: 20px;
    }
    
    .form-section,
    .summary-section {
        /* Further reduce padding for small mobile screens */
        padding: 20px;
        border-radius: 15px;
    }

    .checkout-header h1 {
        font-size: 1.8rem;
    }

    .form-section h2,
    .summary-section h2 {
        font-size: 1.3rem;
    }

    .form-group input,
    .form-group select {
        padding: 10px;
    }

    .summary-item img {
        width: 50px;
        height: 50px;
    }
    
    .summary-item-name {
        font-size: 0.9rem;
    }
    
    .summary-grand-total {
        font-size: 1.1rem;
    }
    
    .place-order-btn {
        font-size: 1rem;
        padding: 12px;
    }
}
/* --- END: Responsive CSS for Checkout Page --- */
    </style>
</head>

<body>
    <div class="container">
        <div class="checkout-header">
            <h1><i class="fas fa-shield-alt"></i> Secure Checkout</h1>
        </div>

        <form action="place_order.php" method="POST">
            <div class="checkout-layout">
                <div class="form-section">
                    <h2>Shipping Address</h2>
                    <div class="form-group">
                        <label for="full_name">Customer Name</label>
                        <input type="text" id="full_name" name="full_name" value="<?= htmlspecialchars($lastAddress['full_name'] ?? '') ?>" required minlength="3" pattern="[a-zA-Z\s]+">
                    </div>
                    <div class="form-group">
                        <label for="address">Address (House No, Building, Street, Area)</label>
                        <input type="text" id="address" name="address" value="<?= htmlspecialchars($lastAddress['shipping_address'] ?? '') ?>" required minlength="10">
                    </div>
                    <div class="form-group">
                        <label for="city">City / Town</label>
                        <input type="text" id="city" name="city" value="<?= htmlspecialchars($lastAddress['city'] ?? '') ?>" required pattern="[a-zA-Z\s]+">
                    </div>
                    <div class="form-group">
                        <label for="district">District</label>
                        <input type="text" id="district" name="district" value="<?= htmlspecialchars($lastAddress['district'] ?? '') ?>" required pattern="[a-zA-Z\s]+">
                    </div>
                    <div class="form-group">
                        <label for="pincode">Pincode</label>
                        <input type="text" id="pincode" name="pincode" value="<?= htmlspecialchars($lastAddress['pincode'] ?? '') ?>" required pattern="\d{6}" maxlength="6" title="Pincode must be 6 digits">
                    </div>
                    <div class="form-group">
                        <label for="state">State</label>
                        <select id="state" name="state" required>
                            <option value="">Select State</option>
                            <?php $selectedState = $lastAddress['state'] ?? ''; ?>
                            <option value="Andhra Pradesh" <?= $selectedState === 'Andhra Pradesh' ? 'selected' : '' ?>>Andhra Pradesh</option>
                            <option value="Arunachal Pradesh" <?= $selectedState === 'Arunachal Pradesh' ? 'selected' : '' ?>>Arunachal Pradesh</option>
                            <option value="Assam" <?= $selectedState === 'Assam' ? 'selected' : '' ?>>Assam</option>
                            <option value="Bihar" <?= $selectedState === 'Bihar' ? 'selected' : '' ?>>Bihar</option>
                            <option value="Chhattisgarh" <?= $selectedState === 'Chhattisgarh' ? 'selected' : '' ?>>Chhattisgarh</option>
                            <option value="Goa" <?= $selectedState === 'Goa' ? 'selected' : '' ?>>Goa</option>
                            <option value="Gujarat" <?= $selectedState === 'Gujarat' ? 'selected' : '' ?>>Gujarat</option>
                            <option value="Haryana" <?= $selectedState === 'Haryana' ? 'selected' : '' ?>>Haryana</option>
                            <option value="Himachal Pradesh" <?= $selectedState === 'Himachal Pradesh' ? 'selected' : '' ?>>Himachal Pradesh</option>
                            <option value="Jharkhand" <?= $selectedState === 'Jharkhand' ? 'selected' : '' ?>>Jharkhand</option>
                            <option value="Karnataka" <?= $selectedState === 'Karnataka' ? 'selected' : '' ?>>Karnataka</option>
                            <option value="Kerala" <?= $selectedState === 'Kerala' ? 'selected' : '' ?>>Kerala</option>
                            <option value="Madhya Pradesh" <?= $selectedState === 'Madhya Pradesh' ? 'selected' : '' ?>>Madhya Pradesh</option>
                            <option value="Maharashtra" <?= $selectedState === 'Maharashtra' ? 'selected' : '' ?>>Maharashtra</option>
                            <option value="Manipur" <?= $selectedState === 'Manipur' ? 'selected' : '' ?>>Manipur</option>
                            <option value="Meghalaya" <?= $selectedState === 'Meghalaya' ? 'selected' : '' ?>>Meghalaya</option>
                            <option value="Mizoram" <?= $selectedState === 'Mizoram' ? 'selected' : '' ?>>Mizoram</option>
                            <option value="Nagaland" <?= $selectedState === 'Nagaland' ? 'selected' : '' ?>>Nagaland</option>
                            <option value="Odisha" <?= $selectedState === 'Odisha' ? 'selected' : '' ?>>Odisha</option>
                            <option value="Punjab" <?= $selectedState === 'Punjab' ? 'selected' : '' ?>>Punjab</option>
                            <option value="Rajasthan" <?= $selectedState === 'Rajasthan' ? 'selected' : '' ?>>Rajasthan</option>
                            <option value="Sikkim" <?= $selectedState === 'Sikkim' ? 'selected' : '' ?>>Sikkim</option>
                            <option value="Tamil Nadu" <?= $selectedState === 'Tamil Nadu' ? 'selected' : '' ?>>Tamil Nadu</option>
                            <option value="Telangana" <?= $selectedState === 'Telangana' ? 'selected' : '' ?>>Telangana</option>
                            <option value="Tripura" <?= $selectedState === 'Tripura' ? 'selected' : '' ?>>Tripura</option>
                            <option value="Uttar Pradesh" <?= $selectedState === 'Uttar Pradesh' ? 'selected' : '' ?>>Uttar Pradesh</option>
                            <option value="Uttarakhand" <?= $selectedState === 'Uttarakhand' ? 'selected' : '' ?>>Uttarakhand</option>
                            <option value="West Bengal" <?= $selectedState === 'West Bengal' ? 'selected' : '' ?>>West Bengal</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="country">Country</label>
                        <input type="text" id="country" name="country" value="India" readonly>
                    </div>
                </div>

                <div class="summary-section">
                    <h2>Order Summary</h2>
                    <div class="summary-items-list">
                        <?php foreach ($cartItems as $item) : ?>
                            <div class="summary-item">
                                <img src="./Admin-Panel/<?= htmlspecialchars($item['image_url'] ?? 'default.jpg') ?>" alt="<?= htmlspecialchars($item['product_name']) ?>">
                                <div class="summary-item-details">
                                    <div class="summary-item-name"><?= htmlspecialchars($item['product_name']) ?></div>
                                    <div class="summary-item-variant">
                                        Size: <?= htmlspecialchars($item['size_name']) ?>, Color: <?= htmlspecialchars($item['color_name']) ?>
                                    </div>
                                    <div class="summary-item-qty">Qty: <?= $item['quantity'] ?></div>
                                </div>
                                <div class="summary-item-price">₹<?= number_format($item['price'] * $item['quantity'], 2) ?></div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="summary-totals">
                        <div class="summary-row">
                            <span>Subtotal (<?= $totalItems ?> items)</span>
                            <span>₹<?= number_format($subtotal, 2) ?></span>
                        </div>
                        <div class="summary-row">
                            <span>Tax (18%)</span>
                            <span>₹<?= number_format($tax, 2) ?></span>
                        </div>
                        <div class="summary-row summary-grand-total">
                            <span>Grand Total</span>
                            <span>₹<?= number_format($grandTotal, 2) ?></span>
                        </div>
                    </div>
                    <button type="submit" class="place-order-btn">
                        <i class="fas fa-hand-holding-usd"></i> Place Order (Cash on Delivery)
                    </button>
                </div>
            </div>
        </form>
    </div>
    <?php include 'footer.php'; ?>
</body>

</html>