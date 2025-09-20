<?php
session_start();
include "config.php"; // Your database connection file

// 1. Check if the user is logged in
if (!isset($_SESSION['user_username'])) {
    // Redirect to login page if not logged in
    header("Location: SignIn.php");
    exit(); // Always exit after a header redirect
}

// 2. Get the user ID securely using a prepared statement
$userId = null;
$username = $_SESSION['user_username'];

// Prepare the SQL query with a placeholder
$stmt_user = $con->prepare("SELECT user_id FROM user_data WHERE username = ?");
$stmt_user->bind_param("s", $username); // "s" means the variable is a string
$stmt_user->execute();
$result_user = $stmt_user->get_result();

if ($row = $result_user->fetch_assoc()) {
    $userId = $row['user_id'];
}
$stmt_user->close();

// If no user ID was found, something is wrong with the session.
if ($userId === null) {
    // Redirect to cart page with an error
    header("Location: cart.php?error=user_not_found");
    exit();
}


// 3. (Optional but good for UX) Check if the cart is already empty
$stmt_check = $con->prepare("SELECT cart_id FROM cart WHERE user_id = ?");
$stmt_check->bind_param("i", $userId); // "i" means the variable is an integer
$stmt_check->execute();
$stmt_check->store_result(); // Needed to get num_rows

if ($stmt_check->num_rows == 0) {
    // If cart is empty, redirect with a specific status
    header("Location: cart.php?status=empty");
    exit();
}
$stmt_check->close();


// 4. Delete all cart items for that user using a prepared statement
$stmt_delete = $con->prepare("DELETE FROM cart WHERE user_id = ?");
$stmt_delete->bind_param("i", $userId);

// Execute the delete query and redirect based on the result
if ($stmt_delete->execute()) {
    // Success
    header("Location: cart.php?status=cleared");
} else {
    // Failure
    header("Location: cart.php?status=error");
}

$stmt_delete->close();
$con->close();
