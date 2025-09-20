<?php
// Include your database configuration
include '../config.php';

// Check if ID and new status are provided in the URL
if (isset($_GET['id']) && isset($_GET['status'])) {
    
    // Sanitize and validate the inputs
    $user_id = mysqli_real_escape_string($con, $_GET['id']);
    $new_status = mysqli_real_escape_string($con, $_GET['status']);

    // Ensure the ID is a number and the status is one of the allowed values
    if (is_numeric($user_id) && in_array($new_status, ['Yes', 'No'])) {
        
        // Prepare the SQL statement to prevent SQL injection
        $sql = "UPDATE `user_data` SET `blocked` = ? WHERE `user_id` = ?";
        
        if ($stmt = mysqli_prepare($con, $sql)) {
            // Bind variables to the prepared statement as parameters
            mysqli_stmt_bind_param($stmt, "si", $new_status, $user_id);
            
            // Execute the statement
            mysqli_stmt_execute($stmt);
            
            // Close the statement
            mysqli_stmt_close($stmt);
        }
    }
}

// Redirect back to the users page after the operation
header("Location: users.php");
exit(); // Always call exit() after a header redirect
?>