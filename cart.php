<?php
include 'header.php';
include 'config.php';

// Redirect if user not logged in
if (!isset($_SESSION['user_username'])) {
    // It's better to handle this case before any HTML is outputted.
    // However, to keep the structure, we'll allow the page to render with a login message.
}

// --- Securely fetch user ID ---
$userId = null;
if (isset($_SESSION['user_username'])) {
    $username = $_SESSION['user_username'];
    $stmt = $con->prepare("SELECT user_id FROM user_data WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($row = $result->fetch_assoc()) {
        $userId = $row['user_id'];
    }
    $stmt->close();
}


// --- Initialize variables ---
$cartItems = [];
$totalPrice = 0;
$totalItems = 0;

if ($userId) {
    // --- UPDATED QUERY to fetch stock quantity ---
    $query = "
        SELECT
            c.cart_id, c.quantity,
            p.product_id, p.product_name,
            pv.price, pv.stock_quantity,
            s.size_id, s.name AS size_name,
            cl.color_id, cl.name AS color_name,
            (SELECT image_url FROM variant_images vi WHERE vi.variant_id = pv.variant_id LIMIT 1) AS image_url
        FROM cart c
        JOIN product_variants pv ON c.variant_id = pv.variant_id
        JOIN products p ON pv.product_id = p.product_id
        JOIN sizes s ON pv.size_id = s.size_id
        JOIN colors cl ON pv.color_id = cl.color_id
        WHERE c.user_id = ?
    ";
    $stmt_cart = $con->prepare($query);
    $stmt_cart->bind_param("i", $userId);
    $stmt_cart->execute();
    $res = $stmt_cart->get_result();

    while ($item = $res->fetch_assoc()) {
        $cartItems[] = $item;
        $totalPrice += $item['price'] * $item['quantity'];
        $totalItems += $item['quantity'];
    }
    $stmt_cart->close();
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Shopping Cart</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        /* All your CSS styles remain the same */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: "Arial", sans-serif;
            background: #1a1a1a;
            color: #e4e4e7;
            min-height: 100vh;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }

        .cart-header {
            text-align: center;
            margin-bottom: 40px;
            padding: 20px 0;
            border-bottom: 2px solid #374151;
        }

        .cart-header h1 {
            font-size: 2.5rem;
            font-weight: bold;
            background: linear-gradient(45deg, #f59e0b, #ef4444, #8b5cf6);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 10px;
        }

        .cart-header p {
            color: #9ca3af;
            font-size: 1.1rem;
        }

        .cart-content {
            display: grid;
            grid-template-columns: 1fr 350px;
            gap: 30px;
        }

        .cart-items {
            background: rgba(31, 41, 55, 0.8);
            border-radius: 20px;
            padding: 30px;
            backdrop-filter: blur(10px);
            border: 1px solid rgba(75, 85, 99, 0.3);
        }

        /* --- START: Styles for Centering Empty Cart --- */
        .cart-items.is-empty {
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 500px; /* Give it height to center vertically */
        }
        /* --- END: Styles for Centering Empty Cart --- */

        .cart-item {
            display: grid;
            grid-template-columns: 120px 1fr auto;
            gap: 20px;
            padding: 25px;
            margin-bottom: 20px;
            background: rgba(55, 65, 81, 0.5);
            border-radius: 15px;
            border: 1px solid rgba(75, 85, 99, 0.2);
            transition: all 0.3s ease;
        }

        .cart-item:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.3);
            border-color: #4a90e2;
        }

        .item-image {
            width: 120px;
            height: 120px;
            border-radius: 12px;
            object-fit: cover;
            border: 2px solid rgba(139, 92, 246, 0.3);
        }

        .item-details {
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }

        .item-name {
            font-size: 1.3rem;
            font-weight: 600;
            color: #f9fafb;
            margin-bottom: 8px;
        }

        .item-options {
            display: flex;
            gap: 15px;
            margin-bottom: 15px;
        }

        .color-selector {
            display: flex;
            gap: 7px;
            margin-bottom: 5px;
        }

        .color-option {
            width: 35px;
            height: 35px;
            border-radius: 50%;
            cursor: pointer;
            border: 3px solid #374151;
            transition: all 0.3s ease;
            position: relative;
        }

        .color-option:hover {
            transform: scale(1.1);
        }

        .color-option.active {
            border-color: #667eea;
            box-shadow: 0 0 0 2px #1a1a1a, 0 0 0 4px #667eea;
        }

        .size-selector {
            display: flex;
            gap: 8px;
        }

        .size-option {
            padding: 6px 12px;
            background: rgba(55, 65, 81, 0.8);
            border: 1px solid #6b7280;
            border-radius: 8px;
            color: #e5e7eb;
            cursor: pointer;
            transition: all 0.3s ease;
            font-size: 0.85rem;
        }

        .size-option:hover {
            background: #4a90e2;
            border-color: #4a90e2;
        }

        .size-option.active {
            background: #4f46e5;
            border-color: #4f46e5;
            color: #fff;
            transform: translateY(-2px);
        }

        .quantity-controls {
            display: flex;
            align-items: center;
            width: 120px;
            background: rgba(31, 41, 55, 0.8);
            border: 1px solid #6b7280;
            border-radius: 8px;
            overflow: hidden;
        }

        .quantity-btn {
            background: transparent;
            border: none;
            color: #e5e7eb;
            width: 35px;
            height: 35px;
            cursor: pointer;
            transition: all 0.2s ease-in-out;
            font-size: 1.2rem;
            line-height: 1;
        }

        .quantity-btn:hover {
            background-color: #8b5cf6;
            color: white;
            transform: scale(1.1);
        }

        .quantity-input {
            width: 50px;
            height: 35px;
            text-align: center;
            background: transparent;
            border: none;
            border-left: 1px solid #6b7280;
            border-right: 1px solid #6b7280;
            color: #e5e7eb;
            font-weight: 600;
        }

        .quantity-input::-webkit-outer-spin-button,
        .quantity-input::-webkit-inner-spin-button {
            -webkit-appearance: none;
            margin: 0;
        }

        .item-actions {
            display: flex;
            flex-direction: column;
            align-items: flex-end;
            justify-content: space-between;
        }

        .item-price {
            font-size: 1.4rem;
            font-weight: bold;
            color: #10b981;
            margin-bottom: 15px;
        }

        .remove-btn {
            background: rgba(239, 68, 68, 0.2);
            border: 1px solid #ef4444;
            color: #ef4444;
            padding: 8px 12px;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s ease;
            font-size: 0.85rem;
            text-decoration: none;
        }

        .remove-btn:hover {
            background: #ef4444;
            color: white;
            transform: scale(1.05);
        }

        .cart-summary {
            background: rgba(31, 41, 55, 0.8);
            padding: 1.5rem;
            border-radius: 20px;
            border: 1px solid rgba(75, 85, 99, 0.3);
            backdrop-filter: blur(10px);
            min-width: 300px;
            max-height: fit-content;
            position: sticky;
            top: 20px;
        }

        .summary-title {
            font-size: 1.5rem;
            font-weight: 600;
            color: #f9fafb;
            margin-bottom: 25px;
            text-align: center;
        }

        .summary-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 15px;
            padding-bottom: 15px;
            border-bottom: 1px solid rgba(75, 85, 99, 0.3);
        }

        .summary-row:last-child {
            border-bottom: none;
            margin-bottom: 0;
        }

        .summary-total {
            font-size: 1.3rem;
            font-weight: bold;
            color: #10b981;
            border-top: 2px solid #374151;
            padding-top: 20px;
            margin-top: 20px;
        }

        .checkout-btn {
            width: 100%;
            padding: 15px;
            background: #4a90e2;
            border: none;
            border-radius: 12px;
            color: white;
            font-size: 1.1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-top: 25px;
        }

        .checkout-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(74, 144, 226, 0.4);
        }

        .continue-shopping {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            color: #8b5cf6;
            text-decoration: none;
            margin-top: 15px;
            transition: all 0.3s ease;
        }

        .continue-shopping:hover {
            color: #06b6d4;
            transform: translateX(-5px);
        }

        /* --- START: New Empty Cart Styles --- */
        .empty-cart {
            text-align: center;
            color: #9ca3af;
            display: flex;
            width: 100%;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            gap: 15px;
        }

        .empty-cart .empty-cart-icon {
            font-size: 4rem;
            width: 120px;
            height: 120px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: rgba(55, 65, 81, 0.5);
            border-radius: 50%;
            margin-bottom: 20px;
            color: #8b5cf6;
        }

        .empty-cart h3 {
            font-size: 1.75rem;
            color: #f9fafb;
            font-weight: 600;
        }

        .empty-cart p {
            font-size: 1rem;
            max-width: 300px;
        }
        /* --- END: New Empty Cart Styles --- */

        .toast {
            position: fixed;
            top: 30px;
            right: 30px;
            height: 50px;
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
            visibility: visible;
            opacity: 1;
            bottom: 50px;
        }

        .toast.error {
            background-color: #ef4444 !important;
        }

        .clear-cart-btn {
            background: rgba(239, 68, 68, 0.2);
            border: 1px solid #ef4444;
            color: #ef4444;
            padding: 10px 16px;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s ease;
            font-size: 0.9rem;
            font-weight: 600;
            text-decoration: none;
        }

        .clear-cart-btn:hover {
            background: #ef4444;
            color: white;
            transform: scale(1.05);
        }

        /* --- START: New Explore Button Styles --- */
        .explore-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            padding: 12px 24px;
            background: #8b5cf6;
            color: white;
            text-decoration: none;
            border-radius: 12px;
            margin-top: 20px;
            font-weight: 600;
            font-size: 1rem;
            transition: all 0.3s ease;
            border: none;
        }

        .explore-btn:hover {
            background: #7c3aed;
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(139, 92, 246, 0.35);
        }

        .explore-btn i {
            transition: transform 0.3s ease;
        }

        .explore-btn:hover i {
            transform: translateX(5px);
        }
        /* --- START: Responsive CSS --- */

