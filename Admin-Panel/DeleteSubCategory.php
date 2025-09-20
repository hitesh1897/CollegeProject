<?php
include '../config.php';

if (isset($_GET['id']) && is_numeric($_GET['id'])) {
    $cat_id = intval($_GET['id']);

    $query = "DELETE FROM sub_categories WHERE subcategory_id = $cat_id";
    $result = mysqli_query($con, $query);

    if ($result > 0) {
        // Redirect with success message
        header("Location: categories.php?deleted=1");
    } else {
        // Redirect with failure message
        header("Location: categories.php?deleted=0");
    }
} else {
    // Invalid ID
    header("Location: categories.php?deleted=0");
}
exit;
