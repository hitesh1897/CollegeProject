<?php
// Step 1: Enable full error reporting for debugging
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Ensure the path to your config file is correct
include '../config.php';

$success_message = '';
$error_message = '';
$product_data_json = 'null';

// Check for a valid product ID in the URL
if (!isset($_GET['id']) || !filter_var($_GET['id'], FILTER_VALIDATE_INT)) {
    die("Error: No valid product ID provided.");
}
$product_id = (int)$_GET['id'];

// --- HANDLE POST REQUEST (UPDATING THE PRODUCT WITH ADVANCED LOGIC) ---
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (!isset($con) || $con->connect_error) {
        $error_message = "Database connection failed.";
    } else {
        mysqli_begin_transaction($con);
        try {
            $posted_product_id = (int)$_POST['product_id'];

            // 1. Update the main product details
            $sql_update = "UPDATE products SET product_name = ?, category_id = ?, subcategory_id = ? WHERE product_id = ?";
            $stmt_update = mysqli_prepare($con, $sql_update);
            mysqli_stmt_bind_param($stmt_update, "siii", $_POST['product_name'], $_POST['product_category'], $_POST['product_subcategory'], $posted_product_id);
            mysqli_stmt_execute($stmt_update);

            // --- ADVANCED VARIANT UPDATE LOGIC ---

            // 2. Get the current state: Fetch all existing variant IDs for this product
            $old_variants_stmt = mysqli_prepare($con, "SELECT variant_id, color_id, size_id FROM product_variants WHERE product_id = ?");
            mysqli_stmt_bind_param($old_variants_stmt, "i", $posted_product_id);
            mysqli_stmt_execute($old_variants_stmt);
            $old_variants_res = mysqli_stmt_get_result($old_variants_stmt);
            $existing_variants = [];
            while ($row = mysqli_fetch_assoc($old_variants_res)) {
                $key = $row['color_id'] . '-' . $row['size_id']; // Create a unique key for color-size pair
                $existing_variants[$key] = $row['variant_id'];
            }
            $processed_variant_ids = [];

            // 3. Loop through submitted form data to decide whether to INSERT or UPDATE variants
            if (isset($_POST['variants'])) {
                foreach ($_POST['variants'] as $index => $variant) {
                    // The color ID is now submitted directly from the dropdown
                    $color_id = (int)$variant['color'];
                    if (empty($color_id)) continue;

                    // Correct inventory loop
                    if (isset($variant['inventory']['size'])) {
                        $inventory_count = count($variant['inventory']['size']);
                        for ($i = 0; $i < $inventory_count; $i++) {

                            $size_name = $variant['inventory']['size'][$i];
                            $price = $variant['inventory']['price'][$i];
                            $stock = $variant['inventory']['stock'][$i];

                            $stmt_size = mysqli_prepare($con, "SELECT size_id FROM sizes WHERE name = ?");
                            mysqli_stmt_bind_param($stmt_size, "s", $size_name);
                            mysqli_stmt_execute($stmt_size);
                            $result_size = mysqli_stmt_get_result($stmt_size);
                            if (!($row_size = mysqli_fetch_assoc($result_size))) throw new Exception("Size '{$size_name}' not found.");
                            $size_id = $row_size['size_id'];

                            $current_key = $color_id . '-' . $size_id;
                            $current_variant_id = null;

                            if (isset($existing_variants[$current_key])) {
                                // --- It exists, so UPDATE ---
                                $current_variant_id = $existing_variants[$current_key];
                                $update_variant_stmt = mysqli_prepare($con, "UPDATE product_variants SET price = ?, stock_quantity = ? WHERE variant_id = ?");
                                mysqli_stmt_bind_param($update_variant_stmt, "dii", $price, $stock, $current_variant_id);
                                mysqli_stmt_execute($update_variant_stmt);
                                $processed_variant_ids[] = $current_variant_id;
                            } else {
                                // --- It's new, so INSERT ---
                                $insert_variant_stmt = mysqli_prepare($con, "INSERT INTO product_variants (product_id, size_id, color_id, price, stock_quantity) VALUES (?, ?, ?, ?, ?)");
                                mysqli_stmt_bind_param($insert_variant_stmt, "iiidi", $posted_product_id, $size_id, $color_id, $price, $stock);
                                mysqli_stmt_execute($insert_variant_stmt);
                                $current_variant_id = mysqli_insert_id($con);
                                $processed_variant_ids[] = $current_variant_id;
                            }

                            // --- CORRECTED AND SAFE IMAGE HANDLING ---
                            if ($current_variant_id) {
                                // 1. Get the list of images the user wants to KEEP from the form
                                $kept_images = isset($variant['existing_images']) ? $variant['existing_images'] : [];

                                // 2. Get the list of images CURRENTLY in the database for this variant
                                $stmt_get_images = mysqli_prepare($con, "SELECT image_url FROM variant_images WHERE variant_id = ?");
                                mysqli_stmt_bind_param($stmt_get_images, "i", $current_variant_id);
                                mysqli_stmt_execute($stmt_get_images);
                                $db_images_res = mysqli_stmt_get_result($stmt_get_images);
                                $db_images = [];
                                while ($row_img = mysqli_fetch_assoc($db_images_res)) {
                                    $db_images[] = $row_img['image_url'];
                                }

                                // 3. Figure out which images to DELETE (in DB but not in "kept" list)
                                $images_to_delete = array_diff($db_images, $kept_images);
                                if (!empty($images_to_delete)) {
                                    $delete_img_stmt = mysqli_prepare($con, "DELETE FROM variant_images WHERE variant_id = ? AND image_url = ?");
                                    foreach ($images_to_delete as $img_url_to_delete) {
                                        mysqli_stmt_bind_param($delete_img_stmt, "is", $current_variant_id, $img_url_to_delete);
                                        mysqli_stmt_execute($delete_img_stmt);
                                    }
                                }

                                // 4. Add any newly uploaded images
                                if (isset($_FILES['variants']['name'][$index]['images']) && !empty($_FILES['variants']['name'][$index]['images'][0])) {
                                    for ($j = 0; $j < count($_FILES['variants']['name'][$index]['images']); $j++) {
                                        if ($_FILES['variants']['error'][$index]['images'][$j] === UPLOAD_ERR_OK) {
                                            $image_tmp_name = $_FILES['variants']['tmp_name'][$index]['images'][$j];
                                            $image_name = $_FILES['variants']['name'][$index]['images'][$j];
                                            $target_dir = "uploads/";
                                            $file_extension = pathinfo($image_name, PATHINFO_EXTENSION);
                                            $safe_filename = preg_replace('/[^A-Za-z0-9_\-]/', '', pathinfo($image_name, PATHINFO_FILENAME));
                                            $target_file = $target_dir . $posted_product_id . '_' . time() . '_' . $safe_filename . '_' . $j . '.' . $file_extension;
                                            if (move_uploaded_file($image_tmp_name, $target_file)) {
                                                $stmt_img = mysqli_prepare($con, "INSERT INTO variant_images(product_id, variant_id, image_url) VALUES (?,?,?)");
                                                mysqli_stmt_bind_param($stmt_img, "iis", $posted_product_id, $current_variant_id, $target_file);
                                                mysqli_stmt_execute($stmt_img);
                                            }
                                        }
                                    }
                                }
                            }
                        }
                    }
                }
            }

            // 4. DELETE variants that were removed from the form
            $variants_to_delete = array_diff(array_values($existing_variants), $processed_variant_ids);
            if (!empty($variants_to_delete)) {
                $delete_list = implode(',', array_map('intval', $variants_to_delete));
                mysqli_query($con, "DELETE FROM product_variants WHERE variant_id IN ($delete_list)");
                mysqli_query($con, "DELETE FROM variant_images WHERE variant_id IN ($delete_list)");
            }

            mysqli_commit($con);
            header("Location: EditProduct.php?id=" . $posted_product_id . "&success=product_updated");
            exit;
        } catch (Exception $e) {
            mysqli_rollback($con);
            $error_message = "Error: " . $e->getMessage();
        }
    }
}


