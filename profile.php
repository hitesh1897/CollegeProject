<?php
include 'header.php'; // Includes your site's header and starts the session
include 'config.php'; // Your database connection

// Check if the user is logged in using the 'user_username' session variable.
if (!isset($_SESSION['user_username'])) {
    header("Location: login.php");
    exit();
}

// Get the user's username from the session
$session_username = $_SESSION['user_username'];
$username = '';
$contact = '';

// Fetch user data from the database using the USERNAME
$sql = "SELECT username, Contact FROM user_data WHERE username = ?";
$stmt = $con->prepare($sql);
if ($stmt) {
    $stmt->bind_param("s", $session_username);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();
        $username = htmlspecialchars($user['username']);
        $contact = htmlspecialchars($user['Contact']);
    } else {
        echo "Error: User not found.";
        exit();
    }
    $stmt->close();
}
$con->close();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - StyleHub</title>
    <link rel="stylesheet" href="./Assets/Css/main.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" />
    <style>
        /* --- NEW: Redesigned Profile Page Styling --- */
        body {
            background-color: #f4f7f6;
            /* A subtle background color for the page */
        }

        .profile-container {
            font-family: 'Poppins', sans-serif;
            /* A more modern font */
            display: flex;
            max-width: 900px;
            margin: 60px auto;
            background-color: #ffffff;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
            overflow: hidden;
            /* Ensures the child elements conform to the border radius */
        }

        /* Left Sidebar for Avatar and Name */
        .profile-sidebar {
            width: 35%;
            background: linear-gradient(135deg, #2c3e50, #34495e);
            color: #ffffff;
            padding: 40px 20px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
        }

        .profile-avatar {
            font-size: 80px;
            /* Large user icon */
            margin-bottom: 20px;
            border: 4px solid #ffffff;
            border-radius: 50%;
            padding: 20px;
            background-color: rgba(255, 255, 255, 0.1);
        }

        .profile-sidebar h2 {
            margin: 0;
            font-size: 1.8rem;
            font-weight: 600;
        }

        /* Right Side for Main Info and Actions */
        .profile-main {
            width: 65%;
            padding: 40px;
        }

        .profile-main h1 {
            font-size: 2.2rem;
            color: #333;
            margin-bottom: 30px;
            border-bottom: 2px solid #f0f0f0;
            padding-bottom: 15px;
        }

        .info-item {
            display: flex;
            align-items: center;
            font-size: 1.1rem;
            color: #555;
            margin-bottom: 25px;
        }

        .info-item i {
            font-size: 1.5rem;
            color: #34495e;
            width: 40px;
            text-align: center;
            margin-right: 20px;
        }

        .info-item span {
            font-weight: 500;
        }

        .profile-actions {
            margin-top: 40px;
            display: flex;
            gap: 15px;
        }

        .action-btn {
            padding: 12px 20px;
            border: none;
            border-radius: 8px;
            font-size: 0.95rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            text-align: center;
        }

        .action-btn.primary {
            background-color: #34495e;
            color: #ffffff;
        }

        .action-btn.primary:hover {
            background-color: #2c3e50;
            transform: translateY(-2px);
        }

        .action-btn.secondary {
            background-color: #e2e8f0;
            color: #333;
        }

        .action-btn.secondary:hover {
            background-color: #cbd5e1;
        }

        /* --- Modal Styling (No changes needed here) --- */
        .modal {
            display: none;
            position: fixed;
            z-index: 10000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.6);
            justify-content: center;
            align-items: center;
        }

        .modal.is-open {
            display: flex;
        }

        .modal-content {
            background-color: #fff;
            padding: 30px;
            border-radius: 10px;
            width: 90%;
            max-width: 450px;
            text-align: left;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.3);
            animation: fadeIn 0.3s;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: scale(0.9);
            }

            to {
                opacity: 1;
                transform: scale(1);
            }
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .modal-header h2 {
            margin: 0;
            font-size: 1.8rem;
        }

        .close-btn {
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #333;
        }

        .form-group input {
            width: 100%;
            padding: 12px;
            border: 1px solid #ccc;
            border-radius: 8px;
            font-size: 1rem;
        }

        .save-btn {
            width: 100%;
            padding: 15px;
            background-color: #10b981;
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 1.1rem;
            cursor: pointer;
        }

        .save-btn:hover {
            background-color: #059669;
        }

        .toast {
            visibility: hidden;
            min-width: 250px;
            background-color: #10b981;
            color: #fff;
            text-align: center;
            border-radius: 8px;
            padding: 1rem;
            position: fixed;
            z-index: 99999;
            right: 30px;
            top: 30px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
            font-size: 1rem;
            transition: all 0.5s ease;
            opacity: 0;
        }

        .toast.show {
            visibility: visible;
            opacity: 1;
            top: 50px;
        }
    </style>
