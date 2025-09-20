<?php
include 'auth.php';
$currentPage = "users";
include "sidebar.php";
?>

<head>
    <title>Users</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.0.0/css/all.min.css" integrity="sha512-DxV+EoADOkOygM4IR9yXP8Sb2qwgidEmeqAEmDKIOfPRQZOWbXCzLC6vjbZyy0vPisbH2SyW27+ddLVCN+OMzQ==" crossorigin="anonymous" referrerpolicy="no-referrer" />
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.2.1/jquery.min.js"></script>
    <link rel="stylesheet" type="text/css" href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/css/toastr.min.css">
    <script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/js/toastr.min.js"></script>

    <link rel="stylesheet" href="style.css">
    <style>
        /* --- Pagination Styles --- */
        .pagination-controls {
            display: flex;
            justify-content: center;
            align-items: center;
            margin-top: 2rem;
            gap: 0.5rem;
        }

        .pagination-controls button {
            background-color: #f0f2f5;
            border: 1px solid #dde1e6;
            color: #555;
            padding: 0.5rem 0.8rem;
            border-radius: 4px;
            cursor: pointer;
            transition: background-color 0.3s;
        }

        .pagination-controls button:hover {
            background-color: #e9ecef;
        }

        .pagination-controls button.active {
            background-color: #007bff;
            color: #ffffff;
            border-color: #007bff;
        }

        .pagination-controls button:disabled {
            cursor: not-allowed;
            opacity: 0.6;
        }

        /* --- Status Badge Styles --- */
        .status-badge {
            padding: 0.2rem 0.6rem;
            border-radius: 12px;
            font-size: 0.8rem;
            font-weight: 600;
            color: #fff;
            text-align: center;
        }

        .status-active {
            background-color: #28a745; /* Green */
        }

        .status-blocked {
            background-color: #dc3545; /* Red */
        }

        /* --- NEW / IMPROVED: Action Button Styles --- */
        .btn-action {
            display: inline-flex;
            align-items: center;
            gap: 0.4rem; /* Space between icon and text */
            padding: 0.4rem 0.8rem;
            font-size: 0.85rem;
            width: 100px;
            font-weight: 500;
            text-align: center;
            text-decoration: none;
            color: #ffffff;
            border: none;
            border-radius: 10px;
            cursor: pointer;
            transition: background-color 0.2s ease-in-out;
        }
        
        /* Style for the 'Block' button */
        .btn-action.delete {
            background-color: #dc3545; /* Red */
        }

        .btn-action.delete:hover {
            background-color: #c82333; /* Darker Red */
        }
        
        /* Style for the 'Activate' button */
        .btn-action.activate {
            background-color: #28a745; /* Green */
        }
        
        .btn-action.activate:hover {
            background-color: #218838; /* Darker Green */
        }
    </style>
</head>