// --- HANDLE GET REQUEST (FETCHING DATA TO FILL THE FORM) ---
$stmt_get = mysqli_prepare($con, "SELECT * FROM products WHERE product_id = ?");
mysqli_stmt_bind_param($stmt_get, "i", $product_id);
mysqli_stmt_execute($stmt_get);
$product_result = mysqli_stmt_get_result($stmt_get);
$product = mysqli_fetch_assoc($product_result);
if (!$product) die("Product not found.");

$categories_result = mysqli_query($con, "SELECT category_id, category_name FROM categories WHERE status = 1");
$subcategories_result = mysqli_prepare($con, "SELECT subcategory_id, subcategory_name FROM sub_categories WHERE category_id = ?");
mysqli_stmt_bind_param($subcategories_result, "i", $product['category_id']);
mysqli_stmt_execute($subcategories_result);
$subcategories_result = mysqli_stmt_get_result($subcategories_result);

// Fetch all available colors for the dropdowns
$colors_array = [];
$colors_result = mysqli_query($con, "SELECT color_id, name FROM colors ORDER BY name ASC");
if ($colors_result) {
    while ($row = mysqli_fetch_assoc($colors_result)) {
        $colors_array[] = $row;
    }
}


$variants_sql = "
    SELECT c.color_id, c.name as color_name, s.name as size_name, pv.price, pv.stock_quantity, vi.image_url, pv.variant_id
    FROM product_variants pv
    JOIN colors c ON pv.color_id = c.color_id
    JOIN sizes s ON pv.size_id = s.size_id
    LEFT JOIN variant_images vi ON pv.variant_id = vi.variant_id
    WHERE pv.product_id = ? ORDER BY c.name, s.size_id
