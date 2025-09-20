<?php
include 'config.php';
session_start();

$cartid = $_GET['id'];
$deletequery = "DELETE FROM `cart` WHERE `cart_id`='$cartid'";
$delres = mysqli_query($con, $deletequery);

if ($delres > 0) {
  header("Location: cart.php?removed=true");
  exit;
} else {
  header("Location: cart.php?removed=false");
  exit;
}
