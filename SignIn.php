<?php
include 'config.php';
session_start();
$alert = false; // Initialize alert variable

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
  $username = $_POST['username'] ?? '';
  $password = $_POST['password'] ?? '';

  if (!empty($username) && !empty($password)) {
    // 1. Prepare the statement to fetch the user by username ONLY
    $stmt = mysqli_prepare($con, "SELECT * FROM `user_data` WHERE `username` = ? AND `user_Role`='user' AND `blocked` = 'No'");

    // 2. Bind the username
    mysqli_stmt_bind_param($stmt, "s", $username);

    // 3. Execute and get the result
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $user = mysqli_fetch_assoc($result);

    // 4. Check if a user was found
    if ($user) {
      // 5. Verify the password:
      // Check if it matches a HASHED password OR if it's a plain text match
      if (password_verify($password, $user['password']) || $user['password'] === $password) {
        // Password is correct, so start a new session
        $_SESSION['user_username'] = $user['username'];
        header("Location: index.php");
        exit();
      }
    }

    // If user is not found OR password doesn't match, trigger the alert
    $alert = true;
    header("Location: SignIn.php");
  } else {
    $alert = true;
    header("Location: SignIn.php");
  }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Fashion Login</title>
  <meta name="description" content="Fashion Login Page">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
  <style>
    body {
      background: url('./Assets/images/Background.jpeg') no-repeat center center fixed;
      background-size: cover;
      color: #fff;
      font-family: 'Segoe UI', sans-serif;
    }

    .login-container {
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
      /* ADDED: Padding to prevent text from overlapping the icon */
      padding-right: 40px;
    }

    /* ADDED: Style for the new eye icon */
    #togglePassword {
      position: absolute;
      right: 15px;
      top: 50%;
      transform: translateY(-50%);
      color: #aaa;
      cursor: pointer;
    }

    @media (max-width: 576px) {
      .login-container {
        padding: 25px;
      }
    }
  </style>
</head>

<body>
  <div class="container vh-100 d-flex justify-content-center align-items-center">
    <div class="col-md-5 login-container">
      <h2 class="text-center mb-4">Sign In</h2>
      <form action="SignIn.php" id="userForm" method="POST">
        <div class="mb-3 form-group">
          <i class="fas fa-envelope form-icon"></i>
          <input type="Username" name="username" class="form-control" placeholder="Username" required>
        </div>
        <div class="mb-3 form-group">
          <i class="fas fa-lock form-icon"></i>
          <input type="password" name="password" id="password" class="form-control" placeholder="Password" required>
          <i class="fas fa-eye" id="togglePassword"></i>
        </div>
        <div class="d-flex justify-content-between align-items-center mb-3">
          <div class="form-check">
            <input class="check-input" type="checkbox" id="rememberMe">
            <label class="form-check-label" for="rememberMe">Remember me</label>
          </div>
          <a href="ForgotPassword.php" class="text-decoration-none text-light">Forgot Password?</a>
        </div>
        <button type="submit" id="signin" name="signin" class="btn btn-light w-100">Sign In</button>
        <p class="text-center mt-3">Don't have an account? <a href="SignUp.php" class="text-decoration-none text-info">SignUp</a></p>
      </form>
    </div>
  </div>
  <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css">
  <script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"></script>

  <script>
    $(document).ready(function() {
      // Get the toggle icon and password field
      const togglePassword = $('#togglePassword');
      const password = $('#password');

      togglePassword.on('click', function() {
        // Toggle the type attribute
        const type = password.attr('type') === 'password' ? 'text' : 'password';
        password.attr('type', type);

        // Toggle the eye / eye-slash icon
        $(this).toggleClass('fa-eye fa-eye-slash');
      });
    });
  </script>

  <?php if ($alert) { ?>
    <script>
      toastr.error("Invalid Username or Password.", "Login Failed");
    </script>
  <?php } ?>
</body>

</html>