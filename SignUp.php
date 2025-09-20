<?php
include 'config.php';
session_start();
if ($_SERVER['REQUEST_METHOD'] == 'POST') {

  $username = $_POST['username'];
  $contact = $_POST['contact'];
  $password = $_POST['password'];
  if (isset($_POST['username']) && isset($_POST['contact']) && isset($_POST['password'])) {
    $insert_query = "INSERT INTO `user_data` (`username`, `Contact`, `password`) VALUES ('$username', '$contact', '$password')";
    $result = mysqli_query($con, $insert_query);

    if ($result == 1) {
      $_SESSION['username'] = $username;


      header("Location: Signin.php");
    } else {
      echo "<script>alert('Registration failed. Please try again.');</script>";
    }
  }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Register - Fashion</title>
  <!-- Bootstrap CSS -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <!-- Font Awesome -->
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
  <style>
    body {
      background: url('./Assets/images/Background.jpeg') no-repeat center center fixed;
      background-size: cover;
      background-position: center;
      color: #fff;
      font-family: 'Segoe UI', sans-serif;
    }

    .register-container {
      background-color: rgba(0, 0, 0, 0.75);
      padding: 40px;
      border-radius: 15px;
      box-shadow: 0 0 20px hsla(0, 0.00%, 100.00%, 0.20);
    }

    .form-control {
      background-color: #222;
      color: #fff;
      border: 1px solid #444;
    }

    .form-control::placeholder {
      color: #ccc;
    }


    .btn-light {
      background-color: white;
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

    #eye-icon {
      position: absolute;
      right: 15px;
      top: 50%;
      transform: translateY(-50%);
      color: #aaa;
      cursor: pointer;
    }

    @media (max-width: 576px) {
      .register-container {
        padding: 25px;
      }
    }
  </style>
</head>

<body>
  <div class="container vh-100 d-flex justify-content-center align-items-center">
    <div class="col-md-6 register-container">
      <h2 class="text-center mb-4">Create Account</h2>
      <form action="SignUp.php" id="signupForm" method="POST">
        <div class="mb-3 form-group">
          <i class="fas fa-user form-icon"></i>
          <input type="text" name="username" id="username" class="form-control" placeholder="Username" required>

        </div>
        <p id="usernameHelpBlock" class="form-text"></p>
        <div class="mb-3 form-group">
          <i class="fas fa-phone form-icon"></i>
          <input type="text" name="contact" id="contact" maxlength="10" class="form-control" placeholder="Contact Number" required>
        </div>
        <div class="mb-3 form-group d-flex align-items-center">
          <i class="fas fa-lock form-icon"></i>
          <input type="password" name="password" id="password" class="form-control" placeholder="Password" required><i id="eye-icon" class="fa-solid fa-eye "></i><br>

        </div>
        <p id="passwordHelpBlock" class="form-text text-danger"></p>
        <div class="mb-3 form-group ">
          <i class="fas fa-lock form-icon"></i>
          <input type="password" name="confirm_password" id="confirm_password" class="form-control" placeholder="Confirm Password" required>
        </div>
        <button type="submit" name="signup" id="signup" class="btn btn-light w-100" disabled>SignUp</button>
        <p class="text-center mt-3">Already have an account? <a href="Signin.php" class="text-decoration-none text-info">Sign In</a></p>
      </form>
    </div>
  </div>

  <!-- Bootstrap JS -->
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>
  <script src="./Assets/Scripts/script.js"></script>


</body>

</html>