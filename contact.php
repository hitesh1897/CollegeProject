<?php
// This should be your database configuration file
include 'config.php';


// Variable to hold success or error messages
$alert_message = '';
$alert_type = '';

// Check if the form was submitted
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // --- 1. Sanitize and retrieve form data ---
    // Use mysqli_real_escape_string to prevent SQL injection
    $name = mysqli_real_escape_string($con, $_POST['name']);
    $email = mysqli_real_escape_string($con, $_POST['email']);
    $phone = mysqli_real_escape_string($con, $_POST['phone']);
    $message = mysqli_real_escape_string($con, $_POST['message']);

    // --- 2. Prepare the SQL statement (Prevents SQL Injection) ---
    $sql = "INSERT INTO contacts (full_name, email, phone, message) VALUES (?, ?, ?, ?)";

    if ($stmt = mysqli_prepare($con, $sql)) {
        // --- 3. Bind parameters to the statement ---
        // ssss = strings for all four parameters
        mysqli_stmt_bind_param($stmt, "ssss", $name, $email, $phone, $message);

        // --- 4. Execute the statement ---
        if (mysqli_stmt_execute($stmt)) {
            // Success
            $alert_message = '<strong>Success!</strong> Your message has been sent successfully.';
            $alert_type = 'success';
            header('Location: contact.php');
        } else {
            // Error
            $alert_message = '<strong>Error!</strong> Something went wrong. Please try again later.';
            $alert_type = 'error';
        }

        // --- 5. Close the statement ---
        mysqli_stmt_close($stmt);
    } else {
        $alert_message = '<strong>Error!</strong> Could not prepare the database query.';
        $alert_type = 'error';
    }

    // --- 6. Close the connection ---
    mysqli_close($con);
}
?>
<?php include 'header.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact Us | StyleHub</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">


    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" integrity="sha512-SnH5WK+bZxgPHs44uWIX+LLJAJ9/2PkPKZ5QiAj6Ta86w+fsb2TkcmfRyVX3pBnMFcV7oQPJkl9QevSCWr3W6A==" crossorigin="anonymous" referrerpolicy="no-referrer" />

    <style>
        /* --- Base Styles & Variables --- */
        :root {
            --bg-color: #0f0f1b;
            --card-color: #1c1c2e;
            --accent-color: #6a5af9;
            --accent-hover-color: #5a4ff7;
            --text-primary: #f0f0f0;
            --text-secondary: #a0a0c0;
            --input-bg: #121223;
            --border-color: #2e2e4d;
            --success-bg: #28a745;
            --error-bg: #dc3545;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background-color: var(--bg-color);
            color: var(--text-primary);
        }

        .contact-page-wrapper {
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 60px 20px;
            min-height: calc(100vh - 150px);
        }

        /* --- Main Container & Card --- */
        .contact-container {
            width: 100%;
            max-width: 1100px;
        }

        .contact-card {
            background-color: var(--card-color);
            border-radius: 20px;
            box-shadow: 0 15px 40px rgba(0, 0, 0, 0.5);
            display: flex;
            overflow: hidden;
        }

        /* --- Left Side: Contact Info --- */
        .contact-info {
            background-color: var(--accent-color);
            padding: 40px;
            flex-basis: 40%;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .contact-info h3 { font-size: 28px; margin-bottom: 15px; }
        .contact-info > p { font-size: 16px; color: rgba(255, 255, 255, 0.85); line-height: 1.6; margin-bottom: 30px; }
        .info-item { display: flex; align-items: center; margin-bottom: 20px; }
        .info-item i { font-size: 20px; width: 30px; color: var(--text-primary); }
        .info-item p { font-size: 16px; margin: 0; color: rgba(255, 255, 255, 0.9); }
        .social-icons { margin-top: 30px; }
        .social-icons a { color: var(--text-primary); text-decoration: none; font-size: 22px; margin-right: 20px; transition: color 0.3s ease; }
        .social-icons a:hover { color: var(--card-color); }

        /* --- Right Side: Contact Form --- */
        .contact-form { padding: 50px 40px; flex-basis: 60%; }
        .contact-form h3 { font-size: 28px; margin-bottom: 30px; color: var(--text-primary); }
        .input-group { position: relative; margin-bottom: 25px; }
        .input-group i { position: absolute; left: 15px; top: 50%; transform: translateY(-50%); color: var(--text-secondary); transition: color 0.3s ease; }
        .input-group input, .input-group textarea { width: 100%; padding: 15px 15px 15px 50px; background-color: var(--input-bg); border: 1px solid var(--border-color); border-radius: 8px; color: var(--text-primary); font-size: 16px; font-family: 'Poppins', sans-serif; transition: border-color 0.3s ease, box-shadow 0.3s ease; }
        .input-group input:focus, .input-group textarea:focus { outline: none; border-color: var(--accent-color); box-shadow: 0 0 10px rgba(106, 90, 249, 0.5); }
        .input-group input:focus ~ i, .input-group textarea:focus ~ i { color: var(--accent-color); }
        .input-group textarea { resize: vertical; }
        .btn-send { width: 100%; padding: 15px; background-color: var(--accent-color); color: #fff; border: none; border-radius: 8px; font-size: 18px; font-weight: 600; cursor: pointer; transition: background-color 0.3s ease, transform 0.2s ease; }
        .btn-send:hover { background-color: var(--accent-hover-color); transform: translateY(-2px); }

        /* --- NEW: Alert Message Styles --- */
        .alert {
            padding: 15px 20px;
            border-radius: 8px;
            color: white;
            margin-bottom: 25px;
            text-align: center;
            font-size: 16px;
        }
        .alert.success { background-color: var(--success-bg); }
        .alert.error { background-color: var(--error-bg); }

        /* --- Responsive Design --- */
        @media (max-width: 992px) {
            .contact-card { flex-direction: column; }
            .contact-info, .contact-form { flex-basis: 100%; }
            .contact-form { padding: 40px 30px; }
        }
        @media (max-width: 576px) {
            .contact-page-wrapper { padding: 30px 10px; }
            .contact-info, .contact-form { padding: 30px 20px; }
            .contact-info h3, .contact-form h3 { font-size: 24px; }
        }
    </style>
</head>
<body>

    <main class="contact-page-wrapper">
        <div class="contact-container">
            <div class="contact-card">
                <div class="contact-info">
                    <h3>Get in Touch</h3>
                    <p>We'd love to hear from you. Our team is always ready to help.</p>
                    <div class="info-item">
                        <i class="fas fa-map-marker-alt"></i>
                        <p>150 Feet Ring Road, Rajkot, Gujarat, India</p>
                    </div>
                    <div class="info-item">
                        <i class="fas fa-envelope"></i>
                        <p>contact@stylehub.com</p>
                    </div>
                    <div class="info-item">
                        <i class="fas fa-phone-alt"></i>
                        <p>+91 12345 67890</p>
                    </div>
                    <div class="social-icons">
                        <a href="#" aria-label="Facebook"><i class="fab fa-facebook-f"></i></a>
                        <a href="#" aria-label="Twitter"><i class="fab fa-twitter"></i></a>
                        <a href="#" aria-label="Instagram"><i class="fab fa-instagram"></i></a>
                        <a href="#" aria-label="LinkedIn"><i class="fab fa-linkedin-in"></i></a>
                    </div>
                </div>

                <div class="contact-form">
                    <h3>Send a Message</h3>

                    <?php
                    // Display the alert message here if it's set
                    if (!empty($alert_message)) {
                        echo "<div class='alert {$alert_type}'>{$alert_message}</div>";
                    }
                    ?>

                    <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="POST">
                        <div class="input-group">
                            <i class="fas fa-user"></i>
                            <input type="text" name="name" placeholder="Full Name" required>
                        </div>
                        <div class="input-group">
                            <i class="fas fa-envelope"></i>
                            <input type="email" name="email" placeholder="Email Address" required>
                        </div>
                        <div class="input-group">
                            <i class="fas fa-phone-alt"></i>
                            <input type="tel" name="phone" placeholder="Contact No.">
                        </div>
                        <div class="input-group">
                            <i class="fas fa-comment-dots"></i>
                            <textarea name="message" rows="5" placeholder="Your Message" required></textarea>
                        </div>
                        <button type="submit" class="btn-send">Send Message</button>
                    </form>
                </div>
            </div>
        </div>
    </main>

</body>
</html>

<?php
include 'footer.php';
?>