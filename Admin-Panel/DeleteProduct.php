<?php
// Enable error reporting for debugging
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Include the database configuration
include '../config.php';

// --- 1. VALIDATE THE PRODUCT ID ---
// Check if an ID is provided in the URL and if it's a valid integer.
if (!isset($_GET['id']) || !filter_var($_GET['id'], FILTER_VALIDATE_INT)) {
    // If no valid ID, redirect back to the products page with an error.
    header("Location: products.php?error=invalid_id");
    exit;
}
$product_id = (int)$_GET['id'];

// --- 2. DATABASE DELETION PROCESS ---
// Check if the database connection is valid.
if (isset($con) && !$con->connect_error) {

    // Start a transaction. This ensures all deletion steps succeed or none do.
    mysqli_begin_transaction($con);

    try {
        // --- Step A: Delete associated images ---
        // This query removes all image records linked to the product.
        $sql_delete_images = "DELETE FROM variant_images WHERE product_id = ?";
        $stmt_images = mysqli_prepare($con, $sql_delete_images);
        if (!$stmt_images) throw new Exception("Failed to prepare image deletion statement.");

        mysqli_stmt_bind_param($stmt_images, "i", $product_id);
        mysqli_stmt_execute($stmt_images);

        // --- Step B: Delete associated variants ---
        // This query removes all product variants (size, price, stock) for the product.
        $sql_delete_variants = "DELETE FROM product_variants WHERE product_id = ?";
        $stmt_variants = mysqli_prepare($con, $sql_delete_variants);
        if (!$stmt_variants) throw new Exception("Failed to prepare variant deletion statement.");

        mysqli_stmt_bind_param($stmt_variants, "i", $product_id);
        mysqli_stmt_execute($stmt_variants);

        // --- Step C: Delete the main product ---
        // Finally, delete the main product record itself.
        $sql_delete_product = "DELETE FROM products WHERE product_id = ?";
        $stmt_product = mysqli_prepare($con, $sql_delete_product);
        if (!$stmt_product) throw new Exception("Failed to prepare product deletion statement.");

        mysqli_stmt_bind_param($stmt_product, "i", $product_id);
        mysqli_stmt_execute($stmt_product);

        // --- 3. COMMIT THE TRANSACTION ---
        // If all the above steps were successful, commit the changes to the database.
        mysqli_commit($con);

        // Redirect back to the products page with a success message.
        header("Location: products.php?success=product_deleted");
        exit;
    } catch (Exception $e) {
        // --- 4. ROLLBACK ON ERROR ---
        // If any step failed, roll back all changes made during this transaction.
        mysqli_rollback($con);

        // Redirect back with an error message, including the specific error for debugging.
        header("Location: products.php?error=" . urlencode($e->getMessage()));
        exit;
    }
} else {
    // Handle database connection error
    header("Location: products.php?error=db_connection_failed");
    exit;
}
