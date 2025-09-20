<?php
include '../config.php'; // Make sure this path is correct
include 'auth.php';
// =================================================================
// Handle 'Add Category' Submission
// =================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_category'])) {
    if (!empty($_POST['category_name'])) {
        $name = mysqli_real_escape_string($con, $_POST['category_name']);

        // Insert into the main categories table
        $query = "INSERT INTO categories (category_name) VALUES ('$name')";

        if (mysqli_query($con, $query)) {
            header("Location: categories.php?success=cat_added");
            exit;
        }
    }
}

// =================================================================
// Handle 'Add Subcategory' Submission
// =================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_subcategory'])) {
    if (!empty($_POST['subcategory_name']) && !empty($_POST['parent_category_id'])) {
        $name = mysqli_real_escape_string($con, $_POST['subcategory_name']);
        $parent_id = intval($_POST['parent_category_id']);

        // Insert into the new sub_categories table
        $query = "INSERT INTO sub_categories (subcategory_name, category_id) VALUES ('$name', $parent_id)";

        if (mysqli_query($con, $query)) {
            header("Location: categories.php?success=subcat_added");
            exit;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Categories - Admin Panel</title>
    <!-- Font Awesome for icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/jquery.dataTables.min.css">
    <!-- Main Stylesheet -->
    <link rel="stylesheet" href="style.css">
    <style>
        /* Layout and Toast Styles from previous version */
        .content-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 2rem;
            align-items: start;
        }

        @media (max-width: 992px) {
            .content-grid {
                grid-template-columns: 1fr;
            }
        }

        .toast {
            position: fixed;
            top: 20px;
            right: 20px;
            background-color: #10b981;
            color: white;
            padding: 12px 20px;
            border-radius: 6px;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.15);
            z-index: 10001;
            opacity: 0;
            pointer-events: none;
            transition: opacity 0.5s ease-in-out;
        }

        .toast.show {
            opacity: 1;
            pointer-events: auto;
        }

        .toast.error {
            background-color: #ef4444;
        }

        /* --- Modal Styles --- */
        .modal {
            display: none;
            /* Hidden by default */
            position: fixed;
            z-index: 10000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            overflow: auto;
            background-color: rgba(0, 0, 0, 0.5);
            /* Dim background */
            justify-content: center;
            align-items: center;
        }

        .modal-content {
            background-color: #ffffff;
            margin: auto;
            padding: 25px;
            border-radius: 8px;
            width: 90%;
            max-width: 500px;
            position: relative;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.3);
            animation: fadeIn 0.3s;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .close-btn {
            color: #aaa;
            position: absolute;
            top: 10px;
            right: 15px;
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
        }

        .close-btn:hover,
        .close-btn:focus {
            color: #000;
        }

        .modal-header {
            margin-bottom: 20px;
            font-size: 1.25rem;
            font-weight: 600;
            color: #333;
        }

        /* --- FIX: Explicit styles for buttons inside modals --- */
        .modal .btn {
            background-color: #007bff;
            color: white;
            border: none;
            padding: 10px 15px;
            border-radius: 5px;
            cursor: pointer;
            font-family: 'Inter', sans-serif;
            font-size: 1rem;
            font-weight: 500;
            transition: background-color 0.3s;
        }

        .modal .btn:hover {
            background-color: #0056b3;
        }
    </style>
</head>