</head>

<body>

    <div class="profile-container">
        <div class="profile-sidebar">
            <div class="profile-avatar">
                <i class="fa-solid fa-user"></i>
            </div>
            <h2 id="display_username_sidebar"><?php echo $username; ?></h2>
        </div>

        <div class="profile-main">
            <h1>Account Details</h1>
            <div class="info-item">
                <i class="fa-solid fa-id-card"></i>
                <span id="display_username_main"><?php echo $username; ?></span>
            </div>
            <div class="info-item">
                <i class="fa-solid fa-phone"></i>
                <span id="display_contact"><?php echo $contact; ?></span>
            </div>

            <div class="profile-actions">
                <button id="editProfileBtn" class="action-btn primary">Edit Profile</button>
            </div>
        </div>
    </div>

    <div id="editProfileModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Edit Your Information</h2>
                <span class="close-btn">&times;</span>
            </div>
            <form id="editProfileForm">
                <div class="form-group">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username" value="<?php echo $username; ?>" required>
                </div>
                <div class="form-group">
                    <label for="contact">Contact Number</label>
                    <input type="tel" id="contact" name="contact" value="<?php echo $contact; ?>" required pattern="[0-9]{10}">
                </div>
                <button type="submit" class="save-btn">Save Changes</button>
            </form>
        </div>
    </div>

    <div id="toast" class="toast"></div>

    <?php include 'footer.php'; ?>

    <script>
        const editProfileBtn = document.getElementById('editProfileBtn');
        const modal = document.getElementById('editProfileModal');
        const closeBtn = document.querySelector('.modal-content .close-btn');
        const editForm = document.getElementById('editProfileForm');

        const openModal = () => modal.classList.add('is-open');
        const closeModal = () => modal.classList.remove('is-open');

        editProfileBtn.addEventListener('click', openModal);
        closeBtn.addEventListener('click', closeModal);
        window.addEventListener('click', (event) => {
            if (event.target === modal) {
                closeModal();
            }
        });

        editForm.addEventListener('submit', function(event) {
            event.preventDefault();
            const formData = new FormData(this);

            fetch('update_profile.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    showToast(data.message, data.success ? 'success' : 'error');
                    if (data.success) {
                        const newUsername = formData.get('username');
                        const newContact = formData.get('contact');
                        // Update all displayed info on the page without reloading
                        document.getElementById('display_username_sidebar').textContent = newUsername;
                        document.getElementById('display_username_main').textContent = newUsername;
                        document.getElementById('display_contact').textContent = newContact;
                        closeModal();
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showToast('An unexpected error occurred.', 'error');
                });
        });

        function showToast(message, type = 'success') {
            const toast = document.getElementById('toast');
            toast.textContent = message;
            toast.style.backgroundColor = type === 'error' ? '#ef4444' : '#10b981';
            toast.classList.add('show');
            setTimeout(() => {
                toast.classList.remove('show');
            }, 3000);
        }
    </script>
</body>

</html>