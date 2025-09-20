<?php
include 'config.php'; // Make sure to include your database connection
session_start();

$alert_type = ''; // 'success', 'error'
$alert_message = ''; // Message to be displayed

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = $_POST['username'] ?? '';
    $contact_no = $_POST['contact_no'] ?? '';

    if (!empty($username) && !empty($contact_no)) {
        // 1. Prepare a statement to find the user.
        $sql_query = "SELECT * FROM `user_data` WHERE `username` = ? AND `Contact` = ?";
        $stmt = mysqli_prepare($con, $sql_query);

        // 2. IMPORTANT: Check if the statement was prepared successfully.
        if ($stmt === false) {
            // This will show you the exact SQL error.
            // For production, you might want to log this error instead of showing it.
            die('Prepare failed: ' . htmlspecialchars(mysqli_error($con)));
        }

        // 3. Bind parameters
        mysqli_stmt_bind_param($stmt, "ss", $username, $contact_no);

        // 4. Execute and get the result
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $user = mysqli_fetch_assoc($result);

        // 5. Check if a user was found
        if ($user) {
            // User is verified.
            $_SESSION['username_for_reset'] = $user['username'];
            header("Location: ResetPassword.php");
            exit();
        } else {
            // No user found with that combination
            $alert_type = 'error';
            $alert_message = 'Invalid username or contact number. Please try again.';
        }

        // Close the statement
        mysqli_stmt_close($stmt);
    } else {
        // Fields were empty
        $alert_type = 'error';
        $alert_message = 'Please enter both your username and contact number.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Verify Account</title>
    <meta name="description" content="Account Verification Page">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background: url('./Assets/images/Background.jpeg') no-repeat center center fixed;
            background-size: cover;
            color: #fff;
            font-family: 'Segoe UI', sans-serif;
        }

        .forgot-password-container {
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

        .btn-primary:hover {
            background-color: black;
            color: whitesmoke;
            border: 1px solid #fff;
        }

        .form-icon {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #aaa;
        }

        .form-group {
            position: relative;
        }

        .form-group input {
            padding-left: 40px;
        }

        @media (max-width: 576px) {
            .forgot-password-container {
                padding: 25px;
            }
        }
    </style>
</head>

<body>
    <div class="container vh-100 d-flex justify-content-center align-items-center">
        <div class="col-md-5 forgot-password-container">
            <h2 class="text-center mb-3">Forgot Password</h2>
            <p class="text-center text-muted mb-4">Please enter your username and contact number to verify your account.</p>
            <form action="ForgotPassword.php" method="POST">
                <div class="mb-3 form-group">
                    <i class="fas fa-user form-icon"></i>
                    <input type="text" name="username" class="form-control" placeholder="Enter your username" required>
                </div>
                <div class="mb-4 form-group">
                    <i class="fas fa-phone form-icon"></i>
                    <input type="text" name="contact_no" class="form-control" placeholder="Enter your contact number" required>
                </div>
                <button type="submit" class="btn btn-light w-100">Verify Account</button>
                <p class="text-center mt-4">Remember your password? <a href="SignIn.php" class="text-decoration-none text-info">Sign In</a></p>
            </form>
        </div>
    </div>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"></script>

    <?php if (!empty($alert_message)) { ?>
        <script>
            toastr.options = {
                "closeButton": true,
                "progressBar": true,
                "positionClass": "toast-top-right",
            };
            <?php if ($alert_type == 'error') { ?>
                toastr.error("<?php echo $alert_message; ?>", "Verification Failed");
            <?php } ?>
        </script>
    <?php } ?>
</body>

</html>