<body>
    <div class="container">
        <?php
        $currentPage = 'categories';
        include 'sidebar.php';
        ?>
        <main class="main-content">
            <header class="header">
                <button id="menu-btn" class="menu-btn"><i class="fas fa-bars"></i></button>
                <h2 class="header-title">Manage Categories</h2>
                <div class="header-profile">
                    <i class="fas fa-bell"></i>
                    <img src="https://placehold.co/40x40/9333ea/ffffff?text=A" alt="Admin" class="profile-img">
                </div>
            </header>

            <div class="page-content">
                <div class="content-grid">
                    <!-- ================================================================= -->
                    <!-- Card 1: Main Categories                                           -->
                    <!-- ================================================================= -->
                    <div class="content-card">
                        <div class="header-actions" style="display: flex; justify-content: space-between; align-items: center;">
                            <h3 class="content-card-title" style="margin: 0;">Main Categories</h3>
                            <button class="btn" id="addCategoryBtn"><i class="fas fa-plus"></i> Add New</button>
                        </div>
                        <div class="table-wrapper" style="margin-top: 20px;">
                            <table class="data-table display">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Category Name</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    $result = mysqli_query($con, "SELECT * FROM categories ORDER BY category_id DESC");
                                    while ($row = mysqli_fetch_assoc($result)) {
                                        echo "<tr>
                                            <td>{$row['category_id']}</td>
                                            <td>{$row['category_name']}</td>
                                            <td>
                                                <a href='DeleteCategory.php?id={$row['category_id']}&type=cat' onclick='return confirm(\"Deleting this will also delete all its subcategories. Are you sure?\")' title='Delete'>
                                                    <i class='fas fa-trash-alt' style='color:red; cursor:pointer;'></i>
                                                </a>
                                            </td>
                                        </tr>";
                                    }
                                    ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- ================================================================= -->
                    <!-- Card 2: Subcategories                                             -->
                    <!-- ================================================================= -->
                    <div class="content-card">
                        <div class="header-actions" style="display: flex; justify-content: space-between; align-items: center;">
                            <h3 class="content-card-title" style="margin: 0;">Subcategories</h3>
                            <button class="btn" id="addSubcategoryBtn"><i class="fas fa-plus"></i> Add New</button>
                        </div>
                        <div class="table-wrapper" style="margin-top: 20px;">
                            <table class="data-table display">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Subcategory Name</th>
                                        <th>Parent Category</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    $query = "
                                        SELECT sc.subcategory_id, sc.subcategory_name, c.category_name AS parent_name
                                        FROM sub_categories sc
                                        JOIN categories c ON sc.category_id = c.category_id
                                        ORDER BY sc.subcategory_id DESC";
                                    $result = mysqli_query($con, $query);
                                    while ($row = mysqli_fetch_assoc($result)) {
                                        echo "<tr>
                                            <td>{$row['subcategory_id']}</td>
                                            <td>{$row['subcategory_name']}</td>
                                            <td>{$row['parent_name']}</td>
                                            <td>
                                                <a href='DeleteSubcategory.php?id={$row['subcategory_id']}&type=sub' onclick='return confirm(\"Delete this subcategory?\")' title='Delete'>
                                                    <i class='fas fa-trash-alt' style='color:red; cursor:pointer;'></i>
                                                </a>
                                            </td>
                                        </tr>";
                                    }
                                    ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <!-- ================================================================= -->
    <!-- Modal for Adding a Main Category                                  -->
    <!-- ================================================================= -->
    <div id="categoryModal" class="modal">
        <div class="modal-content">
            <span class="close-btn" id="closeCategoryModal">&times;</span>
            <div class="modal-header">Add New Main Category</div>
            <form action="categories.php" method="post">
                <div class="form-group" style="margin-bottom: 15px;">
                    <label for="category_name" style="display: block; margin-bottom: 5px;">Category Name</label>
                    <input type="text" id="category_name" name="category_name" placeholder="e.g., Men, Women, Kids" required />
                </div>
                <button class="btn" name="add_category" type="submit" style="width: 100%;"><i class="fas fa-plus"></i> Add Category</button>
            </form>
        </div>
    </div>

    <!-- ================================================================= -->
    <!-- Modal for Adding a Subcategory                                    -->
    <!-- ================================================================= -->
    <div id="subcategoryModal" class="modal">
        <div class="modal-content">
            <span class="close-btn" id="closeSubcategoryModal">&times;</span>
            <div class="modal-header">Add New Subcategory</div>
            <form action="categories.php" method="post">
                <div class="form-group" style="margin-bottom: 15px;">
                    <label for="parent_category_id" style="display: block; margin-bottom: 5px;">Parent Category</label>
                    <select id="parent_category_id" name="parent_category_id" required>
                        <option value="">-- Select Parent Category --</option>
                        <?php
                        $cat_result = mysqli_query($con, "SELECT * FROM categories ORDER BY category_name ASC");
                        while ($cat_row = mysqli_fetch_assoc($cat_result)) {
                            echo "<option value='{$cat_row['category_id']}'>{$cat_row['category_name']}</option>";
                        }
                        ?>
                    </select>
                </div>
                <div class="form-group" style="margin-bottom: 15px;">
                    <label for="subcategory_name" style="display: block; margin-bottom: 5px;">Subcategory Name</label>
                    <input type="text" id="subcategory_name" name="subcategory_name" placeholder="e.g., Shirts, Jeans, Dresses" required />
                </div>
                <button class="btn" name="add_subcategory" type="submit" style="width: 100%;"><i class="fas fa-plus"></i> Add Subcategory</button>
            </form>
        </div>
    </div>

    <div id="toast" class="toast"></div>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <div id="sidebar-overlay" class="sidebar-overlay"></div>
    <script src="script.js"></script>

    <script>
        $(document).ready(function() {
            $('.data-table').DataTable({
                responsive: true,
                paging: true,
                searching: true,
                ordering: true,
                info: true
            });
        });

        // --- Modal Handling ---
        const categoryModal = document.getElementById('categoryModal');
        const subcategoryModal = document.getElementById('subcategoryModal');

        const addCategoryBtn = document.getElementById('addCategoryBtn');
        const addSubcategoryBtn = document.getElementById('addSubcategoryBtn');

        const closeCategoryModal = document.getElementById('closeCategoryModal');
        const closeSubcategoryModal = document.getElementById('closeSubcategoryModal');

        addCategoryBtn.onclick = () => {
            categoryModal.style.display = 'flex';
        }
        addSubcategoryBtn.onclick = () => {
            subcategoryModal.style.display = 'flex';
        }

        closeCategoryModal.onclick = () => {
            categoryModal.style.display = 'none';
        }
        closeSubcategoryModal.onclick = () => {
            subcategoryModal.style.display = 'none';
        }

        window.onclick = function(event) {
            if (event.target == categoryModal) {
                categoryModal.style.display = 'none';
            }
            if (event.target == subcategoryModal) {
                subcategoryModal.style.display = 'none';
            }
        }

        // --- Toast Handling ---
        function showToast(message, type = 'success') {
            const toast = document.getElementById('toast');
            toast.textContent = message;
            toast.className = `toast ${type}`;
            toast.classList.add('show');
            setTimeout(() => {
                toast.classList.remove('show');
            }, 3000);
        }

        document.addEventListener('DOMContentLoaded', () => {
            const params = new URLSearchParams(window.location.search);
            let toastShown = false;

            if (params.get('success') === 'cat_added') {
                showToast('Category added successfully!', 'success');
                toastShown = true;
            } else if (params.get('success') === 'subcat_added') {
                showToast('Subcategory added successfully!', 'success');
                toastShown = true;
            } else if (params.get('deleted') === '1') {
                showToast('Item deleted successfully!', 'success');
                toastShown = true;
            } else if (params.get('deleted') === '0') {
                showToast('Failed to delete item!', 'error');
                toastShown = true;
            }

            // If a toast was shown, clean the URL to prevent it from showing again on refresh
            if (toastShown) {
                const newUrl = window.location.pathname;
                history.replaceState(null, '', newUrl);
            }
        });
    </script>
</body>

</html>