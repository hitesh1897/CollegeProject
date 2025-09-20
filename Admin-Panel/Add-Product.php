<?php
// Step 1: Enable full error reporting for debugging
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Ensure the path to your config file is correct
include '../config.php';

$success_message = '';
$error_message = '';

// --- FORM SUBMISSION HANDLING ---

// Handle Add Color Form Submission from the modal
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_color'])) {
    if (!empty($_POST['color_name'])) {
        $color_name = $_POST['color_name'];
        $stmt = mysqli_prepare($con, "INSERT INTO colors (name) VALUES (?)");
        mysqli_stmt_bind_param($stmt, "s", $color_name);
        if (mysqli_stmt_execute($stmt)) {
            // Redirect to the same page with a success flag
            header("Location: " . $_SERVER['PHP_SELF'] . "?success=color_added");
            exit;
        } else {
            $error_message = "Failed to add the new color.";
        }
    }
}


if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['product_name'])) {
    if (!isset($con) || $con->connect_error) {
        $error_message = "Database connection failed. Please check your config.php file.";
    } else {
        mysqli_begin_transaction($con);
        try {
            // 1. INSERT product into `products` table
            $sql = "INSERT INTO products (product_name, category_id, subcategory_id) VALUES (?, ?, ?)";
            $stmt = mysqli_prepare($con, $sql);
            if (!$stmt) throw new Exception("SQL prepare failed for product insert: " . mysqli_error($con));

            mysqli_stmt_bind_param($stmt, "sii", $_POST['product_name'], $_POST['product_category'], $_POST['product_subcategory']);
            mysqli_stmt_execute($stmt);

            $product_id = mysqli_insert_id($con);
            if ($product_id == 0) throw new Exception("Failed to get new product ID. Product was not created.");

            // 2. Loop through each submitted variant (color)
            if (isset($_POST['variants'])) {
                foreach ($_POST['variants'] as $index => $variant) {

                    // The form now submits the color_id directly.
                    $color_id = $variant['color'];
                    // Basic validation to ensure a color was selected.
                    if (empty($color_id) || !is_numeric($color_id)) {
                        // Skip this variant if no valid color is selected.
                        continue;
                    }

                    // Create a temporary array to hold the variant IDs created for this color
                    $variant_ids_for_this_color = [];

                    // 3. Loop through inventory (sizes) for the variant
                    if (isset($variant['inventory'])) {
                        foreach ($variant['inventory'] as $inventory_item) {
                            $size_name = $inventory_item['size'];
                            $sql_size = "SELECT size_id FROM sizes WHERE name = ?";
                            $stmt_size = mysqli_prepare($con, $sql_size);
                            mysqli_stmt_bind_param($stmt_size, "s", $size_name);
                            mysqli_stmt_execute($stmt_size);
                            $result_size = mysqli_stmt_get_result($stmt_size);
                            if (!($row_size = mysqli_fetch_assoc($result_size))) {
                                throw new Exception("Size '{$size_name}' not found in the database.");
                            }
                            $size_id = $row_size['size_id'];

                            // 4. INSERT the product variant
                            $sql_variant = "INSERT INTO product_variants (product_id, size_id, color_id, price, stock_quantity) VALUES (?, ?, ?, ?, ?)";
                            $stmt_variant = mysqli_prepare($con, $sql_variant);
                            mysqli_stmt_bind_param($stmt_variant, "iiidi", $product_id, $size_id, $color_id, $inventory_item['price'], $inventory_item['stock']);
                            mysqli_stmt_execute($stmt_variant);
                            $variant_id = mysqli_insert_id($con);
                            if (!$variant_id) throw new Exception("Failed to create product variant for size {$size_name}.");

                            // Store the new variant ID
                            $variant_ids_for_this_color[] = $variant_id;
                        }
                    }

                    // 5. Handle Image Uploads AFTER all sizes for this color are created
                    if (!empty($variant_ids_for_this_color) && isset($_FILES['variants']['name'][$index]['images'])) {
                        if (!empty($_FILES['variants']['name'][$index]['images'][0])) {
                            for ($i = 0; $i < count($_FILES['variants']['name'][$index]['images']); $i++) {
                                if ($_FILES['variants']['error'][$index]['images'][$i] === UPLOAD_ERR_OK) {

                                    $image_tmp_name = $_FILES['variants']['tmp_name'][$index]['images'][$i];
                                    $image_name = $_FILES['variants']['name'][$index]['images'][$i];

                                    $target_dir = "uploads/";
                                    if (!is_dir($target_dir)) {
                                        if (!mkdir($target_dir, 0775, true)) {
                                            throw new Exception("Failed to create the 'uploads' directory.");
                                        }
                                    }

                                    $file_extension = pathinfo($image_name, PATHINFO_EXTENSION);
                                    $safe_filename = preg_replace('/[^A-Za-z0-9_\-]/', '', pathinfo($image_name, PATHINFO_FILENAME));
                                    $target_file = $target_dir . $product_id . '_' . time() . '_' . $safe_filename . '.' . $file_extension;

                                    if (move_uploaded_file($image_tmp_name, $target_file)) {
                                        // Now, loop through the variant IDs we created and associate this image with EACH one
                                        foreach ($variant_ids_for_this_color as $variant_id_to_link) {
                                            $sql_image = "INSERT INTO variant_images (product_id, variant_id, image_url) VALUES (?, ?, ?)";
                                            $stmt_image = mysqli_prepare($con, $sql_image);
                                            mysqli_stmt_bind_param($stmt_image, "iis", $product_id, $variant_id_to_link, $target_file);
                                            if (!mysqli_stmt_execute($stmt_image)) {
                                                throw new Exception("File uploaded but failed to save to database: " . mysqli_error($con));
                                            }
                                        }
                                    } else {
                                        throw new Exception("Failed to move uploaded file. Check permissions.");
                                    }
                                }
                            }
                        }
                    }
                }
            }

            mysqli_commit($con);
            $success_message = "Product added successfully!";
        } catch (Exception $e) {
            mysqli_rollback($con);
            $error_message = "Error: " . $e->getMessage();
        }
    }
}

