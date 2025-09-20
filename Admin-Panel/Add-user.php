<?php
$currentPage = 'users';
include 'sidebar.php';
include '../config.php';
// Check the connection
if ($con->connect_error) {
    // Stop the script and show an error if the connection fails.
    die("Connection failed: " . $conn->connect_error);
}
$can_create_admin = false; // Default permission
if (isset($_SESSION['username'])) {
    // Your logic to determine if the current logged-in user can create other admins
    // For example, only another admin can create an admin.
    $currentUser = $_SESSION['username'];
    $stmt_check = $con->prepare("SELECT `user_role` FROM `user_data` WHERE `username` = ?");
    $stmt_check->bind_param("s", $currentUser);
    $stmt_check->execute();
    $result = $stmt_check->get_result();
    if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();
        if ($user['user_role'] === 'SuperAdmin') {
            $can_create_admin = true;
        }
    }
    $stmt_check->close();
}



if ($_SERVER["REQUEST_METHOD"] == "POST") {


    $userRole = $_POST['userRole'];
    $username = $_POST['username'];
    $contact = $_POST['contact'];
    $password = $_POST['password'];

    $hashed_password = password_hash($password, PASSWORD_DEFAULT);

    $sql = "INSERT INTO `user_data` (`username`, `password`, `Contact`, `user_role`) VALUES (?, ?, ?, ?)";
    $stmt = $con->prepare($sql);

    if ($stmt === false) {
        die("Error preparing statement: " . $con->error);
    }

    // b) Bind the actual variables to the placeholders
    // The "ssss" tells MySQL that all four parameters are strings.
    $stmt->bind_param("ssss", $username, $hashed_password, $contact, $userRole);

    // c) Execute the prepared statement
    if ($stmt->execute()) {
        // Success!
        echo "<script>
                alert('New user added successfully! 🎉');
                window.location.href = 'Add-user.php'; 
              </script>";
    } else {
        // Failure
        // Check for a duplicate username error
        if ($con->errno == 1062) {
            echo "<script>
                    alert('Error: Username already exists.');
                    window.history.back(); 
                   </script>";
        } else {
            echo "<script>
                    alert('Error: " . htmlspecialchars($stmt->error) . "');
                    window.history.back();
                   </script>";
        }
    }

    // d) Close the statement
    $stmt->close();
}

// --- 6. CLOSE THE DATABASE CONNECTION ---
$con->close();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add User</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" type="text/css" href="https://cdn.jsdelivr.net/npm/toastify-js/src/toastify.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.2.1/jquery.min.js"></script>
    <!-- Toastr -->
    <link rel="stylesheet" type="text/css" href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/css/toastr.min.css">
    <script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/js/toastr.min.js"></script>

    <link rel="stylesheet" href="style.css">
    <style>
        /* Custom styles for better aesthetics */
        body {
            font-family: 'Inter', sans-serif;
        }

        .form-container {
            max-width: 500px;
            margin: 2rem auto;
            padding: 2rem;
            border-radius: 0.75rem;
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
            background-color: #ffffff;
        }

        .form-title {
            font-size: 1.875rem;
            font-weight: 700;
            color: #1f2937;
            text-align: center;
            margin-bottom: 1.5rem;
        }

        .input-group {
            position: relative;
            margin-bottom: 1.5rem;
        }

        .input-field {
            width: 100%;
            padding: 0.75rem 1rem;
            border: 1px solid #d1d5db;
            border-radius: 0.5rem;
            transition: border-color 0.2s;
        }

        .input-field:focus {
            outline: none;
            border-color: #3b82f6;
            box-shadow: 0 0 0 2px rgba(59, 130, 246, 0.2);
        }

        .text-danger {
            color: #ef4444;
        }

        .text-success {
            color: green;
        }

        .error-message {
            color: #ef4444;
            font-size: 0.875rem;
            margin-top: 0.25rem;
            display: none;
            /* Hidden by default */
        }

        .password-toggle-icon {
            position: absolute;
            top: 50%;
            right: 1rem;
            transform: translateY(-50%);
            cursor: pointer;
            color: #6b7280;
        }

        .submit-button {
            width: 100%;
            padding: 0.75rem;
            background-color: #3b82f6;
            color: white;
            font-weight: 600;
            border-radius: 0.5rem;
            transition: background-color 0.2s;
        }

        .submit-button:hover {
            background-color: #2563eb;
        }
    </style>