";
$stmt_variants = mysqli_prepare($con, $variants_sql);
mysqli_stmt_bind_param($stmt_variants, "i", $product_id);
mysqli_stmt_execute($stmt_variants);
$variants_res = mysqli_stmt_get_result($stmt_variants);

$variants_data = [];
$processed_color_images = [];

while ($row = mysqli_fetch_assoc($variants_res)) {
    $color_id = $row['color_id'];
    if (!isset($variants_data[$color_id])) {
        $variants_data[$color_id] = ['color_name' => $row['color_name'], 'images' => [], 'inventory' => []];
    }

    // Group images by color, not by individual variant
    if (!isset($processed_color_images[$color_id])) {
        $img_sql = "SELECT DISTINCT vi.image_url FROM variant_images vi JOIN product_variants pv ON vi.variant_id = pv.variant_id WHERE pv.product_id = ? AND pv.color_id = ?";
        $stmt_img_group = mysqli_prepare($con, $img_sql);
        mysqli_stmt_bind_param($stmt_img_group, "ii", $product_id, $color_id);
        mysqli_stmt_execute($stmt_img_group);
        $img_res = mysqli_stmt_get_result($stmt_img_group);
        while ($img_row = mysqli_fetch_assoc($img_res)) {
            if ($img_row['image_url'] && !in_array($img_row['image_url'], $variants_data[$color_id]['images'])) {
                $variants_data[$color_id]['images'][] = $img_row['image_url'];
            }
        }
        $processed_color_images[$color_id] = true;
    }

    $variants_data[$color_id]['inventory'][$row['size_name']] = [
        'price' => $row['price'],
        'stock' => $row['stock_quantity']
    ];
}

$product['variants'] = $variants_data;
$product_data_json = json_encode($product);

