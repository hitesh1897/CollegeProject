<?php
include 'config.php'; // Your database connection
session_start();

// Security check: If the user hasn't been verified, redirect them.
if (!isset($_SESSION['username_for_reset'])) {
    header("Location: ForgotPassword.php");
    exit();
}

$alert_type = '';
$alert_message = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $username_to_update = $_SESSION['username_for_reset'];

    // 1. Validate the input
    if (empty($new_password) || empty($confirm_password)) {
        $alert_type = 'error';
        $alert_message = 'Please fill in both password fields.';
    } elseif ($new_password !== $confirm_password) {
        $alert_type = 'error';
        $alert_message = 'Passwords do not match. Please try again.';
    } elseif (strlen($new_password) < 8) { // Optional: Enforce password strength
        $alert_type = 'error';
        $alert_message = 'Password must be at least 8 characters long.';
    } else {
        // 2. Hash the new password for security
        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);

        // 3. Prepare and execute the update statement
        $stmt = mysqli_prepare($con, "UPDATE `user_data` SET `password` = ? WHERE `username` = ?");
        mysqli_stmt_bind_param($stmt, "ss", $hashed_password, $username_to_update);

        if (mysqli_stmt_execute($stmt)) {
            // 4. Clean up the session and redirect on success
            unset($_SESSION['username_for_reset']);

            // Set a session flash message to show on the sign-in page
            $_SESSION['reset_success'] = "Your password has been updated successfully. Please sign in.";
            header("Location: SignIn.php");
            exit();
        } else {
            $alert_type = 'error';
            $alert_message = 'Failed to update password. Please try again later.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Reset Password</title>
    <meta name="description" content="Reset Password Page">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background: url('./Assets/images/Background.jpeg') no-repeat center center fixed;
            background-size: cover;
            color: #fff;
            font-family: 'Segoe UI', sans-serif;
        }

        .reset-password-container {
            background-color: rgba(0, 0, 0, 0.7);
            padding: 40px;
            border-radius: 15px;
            box-shadow: 0 0 20px rgba(255, 255, 255, 0.2);
        }

        .form-control {
            background-color: #222;
            color: #fff;
            border: 1px solid #444;
        }

        .form-control::placeholder {
            color: #ccc;
        }

        .form-group {
            position: relative;
        }

        .form-group input {
            padding-left: 40px;
            padding-right: 40px;
            /* Space for the eye icon */
        }

        .toggle-password {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #aaa;
            cursor: pointer;
        }

        @media (max-width: 576px) {
            .reset-password-container {
                padding: 25px;
            }
        }
    </style>
</head>

<body>
    <div class="container vh-100 d-flex justify-content-center align-items-center">
        <div class="col-md-5 reset-password-container">
            <h2 class="text-center mb-4">Create New Password</h2>
            <form action="ResetPassword.php" method="POST">
                <div class="mb-3 form-group">
                    <i class="fas fa-lock" style="position:absolute; left: 15px; top: 50%; transform: translateY(-50%); color: #aaa;"></i>
                    <input type="password" name="new_password" id="new_password" class="form-control" placeholder="New Password" required>
                    <i class="fas fa-eye toggle-password" data-target="new_password"></i>
                </div>
                <div class="mb-4 form-group">
                    <i class="fas fa-lock" style="position:absolute; left: 15px; top: 50%; transform: translateY(-50%); color: #aaa;"></i>
                    <input type="password" name="confirm_password" id="confirm_password" class="form-control" placeholder="Confirm New Password" required>
                    <i class="fas fa-eye toggle-password" data-target="confirm_password"></i>
                </div>
                <button type="submit" class="btn btn-light w-100">Reset Password</button>
            </form>
        </div>
    </div>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"></script>
    <script>
        $(document).ready(function() {
            // --- EXISTING CODE: Password visibility toggle ---
            $('.toggle-password').on('click', function() {
                const targetId = $(this).data('target');
                const passwordField = $('#' + targetId);
                const type = passwordField.attr('type') === 'password' ? 'text' : 'password';
                passwordField.attr('type', type);
                $(this).toggleClass('fa-eye fa-eye-slash');
            });

            // --- NEW CODE: Form submission validation ---
            $('#resetForm').on('submit', function(event) {
                // Get the values from the password fields
                const newPassword = $('#new_password').val();
                const confirmPassword = $('#confirm_password').val();

                // Define regex patterns for validation
                const uppercase = /[A-Z]/;
                const lowercase = /[a-z]/;
                const digit = /[0-9]/;
                const special = /[^A-Za-z0-9]/;

                // Configure toastr notifications
                toastr.options = {
                    "closeButton": true,
                    "progressBar": true,
                    "positionClass": "toast-top-right",
                };

                // --- Validation Checks ---
                if (newPassword !== confirmPassword) {
                    event.preventDefault(); // Stop form submission
                    toastr.error('Passwords do not match. Please try again.', 'Error');
                } else if (newPassword.length < 8) {
                    event.preventDefault();
                    toastr.error('Password must be at least 8 characters long.', 'Error');
                } else if (!uppercase.test(newPassword)) {
                    event.preventDefault();
                    toastr.error('Password must contain at least one uppercase letter.', 'Error');
                } else if (!lowercase.test(newPassword)) {
                    event.preventDefault();
                    toastr.error('Password must contain at least one lowercase letter.', 'Error');
                } else if (!digit.test(newPassword)) {
                    event.preventDefault();
                    toastr.error('Password must contain at least one number.', 'Error');
                } else if (!special.test(newPassword)) {
                    event.preventDefault();
                    toastr.error('Password must contain at least one special character.', 'Error');
                }
                // If all checks pass, the form will submit normally.
            });
        });
    </script>

    <?php if (!empty($alert_message)) { ?>
        <script>
            toastr.options = {
                "closeButton": true,
                "progressBar": true,
                "positionClass": "toast-top-right",
            };
            <?php if ($alert_type == 'error') { ?>
                toastr.error("<?php echo $alert_message; ?>", "Error");
            <?php } ?>
        </script>
    <?php } ?>
</body>

</html>