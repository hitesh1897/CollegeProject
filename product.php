<?php
include "header.php";
include "config.php";

if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: index.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Product Details</title>
    <link rel="stylesheet" href="./Assets/Css/main.css">
    <style>
        /* Your existing CSS styles remain unchanged */
        .toast {
            position: fixed;
            top: 30px;
            right: 30px;
            background-color: #10b981;
            color: white;
            padding: 15px 20px;
            border-radius: 8px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.3);
            font-size: 14px;
            opacity: 0;
            transform: translateY(20px);
            transition: opacity 0.3s ease, transform 0.3s ease;
            z-index: 9999;
        }

        .toast.show {
            opacity: 1;
            transform: translateY(0);
        }

        .toast.error {
            background-color: #ef4444;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: #0a0a0a;
            color: #ffffff;
            line-height: 1.5;
        }

        .container {
            max-width: 980px;
            margin: 2rem auto;
            padding: 20px;
        }

        .product-container {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
            background: #111111;
            border-radius: 12px;
            padding: 24px;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.3);
        }

        .main-image {
            position: relative;
            background: #1a1a1a;
            border-radius: 12px;
            overflow: hidden;
            aspect-ratio: 4/5;
        }

        .main-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .product-info {
            padding: 0;
        }

        .product-title {
            font-size: 28px;
            font-weight: 700;
            margin-bottom: 15px;
        }

        .current-price {
            font-size: 26px;
        }

        .price-section,
        .color-section,
        .size-section {
            margin-bottom: 20px;
        }

        .section-label {
            font-size: 13px;
            font-weight: 600;
            color: #ccc;
            margin-bottom: 10px;
            text-transform: uppercase;
        }

        .color-options,
        .size-options {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
        }

        .color-option {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            border: 3px solid transparent;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .color-option.active {
            border-color: #4f46e5;
            transform: scale(1.1);
        }

        .size-option {
            padding: 10px 18px;
            background: #222;
            border: 2px solid #333;
            border-radius: 8px;
            color: #ccc;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .size-option:not(.disabled):not(.active):hover {
            transform: translateY(-2px);
            background: #333;
            border-color: #555;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.4);
        }

        .size-option.active {
            background: #4f46e5;
            border-color: #4f46e5;
            color: #fff;
            box-shadow: 0 4px 15px rgba(79, 70, 229, 0.4);
        }

        .quantity-selector {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 20px;
        }

        .quantity-controls {
            display: flex;
            align-items: center;
            background: #222;
            border-radius: 8px;
        }

        .quantity-btn {
            background: none;
            border: none;
            color: #fff;
            padding: 10px 14px;
            cursor: pointer;
        }

        .quantity-display {
            padding: 10px 18px;
            background: #333;
            min-width: 50px;
            text-align: center;
        }

        .action-buttons {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .btn {
            padding: 14px 24px;
            border: none;
            border-radius: 12px;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.4);
        }

        .btn-primary {
            background: linear-gradient(135deg, #4f46e5, #7c3aed);
            color: #fff;
        }

        .btn-primary:hover {
            filter: brightness(1.1);
        }

        .btn-secondary {
            background: #222;
            color: #fff;
            border: 2px solid #333;
        }

        .btn-secondary:hover {
            background: #333;
            border-color: #555;
        }

        .size-option.disabled {
            opacity: 0.4;
            cursor: not-allowed;
            background: #222;
            color: #666;
            transform: none;
        }

        .size-option.disabled:hover {
            background: #222;
            border-color: #333;
            color: #666;
            box-shadow: none;
        }

        @media (max-width: 768px) {
            .container {
                padding: 0;
            }

            .product-container {
                grid-template-columns: 1fr;
                border-radius: 0;
                padding: 16px;
            }
        }
    </style>
</head>

<body>
    <?php
    $productId = (int)$_GET['id'];
    $product = null;
    $variants = [];
    $images = [];

    // Fetch Product Details
    $stmt = $con->prepare("SELECT * FROM `products` WHERE `product_id` = ?");
    $stmt->bind_param("i", $productId);
    if ($stmt->execute()) {
        $productResult = $stmt->get_result();
        if ($productResult->num_rows > 0) {
            $product = $productResult->fetch_assoc();
        }
    }
    $stmt->close();

    if (!$product) {
        echo "<div class='container'><p>Product not found.</p></div>";
        include 'footer.php';
        exit;
    }

    // Fetch All Variants
    $stmt = $con->prepare("SELECT pv.variant_id, pv.price, pv.stock_quantity, s.size_id, s.name as size_name, c.color_id, c.name as color_name FROM `product_variants` pv JOIN `sizes` s ON pv.size_id = s.size_id JOIN `colors` c ON pv.color_id = c.color_id WHERE pv.product_id = ?");
    $stmt->bind_param("i", $productId);
    if ($stmt->execute()) {
        $variantsResult = $stmt->get_result();
        while ($row = $variantsResult->fetch_assoc()) {
            $variants[] = $row;
        }
    }
    $stmt->close();

    // Fetch Images
    $stmt = $con->prepare("SELECT MIN(vi.image_url) as image_url, pv.color_id FROM `variant_images` vi JOIN `product_variants` pv ON vi.variant_id = pv.variant_id WHERE vi.product_id = ? GROUP BY pv.color_id");
    $stmt->bind_param("i", $productId);
    if ($stmt->execute()) {
        $imagesResult = $stmt->get_result();
        while ($row = $imagesResult->fetch_assoc()) {
            $images[] = $row;
        }
    }
    $stmt->close();

    $available_colors = array_unique(array_column($variants, 'color_name'));
    $color_map = array_column($variants, 'color_id', 'color_name');
    $available_sizes = array_unique(array_column($variants, 'size_name'));
    $size_map = array_column($variants, 'size_id', 'size_name');
    ?>

    <div class="container">
        <div class="product-container">
            <div class="main-image">
                <img id="mainProductImage" src="./Admin-Panel/<?php echo !empty($images) ? htmlspecialchars($images[0]['image_url']) : 'path/to/default-image.jpg'; ?>" alt="<?php echo htmlspecialchars($product['product_name']); ?>">
            </div>

            <div class="product-info">
                <h1 class="product-title"><?php echo htmlspecialchars($product['product_name']); ?></h1>
                <div class="price-section">
                    <span id="productPrice" class="current-price">Please select an option</span>
                </div>

                <?php if (empty($variants)) : ?>
                    <p>This product is currently unavailable.</p>
                <?php else : ?>
                    <form id="purchaseForm">
                        <input type="hidden" name="variant_id" id="selectedVariantId" value="">
                        <input type="hidden" name="quantity" id="selectedQuantity" value="1">
                        <input type="hidden" name="color_id" id="selectedColorIdInput" value="">
                        <input type="hidden" name="size_id" id="selectedSizeIdInput" value="">


                        <div class="color-section">
                            <div class="section-label">Color</div>
                            <div class="color-options">
                                <?php foreach ($available_colors as $color) : ?>
                                    <div class="color-option" data-color-id="<?php echo $color_map[$color]; ?>" style="background-color: <?php echo htmlspecialchars(strtolower($color)); ?>;"></div>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <div class="size-section">
                            <div class="section-label">Size</div>
                            <div class="size-options">
                                <?php foreach ($available_sizes as $size) : ?>
                                    <div class="size-option" data-size-id="<?php echo $size_map[$size]; ?>"><?php echo htmlspecialchars($size); ?></div>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <div class="purchase-section">
                            <div class="quantity-selector">
                                <span class="section-label">Quantity</span>
                                <div class="quantity-controls">
                                    <button type="button" class="quantity-btn" onclick="changeQuantity(-1)">−</button>
                                    <div class="quantity-display" id="quantity">1</div>
                                    <button type="button" class="quantity-btn" onclick="changeQuantity(1)">+</button>
                                </div>
                            </div>
                            <div class="action-buttons">
                                <button type="button" id="addToCartBtn" class="btn btn-primary">Add to Cart</button>
                                <button type="button" id="buyNowBtn" class="btn btn-secondary">Buy Now</button>
                            </div>
                        </div>
                    </form>
                <?php endif; ?>

                <div class="description">
                    <h3>Description</h3>
                    <p>This comfortable tee combines a contemporary silhouette with soft, durable fabric. Designed for an everyday fit, it's a versatile staple for any wardrobe.</p>
                </div>
            </div>
        </div>
    </div>
    <?php include 'footer.php'; ?>

    <script>
        <?php if (!empty($variants)) : ?>
            const variantsData = <?php echo json_encode($variants, JSON_NUMERIC_CHECK); ?>;
            const imagesData = <?php echo json_encode($images, JSON_NUMERIC_CHECK); ?>;

            let selectedColorId = null;
            let selectedSizeId = null;
            // --- START: New variable for stock validation ---
            let currentMaxStock = 0;
            // --- END: New variable ---

            const colorOptions = document.querySelectorAll('.color-option');
            const sizeOptions = document.querySelectorAll('.size-option');
            const priceDisplay = document.getElementById('productPrice');
            const mainImage = document.getElementById('mainProductImage');
            const addToCartBtn = document.getElementById('addToCartBtn');
            const buyNowBtn = document.getElementById('buyNowBtn');
            const form = document.getElementById('purchaseForm');
            const hiddenVariantInput = document.getElementById('selectedVariantId');
            const hiddenQuantityInput = document.getElementById('selectedQuantity');
            const hiddenColorInput = document.getElementById('selectedColorIdInput');
            const hiddenSizeInput = document.getElementById('selectedSizeIdInput');


            function updateSizeAvailability(colorId) {
                const availableSizeIds = variantsData
                    .filter(v => v.color_id === colorId && v.stock_quantity > 0)
                    .map(v => v.size_id);

                sizeOptions.forEach(option => {
                    const sizeId = parseInt(option.dataset.sizeId, 10);
                    if (availableSizeIds.includes(sizeId)) {
                        option.classList.remove('disabled');
                    } else {
                        option.classList.add('disabled');
                        option.classList.remove('active');
                    }
                });

                const activeSizeOption = document.querySelector('.size-option.active');
                if (selectedSizeId === null || (activeSizeOption && activeSizeOption.classList.contains('disabled'))) {
                    const firstAvailableSize = document.querySelector('.size-option:not(.disabled)');
                    if (firstAvailableSize) {
                        firstAvailableSize.click();
                    } else {
                        selectedSizeId = null;
                        updatePriceAndVariant();
                    }
                }
            }

            function updatePriceAndVariant() {
                const variant = variantsData.find(v => v.color_id === selectedColorId && v.size_id === selectedSizeId);

                if (variant) {
                    priceDisplay.textContent = `₹${variant.price}`;
                    hiddenVariantInput.value = variant.variant_id;
                    // --- START: Update max stock ---
                    currentMaxStock = variant.stock_quantity;
                    // --- END: Update max stock ---
                    addToCartBtn.disabled = false;
                    buyNowBtn.disabled = false;
                    addToCartBtn.textContent = 'Add to Cart';
                } else {
                    priceDisplay.textContent = 'Unavailable';
                    hiddenVariantInput.value = '';
                    // --- START: Reset max stock ---
                    currentMaxStock = 0;
                    // --- END: Reset max stock ---
                    addToCartBtn.disabled = true;
                    buyNowBtn.disabled = true;
                    addToCartBtn.textContent = 'Select Options';
                }
            }

            colorOptions.forEach(option => {
                option.addEventListener('click', () => {
                    colorOptions.forEach(opt => opt.classList.remove('active'));
                    option.classList.add('active');
                    selectedColorId = parseInt(option.dataset.colorId, 10);
                    hiddenColorInput.value = selectedColorId;

                    updateSizeAvailability(selectedColorId);
                    const image = imagesData.find(img => img.color_id === selectedColorId);
                    if (image) mainImage.src = `./Admin-Panel/${image.image_url}`;
                    updatePriceAndVariant();
                });
            });

            sizeOptions.forEach(option => {
                option.addEventListener('click', () => {
                    if (option.classList.contains('disabled')) return;
                    sizeOptions.forEach(opt => opt.classList.remove('active'));
                    option.classList.add('active');
                    selectedSizeId = parseInt(option.dataset.sizeId, 10);
                    hiddenSizeInput.value = selectedSizeId;

                    updatePriceAndVariant();
                });
            });

            function changeQuantity(amount) {
                const quantityEl = document.getElementById('quantity');
                let currentQuantity = parseInt(quantityEl.textContent);

                // --- START: Stock Validation Logic ---
                // Check only when increasing quantity
                if (amount > 0) {
                    if (currentQuantity + amount > currentMaxStock) {
                        showToast('Cannot add more items than available in stock.', 'error');
                        return; // Stop the function here
                    }
                }
                // --- END: Stock Validation Logic ---

                currentQuantity = Math.max(1, currentQuantity + amount);
                quantityEl.textContent = currentQuantity;
                hiddenQuantityInput.value = currentQuantity;
            }

            addToCartBtn.addEventListener('click', async () => {
                <?php if (!isset($_SESSION['user_username'])) : ?>
                    showToast('Please Login First', 'error');
                    return;
                <?php endif; ?>

                if (!hiddenVariantInput.value) {
                    showToast('Please select a valid size and color.', 'error');
                    return;
                }
                const formData = new FormData(form);
                try {
                    const response = await fetch('add-to-cart.php', {
                        method: 'POST',
                        body: formData
                    });
                    const result = await response.json();
                    showToast(result.message || 'An error occurred.', result.success ? 'success' : 'error');
                } catch (error) {
                    showToast('Failed to connect. Please try again.', 'error');
                }
            });

            buyNowBtn.addEventListener('click', () => {
                <?php if (!isset($_SESSION['user_username'])) : ?>
                    showToast('Please Login First', 'error');
                    return;
                <?php endif; ?>

                if (!hiddenVariantInput.value) {
                    showToast('Please select a valid size and color.', 'error');
                    return;
                }

                form.action = 'direct_checkout.php';
                form.method = 'POST';
                form.submit();
            });

            // Initialize default selection
            if (colorOptions.length > 0) {
                colorOptions[0].click();
            } else if (sizeOptions.length > 0) {
                const firstAvailableSize = document.querySelector('.size-option:not(.disabled)');
                if (firstAvailableSize) firstAvailableSize.click();
            }
        <?php endif; ?>

        function showToast(message, type = 'success') {
            const toast = document.createElement('div');
            toast.className = `toast ${type === 'error' ? 'error' : ''}`;
            toast.textContent = message;
            document.body.appendChild(toast);
            setTimeout(() => {
                toast.classList.add('show');
            }, 100);
            setTimeout(() => {
                toast.classList.remove('show');
                toast.addEventListener('transitionend', () => toast.remove());
            }, 3000);
        }
    </script>
</body>

</html>