// Check for success message from redirect
if (isset($_GET['success']) && $_GET['success'] == 'color_added') {
    $success_message = "New color added successfully!";
}


// --- DATA FETCHING FOR THE FORM ---
$categories_result = isset($con) ? mysqli_query($con, "SELECT category_id, category_name FROM categories WHERE status = 1") : false;

// Fetch colors from the database to populate the dropdown
$colors_array = [];
if (isset($con)) {
    $colors_result = mysqli_query($con, "SELECT color_id, name FROM colors ORDER BY name ASC");
    if ($colors_result) {
        while ($row = mysqli_fetch_assoc($colors_result)) {
            $colors_array[] = $row;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Add New Product</title>
    <link rel="stylesheet" href="style.css" />

    <style>
        /* --- High-Specificity Styles for Add Product Form --- */

        /* This targets the form specifically to override other styles */
        #product-form {
            padding: 1.5rem;
        }

        /* Base style for all buttons INSIDE this specific form */
        #product-form .btn {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.75rem 1.5rem;
            border: 2px solid transparent;
            /* Added for consistent sizing with outline button */
            border-radius: 0.5rem;
            cursor: pointer;
            font-weight: 500;
            text-decoration: none;
            transition: all 0.2s ease-in-out;
            color: var(--white);
        }

        /* Green "Success" button for submitting */
        #product-form .btn-success {
            background-color: var(--green-dark);
            border-color: var(--green-dark);
        }

        #product-form .btn-success:hover {
            background-color: #059669;
            /* Slightly lighter green */
            border-color: #059669;
        }

        /* Outline button for secondary actions like "Add Color" */
        #product-form .btn-outline-primary {
            background-color: transparent;
            border-color: var(--purple-primary);
            color: var(--purple-primary);
        }

        #product-form .btn-outline-primary:hover {
            background-color: var(--purple-primary);
            color: var(--white);
        }

        /* --- Styles for other form elements --- */
        .remove-variant-btn {
            position: absolute;
            top: 10px;
            right: 15px;
            background: none;
            border: none;
            font-size: 1.75rem;
            line-height: 1;
            color: var(--text-secondary);
            cursor: pointer;
            transition: color 0.2s;
        }

        .remove-variant-btn:hover {
            color: var(--red-dark);
        }

        .size-selector {
            display: flex;
            flex-wrap: wrap;
            gap: 0.75rem;
        }

        .size-btn {
            padding: 0.5rem 1rem;
            border: 1px solid var(--gray-light);
            background-color: var(--white);
            border-radius: 0.5rem;
            font-weight: 500;
            color: var(--text-secondary);
            cursor: pointer;
            transition: all 0.2s ease-in-out;
        }

        .size-btn:hover {
            border-color: var(--purple-primary);
            color: var(--purple-primary);
        }

        .size-btn.active {
            background-color: var(--purple-primary);
            color: var(--white);
            border-color: var(--purple-primary);
        }

        .inventory-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 1.5rem;
        }

        .inventory-table th,
        .inventory-table td {
            border: 1px solid var(--gray-light);
            padding: 0.75rem;
            text-align: left;
            vertical-align: middle;
        }

        .inventory-table th {
            background-color: var(--gray-lighter);
            font-weight: 600;
            color: var(--text-secondary);
            font-size: 0.875rem;
        }

        .inventory-table input[type="number"] {
            width: 100%;
            padding: 0.5rem;
        }

        /* NEW STYLES FOR COLOR SWATCH */
        .color-selector-wrapper {
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .color-swatch {
            width: 28px;
            height: 28px;
            border-radius: 50%;
            border: 2px solid var(--gray-light);
            background-color: #fff;
            /* Default color */
            flex-shrink: 0;
            /* Prevent the swatch from shrinking */
        }

        .color-selector-wrapper select {
            flex-grow: 1;
            /* Allow the select dropdown to fill the remaining space */
        }

        /* Modal Styles */
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            overflow: auto;
            background-color: rgba(0, 0, 0, 0.6);
            align-items: center;
            justify-content: center;
        }

        .modal-content {
            background-color: #fff;
            padding: 2rem;
            border-radius: 0.5rem;
            width: 90%;
            max-width: 400px;
            position: relative;
        }

        .modal-content .close-btn {
            position: absolute;
            top: 10px;
            right: 15px;
            font-size: 1.5rem;
            cursor: pointer;
        }
        /* --- Styles for Modal Buttons --- */
        #addColorModal .btn {
            display: inline-flex;
            justify-content: center; /* Center text for full-width buttons */
            align-items: center;
            gap: 0.5rem;
            padding: 0.75rem 1.5rem;
            border: 2px solid transparent;
            border-radius: 0.5rem;
            cursor: pointer;
            font-weight: 500;
            font-size: 1rem;
            text-decoration: none;
            transition: all 0.2s ease-in-out;
            color: var(--white);
        }

        #addColorModal .btn-success {
            background-color: var(--green-dark);
            border-color: var(--green-dark);
        }

        #addColorModal .btn-success:hover {
            background-color: #059669; /* Lighter green on hover */
            border-color: #059669;
        }
    </style>
