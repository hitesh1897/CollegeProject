<?php
    include 'auth.php';
// Step 1: Enable full error reporting for debugging
ini_set('display_errors', 1);
error_reporting(E_ALL);

include '../config.php';

// Handle Add Size Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_size'])) {
    if (!empty($_POST['size_name'])) {
        $size_name = $_POST['size_name'];
        $stmt = mysqli_prepare($con, "INSERT INTO sizes (name) VALUES (?)");
        mysqli_stmt_bind_param($stmt, "s", $size_name);
        if (mysqli_stmt_execute($stmt)) {
            header("Location: products.php?success=size_added");
            exit;
        }
    }
}

// Fetch all products for the main data table
$products_sql = "
    SELECT 
        p.product_id,
        p.product_name,
        c.category_name,
        sc.subcategory_name,
        MIN(vi.image_url) as image_url
    FROM 
        products p
    LEFT JOIN 
        categories c ON p.category_id = c.category_id
    LEFT JOIN 
        sub_categories sc ON p.subcategory_id = sc.subcategory_id
    LEFT JOIN 
        variant_images vi ON p.product_id = vi.product_id
    GROUP BY
        p.product_id, p.product_name, c.category_name, sc.subcategory_name
    ORDER BY 
        p.product_id DESC
";
$products_result = mysqli_query($con, $products_sql);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Products - Admin Panel</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/jquery.dataTables.min.css">
    <link rel="stylesheet" href="style.css">
    <style>
        /* General Page Styles */
        .header-actions {
            display: flex;
            gap: .75rem;
            margin-bottom: 1.5rem;
            flex-wrap: wrap;
            align-items: center;
        }

        .dropdown {
            position: relative;
            display: inline-block;
        }

        .dropdown-content {
            display: none;
            position: absolute;
            background-color: #f9f9f9;
            min-width: 160px;
            box-shadow: 0 8px 16px 0 rgba(0, 0, 0, .2);
            z-index: 10;
            border-radius: 5px;
        }

        .dropdown-content a {
            color: #000;
            padding: 12px 16px;
            text-decoration: none;
            display: block;
        }

        .dropdown-content a:hover {
            background-color: #f1f1f1;
        }

        .dropdown:hover .dropdown-content {
            display: block;
        }

        /* Modal Styles */
        .modal {
            display: none;
            position: fixed;
            z-index: 10000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            overflow: auto;
            background-color: rgba(0, 0, 0, .5);
            justify-content: center;
            align-items: center;
        }

        .modal-content {
            background-color: #fff;
            margin: auto;
            padding: 25px;
            border-radius: 8px;
            width: 90%;
            max-width: 500px;
            position: relative;
            box-shadow: 0 5px 15px rgba(0, 0, 0, .3);
            animation: fadeIn .3s;
        }

        #variantsModal .modal-content {
            max-width: 700px;
        }

        /* Wider modal for variants */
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

        .close-btn:focus,
        .close-btn:hover {
            color: #000;
        }

        .modal-header {
            margin-bottom: 20px;
            font-size: 1.25rem;
            font-weight: 600;
            color: #333;
        }

        .modal .form-group label {
            text-align: left;
        }

        .modal .btn {
            width: 100%;
        }

        /* Toast Notification */
        .toast {
            position: fixed;
            top: 20px;
            right: 20px;
            background-color: #10b981;
            color: #fff;
            padding: 12px 20px;
            border-radius: 6px;
            box-shadow: 0 0 10px rgba(0, 0, 0, .15);
            z-index: 10001;
            opacity: 0;
            pointer-events: none;
            transition: opacity .5s ease-in-out;
        }

        .toast.show {
            opacity: 1;
            pointer-events: auto;
        }

        /* Variant Modal Content Styles */
        .variant-card {
            margin-bottom: 1.5rem;
            border-bottom: 1px solid #eee;
            padding-bottom: 1rem;
        }

        .variant-card:last-child {
            border-bottom: none;
            margin-bottom: 0;
            padding-bottom: 0;
        }

        .color-header {
            font-size: 1.25rem;
            font-weight: 600;
            margin-bottom: 1rem;
        }

        .image-gallery {
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
            margin-bottom: 1.5rem;
        }

        .image-gallery img {
            width: 80px;
            height: 80px;
            object-fit: cover;
            border-radius: 0.5rem;
            border: 2px solid var(--gray-light);
        }
    </style>
</head>

