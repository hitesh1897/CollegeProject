<?php
session_start();
include "config.php";

// 1. Security check: Ensure user is logged in
if (!isset($_SESSION['user_username'])) {
    header("Location: SignIn.php");
    exit();
}

// 2. Ensure request is POST and all required data is present
if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    isset($_POST['variant_id']) &&
    isset($_POST['quantity']) &&
    isset($_POST['color_id']) &&    // Check for color_id
    isset($_POST['size_id'])        // Check for size_id
) {

    // Sanitize and cast all inputs
    $variant_id = (int)$_POST['variant_id'];
    $quantity = (int)$_POST['quantity'];
    $color_id = (int)$_POST['color_id'];
    $size_id = (int)$_POST['size_id'];


    // 3. Validate data (ensure all are positive integers)
    if ($variant_id > 0 && $quantity > 0 && $color_id > 0 && $size_id > 0) {
        
        // 4. Store the item details in a specific session variable
        $_SESSION['buy_now_item'] = [
            'variant_id' => $variant_id,
            'quantity'   => $quantity,
            'color_id'   => $color_id, // Store color_id
            'size_id'    => $size_id   // Store size_id
        ];

        // 5. Redirect to the checkout page
        header("Location: checkout.php");
        exit();
    }
}

// If data is missing or invalid, redirect back to the home page as a fallback
header("Location: index.php");
exit();