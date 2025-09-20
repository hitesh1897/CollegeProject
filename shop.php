<?php
include 'header.php';
include 'config.php';

// Exit immediately if the database connection failed
if (!$con) {
    die("Database connection failed: " . mysqli_connect_error());
}

// --- Read Filter Parameters from URL ---
$category_id = isset($_GET['category_id']) && is_numeric($_GET['category_id']) ? (int)$_GET['category_id'] : null;
$subcategory_id = isset($_GET['subcategory_id']) && is_numeric($_GET['subcategory_id']) ? (int)$_GET['subcategory_id'] : null;
$min_price = isset($_GET['min_price']) && is_numeric($_GET['min_price']) ? (float)$_GET['min_price'] : null;
$max_price = isset($_GET['max_price']) && is_numeric($_GET['max_price']) ? (float)$_GET['max_price'] : null;

// --- Build the WHERE clause for SQL queries dynamically ---
// --- Build the WHERE clause for SQL queries dynamically ---
$where_conditions = [];
$page_title = "All Products"; // Default title

if ($category_id) {
    $where_conditions[] = "p.category_id = $category_id";
    $title_query = mysqli_query($con, "SELECT category_name FROM categories WHERE category_id = $category_id");
    // Add a check to ensure the query was successful
    if ($title_query && $title_row = mysqli_fetch_assoc($title_query)) {
        $page_title = htmlspecialchars($title_row['category_name']);
    }
}
if ($subcategory_id) {
    $where_conditions[] = "p.subcategory_id = $subcategory_id";
    // In your code, you had 'subcategories', which is correct based on your SQL file.
    $title_query = mysqli_query($con, "SELECT subcategory_name FROM sub_categories WHERE subcategory_id = $subcategory_id");
    // FIX: Add a check here to ensure the query was successful before fetching
    if ($title_query && $title_row = mysqli_fetch_assoc($title_query)) {
        $page_title = htmlspecialchars($title_row['subcategory_name']);
    }
}

// Add price conditions to the WHERE clause
if ($min_price !== null) {
    $where_conditions[] = "pv.price >= $min_price";
}
if ($max_price !== null) {
    $where_conditions[] = "pv.price <= $max_price";
}

$where_clause = "";
if (!empty($where_conditions)) {
    $where_clause = " WHERE " . implode(" AND ", $where_conditions);
}

// --- Pagination Logic ---
$products_per_page = 8;
$current_page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($current_page - 1) * $products_per_page;

// --- Get Total Products for Pagination (with filters) ---
$total_products_query = "SELECT COUNT(DISTINCT p.product_id) as total FROM `products` p JOIN `product_variants` pv ON p.product_id = pv.product_id" . $where_clause;
$total_result = mysqli_query($con, $total_products_query);

$total_products = 0;
if ($total_result) {
    $total_row = mysqli_fetch_assoc($total_result);
    $total_products = $total_row['total'];
}
$total_pages = ceil($total_products / $products_per_page);


$query = "
    SELECT
        product_id,
        product_name,
        price,
        image_url,
        variant_id
    FROM (
        SELECT
            p.product_id,
            p.product_name,
            pv.price,
            vi.image_url,
            pv.variant_id,
            ROW_NUMBER() OVER(PARTITION BY p.product_id ORDER BY pv.variant_id ASC) as rn
        FROM
            `products` p
        LEFT JOIN
            `product_variants` pv ON p.product_id = pv.product_id
        LEFT JOIN
            `variant_images` vi ON pv.variant_id = vi.variant_id
        {$where_clause} -- Your dynamic filters are applied here
    ) AS ranked_variants
    WHERE
        rn = 1
        AND variant_id IS NOT NULL
    ORDER BY
        product_name ASC
    LIMIT
        {$products_per_page} OFFSET {$offset}
";

$result = mysqli_query($con, $query);

// --- Create URL parameters for pagination links to preserve filters ---
$pagination_params = '';
if ($category_id) {
    $pagination_params .= "&category_id=$category_id";
}
if ($subcategory_id) {
    $pagination_params .= "&subcategory_id=$subcategory_id";
}