<body>
    <div class="container">
        <?php $currentPage = 'products';
        include 'sidebar.php'; ?>
        <main class="main-content">
            <header class="header">
                <button id="menu-btn" class="menu-btn"><i class="fas fa-bars"></i></button>
                <h2 class="header-title">Products</h2>
                <div class="header-profile">
                    <i class="fas fa-bell"></i>
                    <img src="https://placehold.co/40x40/9333ea/ffffff?text=A" alt="Admin" class="profile-img">
                </div>
            </header>
            <div class="page-content">
                <div class="content-card">
                    <div class="header-actions">
                        <a href="Add-Product.php" class="btn"><i class="fas fa-plus"></i> Add New Product</a>
                        <div class="dropdown">
                            <button class="btn btn-secondary"><i class="fas fa-ruler-horizontal"></i> Manage Sizes</button>
                            <div class="dropdown-content">
                                <a href="#" id="addSizeBtn">Add Size</a>
                                <a href="#" id="viewSizesBtn">View Sizes</a>
                            </div>
                        </div>
                    </div>
                    <h3 class="content-card-title">All Products</h3>
                    <div class="table-wrapper">
                        <table id="mytable" class="data-table display" style="width:100%;">
                            <thead>
                                <tr>
                                    <th>Image</th>
                                    <th>Product Name</th>
                                    <th>Category</th>
                                    <th>Sub-Category</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($products_result && mysqli_num_rows($products_result) > 0):
                                    while ($row = mysqli_fetch_assoc($products_result)): ?>
                                        <tr>
                                            <td><img src="<?= htmlspecialchars($row['image_url'] ?? 'https://placehold.co/50x50/e2e8f0/94a3b8?text=No+Image') ?>" alt="<?= htmlspecialchars($row['product_name']) ?>" class="product-image"></td>
                                            <td class="product-name-cell"><?= htmlspecialchars($row['product_name']) ?></td>
                                            <td><?= htmlspecialchars($row['category_name'] ?? 'N/A') ?></td>
                                            <td><?= htmlspecialchars($row['subcategory_name'] ?? 'N/A') ?></td>
                                            <td>
                                                <div class="action-buttons">
                                                    <button class="btn-action edit view-variants-btn" data-product-id="<?= $row['product_id'] ?>" title="View Variants"><i class="fas fa-eye"></i></button>
                                                    <a href="EditProduct.php?id=<?= $row['product_id'] ?>" class="btn-action edit" title="Edit Product"><i class="fas fa-pencil-alt"></i></a>
                                                    <a href="DeleteProduct.php?id=<?= $row['product_id'] ?>" onclick="return confirm('Are you sure?');" class="btn-action delete" title="Delete Product"><i class="fas fa-trash"></i></a>
                                                </div>
                                            </td>
                                        </tr>
                                <?php endwhile;
                                endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <div id="addSizeModal" class="modal">
        <div class="modal-content">
            <span class="close-btn" id="closeAddSizeModal">&times;</span>
            <div class="modal-header">Add New Size</div>
            <form action="products.php" method="post">
                <div class="form-group">
                    <label for="size_name">Size Name</label>
                    <input type="text" id="size_name" name="size_name" placeholder="e.g., S, M, L, XL" required />
                </div>
                <button class="btn" name="add_size" type="submit"><i class="fas fa-plus"></i> Add Size</button>
            </form>
        </div>
    </div>

    <div id="viewSizesModal" class="modal">
        <div class="modal-content">
            <span class="close-btn" id="closeViewSizesModal">&times;</span>
            <div class="modal-header">Available Sizes</div>
            <div class="table-wrapper">
                <table class="data-table display" style="width:100%;">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Size Name</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $sizes_result = mysqli_query($con, "SELECT * FROM sizes ORDER BY size_id DESC");
                        if ($sizes_result && mysqli_num_rows($sizes_result) > 0) {
                            while ($size_row = mysqli_fetch_assoc($sizes_result)) {
                                echo "<tr><td>{$size_row['size_id']}</td><td>{$size_row['name']}</td></tr>";
                            }
                        } else {
                            echo "<tr><td colspan='2'>No sizes found.</td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div id="variantsModal" class="modal">
        <div class="modal-content">
            <span class="close-btn" id="closeVariantsModal">&times;</span>
            <div class="modal-header" id="variantsModalHeader">Product Variants</div>
            <div id="variantsModalBody" class="page-content" style="padding:0;"></div>
        </div>
    </div>

    <div id="toast" class="toast"></div>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <div id="sidebar-overlay" class="sidebar-overlay"></div>
    <script src="script.js"></script>

    <script>
        $(document).ready(function() {
            // Initialize the main product DataTable
            $('#mytable').DataTable({
                responsive: true,
                "order": [] // Optional: disable initial sorting
            });

            // --- All Modal Handling Logic ---

            const modals = {
                addSize: document.getElementById('addSizeModal'),
                viewSizes: document.getElementById('viewSizesModal'),
                variants: document.getElementById('variantsModal')
            };

            // Open Buttons
            document.getElementById('addSizeBtn').onclick = () => {
                modals.addSize.style.display = 'flex';
            }
            document.getElementById('viewSizesBtn').onclick = () => {
                modals.viewSizes.style.display = 'flex';
            }

            // Close Buttons
            document.getElementById('closeAddSizeModal').onclick = () => {
                modals.addSize.style.display = 'none';
            }
            document.getElementById('closeViewSizesModal').onclick = () => {
                modals.viewSizes.style.display = 'none';
            }
            document.getElementById('closeVariantsModal').onclick = () => {
                modals.variants.style.display = 'none';
            }

            // Click outside to close any open modal
            window.onclick = function(event) {
                for (let key in modals) {
                    if (event.target == modals[key]) {
                        modals[key].style.display = 'none';
                    }
                }
            }

            // --- Variants Modal AJAX Logic ---
            $('#mytable tbody').on('click', '.view-variants-btn', function() {
                const button = $(this);
                const productId = button.data('product-id');
                const productName = button.closest('tr').find('.product-name-cell').text();

                $('#variantsModalHeader').text(`Variants for: ${productName}`);
                $('#variantsModalBody').html('<p>Loading variants...</p>');
                modals.variants.style.display = 'flex';

                $.ajax({
                    url: 'fetch_variants.php',
                    type: 'POST',
                    data: {
                        product_id: productId
                    },
                    success: function(response) {
                        $('#variantsModalBody').html(response);
                    },
                    error: function() {
                        $('#variantsModalBody').html('<p>Error: Could not load variants.</p>');
                    }
                });
            });

            // --- Toast Notification Logic ---
            function showToast(message) {
                const toast = document.getElementById('toast');
                toast.textContent = message;
                toast.classList.add('show');
                setTimeout(() => {
                    toast.classList.remove('show');
                }, 3000);
            }

            const params = new URLSearchParams(window.location.search);
            if (params.has('success')) {
                const successType = params.get('success');
                if (successType === 'size_added') {
                    showToast('Size added successfully!');
                }
                history.replaceState(null, '', window.location.pathname);
            }
        });
    </script>
</body>

</html>