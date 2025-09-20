<?php
session_start();
include 'config.php';

// Always set the content type to JSON for API-like responses
header('Content-Type: application/json');

// --- 1. Basic Validation ---
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit;
}

if (!isset($_POST['variant_id']) || !isset($_POST['quantity'])) {
    echo json_encode(['success' => false, 'message' => 'Missing product variant or quantity.']);
    exit;
}

// --- 2. Check for User Login & Get User ID ---
if (!isset($_SESSION['user_username'])) {
    // Send a specific status for the frontend to handle a redirect
    echo json_encode(['success' => false, 'status' => 'redirect', 'url' => 'SignIn.php', 'message' => 'Please log in to add items to your cart.']);
    exit;
}

// ** FIX STARTS HERE **
// Get username from the session variable you provided.
$username = $_SESSION['user_username'];
$userId = null;

// Prepare a statement to securely fetch the user_id from the database.
$stmt_user = $con->prepare("SELECT user_id FROM user_data WHERE username = ?");
$stmt_user->bind_param("s", $username);

if ($stmt_user->execute()) {
    $result_user = $stmt_user->get_result();
    if ($result_user->num_rows > 0) {
        $user_row = $result_user->fetch_assoc();
        $userId = $user_row['user_id'];
    }
}
$stmt_user->close();

// Check if we successfully found the user ID.
if ($userId === null) {
    echo json_encode(['success' => false, 'message' => 'Authentication error. Please log in again.']);
    exit;
}
// ** FIX ENDS HERE **


$variantId = (int)$_POST['variant_id'];
$quantity = (int)$_POST['quantity'];

if ($quantity <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid quantity.']);
    exit;
}

// --- 3. Check Stock Level using Prepared Statements ---
$stmt = $con->prepare("SELECT stock_quantity FROM product_variants WHERE variant_id = ?");
$stmt->bind_param("i", $variantId);
$stmt->execute();
$result = $stmt->get_result();
$variant = $result->fetch_assoc();
$stmt->close();

if (!$variant) {
    echo json_encode(['success' => false, 'message' => 'Product variant not found.']);
    exit;
}

if ($variant['stock_quantity'] < $quantity) {
    echo json_encode(['success' => false, 'message' => 'Sorry, not enough stock is available.']);
    exit;
}

// --- 4. Check if Item is Already in Cart ---
$stmt = $con->prepare("SELECT cart_id, quantity FROM cart WHERE user_id = ? AND variant_id = ?");
$stmt->bind_param("ii", $userId, $variantId);
$stmt->execute();
$result = $stmt->get_result();
$existingCartItem = $result->fetch_assoc();
$stmt->close();

if ($existingCartItem) {
    // --- 5a. If it exists, UPDATE the quantity ---
    $newQuantity = $existingCartItem['quantity'] + $quantity;
    $cartId = $existingCartItem['cart_id'];

    if ($variant['stock_quantity'] < $newQuantity) {
        echo json_encode(['success' => false, 'message' => 'Cannot add more; not enough stock available.']);
        exit;
    }

    $stmt_update = $con->prepare("UPDATE cart SET quantity = ? WHERE cart_id = ?");
    $stmt_update->bind_param("ii", $newQuantity, $cartId);
    if ($stmt_update->execute()) {
        echo json_encode(['success' => true, 'message' => 'Product quantity updated in your cart!']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to update cart.']);
    }
    $stmt_update->close();
} else {
    // --- 5b. If it does not exist, INSERT a new row ---
    $stmt_insert = $con->prepare("INSERT INTO cart (user_id, variant_id, quantity) VALUES (?, ?, ?)");
    $stmt_insert->bind_param("iii", $userId, $variantId, $quantity);
    if ($stmt_insert->execute()) {
        echo json_encode(['success' => true, 'message' => 'Product added to your cart!']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to add item to cart.']);
    }
    $stmt_insert->close();
}

$con->close();
