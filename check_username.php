<?php
include 'config.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['username'])) {
  $username = mysqli_real_escape_string($con, $_POST['username']);

  $query = "SELECT `username` FROM `user_data` WHERE `username` = '$username'";
  $result = mysqli_query($con, $query);

  if (mysqli_num_rows($result) > 0) {
    echo json_encode("taken");
  } else {
    echo json_encode("available");
  }
}
?>
