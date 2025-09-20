<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

include '../config.php';

if (!isset($_POST['product_id']) || !filter_var($_POST['product_id'], FILTER_VALIDATE_INT)) {
    echo "<p>Error: No valid product ID provided.</p>";
    exit;
}
$product_id = (int)$_POST['product_id'];

// Fetch variants and group by color
$variants_sql_str = "
    SELECT c.name as color_name, s.name as size_name, pv.price, pv.stock_quantity
    FROM product_variants pv
    JOIN colors c ON pv.color_id = c.color_id
    JOIN sizes s ON pv.size_id = s.size_id
    WHERE pv.product_id = ? ORDER BY c.name, s.size_id
";
$variants_stmt = mysqli_prepare($con, $variants_sql_str);
mysqli_stmt_bind_param($variants_stmt, "i", $product_id);
mysqli_stmt_execute($variants_stmt);
$variants_result = mysqli_stmt_get_result($variants_stmt);

$variants_by_color = [];
while ($row = mysqli_fetch_assoc($variants_result)) {
    $variants_by_color[$row['color_name']][] = [
        'size' => $row['size_name'],
        'price' => $row['price'],
        'stock' => $row['stock_quantity']
    ];
}

// Fetch images and group by color
$images_sql_str = "
    SELECT DISTINCT c.name as color_name, vi.image_url
    FROM variant_images vi
    JOIN product_variants pv ON vi.variant_id = pv.variant_id
    JOIN colors c ON pv.color_id = c.color_id
    WHERE vi.product_id = ?
";
$images_stmt = mysqli_prepare($con, $images_sql_str);
mysqli_stmt_bind_param($images_stmt, "i", $product_id);
mysqli_stmt_execute($images_stmt);
$images_result = mysqli_stmt_get_result($images_stmt);

$images_by_color = [];
while ($row = mysqli_fetch_assoc($images_result)) {
    $images_by_color[$row['color_name']][] = $row['image_url'];
}

// Now, build and echo the HTML to be injected into the modal
if (empty($variants_by_color)) {
    echo "<p>No variants found for this product.</p>";
} else {
    foreach ($variants_by_color as $color => $variants) {
        echo '<div class="variant-card">';
        echo '<h3 class="color-header">Color: ' . htmlspecialchars($color) . '</h3>';

        if (!empty($images_by_color[$color])) {
            echo '<div class="image-gallery">';
            foreach ($images_by_color[$color] as $image_url) {
                echo '<img src="' . htmlspecialchars($image_url) . '" alt="Image for ' . htmlspecialchars($color) . '">';
            }
            echo '</div>';
        }

        echo '<div class="table-wrapper">';
        echo '<table class="data-table display" style="width:100%;">';
        echo '<thead><tr><th>Size</th><th>Price</th><th>Stock Quantity</th></tr></thead>';
        echo '<tbody>';
        foreach ($variants as $variant) {
            echo '<tr>';
            echo '<td>' . htmlspecialchars($variant['size']) . '</td>';
            echo '<td>' . htmlspecialchars(number_format($variant['price'], 2)) . '</td>';
            echo '<td>' . htmlspecialchars($variant['stock']) . ' units</td>';
            echo '</tr>';
        }
        echo '</tbody></table></div></div>';
    }
}