/* For tablets and smaller devices (stacks the summary below the items) */
@media (max-width: 992px) {
    .cart-content {
        /* Switch to a single-column layout */
        grid-template-columns: 1fr;
    }

    .cart-summary {
        /* Unstick the summary box and add margin to the top */
        position: static;
        margin-top: 30px;
    }

    .cart-items {
        padding: 20px;
    }
}

/* For mobile devices (adjusts item layout, fonts, and spacing) */
@media (max-width: 576px) {
    .container {
        padding: 10px;
    }

    .cart-header h1 {
        font-size: 2rem;
    }

    .cart-header p {
        font-size: 1rem;
    }

    .cart-item {
        /* Stack item details vertically */
        grid-template-columns: 1fr;
        padding: 20px;
        gap: 15px;
        text-align: center;
    }

    .item-image {
        /* Center the image */
        margin: 0 auto;
        width: 100px;
        height: 100px;
    }

    .item-details {
        /* Center content within the details section */
        align-items: center;
    }

    .item-options, .color-selector, .size-selector {
        justify-content: center;
    }

    .item-actions {
        /* Place price and remove button side-by-side */
        flex-direction: row;
        justify-content: space-between;
        align-items: center;
        width: 100%;
        margin-top: 10px;
    }

    .item-price {
        margin-bottom: 0;
    }

    .cart-summary {
        padding: 1rem;
    }
}
/* --- END: Responsive CSS --- */
        /* --- END: New Explore Button Styles --- */
    </style>
