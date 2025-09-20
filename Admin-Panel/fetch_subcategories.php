<?php
include '../config.php';

// Check if the main category's ID was sent
if (isset($_POST['parent_id'])) {
    $parent_id = filter_var($_POST['parent_id'], FILTER_VALIDATE_INT);

    echo '<option value="">Select Sub-Category</option>';

    // --- CHANGED: Query the `sub_categories` table using `category_id` ---
    $query = "SELECT subcategory_id, subcategory_name FROM sub_categories WHERE category_id = ?";
    $stmt = mysqli_prepare($con, $query);

    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "i", $parent_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        if (mysqli_num_rows($result) > 0) {
            // --- CHANGED: Use the correct column names from your table ---
            while ($row = mysqli_fetch_assoc($result)) {
                echo "<option value='{$row['subcategory_id']}'>{$row['subcategory_name']}</option>";
            }
        } else {
            echo '<option value="">No sub-categories available</option>';
        }
        mysqli_stmt_close($stmt);
    }
} else {
    echo '<option value="">Select Category First</option>';
}
