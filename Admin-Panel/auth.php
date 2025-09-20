<?php
include '../config.php';
session_start();
if ($_SESSION['admin_username'] == NULL) {
    header("location:login.php");
    exit;
}
?>