// Preserve price filters in pagination links
if ($min_price !== null) {
    $pagination_params .= "&min_price=" . urlencode($min_price);
}
if ($max_price !== null) {
    $pagination_params .= "&max_price=" . urlencode($max_price);
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?> - StyleHub</title>
    <style>
        /* --- RESTORED: Your Original Light-Theme CSS --- */
        .shop-section {
            padding: 4rem 1rem;
            max-width: 1200px;
            margin: 0 auto;
        }

        /* --- START: Price Filter Styles --- */
        .filter-container {
            background-color: #f8f9fa;
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 3rem;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
        }

        .filter-form {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: center;
            gap: 1rem;
        }

        .filter-group {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .filter-group label {
            font-weight: 600;
            color: #333;
            font-size: 0.9rem;
        }

        .filter-group input[type="number"] {
            width: 80px;
            padding: 0.4rem 0.6rem;
            border: 1px solid #ccc;
            border-radius: 5px;
            font-size: 0.9rem;
        
            /* Firefox */
        }

        .filter-group input[type="number"]::-webkit-outer-spin-button,
        .filter-group input[type="number"]::-webkit-inner-spin-button {
            -webkit-appearance: none;
            /* Safari and Chrome */
            margin: 0;
        }

        .btn-filter {
            padding: 0.5rem 1.2rem;
            border: none;
            border-radius: 5px;
            background-color: #333;
            color: #fff;
            font-weight: bold;
            text-transform: uppercase;
            cursor: pointer;
            transition: background-color 0.3s ease;
            font-size: 0.9rem;
        }

        .btn-filter:hover {
            background-color: #555;
        }

        .btn-clear-filter {
            padding: 0.5rem 1.2rem;
            border: 1px solid #ccc;
            border-radius: 5px;
            background-color: #f8f9fa;
            color: #333;
            font-weight: bold;
            text-decoration: none;
            font-size: 0.9rem;
            transition: background-color 0.3s ease, border-color 0.3s ease;
            display: inline-block; /* To ensure padding and borders are applied correctly */
            line-height: normal; /* Align text vertically */
        }

        .btn-clear-filter:hover {
            background-color: #e2e6ea;
            border-color: #bbb;
        }
        /* --- END: Price Filter Styles --- */

        .section-title {
            text-align: center;
            font-size: 2.5rem;
            font-weight: bold;
            margin-bottom: 3rem;
            color: #333;
            text-transform: uppercase;
            letter-spacing: 2px;
        }

        .products-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 2rem;
            justify-items: center;
        }

        .product-card-container {
            width: 100%;
            max-width: 300px;
        }

        .product-card {
            background-color: #fff;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
            overflow: hidden;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            display: flex;
            flex-direction: column;
            height: 100%;
        }

        .product-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 16px rgba(0, 0, 0, 0.12);
        }

        .product-image {
            width: 100%;
            padding-top: 100%;
            position: relative;
            overflow: hidden;
            background-color: #f8f8f8;
        }

        .product-image img {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            object-fit: contain;
            transition: transform 0.3s ease;
        }

        .product-card:hover .product-image img {
            transform: scale(1.05);
        }

        .product-info {
            padding: 1rem;
            text-align: center;
            display: flex;
            flex-direction: column;
            flex-grow: 1;
        }

        .product-name h5 {
            font-size: 1rem;
            font-weight: 600;
            color: white;
            margin: 0 0 0.5rem 0;
            height: 40px;
            overflow: hidden;
        }

        .product-price {
            font-size: 1.1rem;
            font-weight: bold;
            color: #e53e3e;
            margin-bottom: 1rem;
        }

        .product-buttons {
            margin-top: auto;
            display: grid;
            grid-template-columns: 1fr;
            gap: 0.5rem;
        }

        .btn-add-cart {
            width: 100%;
            padding: 0.75rem;
            border: none;
            border-radius: 5px;
            font-size: 0.9rem;
            font-weight: bold;
            text-transform: uppercase;
            cursor: pointer;
            transition: background-color 0.3s ease, color 0.3s ease;
            text-decoration: none;
        }

        .btn-add-cart {
            background-color: #333;
            color: #fff;
        }

        .btn-add-cart:hover {
            background-color: #555;
        }

        .toast {
            visibility: hidden;
            min-width: 250px;
            background-color: #10b981;
            color: #fff;
            text-align: center;
            border-radius: 8px;
            padding: 1rem;
            position: fixed;
            z-index: 9999;
            right: 30px;
            top: 30px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
            font-size: 1rem;
            transition: visibility 0s, opacity 0.5s linear, top 0.5s ease;
            opacity: 0;
        }

        .toast.show {
            visibility: visible;
            opacity: 1;
            top: 50px;
        }/* --- START: New and Improved Pagination Styles --- */
.pagination {
    display: flex;
    justify-content: center;
    align-items: center;
    margin-top: 4rem;
    gap: 0.5rem;
}

.pagination a,
.pagination span {
    display: inline-block;
    padding: 0.75rem 1rem;
    border-radius: 8px; /* Slightly more rounded corners */
    color: white; /* A darker grey for better readability */
    background-color: black; /* Clean white background */
    text-decoration: none;
    font-weight: 500;
    transition: all 0.2s ease-in-out;
}

