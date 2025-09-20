<?php
include 'header.php';
include 'config.php';
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>StyleHub - Fashion Forward</title>
    <link rel="stylesheet" href="./Assets/Css/main.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css" />
    <style>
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
        }
    </style>
</head>

<body>

    <section class="hero-section">
        <div class="hero-bg"></div>
        <button class="slider-controls prev" onclick="changeSlide(-1)">❮</button>
        <div class="hero-content">
            <h1 class="hero-title">FASHION</h1>
        </div>
        <button class="slider-controls next" onclick="changeSlide(1)">❯</button>
    </section>

    <section class="featured-section">
        <h2 class="section-title">Featured Products</h2>
        <div class="products-grid">
            <?php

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
        WHERE
            pv.variant_id IS NOT NULL
    ) AS ranked_products
    WHERE
        rn = 1
    ORDER BY
        RAND()
    LIMIT 6
";

            $result = mysqli_query($con, $query);

            if (mysqli_num_rows($result) > 0) {
                while ($row = mysqli_fetch_assoc($result)) {
            ?>
                    <div class="product-card-container">
                        <div class="product-card">
                            <a href="product.php?id=<?php echo $row['product_id']; ?>">
                                <div class="product-image">
                                    <img src="./Admin-Panel/<?php echo $row['image_url']; ?>" alt="<?php echo $row['product_name']; ?>">
                                </div>
                            </a>
                            <div class="product-info">
                                <div class="product-name">
                                    <h5><?php echo $row['product_name']; ?></h5>
                                </div>
                                <div class="product-price">Price: ₹<?php echo $row['price']; ?></div>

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
                echo "<p>No featured products found.</p>";
            }
            ?>
        </div>
    </section>

    <div id="toast" class="toast"></div> <?php include 'footer.php'; ?>

    <script>
        // Slider functionality (remains the same)
        let currentSlide = 0;
        const slides = [{
            title: "FASHION",
            bg: "..."
        }, {
            title: "STYLE",
            bg: "..."
        }, {
            title: "TREND",
            bg: "..."
        }];

        function changeSlide(direction) {
            currentSlide += direction;
            if (currentSlide >= slides.length) currentSlide = 0;
            if (currentSlide < 0) currentSlide = slides.length - 1;
            document.querySelector('.hero-bg').style.background = slides[currentSlide].bg;
            document.querySelector('.hero-title').textContent = slides[currentSlide].title;
        }
        //setInterval(() => changeSlide(1), 5000);

        // --- NEW Add to Cart Functionality ---
        document.querySelectorAll('.add-to-cart-form').forEach(form => {
            form.addEventListener('submit', function(event) {
                event.preventDefault(); // Prevent page reload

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
                            if (result.status === 'redirect') {
                                showToast(result.message, 'error');
                                setTimeout(() => {
                                    window.location.href = result.url;
                                }, 1500);
                            } else {
                                showToast(result.message, 'error');
                            }
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        showToast('An error occurred. Please try again.', 'error');
                    });
            });
        });


        // --- Toast Notification Function ---
        function showToast(message, type = 'success') {
            const toast = document.getElementById('toast');
            toast.textContent = message;
            toast.style.backgroundColor = type === 'error' ? '#ef4444' : '#10b981';
            toast.classList.add('show');
            setTimeout(() => {
                toast.classList.remove('show');
            }, 3000);
        }
    </script>
</body>

</html>