</head>
<main class="main-content">
    <header class="header">
        <button id="menu-btn" class="menu-btn">
            <i class="fas fa-bars"></i>
        </button>
        <h2 class="header-title">Add User</h2>
        <div style="display: flex;" class="header-profile">
            <img src="https://placehold.co/40x40/9333ea/ffffff?text=A" alt="Admin" class="profile-img">
            <i class="fa-solid fa-bell"></i>

        </div>
    </header>

    <body class="bg-gray-100">

        <div class="form-container">
            <h1 class="form-title">Add New User</h1>
            <form id="signupForm" action="Add-user.php" method="POST">
                <div class="input-group">
                    <label for="userRole" class="block mb-2 text-sm font-medium text-gray-700">User Role</label>
                    <select id="userRole" name="userRole" class="input-field" required>
                        <option value="">Select a role</option>
                        <option id="admin" value="admin">Admin</option>
                        <option id="user" value="user">user</option>
                    </select>
                </div>
                <div class="input-group">
                    <label for="username" class="block mb-2 text-sm font-medium text-gray-700">Username</label>
                    <input type="text" id="username" name="username" class="input-field" required>
                    <div id="usernameHelpBlock" class=""></div>
                </div>

                <div class="input-group">
                    <label for="contact" class="block mb-2 text-sm font-medium text-gray-700">Contact Number</label>
                    <input type="text" id="contact" name="contact" maxlength="10" class="input-field" required>
                    <div id="contactHelpBlock" class=""></div>
                </div>

                <div class="input-group">
                    <label for="password" class="block mb-2 text-sm font-medium text-gray-700">Password</label>
                    <div class="relative">
                        <input type="password" id="password" name="password" class="input-field pr-10" required>
                        <i id="eye-icon" class="fas fa-eye password-toggle-icon"></i>
                    </div>
                    <div id="passwordHelpBlock" class="">

                    </div>
                </div>

                <div class="input-group">
                    <label for="confirmPassword" class="block mb-2 text-sm font-medium text-gray-700">Confirm Password</label>
                    <input type="password" id="confirm_password" class="input-field" required>
                </div>

                <button type="submit" id="signup" class="submit-button" disabled>Add User</button>
            </form>
        </div>
        <div id="sidebar-overlay" class="sidebar-overlay"></div>
</main>
<script type="text/javascript" src="https://cdn.jsdelivr.net/npm/toastify-js"></script>

