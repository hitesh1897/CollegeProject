<?php
// auth.php should start the session.
include 'auth.php';
include '../config.php'; // Database connection

// Check if the admin username is in the session.
if (!isset($_SESSION['admin_username'])) {
    header('Location: login.php');
    exit();
}
$admin_username = $_SESSION['admin_username'];

// Fetch the user's ID from the database using their username.
$sql_get_id = "SELECT user_id FROM user_data WHERE username = ?";
$user_id = null;
if ($stmt_get_id = mysqli_prepare($con, $sql_get_id)) {
    mysqli_stmt_bind_param($stmt_get_id, "s", $admin_username);
    mysqli_stmt_execute($stmt_get_id);
    $result_id = mysqli_stmt_get_result($stmt_get_id);
    if ($user_row = mysqli_fetch_assoc($result_id)) {
        $user_id = $user_row['user_id'];
    }
    mysqli_stmt_close($stmt_get_id);
}

// If a user ID couldn't be found, log them out.
if ($user_id === null) {
    session_destroy();
    header('Location: login.php?error=user_not_found');
    exit();
}

$alert_message = '';
$alert_type = '';

// --- Handle Profile Information Update ---
if (isset($_POST['update_profile'])) {
    $username = mysqli_real_escape_string($con, $_POST['username']);
    $contact = mysqli_real_escape_string($con, $_POST['contact']);

    $sql_update = "UPDATE user_data SET username = ?, Contact = ? WHERE user_id = ?";
    if ($stmt = mysqli_prepare($con, $sql_update)) {
        mysqli_stmt_bind_param($stmt, "ssi", $username, $contact, $user_id);
        if (mysqli_stmt_execute($stmt)) {
            $_SESSION['admin_username'] = $username;
            $alert_message = 'Profile updated successfully!';
            $alert_type = 'success';
        } else {
            $alert_message = 'Error updating profile.';
            $alert_type = 'error';
        }
        mysqli_stmt_close($stmt);
    }
}

// --- NEW Handle Password Change Flow ---
if (isset($_POST['change_password'])) {
    $username_verify = $_POST['username_verify'];
    $contact_verify = $_POST['contact_verify'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];

    // 1. Check if new passwords match
    if ($new_password !== $confirm_password) {
        $alert_message = 'New passwords do not match.';
        $alert_type = 'error';
    } else {
        // 2. Get the current user details for verification
        $sql_fetch_user = "SELECT username, Contact FROM user_data WHERE user_id = ?";
        if ($stmt = mysqli_prepare($con, $sql_fetch_user)) {
            mysqli_stmt_bind_param($stmt, "i", $user_id);
            mysqli_stmt_execute($stmt);
            $result_user = mysqli_stmt_get_result($stmt);
            $user = mysqli_fetch_assoc($result_user);
            
            // 3. Verify username (case-insensitive) and contact number
            if ($user && strcasecmp($user['username'], $username_verify) == 0 && $user['Contact'] == $contact_verify) {
                // 4. If verified, hash the new password and update it
                $new_password_hashed = password_hash($new_password, PASSWORD_DEFAULT);
                $sql_update_pass = "UPDATE user_data SET password = ? WHERE user_id = ?";
                if ($stmt_update = mysqli_prepare($con, $sql_update_pass)) {
                    mysqli_stmt_bind_param($stmt_update, "si", $new_password_hashed, $user_id);
                    if (mysqli_stmt_execute($stmt_update)) {
                        $alert_message = 'Password changed successfully!';
                        $alert_type = 'success';
                    } else {
                        $alert_message = 'Error changing password.';
                        $alert_type = 'error';
                    }
                    mysqli_stmt_close($stmt_update);
                }
            } else {
                $alert_message = 'Verification failed. Username or Contact Number is incorrect.';
                $alert_type = 'error';
            }
            mysqli_stmt_close($stmt);
        }
    }
}

