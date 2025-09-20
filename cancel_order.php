<?php
session_start();
include "config.php"; // Your database connection

// Check if the user is logged in
if (!isset($_SESSION['user_username'])) {
    header("Location: index.php");
    exit();
}

// Check if the form was submitted correctly
if (!isset($_POST['cancel_order']) || !isset($_POST['order_id'])) {
    header("Location: my_orders.php");
    exit();
}

$orderId = $_POST['order_id'];
$username = $_SESSION['user_username'];
$userId = null;

// Initialize statement variables to null
$stmt_user = null;
$stmt_verify = null;
$stmt_items = null;
$stmt_stock = null;
$stmt_update = null;

try {
    // 1. Get the user_id for the logged-in user
    $stmt_user = $con->prepare("SELECT user_id FROM user_data WHERE username = ?");
    $stmt_user->bind_param("s", $username);
    $stmt_user->execute();
    $result_user = $stmt_user->get_result();
    if ($row_user = $result_user->fetch_assoc()) {
        $userId = $row_user['user_id'];
    }

    if (!$userId) {
        throw new Exception("Authentication error.");
    }

    // 2. Verify the order belongs to the user and get its current status
    $stmt_verify = $con->prepare("SELECT order_status FROM orders WHERE order_id = ? AND user_id = ?");
    $stmt_verify->bind_param("ii", $orderId, $userId);
    $stmt_verify->execute();
    $result_verify = $stmt_verify->get_result();

    if ($row_verify = $result_verify->fetch_assoc()) {
        $currentStatus = $row_verify['order_status'];

        // 3. IMPORTANT: Only allow cancellation if the status is 'pending'
        if (trim(strtolower($currentStatus)) !== 'pending') {
            header("Location: my_orders.php?error=not_cancellable");
            exit();
        }

        // 4. Start Transaction
        $con->begin_transaction();

        // Get all items from the order
        $stmt_items = $con->prepare("SELECT variant_id, quantity FROM order_items WHERE order_id = ?");
        $stmt_items->bind_param("i", $orderId);
        $stmt_items->execute();
        $orderItems = $stmt_items->get_result()->fetch_all(MYSQLI_ASSOC);

        if (empty($orderItems)) {
            throw new Exception("No items found for this order to restock.");
        }

        // Loop through items and add stock back to product_variants
        // THIS IS THE CORRECTED QUERY
        $stmt_stock = $con->prepare("UPDATE product_variants SET stock_quantity = stock_quantity + ? WHERE variant_id = ?");
        if ($stmt_stock === false) {
            throw new Exception("Error preparing stock update: " . $con->error);
        }
        $stmt_stock->bind_param("ii", $item_quantity, $item_variant_id);

        foreach ($orderItems as $item) {
            $item_quantity = $item['quantity'];
            $item_variant_id = $item['variant_id'];
            if (!$stmt_stock->execute()) {
                throw new Exception("Failed to update stock for variant ID: " . $item_variant_id);
            }
        }

        // Update the order status to 'Cancelled'
        $stmt_update = $con->prepare("UPDATE orders SET order_status = 'Cancelled' WHERE order_id = ?");
        if ($stmt_update === false) {
            throw new Exception("Error preparing order status update: " . $con->error);
        }
        $stmt_update->bind_param("i", $orderId);
        if (!$stmt_update->execute()) {
            throw new Exception("Failed to update order status.");
        }
        
        // 5. If all queries succeeded, commit the transaction
        $con->commit();
        header("Location: my_orders.php?status=cancelled_success");
        exit();

    } else {
        // Order not found or does not belong to the user
        header("Location: my_orders.php?error=invalid_order");
        exit();
    }

} catch (Exception $e) {
    // If any query failed, roll back all changes
    if ($con->ping()) { // Check if connection is still active
        $con->rollback();
    }
    // Log the actual error to the server's error log for debugging
    error_log("Order Cancellation Error: " . $e->getMessage());
    header("Location: my_orders.php?error=cancellation_failed");
    exit();

} finally {
    // This block ensures that all database statements are closed, no matter what.
    if ($stmt_user) $stmt_user->close();
    if ($stmt_verify) $stmt_verify->close();
    if ($stmt_items) $stmt_items->close();
    if ($stmt_stock) $stmt_stock->close();
    if ($stmt_update) $stmt_update->close();
    if ($con) $con->close();
}