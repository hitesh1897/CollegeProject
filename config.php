<?php

$con = mysqli_connect("localhost", "root", "", "fashionstore");
if(!$con)
{
  echo "Connection Failed: " . mysqli_connect_error();
}
?> 