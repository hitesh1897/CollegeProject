<?php
session_start();
include 'config.php';

header('Content-Type: application/json');
$response = ['success' => false, 'message' => 'An unknown error occurred.'];

// 1. Check if user is logged in using the 'user_username' session variable
if (!isset($_SESSION['user_username'])) {
    $response['message'] = 'Authentication error. Please log in again.';
    echo json_encode($response);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $response['message'] = 'Invalid request method.';
    echo json_encode($response);
    exit();
}

// 2. Get the current username from the session to identify which user to update
$current_username = $_SESSION['user_username'];

// Get the new, potentially changed, data from the form
$new_username = trim($_POST['username'] ?? '');
$contact = trim($_POST['contact'] ?? '');

// 3. Validate the input
if (empty($new_username) || empty($contact)) {
    $response['message'] = 'Username and Contact cannot be empty.';
    echo json_encode($response);
    exit();
}

if (!preg_match('/^[0-9]{10}$/', $contact)) {
    $response['message'] = 'Please enter a valid 10-digit contact number.';
    echo json_encode($response);
    exit();
}

// 4. Update the database record WHERE the username matches the one in the session
$sql = "UPDATE user_data SET username = ?, Contact = ? WHERE username = ?";
$stmt = $con->prepare($sql);

if ($stmt) {
    // Bind parameters: all are strings ("s"), so the type is "sss"
    // 1st ?: new username from form
    // 2nd ?: new contact from form
    // 3rd ?: current username from session (for the WHERE clause)
    $stmt->bind_param("sss", $new_username, $contact, $current_username);

    if ($stmt->execute()) {
        $response['success'] = true;
        $response['message'] = 'Profile updated successfully!';

        // This ensures the user stays logged in correctly if they changed their name.
        $_SESSION['user_username'] = $new_username;
    } else {
        // This error can happen if the new username is already taken (if you have a UNIQUE constraint on the username column)
        $response['message'] = 'Error updating profile. The new username might already be in use.';
    }
    $stmt->close();
} else {
    $response['message'] = 'Database error: Could not prepare statement.';
}

$con->close();
echo json_encode($response);
