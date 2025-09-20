<?php
$currentPage = 'users';
include 'sidebar.php';
include '../config.php';
session_start();
$userData = [];

if (isset($_GET['id'])) {
    $user_id = $_GET['id'];
    $result = mysqli_query($con, "SELECT * FROM user_data WHERE `user_id` = '$user_id'");
    if ($result && mysqli_num_rows($result) > 0) {
        $userData = mysqli_fetch_assoc($result);
    } else {
        echo "<script>alert('User not found'); window.location.href='users.php';</script>";
        exit;
    }
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_SESSION['username'])) {
    $userid = $_GET['id'];
    $username  = $_POST['username'];
    $contact  = $_POST['contact'];
    $userrole  = $_POST['userRole'];

    $sql = "UPDATE `user_data` SET `username`='$username', `Contact`='$contact', `user_role`='$userrole' WHERE `user_id`='$userid'";
    $res = mysqli_query($con, $sql);
    if ($res > 0) {
        echo "<script>
                alert('User Updated successfully! 🎉');
                window.location.href = 'users.php'; 
              </script>";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<script src="https://cdn.tailwindcss.com"></script>
<link rel="stylesheet" href="style.css">

<head>
    <meta charset="UTF-8">
    <title>Edit User</title>

    <style>
        .text-danger {
            color: red;
        }

        .text-success {
            color: green;
        }
    </style>
</head>
<main class="main-content w-50">

    <header class="header">
        <button id="menu-btn" class="menu-btn">
            <i class="fas fa-bars"></i>
        </button>
        <h2 class="header-title">Edit User</h2>
        <div style="display: flex;" class="header-profile">
            <img src="https://placehold.co/40x40/9333ea/ffffff?text=A" alt="Admin" class="profile-img">
            <i class="fa-solid fa-bell"></i>

        </div>
    </header>

    <body class="bg-gray-100">
        <h1 class="text-2xl font-bold mb-6 text-center">Edit User</h1>
        <form id="editUserForm" method="POST" action="EditUser.php?id=<?php echo $user_id; ?>">
            <input type="hidden" id="originalUsername" value="<?php echo $userData['username']; ?>">

            <label class="block mb-2 font-medium">User Role</label>
            <select name="userRole" id="userRole" class="w-full p-2 mb-4 border rounded" required>
                <option value="">Select Role</option>
                <option value="admin" <?php if ($userData['user_role'] === 'admin') echo 'selected'; ?>>Admin</option>
                <option value="user" <?php if ($userData['user_role'] === 'user') echo 'selected'; ?>>User</option>
            </select>

            <label class="block mb-2 font-medium">Username</label>
            <input type="text" id="username" name="username" value="<?php echo $userData['username']; ?>" class="w-full p-2 border rounded mb-1" required>
            <div id="usernameMsg" class="mb-4 text-sm"></div>

            <label class="block mb-2 font-medium">Contact Number</label>
            <input type="text" id="contact" name="contact" maxlength="10" value="<?php echo $userData['Contact']; ?>" class="w-full p-2 border rounded mb-1" required>
            <div id="contactMsg" class="mb-4 text-sm"></div>

            <button type="submit" class="w-full bg-blue-600 text-white p-2 rounded font-semibold hover:bg-blue-700">Update</button>
        </form>
        <div id="sidebar-overlay" class="sidebar-overlay"></div>
</main>
<script src="script.js"></script>
<script>
    const usernameInput = document.getElementById("username");
    const contactInput = document.getElementById("contact");
    const userRoleInput = document.getElementById("userRole");
    const originalUsername = document.getElementById("originalUsername").value;
    const usernameMsg = document.getElementById("usernameMsg");
    const contactMsg = document.getElementById("contactMsg");

    let usernameValid = true;
    let contactValid = true;

    usernameInput.addEventListener("keyup", () => {
        const username = usernameInput.value.trim();
        if (username.length < 3) {
            usernameMsg.textContent = "Username must be at least 3 characters.";
            usernameMsg.className = "text-danger";
            usernameValid = false;
        } else if (username !== originalUsername) {
            fetch("../check_username.php", {
                    method: "POST",
                    headers: {
                        "Content-Type": "application/x-www-form-urlencoded"
                    },
                    body: "username=" + encodeURIComponent(username)
                })
                .then(response => response.json())
                .then(data => {
                    if (data === "taken") {
                        usernameMsg.textContent = "Username is already taken.";
                        usernameMsg.className = "text-danger";
                        usernameValid = false;
                    } else {
                        usernameMsg.textContent = "Username is available.";
                        usernameMsg.className = "text-success";
                        usernameValid = true;
                    }
                });
        } else {
            usernameMsg.textContent = "";
            usernameValid = true;
        }
    });

    contactInput.addEventListener("input", () => {
        contactInput.value = contactInput.value.replace(/\D/g, '');
        if (contactInput.value.length !== 10) {
            contactMsg.textContent = "Contact number must be exactly 10 digits.";
            contactMsg.className = "text-danger";
            contactValid = false;
        } else {
            contactMsg.textContent = "Valid contact number.";
            contactMsg.className = "text-success";
            contactValid = true;
        }
    });

    document.getElementById("editUserForm").addEventListener("submit", function(e) {
        const roleValid = userRoleInput.value !== "";
        if (!usernameValid || !contactValid || !roleValid) {
            e.preventDefault();
            alert("Please fix the form errors before submitting.");
        }
    });
</script>
</body>

</html>