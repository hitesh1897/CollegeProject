<?php
include 'auth.php';
include '../config.php'; // Database connection

// --- Handle Delete Request ---
$alert_message = '';
if (isset($_GET['delete_id'])) {
    // Sanitize the ID to ensure it's an integer
    $message_id_to_delete = intval($_GET['delete_id']);

    // Use a prepared statement to prevent SQL injection
    $sql_delete = "DELETE FROM contact_messages WHERE message_id = ?";
    if ($stmt = mysqli_prepare($con, $sql_delete)) {
        mysqli_stmt_bind_param($stmt, "i", $message_id_to_delete);
        if (mysqli_stmt_execute($stmt)) {
            // Use a session flash message or a simple GET param for feedback
            header('Location: contact-messages.php?status=deleted');
            exit();
        } else {
            $alert_message = '<div class="alert error">Error deleting message.</div>';
        }
        mysqli_stmt_close($stmt);
    }
}

// Check for status messages from redirects
if (isset($_GET['status']) && $_GET['status'] == 'deleted') {
    $alert_message = '<div class="alert success">Message deleted successfully.</div>';
}


// --- Fetch All Messages ---
// --- Fetch All Messages ---
$sql_fetch = "SELECT message_id, full_name, email, phone, message, received_at FROM contacts ORDER BY received_at DESC";
$result = mysqli_query($con, $sql_fetch);

// Add this check to see if the query failed
if (!$result) {
    die("<strong>Database Query Failed:</strong> " . mysqli_error($con));
}

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact Messages - Admin Panel</title>
    <link rel="stylesheet" href="style.css"> <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css">
    <style>
        /* Additional styles for action buttons and alerts */
        .action-btn {
            display: inline-block;
            padding: 6px 12px;
            margin: 0 4px;
            border-radius: 5px;
            color: #fff;
            text-decoration: none;
            font-size: 14px;
            transition: transform 0.2s ease;
        }
        .action-btn:hover {
            transform: scale(1.05);
        }
        .btn-reply { background-color: #28a745; } /* Green */
        .btn-delete { background-color: #dc3545; } /* Red */

        .data-table td.message-col {
            max-width: 350px;
            white-space: pre-wrap; /* Allows text to wrap */
            word-wrap: break-word;
        }
        .alert {
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 5px;
            color: white;
            text-align: center;
        }
        .alert.success { background-color: #28a745; }
        .alert.error { background-color: #dc3545; }
    </style>
</head>

<body>
    <div class="container">
        <?php
        // Set the current page for the sidebar active state
        $currentPage = 'contacts';
        include 'sidebar.php';
        ?>

        <main class="main-content">
            <header class="header">
                <button id="menu-btn" class="menu-btn">
                    <i class="fas fa-bars"></i>
                </button>
                <h2 class="header-title">Contact Messages</h2>
                <div class="header-profile">
                    <i class="fas fa-bell"></i>
                    <img src="https://placehold.co/40x40/9333ea/ffffff?text=A" alt="Admin" class="profile-img">
                </div>
            </header>

            <div class="page-content">
                <div class="content-card">
                    <h3 class="content-card-title">Inbox</h3>

                    <?php echo $alert_message; // Display delete status message ?>

                    <div class="table-wrapper">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Received</th>
                                    <th>From</th>
                                    <th>Email & Phone</th>
                                    <th>Message</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                if (mysqli_num_rows($result) > 0) {
                                    while ($row = mysqli_fetch_assoc($result)) {
                                ?>
                                <tr>
                                    <td><?php echo date('d M Y, h:i A', strtotime($row['received_at'])); ?></td>
                                    <td><?php echo htmlspecialchars($row['full_name']); ?></td>
                                    <td>
                                        <a href="mailto:<?php echo htmlspecialchars($row['email']); ?>"><?php echo htmlspecialchars($row['email']); ?></a>
                                        <br>
                                        <?php echo htmlspecialchars($row['phone']); ?>
                                    </td>
                                    <td class="message-col"><?php echo htmlspecialchars($row['message']); ?></td>
                                    <td>
                                        <a href="mailto:<?php echo htmlspecialchars($row['email']); ?>" class="action-btn btn-reply">
                                            <i class="fas fa-reply"></i> Reply
                                        </a>
                                        <a href="contact-messages.php?delete_id=<?php echo $row['message_id']; ?>" class="action-btn btn-delete" onclick="return confirm('Are you sure you want to delete this message?');">
                                            <i class="fas fa-trash"></i> Delete
                                        </a>
                                    </td>
                                </tr>
                                <?php
                                    }
                                } else {
                                    echo '<tr><td colspan="5" style="text-align:center;">No messages found.</td></tr>';
                                }
                                ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <div id="sidebar-overlay" class="sidebar-overlay"></div>
    <script src="script.js"></script>
</body>

</html>