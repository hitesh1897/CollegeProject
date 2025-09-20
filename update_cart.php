<?php
session_start();
include "config.php";

header('Content-Type: application/json');

if (!isset($_SESSION['user_username'])) {
    echo json_encode(['success' => false, 'message' => 'User not logged in.']);
    exit;
}

$username = $_SESSION['user_username'];
$user_stmt = $con->prepare("SELECT user_id FROM user_data WHERE username = ?");
$user_stmt->bind_param("s", $username);
$user_stmt->execute();
$user_result = $user_stmt->get_result();
if ($user_result->num_rows === 0) {
    echo json_encode(['success' => false, 'message' => 'User not found.']);
    exit;
}
$userId = $user_result->fetch_assoc()['user_id'];
$user_stmt->close();

$cartId = $_POST['cart_id'] ?? null;
$quantity = $_POST['quantity'] ?? null;
$newSizeId = $_POST['size_id'] ?? null;
$newColorId = $_POST['color_id'] ?? null;

if (!$cartId) {
    echo json_encode(['success' => false, 'message' => 'Cart item ID is missing.']);
    exit;
}

// --- CASE 1: Updating Quantity ---
if (isset($quantity)) {
    if ($quantity > 0) {

        // --- ADDED: SERVER-SIDE STOCK VALIDATION ---
        // First, get the available stock for the variant in the cart
        $stock_check_stmt = $con->prepare("SELECT pv.stock_quantity FROM cart c JOIN product_variants pv ON c.variant_id = pv.variant_id WHERE c.cart_id = ? AND c.user_id = ?");
        $stock_check_stmt->bind_param("ii", $cartId, $userId);
        $stock_check_stmt->execute();
        $stock_result = $stock_check_stmt->get_result()->fetch_assoc();
        $stock_check_stmt->close();

        if (!$stock_result || $quantity > $stock_result['stock_quantity']) {
            echo json_encode(['success' => false, 'message' => 'Not enough stock available.']);
            exit;
        }
        // --- END OF STOCK VALIDATION ---

        // If stock is sufficient, proceed with the update
        $stmt = $con->prepare("UPDATE cart SET quantity = ? WHERE cart_id = ? AND user_id = ?");
        $stmt->bind_param("iii", $quantity, $cartId, $userId);
        $stmt->execute();
        echo json_encode(['success' => true, 'message' => 'Quantity updated!']);
        $stmt->close();
    } else {
        // This part is for removing the item, which is fine
        $stmt = $con->prepare("DELETE FROM cart WHERE cart_id = ? AND user_id = ?");
        $stmt->bind_param("ii", $cartId, $userId);
        $stmt->execute();
        echo json_encode(['success' => true, 'message' => 'Item removed.']);
        $stmt->close();
    }
}
// --- CASE 2: Updating Size or Color ---
elseif (isset($newSizeId) && isset($newColorId)) {
    // Get the product ID from the current cart item
    $stmt = $con->prepare("SELECT pv.product_id FROM cart c JOIN product_variants pv ON c.variant_id = pv.variant_id WHERE c.cart_id = ? AND c.user_id = ?");
    $stmt->bind_param("ii", $cartId, $userId);
    $stmt->execute();
    $productId = $stmt->get_result()->fetch_assoc()['product_id'];
    $stmt->close();

    // Find the new variant based on the new size and color
    $stmt = $con->prepare("SELECT variant_id, stock_quantity FROM product_variants WHERE product_id = ? AND size_id = ? AND color_id = ?");
    $stmt->bind_param("iii", $productId, $newSizeId, $newColorId);
    $stmt->execute();
    $newVariantResult = $stmt->get_result();

    if ($newVariantResult->num_rows > 0) {
        $newVariant = $newVariantResult->fetch_assoc();

        // Check if the new variant is out of stock
        if ($newVariant['stock_quantity'] < 1) {
            echo json_encode(['success' => false, 'message' => 'Selected option is out of stock.']);
            exit;
        }

        // --- MODIFIED: Reset quantity to 1 on variant change ---
        // This prevents ordering more than the stock of the new variant.
        $stmt_update = $con->prepare("UPDATE cart SET variant_id = ?, quantity = 1 WHERE cart_id = ? AND user_id = ?");
        $stmt_update->bind_param("iii", $newVariant['variant_id'], $cartId, $userId);
        $stmt_update->execute();
        echo json_encode(['success' => true, 'message' => 'Item updated! Quantity reset to 1.']);
        $stmt_update->close();
    } else {
        echo json_encode(['success' => false, 'message' => 'This combination is not available.']);
    }
    $stmt->close();
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid parameters.']);
}

$con->close();