/* Style for when you hover over a page number */
.pagination a:hover {
    background: linear-gradient(135deg, #4f46e5, #6723dc);
    border-color: white;
    color: black;
    transform: translateY(-2px); /* Subtle lift effect */
}

/* Style for the currently active page number */
.pagination .current-page {
   background: linear-gradient(135deg, #4f46e5, #6723dc); /* A professional blue background */
    color: black; /* White text for contrast */
    font-weight: bold;
    box-shadow: 0 4px 12px rgba(74, 144, 226, 0.3); /* A soft shadow */
}
/* --- END: New and Improved Pagination Styles --- */
    </style>
</head>

<body>

    <section class="shop-section">
        <h2 class="section-title"><?php echo $page_title; ?></h2>

        <!-- Price Filter Form -->
        <div class="filter-container">
            <form action="shop.php" method="GET" class="filter-form">
                <!-- Hidden fields to preserve existing filters -->
                <?php if ($category_id): ?>
                    <input type="hidden" name="category_id" value="<?php echo $category_id; ?>">
                <?php endif; ?>
                <?php if ($subcategory_id): ?>
                    <input type="hidden" name="subcategory_id" value="<?php echo $subcategory_id; ?>">
                <?php endif; ?>

                <div class="filter-group">
                    <label for="min_price">Min Price:</label>
                    <input type="number" id="min_price" name="min_price" placeholder="₹0" value="<?php echo isset($_GET['min_price']) ? htmlspecialchars($_GET['min_price']) : ''; ?>" min="0">
                </div>
                <div class="filter-group">
                    <label for="max_price">Max Price:</label>
                    <input type="number" id="max_price" name="max_price" placeholder="₹10000" value="<?php echo isset($_GET['max_price']) ? htmlspecialchars($_GET['max_price']) : ''; ?>" min="0">
                </div>
                <button type="submit" class="btn-filter">Apply</button>
                <?php
                    // Build the URL for the clear button, preserving category/subcategory filters
                    $clear_url = "shop.php";
                    $clear_params = [];
                    if ($category_id) {
                        $clear_params['category_id'] = $category_id;
                    }
                    if ($subcategory_id) {
                        $clear_params['subcategory_id'] = $subcategory_id;
                    }
                    if (!empty($clear_params)) {
                        $clear_url .= "?" . http_build_query($clear_params);
                    }
                ?>
                <a href="<?php echo $clear_url; ?>" class="btn-clear-filter">Clear</a>
            </form>
        </div>

        <div class="products-grid">
            <?php
            if ($result && mysqli_num_rows($result) > 0) {
                while ($row = mysqli_fetch_assoc($result)) {
            ?>
                    <div class="product-card-container">
                        <div class="product-card">
                            <a href="product.php?id=<?php echo $row['product_id']; ?>">
                                <div class="product-image">
                                    <img src="./Admin-Panel/<?php echo htmlspecialchars($row['image_url']); ?>" alt="<?php echo htmlspecialchars($row['product_name']); ?>">
                                </div>
                            </a>
                            <div class="product-info">
                                <div class="product-name">
                                    <h5><?php echo htmlspecialchars($row['product_name']); ?></h5>
                                </div>
                                <div class="product-price">Price: ₹<?php echo htmlspecialchars($row['price']); ?></div>

                                <?php if (isset($_SESSION['user_username'])) { ?>
                                    <form class="add-to-cart-form">
                                        <input type="hidden" name="variant_id" value="<?php echo $row['variant_id']; ?>">
                                        <input type="hidden" name="quantity" value="1">
                                        <div class="product-buttons">
                                            <button type="submit" class="btn-add-cart">Add to Cart</button>
                                        </div>
                                    </form>
                                <?php } else { ?>
                                    <div class="product-buttons">
                                        <button onclick="showToast('Please Login First', 'error')" type="button" class="btn-add-cart">Add to Cart</button>
                                    </div>
                                <?php } ?>
                            </div>
                        </div>
                    </div>
            <?php
                }
            } else {
                echo "<p style='text-align:center; grid-column: 1 / -1;'>No products found matching your criteria.</p>";
            }
            ?>
        </div>

        <div class="pagination">
            <?php if ($current_page > 1) : ?>
                <a href="?page=<?php echo $current_page - 1; ?><?php echo $pagination_params; ?>">« Prev</a>
            <?php endif; ?>
            <?php for ($i = 1; $i <= $total_pages; $i++) : ?>
                <a href="?page=<?php echo $i; ?><?php echo $pagination_params; ?>" class="<?php echo ($i == $current_page) ? 'current-page' : ''; ?>"><?php echo $i; ?></a>
            <?php endfor; ?>
            <?php if ($current_page < $total_pages) : ?>
                <a href="?page=<?php echo $current_page + 1; ?><?php echo $pagination_params; ?>">Next »</a>
            <?php endif; ?>
        </div>
    </section>

    <div id="toast" class="toast"></div>

    <?php include 'footer.php'; ?>

    <script>
        function showToast(message, type = 'success') {
            const toast = document.getElementById('toast');
            toast.textContent = message;
            toast.style.backgroundColor = type === 'error' ? '#ef4444' : '#10b981';
            toast.classList.add('show');
            setTimeout(() => {
                toast.classList.remove('show');
            }, 3000);
        }

        document.querySelectorAll('.add-to-cart-form').forEach(form => {
            form.addEventListener('submit', function(event) {
                event.preventDefault();
                const button = this.querySelector('.btn-add-cart');
                const formData = new FormData(this);
                fetch('add-to-cart.php', {
                        method: 'POST',
                        body: formData
                    })
                    .then(response => response.json())
                    .then(result => {
                        if (result.success) {
                            showToast(result.message, 'success');
                            button.textContent = 'Added!';
                            setTimeout(() => {
                                button.textContent = 'Add to Cart';
                            }, 2000);
                        } else {
                            showToast(result.message, 'error');
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        showToast('An error occurred.', 'error');
                    });
            });
        });

        // The 'Buy Now' button script has been removed.
    </script>
</body>

</html>