<main class="main-content">
    <header class="header">
        <button id="menu-btn" class="menu-btn"><i class="fas fa-bars"></i></button>
        <h2 class="header-title">Users</h2>
        <div class="header-profile">
            <i class="fa-solid fa-bell"></i>
            <img src="https://placehold.co/40x40/9333ea/ffffff?text=A" alt="Admin" class="profile-img">
        </div>
    </header>

    <div class="page-content">
        <div class="content-card">
            <div class="header-actions">
                <a href="Add-user.php" class="btn"><i class="fas fa-plus"></i> Add New user</a>
            </div>
            <h3 class="content-card-title">All Users</h3>
            <div class="table-wrapper">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Username</th>
                            <th>Contact</th>
                            <th>UserRole</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        include '../config.php';
                        $sql = "SELECT * FROM `user_data` WHERE user_role='user'";
                        $result = mysqli_query($con, $sql);

                        if ($result && mysqli_num_rows($result) > 0) {
                            while ($row = mysqli_fetch_assoc($result)) {
                        ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($row['username']); ?></td>
                                    <td><?php echo htmlspecialchars($row['Contact']); ?></td>
                                    <td><?php echo htmlspecialchars($row['user_role']); ?></td>
                                    <td>
                                        <?php if ($row['blocked'] == 'No') : ?>
                                            <span class="status-badge status-active">Active</span>
                                        <?php else : ?>
                                            <span class="status-badge status-blocked">Blocked</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="action-buttons">
                                            <?php
                                            if ($row['blocked'] == 'No') {
                                                $action_url = "toggle_user_status.php?id={$row['user_id']}&status=Yes";
                                                $button_class = "btn-action delete";
                                                $button_text = "Block";
                                                $button_icon = "fas fa-ban";
                                                $confirm_msg = "Are you sure you want to block this user?";
                                            } else {
                                                $action_url = "toggle_user_status.php?id={$row['user_id']}&status=No";
                                                $button_class = "btn-action activate";
                                                $button_text = "Activate";
                                                $button_icon = "fas fa-check-circle";
                                                $confirm_msg = "Are you sure you want to activate this user?";
                                            }
                                            ?>
                                            <a href="<?php echo $action_url; ?>" class="<?php echo $button_class; ?>" title="<?php echo $button_text; ?>" onclick="return confirm('<?php echo $confirm_msg; ?>');">
                                                <i class="<?php echo $button_icon; ?>"></i> <?php echo $button_text; ?>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                        <?php
                            }
                        } else {
                            echo '<tr><td colspan="5" style="text-align:center; padding: 2rem;">No Users found. Click "Add New user" to start.</td></tr>';
                        }
                        ?>
                    </tbody>
                </table>
                <div id="pagination-controls" class="pagination-controls"></div>
            </div>
        </div>
    </div>
</main>
</div>

<div id="sidebar-overlay" class="sidebar-overlay"></div>
<script src="script.js"></script>
<script>
    // Your existing pagination script remains unchanged
    document.addEventListener('DOMContentLoaded', function() {
        const rowsPerPage = 6;
        const table = document.querySelector('.data-table');
        if (!table) return;
        const tableBody = table.querySelector('tbody');
        const allRows = tableBody.querySelectorAll('tr');
        const paginationControls = document.getElementById('pagination-controls');
        if (allRows.length <= rowsPerPage) {
            if (paginationControls) paginationControls.style.display = 'none';
            return;
        }
        const pageCount = Math.ceil(allRows.length / rowsPerPage);
        let currentPage = 1;

        function setupPagination() {
            paginationControls.innerHTML = '';
            const prevButton = document.createElement('button');
            prevButton.innerText = 'Prev';
            prevButton.addEventListener('click', () => {
                if (currentPage > 1) {
                    currentPage--;
                    displayPage(currentPage);
                }
            });
            paginationControls.appendChild(prevButton);
            for (let i = 1; i <= pageCount; i++) {
                const btn = document.createElement('button');
                btn.innerText = i;
                btn.addEventListener('click', () => {
                    currentPage = i;
                    displayPage(currentPage);
                });
                paginationControls.appendChild(btn);
            }
            const nextButton = document.createElement('button');
            nextButton.innerText = 'Next';
            nextButton.addEventListener('click', () => {
                if (currentPage < pageCount) {
                    currentPage++;
                    displayPage(currentPage);
                }
            });
            paginationControls.appendChild(nextButton);
        }

        function displayPage(page) {
            const startIndex = (page - 1) * rowsPerPage;
            const endIndex = startIndex + rowsPerPage;
            allRows.forEach(row => row.style.display = 'none');
            for (let i = startIndex; i < endIndex && i < allRows.length; i++) {
                allRows[i].style.display = '';
            }
            const buttons = paginationControls.querySelectorAll('button');
            buttons.forEach(button => {
                if (!isNaN(button.innerText) && parseInt(button.innerText) === page) {
                    button.classList.add('active');
                } else {
                    button.classList.remove('active');
                }
            });
            buttons[0].disabled = (page === 1);
            buttons[buttons.length - 1].disabled = (page === pageCount);
        }
        setupPagination();
        displayPage(currentPage);
    });
</script>