</head>

<body>
    <div class="container">
        <?php
        $currentPage = 'products';
        include 'sidebar.php';
        ?>
        <main class="main-content">
            <header class="header">
                <button id="menu-btn" class="menu-btn"><i class="fas fa-bars"></i></button>
                <h2 class="header-title">Add Product</h2>
                <div class="header-profile">
                    <i class="fas fa-bell"></i>
                    <img src="https://placehold.co/40x40/9333ea/ffffff?text=A" alt="Admin" class="profile-img">
                </div>
            </header>
            <?php if ($success_message): ?>
                <div class="message success"><?= htmlspecialchars($success_message) ?></div>
            <?php endif; ?>
            <?php if ($error_message): ?>
                <div class="message error"><?= htmlspecialchars($error_message) ?></div>
            <?php endif; ?>

            <div class="page-content">

                <form id="product-form" method="POST" action="" enctype="multipart/form-data">
                    <div class="content-card">
                        <h2>General Information</h2>
                        <div class="form-grid">
                            <div class="form-group">
                                <label for="product-name">Product Name</label>
                                <input type="text" id="product-name" name="product_name" required />
                            </div>
                            <div class="form-group">
                                <label for="product-category">Category</label>
                                <select id="product-category" name="product_category" required>
                                    <option value="">Select Category</option>
                                    <?php if ($categories_result): while ($row = mysqli_fetch_assoc($categories_result)): ?>
                                            <option value="<?= $row['category_id'] ?>"><?= htmlspecialchars($row['category_name']) ?></option>
                                    <?php endwhile;
                                    endif; ?>
                                </select>
                            </div>
                            <div class="form-group full-width">
                                <label for="product-subcategory">Sub-Category</label>
                                <select id="product-subcategory" name="product_subcategory" required>
                                    <option value="">Select Category First</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="content-card" style="margin-top: 1.5rem;">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
                            <h2>Variants</h2>
                            <button type="button" id="open-add-color-modal-btn" class="btn btn-outline-primary">Manage Colors</button>
                        </div>
                        <div id="variants-container"></div>
                        <button type="button" id="add-variant-btn" class="btn btn-outline-primary" style="margin-top:1rem;">
                            + Add Another Color Variant
                        </button>
                    </div>

                    <div class="form-actions" style="margin-top: 1.5rem;">
                        <button type="submit" class="btn btn-success">Add Product</button>
                    </div>
                </form>
        </main>
    </div>

    <!-- Add Color Modal -->
    <div id="addColorModal" class="modal">
        <div class="modal-content">
            <span class="close-btn">&times;</span>
            <h2>Add New Color</h2>
            <form method="POST" action="">
                <div class="form-group">
                    <label for="new-color-name">Color Name</label>
                    <input type="text" id="new-color-name" name="color_name" required placeholder="e.g., Midnight Blue">
                </div>
                <button type="submit" name="add_color" class="btn btn-success" style="width: 100%; margin-top: 1rem;">Add Color</button>
            </form>
        </div>
    </div>

    <template id="variant-template">
        <div class="content-card variant-card" style="margin-top: 1.5rem; position: relative; border: 1px solid var(--gray-light);">
            <button type="button" class="remove-variant-btn">&times;</button>
            <div class="form-grid">
                <div class="form-group">
                    <label>Color</label>
                    <div class="color-selector-wrapper">
                        <span class="color-swatch"></span>
                        <select class="variant-color" name="variants[0][color]" required>
                            <option value="" disabled selected>Select a Color</option>
                            <?php foreach ($colors_array as $color): ?>
                                <option value="<?= $color['color_id'] ?>"><?= htmlspecialchars($color['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="form-group"><label>Upload Images for this Color</label><input type="file" class="variant-images file-input" name="variants[0][images][]" multiple /></div>
                <div class="form-group full-width">
                    <label>Available Sizes</label>
                    <div class="size-selector">
                        <button type="button" class="size-btn" data-size="S">S</button>
                        <button type="button" class="size-btn" data-size="M">M</button>
                        <button type="button" class="size-btn" data-size="L">L</button>
                    </div>
                </div>
            </div>
            <div class="inventory-table-container"></div>
        </div>
    </template>
    </div>
    </div>
    <div id="sidebar-overlay" class="sidebar-overlay"></div>


    <script>
        document.addEventListener("DOMContentLoaded", () => {
            const variantsContainer = document.getElementById("variants-container");
            const addVariantBtn = document.getElementById("add-variant-btn");
            const variantTemplate = document.getElementById("variant-template");
            let variantCounter = 0;

            const addVariant = () => {
                const templateClone = variantTemplate.content.cloneNode(true);
                const variantCard = templateClone.querySelector('.variant-card');
                variantCard.querySelector('.variant-color').name = `variants[${variantCounter}][color]`;
                variantCard.querySelector('.variant-images').name = `variants[${variantCounter}][images][]`;
                variantsContainer.appendChild(templateClone);
                variantCounter++;
            };

            addVariant();
            addVariantBtn.addEventListener("click", addVariant);

            variantsContainer.addEventListener("click", (e) => {
                if (e.target.classList.contains("remove-variant-btn")) {
                    e.target.closest(".variant-card").remove();
                }
                if (e.target.classList.contains("size-btn")) {
                    e.target.classList.toggle("active");
                    updateInventoryTable(e.target.closest(".variant-card"));
                }
            });

            variantsContainer.addEventListener("change", (e) => {
                if (e.target.classList.contains("variant-color")) {
                    const selectEl = e.target;
                    const swatch = selectEl.closest('.color-selector-wrapper').querySelector('.color-swatch');
                    const selectedOption = selectEl.options[selectEl.selectedIndex];

                    if (swatch) {
                        swatch.style.backgroundColor = selectedOption.text.toLowerCase();
                    }
                }
            });

            const updateInventoryTable = (variantCard) => {
                const tableContainer = variantCard.querySelector(".inventory-table-container");
                const activeSizes = variantCard.querySelectorAll(".size-btn.active");
                const variantIndex = Array.from(variantsContainer.children).indexOf(variantCard);
                tableContainer.innerHTML = "";
                if (activeSizes.length > 0) {
                    const table = document.createElement("table");
                    table.className = "inventory-table";
                    table.innerHTML = `<thead><tr><th>Size</th><th>Price</th><th>Stock</th></tr></thead><tbody></tbody>`;
                    const tbody = table.querySelector("tbody");
                    activeSizes.forEach((sizeBtn, sizeIndex) => {
                        const size = sizeBtn.dataset.size;
                        const row = document.createElement("tr");
                        row.innerHTML = `
                            <td>${size}<input type="hidden" name="variants[${variantIndex}][inventory][${sizeIndex}][size]" value="${size}"></td>
                            <td><input type="number" placeholder="e.g., 999" name="variants[${variantIndex}][inventory][${sizeIndex}][price]" required></td>
                            <td><input type="number" placeholder="e.g., 100" name="variants[${variantIndex}][inventory][${sizeIndex}][stock]" required></td>
                        `;
                        tbody.appendChild(row);
                    });
                    tableContainer.appendChild(table);
                }
            };

            const categorySelect = document.getElementById('product-category');
            const subcategorySelect = document.getElementById('product-subcategory');

            categorySelect.addEventListener('change', () => {
                const categoryId = categorySelect.value;
                subcategorySelect.disabled = true;
                subcategorySelect.innerHTML = '<option value="">Loading...</option>';

                if (categoryId) {
                    fetch('fetch_subcategories.php', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/x-www-form-urlencoded'
                            },
                            body: `parent_id=${categoryId}`
                        })
                        .then(response => {
                            if (!response.ok) throw new Error('Network response was not ok');
                            return response.text();
                        })
                        .then(data => {
                            subcategorySelect.innerHTML = data;
                            subcategorySelect.disabled = false;
                        })
                        .catch(error => {
                            console.error('Fetch Error:', error);
                            subcategorySelect.innerHTML = '<option value="">Error loading subcategories</option>';
                        });
                } else {
                    subcategorySelect.innerHTML = '<option value="">Select Category First</option>';
                    subcategorySelect.disabled = false;
                }
            });

            // --- Add Color Modal Logic ---
            const addColorModal = document.getElementById("addColorModal");
            const openAddColorBtn = document.getElementById("open-add-color-modal-btn");
            const closeAddColorBtn = addColorModal.querySelector(".close-btn");

            openAddColorBtn.addEventListener("click", () => {
                addColorModal.style.display = "flex";
            });

            closeAddColorBtn.addEventListener("click", () => {
                addColorModal.style.display = "none";
            });

            window.addEventListener("click", (event) => {
                if (event.target == addColorModal) {
                    addColorModal.style.display = "none";
                }
            });

            // Clean the success URL parameter after displaying the message
            if (window.location.search.includes('success=color_added')) {
                history.replaceState(null, '', window.location.pathname);
            }
        });
    </script>
</body>

</html>