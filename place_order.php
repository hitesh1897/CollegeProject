<?php
session_start();
include "config.php";

// --- 1. Security and Validation ---
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
   header("location: index.php");
   exit;
}

if (!isset($_SESSION['user_username'])) {
    die("Please log in to place an order.");
}

// Ensure all required address fields are present
// ADDED 'pincode' to the required fields array
$required_fields = ['full_name', 'address', 'city', 'district', 'state', 'pincode', 'country'];
foreach ($required_fields as $field) {
    if (empty($_POST[$field])) {
        die("Please fill out all required address fields. Go back and try again.");
    }
}

// --- 2. Get User ID ---
$username = $_SESSION['user_username'];
$userId = null;
$stmt_user = $con->prepare("SELECT user_id FROM user_data WHERE username = ?");
$stmt_user->bind_param("s", $username);
$stmt_user->execute();
$result_user = $stmt_user->get_result();
if ($row = $result_user->fetch_assoc()) {
    $userId = $row['user_id'];
}
$stmt_user->close();
if (!$userId) die("Authentication error.");

// --- 3. Re-fetch Items and Calculate Total (Backend) ---
$cartItems = [];
$subtotal = 0;
$taxRate = 0.18;

// Check if processing a 'buy now' item
if (isset($_SESSION['buy_now_item']) && !empty($_SESSION['buy_now_item'])) {
    $buyNowItem = $_SESSION['buy_now_item'];
    $variantId = $buyNowItem['variant_id'];

    $query = "SELECT variant_id, price, stock_quantity FROM product_variants WHERE variant_id = ?";
    $stmt_cart = $con->prepare($query);
    $stmt_cart->bind_param("i", $variantId);
    $stmt_cart->execute();
    $res = $stmt_cart->get_result();

    if ($item = $res->fetch_assoc()) {
        $item['quantity'] = $buyNowItem['quantity'];
        if ($item['stock_quantity'] < $item['quantity']) {
            die("Sorry, this item just went out of stock.");
        }
        $cartItems[] = $item;
        $subtotal = $item['price'] * $item['quantity'];
    }
    $stmt_cart->close();
} else {
    // Fetch the entire cart
    $query = "
        SELECT c.quantity, pv.variant_id, pv.price, pv.stock_quantity
        FROM cart c
        JOIN product_variants pv ON c.variant_id = pv.variant_id
        WHERE c.user_id = ?
    ";
    $stmt_cart = $con->prepare($query);
    $stmt_cart->bind_param("i", $userId);
    $stmt_cart->execute();
    $res = $stmt_cart->get_result();
    while ($item = $res->fetch_assoc()) {
        if ($item['stock_quantity'] < $item['quantity']) {
            die("Sorry, an item in your cart just went out of stock.");
        }
        $cartItems[] = $item;
        $subtotal += $item['price'] * $item['quantity'];
    }
    $stmt_cart->close();
}

if (empty($cartItems)) {
    header("Location: cart.php");
    exit;
}

$grandTotal = $subtotal + ($subtotal * $taxRate);

// --- 4. Database Transaction ---
$con->begin_transaction();

try {
    // a. Insert into `orders` table
    // ADDED `pincode` to the SQL query
    $sql_order = "INSERT INTO orders (user_id, full_name, shipping_address, city, district, state, pincode, country, total_amount) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
    $stmt_order = $con->prepare($sql_order);

    // ADDED 's' for pincode type and the $_POST['pincode'] variable
    $stmt_order->bind_param(
        "isssssssd",
        $userId,
        $_POST['full_name'],
        $_POST['address'],
        $_POST['city'],
        $_POST['district'],
        $_POST['state'],
        $_POST['pincode'], // The new pincode value
        $_POST['country'],
        $grandTotal
    );
    $stmt_order->execute();
    $orderId = $stmt_order->insert_id;
    $stmt_order->close();

    // b. Insert each cart item into `order_items` and update stock
    $sql_items = "INSERT INTO order_items (order_id, variant_id, quantity, price) VALUES (?, ?, ?, ?)";
    $stmt_items = $con->prepare($sql_items);

    $sql_stock = "UPDATE product_variants SET stock_quantity = stock_quantity - ? WHERE variant_id = ?";
    $stmt_stock = $con->prepare($sql_stock);

    foreach ($cartItems as $item) {
        // Insert into order_items
        $stmt_items->bind_param("iiid", $orderId, $item['variant_id'], $item['quantity'], $item['price']);
        $stmt_items->execute();

        // Update stock
        $stmt_stock->bind_param("ii", $item['quantity'], $item['variant_id']);
        $stmt_stock->execute();
    }
    $stmt_items->close();
    $stmt_stock->close();

    // c. Clear the user's cart ONLY if it's not a 'Buy Now' order
    if (!isset($_SESSION['buy_now_item'])) {
        $sql_clear_cart = "DELETE FROM cart WHERE user_id = ?";
        $stmt_clear = $con->prepare($sql_clear_cart);
        $stmt_clear->bind_param("i", $userId);
        $stmt_clear->execute();
        $stmt_clear->close();
    }

    // If everything was successful, commit the changes
    $con->commit();
    unset($_SESSION['buy_now_item']);

    // Redirect to a success page
    header("Location: order_confirmation.php?order_id=" . $orderId);
    exit();
} catch (Exception $e) {
    // If anything went wrong, roll back all changes
    $con->rollback();
    // You can log the error for debugging: error_log($e->getMessage());
    die("There was an error placing your order. Please try again.");
}

$con->close();