</head>

<body>
    <div class="container">
        <div class="cart-header">
            <h1><i class="fas fa-shopping-cart"></i> Shopping Cart</h1>
            <p>Review your items before checkout</p>
            <?php if (!empty($cartItems)) : ?>
                <form action="clear_cart.php" method="post" style="display: inline-block; margin-top: 10px;">
                    <button type="submit" class="clear-cart-btn"><i class="fas fa-trash-alt"></i> Clear Cart</button>
                </form>
            <?php endif; ?>
        </div>

        <div class="cart-content">
            <!-- Add 'is-empty' class when cart has no items -->
            <div class="cart-items <?php if (empty($cartItems)) echo 'is-empty'; ?>">
                <?php if (empty($cartItems)) : ?>
                    <!-- --- START: New Empty Cart HTML Structure --- -->
                    <div class="empty-cart">
                        <div class="empty-cart-icon">
                            <i class="fas fa-shopping-bag"></i>
                        </div>
                        <h3>Your Cart is Empty</h3>
                        <p>Looks like you haven't added anything to your cart yet.</p>
                        <a href="index.php" class="explore-btn">
                            Explore Products <i class="fas fa-arrow-right"></i>
                        </a>
                    </div>
                    <!-- --- END: New Empty Cart HTML Structure --- -->
                <?php else : ?>
                    <?php foreach ($cartItems as $item) : ?>
                        <div class="cart-item" data-cart-id="<?= $item['cart_id'] ?>" data-stock="<?= $item['stock_quantity'] ?>">
                            <img src="./Admin-Panel/<?= htmlspecialchars($item['image_url'] ?? 'default.jpg') ?>" alt="<?= htmlspecialchars($item['product_name']) ?>" class="item-image">
                            <div class="item-details">
                                <div class="item-name"><?= htmlspecialchars($item['product_name']) ?></div>
                                <div>
                                    <label style="font-size: 0.9rem; color: #9ca3af; margin-bottom: 5px; display: block;">Color:</label>
                                    <div class="color-selector">
                                        <?php
                                        $color_stmt = $con->prepare("SELECT DISTINCT c.color_id, c.name FROM product_variants pv JOIN colors c ON pv.color_id = c.color_id WHERE pv.product_id = ? ORDER BY c.name");
                                        $color_stmt->bind_param("i", $item['product_id']);
                                        $color_stmt->execute();
                                        $colors_res = $color_stmt->get_result();
                                        while ($color = $colors_res->fetch_assoc()) :
                                            $isActive = ($color['color_id'] == $item['color_id']) ? 'active' : '';
                                        ?>
                                            <div class="color-option <?= $isActive ?>" style="background-color: <?= strtolower($color['name']) ?>;" data-color-id="<?= $color['color_id'] ?>" title="<?= htmlspecialchars($color['name']) ?>"></div>
                                        <?php endwhile;
                                        $color_stmt->close(); ?>
                                    </div>
                                </div>
                                <div class="item-options">
                                    <div>
                                        <label style="font-size: 0.9rem; color: #9ca3af; margin-bottom: 5px; display: block;">Size:</label>
                                        <div class="size-selector">
                                            <?php
                                            $size_stmt = $con->prepare("SELECT DISTINCT s.size_id, s.name FROM product_variants pv JOIN sizes s ON pv.size_id = s.size_id WHERE pv.product_id = ? ORDER BY s.size_id");
                                            $size_stmt->bind_param("i", $item['product_id']);
                                            $size_stmt->execute();
                                            $sizes_res = $size_stmt->get_result();
                                            while ($size = $sizes_res->fetch_assoc()) :
                                                $isActive = ($size['size_id'] == $item['size_id']) ? 'active' : '';
                                            ?>
                                                <div class="size-option <?= $isActive ?>" data-size-id="<?= $size['size_id'] ?>"><?= htmlspecialchars($size['name']) ?></div>
                                            <?php endwhile;
                                            $size_stmt->close(); ?>
                                        </div>
                                    </div>
                                </div>
                                <div class="quantity-controls">
                                    <button type="button" class="quantity-btn" data-change="-1">-</button>
                                    <input type="number" readonly class="quantity-input" value="<?= $item['quantity'] ?>" min="1">
                                    <button type="button" class="quantity-btn" data-change="1">+</button>
                                </div>
                            </div>
                            <div class="item-actions">
                                <div class="item-price">₹<?= number_format($item['price'] * $item['quantity'], 2) ?></div>
                                <a href="Remove_cartItem.php?id=<?= $item['cart_id'] ?>" class="remove-btn">
                                    <i class="fas fa-trash"></i> Remove
                                </a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <?php if (!empty($cartItems)) : ?>
                <div class="cart-summary">
                    <div class="summary-title">Order Summary</div>
                    <div class="summary-row">
                        <span>Subtotal (<?= $totalItems ?> items)</span>
                        <span>₹<?= number_format($totalPrice, 2) ?></span>
                    </div>
                    <div class="summary-row">
                        <span>Tax (18%)</span>
                        <span>₹<?= number_format($totalPrice * 0.18, 2) ?></span>
                    </div>
                    <div class="summary-row summary-total">
                        <span>Total</span>
                        <span>₹<?= number_format($totalPrice * 1.18, 2) ?></span>
                    </div>
                    <a href="checkout.php">
                        <button class="checkout-btn"><i class="fas fa-lock"></i> Proceed to Checkout</button>
                    </a>
                    <a href="./index.php" class="continue-shopping"><i class="fas fa-arrow-left"></i> Continue Shopping</a>
                </div>
            <?php endif; ?>
        </div>
    </div>
    <div id="toast" class="toast"></div>

    <script>
        function showToast(message, type = 'success') {
            const toast = document.getElementById("toast");
            toast.textContent = message;
            toast.className = `toast show ${type === 'error' ? 'error' : ''}`;
            setTimeout(() => {
                toast.className = toast.className.replace("show", "");
            }, 3000);
        }

        async function updateCartItem(data) {
            try {
                const response = await fetch('update_cart.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded'
                    },
                    body: new URLSearchParams(data)
                });
                const result = await response.json();
                if (result.success) {
                    showToast(result.message, 'success');
                    setTimeout(() => window.location.reload(), 1000);
                } else {
                    showToast(result.message, 'error');
                    // Reload even on error to show the correct stock/quantity from the server
                    setTimeout(() => window.location.reload(), 2000);
                }
            } catch (error) {
                showToast('An error occurred.', 'error');
            }
        }

        document.querySelectorAll('.cart-item').forEach(cartItem => {
            const cartId = cartItem.dataset.cartId;

            cartItem.querySelectorAll('.color-option').forEach(option => {
                option.addEventListener('click', (e) => {
                    const newColorId = e.target.dataset.colorId;
                    const activeSize = cartItem.querySelector('.size-option.active');
                    if (!activeSize) {
                        showToast('Please select a size.', 'error');
                        return;
                    }
                    const newSizeId = activeSize.dataset.sizeId;
                    updateCartItem({
                        cart_id: cartId,
                        size_id: newSizeId,
                        color_id: newColorId
                    });
                });
            });

            cartItem.querySelectorAll('.size-option').forEach(option => {
                option.addEventListener('click', (e) => {
                    const newSizeId = e.target.dataset.sizeId;
                    const activeColor = cartItem.querySelector('.color-option.active');
                    if (!activeColor) {
                        showToast('Please select a color.', 'error');
                        return;
                    }
                    const newColorId = activeColor.dataset.colorId;
                    updateCartItem({
                        cart_id: cartId,
                        size_id: newSizeId,
                        color_id: newColorId
                    });
                });
            });

            cartItem.querySelector('.quantity-input').addEventListener('change', (e) => {
                updateCartItem({
                    cart_id: cartId,
                    quantity: e.target.value
                });
            });

            cartItem.querySelectorAll('.quantity-btn').forEach(button => {
                button.addEventListener('click', (e) => {
                    const stock = parseInt(cartItem.dataset.stock, 10);
                    const quantityInput = cartItem.querySelector('.quantity-input');
                    const currentValue = parseInt(quantityInput.value);
                    const change = parseInt(e.target.dataset.change);

                    if (change > 0 && currentValue >= stock) {
                        showToast('Cannot add more, stock limit reached.', 'error');
                        return;
                    }

                    let newValue = currentValue + change;
                    if (newValue < 1) {
                        newValue = 1;
                    }

                    if (newValue > stock) {
                        newValue = stock;
                    }

                    quantityInput.value = newValue;
                    if (newValue !== currentValue) {
                        updateCartItem({
                            cart_id: cartId,
                            quantity: newValue
                        });
                    }
                });
            });
        });
    </script>
</body>

</html>
<?php
$con->close();
include 'footer.php';
?>