if (isset($_GET['success']) && $_GET['success'] === 'product_updated') {
    $success_message = "Product updated successfully!";
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Edit Product - <?= htmlspecialchars($product['product_name']) ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css">
    <link rel="stylesheet" href="style.css" />

    <style>
        :root {
            --purple-primary: #7c3aed;
            --purple-dark: #6d28d9;
            --purple-light: #c4b5fd;
            --purple-lighter: #ede9fe;
            --gray-dark: #1f2937;
            --gray-medium: #4b5563;
            --gray-light: #d1d5db;
            --gray-lighter: #f3f4f6;
            --text-primary: #111827;
            --text-secondary: #6b7280;
            --white: #ffffff;
            --red-dark: #b91c1c;
            --red-light: #fee2e2;
            --green-dark: #047857;
            --green-light: #d1fae5;
            --shadow: 0 4px 6px -1px rgb(0 0 0 / 0.1), 0 2px 4px -2px rgb(0 0 0 / 0.1);
            --shadow-lg: 0 10px 15px -3px rgb(0 0 0 / 0.1), 0 4px 6px -4px rgb(0 0 0 / 0.1);
        }

        .page-content {
            padding: 1.5rem;
        }

        .content-card {
            background-color: var(--white);
            padding: 1.5rem;
            border-radius: 0.5rem;
            box-shadow: var(--shadow-lg);
        }

        .form-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: 1.5rem;
        }

        @media (min-width: 768px) {
            .form-grid {
                grid-template-columns: repeat(2, 1fr);
            }

            .form-group.full-width {
                grid-column: 1 / -1;
            }
        }

        .form-group {
            margin-bottom: 1rem;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 500;
            color: var(--text-primary);
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 0.75rem;
            border: 1px solid var(--gray-light);
            border-radius: 0.5rem;
            font-family: "Inter", sans-serif;
            font-size: 1rem;
            transition: border-color 0.2s, box-shadow 0.2s;
        }

        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: var(--purple-primary);
            box-shadow: 0 0 0 3px var(--purple-lighter);
        }

        .form-actions {
            text-align: right;
        }

        .message {
            padding: 1rem;
            margin-bottom: 1.5rem;
            border-radius: 0.5rem;
            border: 1px solid transparent;
            font-weight: 500;
        }

        .message.success {
            color: var(--green-dark);
            background-color: var(--green-light);
            border-color: var(--green-dark);
        }

        .message.error {
            color: var(--red-dark);
            background-color: var(--red-light);
            border-color: var(--red-dark);
        }

        .btn {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.75rem 1.5rem;
            border: 2px solid transparent;
            border-radius: 0.5rem;
            cursor: pointer;
            font-weight: 500;
            text-decoration: none;
            transition: all 0.2s ease-in-out;
            color: var(--white);
        }

        .btn-primary {
            background-color: var(--purple-primary);
            border-color: var(--purple-primary);
        }

        .btn-primary:hover {
            background-color: var(--purple-dark);
            border-color: var(--purple-dark);
        }

        .btn-secondary {
            background-color: var(--gray-medium);
            border-color: var(--gray-medium);
        }

        .btn-secondary:hover {
            background-color: var(--gray-dark);
            border-color: var(--gray-dark);
        }

        .variant-card {
            border: 1px solid var(--gray-light);
        }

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

        .inventory-table input {
            width: 100%;
            padding: 0.5rem;
            border: 1px solid var(--gray-light);
            border-radius: 0.5rem;
        }

        .existing-images {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            margin-bottom: 15px;
            padding-top: 5px;
        }

        .img-container {
            position: relative;
        }

        .img-container img {
            width: 80px;
            height: 80px;
            object-fit: cover;
            border-radius: 5px;
            border: 2px solid var(--gray-light);
        }

        .img-container .delete-img-btn {
            position: absolute;
            top: -8px;
            right: -8px;
            background: var(--red-dark);
            color: white;
            border-radius: 50%;
            width: 22px;
            height: 22px;
            border: 2px solid white;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 14px;
            font-weight: bold;
            line-height: 1;
            box-shadow: var(--shadow);
            transition: transform 0.2s;
        }

        .img-container .delete-img-btn:hover {
            transform: scale(1.1);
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
                <h2 class="header-title">Manage Inventory</h2>
                <a href="products.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Back to Products</a>
            </header>
            <div class="page-content">
                <?php if ($success_message) : ?> <div class="message success" id="success-toast"><?= htmlspecialchars($success_message) ?></div> <?php endif; ?>
                <?php if ($error_message) : ?> <div class="message error"><?= htmlspecialchars($error_message) ?></div> <?php endif; ?>

                <form id="product-form" method="POST" action="EditProduct.php?id=<?= $product_id ?>" enctype="multipart/form-data">
                    <input type="hidden" name="product_id" value="<?= $product_id ?>">

                    <div class="content-card">
                        <h2>General Information</h2>
                        <div class="form-grid">
                            <div class="form-group">
                                <label for="product-name">Product Name</label>
                                <input type="text" id="product-name" name="product_name" required value="<?= htmlspecialchars($product['product_name']) ?>" />
                            </div>
                            <div class="form-group">
                                <label for="product-category">Category</label>
                                <select id="product-category" name="product_category" required>
                                    <option value="">Select Category</option>
                                    <?php mysqli_data_seek($categories_result, 0);
                                    while ($row = mysqli_fetch_assoc($categories_result)) : ?>
                                        <option value="<?= $row['category_id'] ?>" <?= ($product['category_id'] == $row['category_id']) ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($row['category_name']) ?>
                                        </option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                            <div class="form-group full-width">
                                <label for="product-subcategory">Sub-Category</label>
                                <select id="product-subcategory" name="product_subcategory" required>
                                    <?php while ($row = mysqli_fetch_assoc($subcategories_result)) : ?>
                                        <option value="<?= $row['subcategory_id'] ?>" <?= ($product['subcategory_id'] == $row['subcategory_id']) ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($row['subcategory_name']) ?>
                                        </option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="content-card" style="margin-top: 1.5rem;">
                        <h2>Variants, Stock & Pricing</h2>
                        <div id="variants-container"></div>
                        <button type="button" id="add-variant-btn" class="btn btn-secondary" style="margin-top:1rem;">+ Add Another Color</button>
                    </div>

                    <div class="form-actions" style="margin-top: 1.5rem;">
                        <button type="submit" class="btn btn-primary">Update Product</button>
                    </div>
                </form>
            </div>
        </main>
    </div>

    <template id="variant-template">
        <div class="content-card variant-card" style="margin-top: 1.5rem; position: relative;">
            <button type="button" class="remove-variant-btn">&times;</button>
            <div class="form-group existing-images-container">
                <label>Existing Images</label>
                <div class="existing-images"></div>
            </div>
            <div class="form-grid">
                <div class="form-group">
                    <label>Color</label>
                    <select class="variant-color" required>
                        <option value="" disabled>Select a Color</option>
                        <?php foreach ($colors_array as $color) : ?>
                            <option value="<?= $color['color_id'] ?>"><?= htmlspecialchars($color['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group"><label>Upload New Images</label><input type="file" class="variant-images" multiple /></div>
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
    <script src="script.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
        document.addEventListener("DOMContentLoaded", () => {
            const variantsContainer = document.getElementById("variants-container");
            const addVariantBtn = document.getElementById("add-variant-btn");
            const variantTemplate = document.getElementById("variant-template");
            let variantCounter = 0;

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
                    activeSizes.forEach((sizeBtn) => {
                        const size = sizeBtn.dataset.size;
                        const row = document.createElement("tr");
                        row.innerHTML = `
                            <td>${size}<input type="hidden" name="variants[${variantIndex}][inventory][size][]" value="${size}"></td>
                            <td><input type="number" class="variant-price" placeholder="999" name="variants[${variantIndex}][inventory][price][]" required></td>
                            <td><input type="number" class="variant-stock" placeholder="100" name="variants[${variantIndex}][inventory][stock][]" required></td>`;
                        tbody.appendChild(row);
                    });
                    tableContainer.appendChild(table);
                }
            };

            const addVariantCard = () => {
                const templateClone = variantTemplate.content.cloneNode(true);
                const variantCard = templateClone.querySelector('.variant-card');
                const currentIndex = variantCounter;
                variantCard.querySelector('.variant-color').name = `variants[${currentIndex}][color]`;
                variantCard.querySelector('.variant-images').name = `variants[${currentIndex}][images][]`;
                variantsContainer.appendChild(variantCard);
                variantCounter++;
                return variantCard;
            };

            addVariantBtn.addEventListener("click", addVariantCard);

            variantsContainer.addEventListener("click", (e) => {
                if (e.target.classList.contains("remove-variant-btn")) {
                    e.target.closest(".variant-card").remove();
                }
                if (e.target.classList.contains("size-btn")) {
                    e.target.classList.toggle("active");
                    updateInventoryTable(e.target.closest(".variant-card"));
                }
            });

            const existingData = JSON.parse('<?= $product_data_json ?>');

            if (existingData && existingData.variants && Object.keys(existingData.variants).length > 0) {
                for (const colorId in existingData.variants) {
                    const variantData = existingData.variants[colorId];
                    const newCard = addVariantCard();

                    newCard.querySelector('.variant-color').value = colorId;

                    const existingImagesContainer = newCard.querySelector('.existing-images');
                    if (variantData.images.length > 0) {
                        variantData.images.forEach(imageUrl => {
                            const imgContainer = document.createElement('div');
                            imgContainer.className = 'img-container';
                            imgContainer.innerHTML = `
                                <img src="${imageUrl}" alt="Existing image" />
                                <input type="hidden" name="variants[${variantCounter-1}][existing_images][]" value="${imageUrl}" />
                                <button type="button" class="delete-img-btn">&times;</button>
                            `;
                            imgContainer.querySelector('.delete-img-btn').onclick = () => imgContainer.remove();
                            existingImagesContainer.appendChild(imgContainer);
                        });
                    } else {
                        newCard.querySelector('.existing-images-container').style.display = 'none';
                    }

                    newCard.querySelectorAll('.size-btn').forEach(btn => {
                        if (variantData.inventory[btn.dataset.size]) {
                            btn.classList.add('active');
                        }
                    });

                    updateInventoryTable(newCard);

                    newCard.querySelectorAll('.inventory-table tbody tr').forEach(row => {
                        const size = row.cells[0].textContent.trim();
                        const inventoryData = variantData.inventory[size];
                        if (inventoryData) {
                            row.querySelector('.variant-price').value = inventoryData.price;
                            row.querySelector('.variant-stock').value = inventoryData.stock;
                        }
                    });
                }
            } else {
                addVariantCard();
            }

            const params = new URLSearchParams(window.location.search);
            if (params.get('success') === 'product_updated') {
                const successMessageDiv = document.getElementById('success-toast');
                if (successMessageDiv) {
                    setTimeout(() => {
                        successMessageDiv.style.display = 'none';
                    }, 3000);
                }
                history.replaceState(null, '', window.location.pathname + '?id=<?= $product_id ?>');
            }

            document.getElementById('product-category').addEventListener('change', function() {
                const categoryId = this.value;
                const subcategorySelect = document.getElementById('product-subcategory');
                subcategorySelect.innerHTML = '<option>Loading...</option>';

                $.ajax({
                    url: 'fetch_subcategories.php',
                    type: 'POST',
                    data: {
                        parent_id: categoryId
                    },
                    success: function(response) {
                        subcategorySelect.innerHTML = response;
                    },
                    error: function() {
                        subcategorySelect.innerHTML = '<option>Error loading.</option>';
                    }
                });
            });
        });
    </script>
</body>

</ht