<script src="script.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const passwordInput = document.getElementById('password');
        const usernameInput = document.getElementById('username');
        const usernameHelpBlock = document.getElementById('usernameHelpBlock');
        const eyeIcon = document.getElementById('eye-icon');
        const confirmPasswordInput = document.getElementById('confirm_password');
        const btn = document.getElementById('signup');
        const passwordHelpBlock = document.getElementById('passwordHelpBlock');
        const form = document.getElementById('signupForm');
        const contactInput = document.getElementById('contact');
        const contactHelpBlock = document.getElementById('contactHelpBlock');

        const urlParams = new URLSearchParams(window.location.search);


        // Validation state tracking
        let validationState = {
            password: false,
            confirmPassword: false,
            username: false,
            contact: false
        };

        // Function to check if all validations pass and enable/disable button
        function updateButtonState() {
            // MODIFIED: Added contact validation check
            const allValid = validationState.password && validationState.confirmPassword && validationState.username && validationState.contact;
            btn.disabled = !allValid;

            // Optional: Add visual feedback to button
            if (allValid) {
                btn.classList.remove('opacity-50', 'cursor-not-allowed');
            } else {
                btn.classList.add('opacity-50', 'cursor-not-allowed');
            }
        }


        eyeIcon.addEventListener('click', function() {
            const type = passwordInput.type === 'password' ? 'text' : 'password';
            const confirmType = confirmPasswordInput.type === 'password' ? 'text' : 'password';
            passwordInput.type = type;
            confirmPasswordInput.type = confirmType;
            this.classList.toggle('fa-eye');
            this.classList.toggle('fa-eye-slash');
        });

        passwordInput.addEventListener('input', function validatePassword() {
            let password = this.value;
            let helpText = passwordHelpBlock;

            let minLength = password.length >= 8;
            let hasUpper = /[A-Z]/.test(password);
            let hasLower = /[a-z]/.test(password);
            let hasNumber = /[0-9]/.test(password);
            let hasSpecial = /[!@#$%^&*(),.?":{}|<>]/.test(password);

            if (!minLength || !hasUpper || !hasLower || !hasNumber || !hasSpecial) {
                passwordInput.style.color = 'red';
                helpText.classList.remove('text-success');
                helpText.classList.add('text-danger');

                helpText.innerHTML = `
                    Password must have:<br>
                    ${minLength ? '✅' : '❌'} At least 8 characters<br>
                    ${hasUpper ? '✅' : '❌'} An uppercase letter<br>
                    ${hasLower ? '✅' : '❌'} A lowercase letter<br>
                    ${hasNumber ? '✅' : '❌'} A number<br>
                    ${hasSpecial ? '✅' : '❌'} A special character
                    `;
                validationState.password = false;
            } else {
                passwordInput.style.color = 'green';
                helpText.classList.remove('text-danger');
                helpText.classList.add('text-success');
                helpText.textContent = '✅ Password is strong';
                validationState.password = true;
            }

            passwordMatch();
            updateButtonState();
        });

        function passwordMatch() {
            if (passwordInput.value !== confirmPasswordInput.value || confirmPasswordInput.value === '') {
                confirmPasswordInput.style.color = "red";
                validationState.confirmPassword = false;
            } else {
                confirmPasswordInput.style.color = "green";
                validationState.confirmPassword = true;
            }
            updateButtonState();
        }

        confirmPasswordInput.addEventListener('keyup', passwordMatch);
        confirmPasswordInput.addEventListener('blur', passwordMatch);

        usernameInput.addEventListener('keyup', function CheckUsername() {
            const username = usernameInput.value.trim();

            if (username.length >= 3) {
                fetch('../check_username.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded',
                        },
                        body: 'username=' + encodeURIComponent(username)
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data === 'taken') {

                            usernameHelpBlock.textContent = 'Username already exists.';
                            usernameHelpBlock.classList.remove('text-success');
                            usernameHelpBlock.classList.add('text-danger');
                            validationState.username = false;
                        } else if (data === 'available') {

                            usernameHelpBlock.textContent = 'Username is available.';
                            usernameHelpBlock.classList.remove('text-danger');
                            usernameHelpBlock.classList.add('text-success');
                            validationState.username = true;
                        } else {
                            usernameHelpBlock.textContent = 'Error checking username.';
                            usernameHelpBlock.classList.add('text-danger');
                            validationState.username = false;
                        }
                        updateButtonState();
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        usernameHelpBlock.textContent = 'Error checking username.';
                        usernameHelpBlock.classList.add('text-danger');
                        validationState.username = false;
                        updateButtonState();
                    });
            } else {
                usernameHelpBlock.textContent = '';
                validationState.username = false;
                updateButtonState();
            }
        });

        // --- ADDED: Contact Validation ---
        function validateContact() {
            // Ensure only digits are entered
            contactInput.value = contactInput.value.replace(/\D/g, '');

            if (contactInput.value.length === 10) {
                contactInput.style.color = 'green';
                contactHelpBlock.textContent = '✅ Valid contact number';
                contactHelpBlock.classList.remove('text-danger');
                contactHelpBlock.classList.add('text-success');
                validationState.contact = true;
            } else {
                contactInput.style.color = 'red';
                contactHelpBlock.textContent = 'Contact number must be 10 digits.';
                contactHelpBlock.classList.remove('text-success');
                contactHelpBlock.classList.add('text-danger');
                validationState.contact = false;
            }

            // If field is empty, clear the message
            if (contactInput.value.length === 0) {
                contactHelpBlock.textContent = '';
            }

            updateButtonState();
        }

        contactInput.addEventListener('input', validateContact);
        // --- END of Contact Validation ---

        // MODIFIED: Prevent form submission if any validations fail
        form.addEventListener('submit', function(e) {
            const allValid = validationState.password && validationState.confirmPassword && validationState.username && validationState.contact;
            if (!allValid) {
                e.preventDefault();
                alert('Please complete all required fields correctly before submitting.');
                return false;
            }
        });


    });
</script>
</body>

</html>