// --- Fetch current user data for display ---
$sql_fetch_user_display = "SELECT username, Contact, user_role FROM user_data WHERE user_id = ?";
$user_data = null;
if ($stmt_display = mysqli_prepare($con, $sql_fetch_user_display)) {
    mysqli_stmt_bind_param($stmt_display, "i", $user_id);
    mysqli_stmt_execute($stmt_display);
    $result_display = mysqli_stmt_get_result($stmt_display);
    $user_data = mysqli_fetch_assoc($result_display);
    mysqli_stmt_close($stmt_display);
}
if ($user_data === null) {
    die("Error: Could not fetch user data.");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - Admin Panel</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css">
    <style>
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 8px; color: #ccc; font-weight: 500; }
        .form-group input { width: 100%; padding: 12px 15px; background-color: #2a2a3e; border: 1px solid #4a4a6a; border-radius: 5px; color: #fff; font-size: 16px; }
        .form-group input::placeholder { color: #9a9a9a; }
        .form-group input:focus { outline: none; border-color: #6a5af9; }
        .form-group input[disabled] { background-color:#1e1e2d; cursor: not-allowed; color: #888; }

        .form-btn { display: inline-block; width: auto; padding: 12px 25px; background-color: #6a5af9; color: #fff; border: none; border-radius: 5px; font-size: 16px; font-weight: 600; cursor: pointer; transition: background-color 0.3s ease; margin-right: 10px; }
        .form-btn.cancel { background-color: #4a4a6a; }
        .form-btn:hover { background-color: #5a4ff7; }
        .form-btn.cancel:hover { background-color: #5a5a7a; }

        .profile-actions { margin-top: 25px; }
        .alert { padding: 15px; margin-bottom: 20px; border-radius: 5px; color: white; text-align: center; 
            /* NEW: Add transition for fade-out effect */
            transition: opacity 0.5s ease-out;
        }
        .alert.success { background-color: #28a745; }
        .alert.error { background-color: #dc3545; }
    </style>
</head>
<body>
    <div class="container">
        <?php
        $currentPage = 'profile';
        include 'sidebar.php';
        ?>
        <main class="main-content">
            <header class="header">
                <button id="menu-btn" class="menu-btn"><i class="fas fa-bars"></i></button>
                <h2 class="header-title">My Profile</h2>
                <div class="header-profile">
                    <i class="fas fa-bell"></i>
                    <img src="https://placehold.co/40x40/9333ea/ffffff?text=A" alt="Admin" class="profile-img">
                </div>
            </header>
            <div class="page-content">
                <?php if ($alert_message): ?>
                    <div class="alert <?php echo $alert_type; ?>"><?php echo $alert_message; ?></div>
                <?php endif; ?>

                <div id="viewDetails" class="content-card">
                    <h3 class="content-card-title">Profile Details</h3>
                    <div class="form-group">
                        <label>Username</label>
                        <input type="text" value="<?php echo htmlspecialchars($user_data['username']); ?>" disabled>
                    </div>
                    <div class="form-group">
                        <label>Contact Number</label>
                        <input type="text" value="<?php echo htmlspecialchars($user_data['Contact']); ?>" disabled>
                    </div>
                    <div class="form-group">
                        <label>User Role</label>
                        <input type="text" value="<?php echo htmlspecialchars(ucfirst($user_data['user_role'])); ?>" disabled>
                    </div>
                    <div class="profile-actions">
                        <button id="editBtn" class="form-btn">Edit Profile</button>
                        <button id="changePasswordBtn" class="form-btn">Change Password</button>
                    </div>
                </div>

                <div id="editForm" class="content-card" style="display: none;">
                    <h3 class="content-card-title">Edit Profile</h3>
                    <form action="profile.php" method="POST">
                        <div class="form-group">
                            <label for="username">Username</label>
                            <input type="text" id="username" name="username" value="<?php echo htmlspecialchars($user_data['username']); ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="contact">Contact Number</label>
                            <input type="tel" id="contact" name="contact" value="<?php echo htmlspecialchars($user_data['Contact']); ?>" required>
                        </div>
                        <button type="submit" name="update_profile" class="form-btn">Save Changes</button>
                        <button type="button" class="form-btn cancel" onclick="showView('viewDetails')">Cancel</button>
                    </form>
                </div>

                <div id="changePasswordForm" class="content-card" style="display: none;">
                    <h3 class="content-card-title">Change Password</h3>
                    <form action="profile.php" method="POST">
                        <p style="color:#ccc; margin-top: -10px; margin-bottom: 20px;">First, verify your identity.</p>
                        <div class="form-group">
                            <label for="username_verify">Your Username</label>
                            <input type="text" id="username_verify" name="username_verify" placeholder="Enter your current username" required>
                        </div>
                        <div class="form-group">
                            <label for="contact_verify">Your Contact Number</label>
                            <input type="tel" id="contact_verify" name="contact_verify" placeholder="Enter your current contact number" required>
                        </div>
                        <hr style="border-color: #4a4a6a; margin: 20px 0;">
                        <div class="form-group">
                            <label for="new_password">New Password</label>
                            <input type="password" id="new_password" name="new_password" required>
                        </div>
                        <div class="form-group">
                            <label for="confirm_password">Confirm New Password</label>
                            <input type="password" id="confirm_password" name="confirm_password" required>
                        </div>
                        <button type="submit" name="change_password" class="form-btn">Change Password</button>
                        <button type="button" class="form-btn cancel" onclick="showView('viewDetails')">Cancel</button>
                    </form>
                </div>

            </div>
        </main>
    </div>
    <div id="sidebar-overlay" class="sidebar-overlay"></div>
    <script src="script.js"></script>
    <script>
        // JavaScript to toggle between views
        const viewDetails = document.getElementById('viewDetails');
        const editForm = document.getElementById('editForm');
        const changePasswordForm = document.getElementById('changePasswordForm');
        
        const editBtn = document.getElementById('editBtn');
        const changePasswordBtn = document.getElementById('changePasswordBtn');

        editBtn.addEventListener('click', () => {
            viewDetails.style.display = 'none';
            editForm.style.display = 'block';
            changePasswordForm.style.display = 'none';
        });

        changePasswordBtn.addEventListener('click', () => {
            viewDetails.style.display = 'none';
            editForm.style.display = 'none';
            changePasswordForm.style.display = 'block';
        });

        function showView(viewName) {
            if (viewName === 'viewDetails') {
                viewDetails.style.display = 'block';
                editForm.style.display = 'none';
                changePasswordForm.style.display = 'none';
            }
        }

        // NEW: JavaScript to auto-hide the alert message after 3 seconds
        const alertElement = document.querySelector('.alert');
        if (alertElement) {
            setTimeout(() => {
                alertElement.style.opacity = '0';
                // Wait for the fade-out transition to finish before hiding the element
                setTimeout(() => {
                    alertElement.style.display = 'none';
                }, 500); // This 500ms should match the CSS transition duration
            }, 3000); // The alert will be visible for 3000ms (3 seconds)
        }
    </script>
</body>
</html>