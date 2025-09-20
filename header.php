<?php
include 'config.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$isLoggedIn = isset($_SESSION['user_username']);

// --- START: NEW PHP CODE TO FETCH CATEGORIES ---

// 1. Prepare an array to hold the menu structure
$menu_items = [];

// 2. Fetch all active main categories
$category_query = "SELECT * FROM categories WHERE status = 1 ORDER BY category_name";
$category_result = mysqli_query($con, $category_query);

if ($category_result) {
    while ($category = mysqli_fetch_assoc($category_result)) {
        // Add each category to our menu array, with an empty placeholder for subcategories
        $menu_items[$category['category_id']] = [
            'name' => $category['category_name'],
            'subcategories' => []
        ];
    }
}

// 3. Fetch all active subcategories
$subcategory_query = "SELECT * FROM sub_categories WHERE status = 1 ORDER BY subcategory_name";
$subcategory_result = mysqli_query($con, $subcategory_query);

if ($subcategory_result) {
    while ($subcategory = mysqli_fetch_assoc($subcategory_result)) {
        // Check if the parent category exists in our menu array
        if (isset($menu_items[$subcategory['category_id']])) {
            // Add this subcategory to its parent's 'subcategories' array
            $menu_items[$subcategory['category_id']]['subcategories'][] = $subcategory;
        }
    }
}

// --- END: NEW PHP CODE ---
?>
<link rel="stylesheet" href="./Assets/Css/main.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css" integrity="sha512-Evv84Mr4kqVGRNSgIGL/F/aIDqQb7xQ2vcrdIwxfjThSH8CSR7PBEakCr51Ck+w+/U6swU2Im1vVX0SVk9ABhg==" crossorigin="anonymous" referrerpolicy="no-referrer" />
<style>
    /* Your existing toast styles */
    .toast {
        position: fixed;
        top: 30px;
        right: 30px;
        color: white;
        padding: 15px 20px;
        border-radius: 8px;
        font-weight: bold;
        z-index: 9999;
        opacity: 0;
        transform: translateY(-20px);
        transition: opacity 0.3s ease, transform 0.3s ease;
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.3);
    }

    .toast.show {
        opacity: 1;
        transform: translateY(0);
    }

    .toast.success {
        background-color: #10b981;
    }

    .toast.error {
        background-color: #ef4444;
    }
</style>

<body>
    <nav class="navbar">
        <div class="logo">
            <div class="logo-icon">S</div>
            <div class="logo-text">StyleHub</div>
        </div>

        <ul class="nav-links">
            <li><a href="index.php">Home</a></li>
            <li><a href="shop.php">Shop</a></li>

            <?php foreach ($menu_items as $category_id => $category) : ?>
                <li class="dropdown">
                    <a href="shop.php?category_id=<?php echo $category_id; ?>">
                        <?php echo htmlspecialchars($category['name']); ?> ▼
                    </a>

                    <?php if (!empty($category['subcategories'])) : ?>
                        <div class="dropdown-content">
                            <?php foreach ($category['subcategories'] as $subcategory) : ?>
                                <a href="shop.php?category_id=<?php echo $category_id; ?>&subcategory_id=<?php echo $subcategory['subcategory_id']; ?>">
                                    <?php echo htmlspecialchars($subcategory['subcategory_name']); ?>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
            <?php if (!$isLoggedIn) { ?>
                <div onclick="showToast('Please login first', 'error')" class="cart-icon">
                    🛒
                    <span class="cart-count">0</span>
                </div>
            <?php } else {
                // Your existing PHP code for cart count
                $username = $_SESSION['user_username'];
                $selectquery = "SELECT `user_id` FROM `user_data` WHERE `username`='$username'";
                $res = mysqli_query($con, $selectquery);
                $cartItemCount = 0;
                if (mysqli_num_rows($res) > 0) {
                    $row = mysqli_fetch_assoc($res);
                    $userid = $row['user_id'];
                    $Countquery = "SELECT COUNT(*) AS Totalrows FROM `cart` WHERE `user_id` = '$userid'";
                    $result = mysqli_query($con, $Countquery);
                    if ($result && mysqli_num_rows($result) > 0) {
                        $count = mysqli_fetch_assoc($result);
                        $cartItemCount = $count['Totalrows'];
                    }
                }
            ?>
                <div class="cart-icon">
                    <a href="cart.php">
                        🛒
                        <span class="cart-count"><?php echo $cartItemCount; ?></span>
                    </a>
                </div>
            <?php } ?>
        </ul>

        <div class="nav-right">
            <ul class="nav-links">
                <?php if ($isLoggedIn) { ?>
                    <li class="dropdown">
                        <a href="#profile">Profile <i class="fa-solid fa-user"></i></a>
                        <div class="dropdown-content">
                            <a href="profile.php">My Account</a>
                            <a href="my_orders.php">Orders</a>
                        </div>
                    </li>
            </ul>
            <a href="Logout.php"><button class="btn btn-Logout">Logout</button></a>
        <?php } else { ?>
            <div class="auth-buttons">
                <a href="signIn.php"><button class="btn btn-signin">SignIn</button></a>
                <a href="signUp.php"><button class="btn btn-signup">Sign Up</button></a>
            </div>
        <?php } ?>
        </div>
    </nav>
</body>

<script>
    function showToast(message, type = 'success') {
        const toast = document.createElement('div');
        toast.className = `toast ${type}`;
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