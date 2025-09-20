<?php 
// Include your header
include 'header.php'; 
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>About StyleHub | Our Story</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" integrity="sha512-SnH5WK+bZxgPHs44uWIX+LLJAJ9/2PkPKZ5QiAj6Ta86w+fsb2TkcmfRyVX3pBnMFcV7oQPJkl9QevSCWr3W6A==" crossorigin="anonymous" referrerpolicy="no-referrer" />

    <style>
        /* --- Theme Variables (to match your site) --- */
        :root {
            --bg-color: #0f0f1b;
            --card-color: #1c1c2e;
            --accent-color: #6a5af9;
            --accent-hover-color: #5a4ff7;
            --text-primary: #f0f0f0;
            --text-secondary: #a0a0c0;
        }

        /* --- General Page Styles --- */
        body {
            font-family: 'Poppins', sans-serif;
            background-color: var(--bg-color);
            color: var(--text-primary);
        }

        .about-main-content {
            width: 100%;
        }
        
        /* --- Hero Section --- */
        .about-hero {
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            text-align: center;
            height: 60vh;
            color: #fff;
            background-image: linear-gradient(rgba(15, 15, 27, 0.7), rgba(15, 15, 27, 0.7)), url('https://images.unsplash.com/photo-1551803091-e373c5d677c2?q=80&w=2070&auto=format&fit=crop');
            background-size: cover;
            background-position: center;
            padding: 0 20px;
        }

        .about-hero h1 {
            font-size: 3.5rem;
            font-weight: 700;
            margin-bottom: 10px;
            text-shadow: 2px 2px 10px rgba(0,0,0,0.5);
        }

        .about-hero p {
            font-size: 1.2rem;
            max-width: 600px;
            font-weight: 400;
            text-shadow: 1px 1px 5px rgba(0,0,0,0.5);
        }

        /* --- Content Sections --- */
        .about-section {
            max-width: 1100px;
            margin: 0 auto;
            padding: 80px 20px;
            text-align: center;
        }

        .about-section h2 {
            font-size: 2.5rem;
            margin-bottom: 20px;
            color: var(--text-primary);
        }

        .about-section .section-subtitle {
            font-size: 1.1rem;
            color: var(--text-secondary);
            max-width: 800px;
            margin: 0 auto 40px auto;
            line-height: 1.7;
        }

        /* --- Values Grid --- */
        .values-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 30px;
            margin-top: 50px;
            text-align: left;
        }

        .value-item {
            background-color: var(--card-color);
            padding: 30px;
            border-radius: 12px;
            border-left: 4px solid var(--accent-color);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        
        .value-item:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(0,0,0,0.4);
        }

        .value-item i {
            font-size: 2.5rem;
            color: var(--accent-color);
            margin-bottom: 15px;
        }

        .value-item h3 {
            font-size: 1.5rem;
            margin-bottom: 10px;
        }

        .value-item p {
            color: var(--text-secondary);
            line-height: 1.6;
        }

        /* --- Journey Section --- */
        .journey-section {
            display: flex;
            align-items: center;
            gap: 50px;
            text-align: left;
        }
        
        .journey-content, .journey-image {
            flex: 1;
        }
        
        .journey-content p {
            color: var(--text-secondary);
            line-height: 1.8;
            margin-bottom: 20px;
        }

        .journey-image img {
            width: 100%;
            border-radius: 12px;
            box-shadow: 0 15px 40px rgba(0,0,0,0.5);
        }

        /* --- Call to Action Section --- */
        .cta-section {
            background-color: var(--card-color);
        }
        
        .cta-btn {
            display: inline-block;
            background-color: var(--accent-color);
            color: #fff;
            padding: 15px 35px;
            border-radius: 8px;
            text-decoration: none;
            font-size: 1.1rem;
            font-weight: 600;
            transition: background-color 0.3s ease, transform 0.3s ease;
        }

        .cta-btn:hover {
            background-color: var(--accent-hover-color);
            transform: translateY(-3px);
        }

        /* --- Responsive Design --- */
        @media (max-width: 992px) {
            .about-hero h1 { font-size: 3rem; }
            .about-section h2 { font-size: 2.2rem; }
            .journey-section { flex-direction: column; }
        }

        @media (max-width: 576px) {
            .about-hero { height: 50vh; }
            .about-hero h1 { font-size: 2.2rem; }
            .about-hero p { font-size: 1rem; }
            .about-section { padding: 60px 20px; }
            .about-section h2 { font-size: 1.8rem; }
        }

    </style>
</head>
<body>

<main class="about-main-content">

    <section class="about-hero">
        <h1>Our Story</h1>
        <p>Weaving passion into every thread, StyleHub is more than a brand—it's a lifestyle.</p>
    </section>

    <section class="about-section">
        <h2>Who We Are</h2>
        <p class="section-subtitle">
            Founded in Rajkot with a vision to revolutionize the fashion landscape, StyleHub is your destination for contemporary style that doesn't compromise on quality or comfort. We believe that great fashion should be accessible to everyone, empowering you to express your unique personality with confidence.
        </p>
    </section>
    
    <section class="about-section">
         <div class="journey-section">
            <div class="journey-content">
                <h2>The Journey So Far</h2>
                <p>From a small boutique in the heart of Gujarat to a global online presence, our journey has been fueled by a love for design and a commitment to our customers. We started with a simple idea: to create beautiful, high-quality clothing that makes people feel good.</p>
                <p>Today, we blend timeless craftsmanship with modern trends, working with ethical suppliers and focusing on sustainable materials wherever possible. Every collection is a new chapter in our story, and we're thrilled to have you with us.</p>
            </div>
            <div class="journey-image">
                <img src="https://images.unsplash.com/photo-1490481651871-ab68de25d43d?q=80&w=2070&auto=format&fit=crop" alt="Stylish clothing on racks">
            </div>
        </div>
    </section>

    <section class="about-section">
        <h2>What We Stand For</h2>
        <div class="values-grid">
            <div class="value-item">
                <i class="fas fa-gem"></i>
                <h3>Unmatched Quality</h3>
                <p>We obsess over the details. From the finest fabrics to the perfect stitch, every piece is crafted to last and designed to be loved.</p>
            </div>
            <div class="value-item">
                <i class="fas fa-leaf"></i>
                <h3>Conscious Crafting</h3>
                <p>Style shouldn't cost the earth. We are committed to sustainable practices, ethical sourcing, and reducing our environmental footprint.</p>
            </div>
            <div class="value-item">
                <i class="fas fa-heart"></i>
                <h3>Customer-Centric</h3>
                <p>You are at the heart of everything we do. We strive to provide an exceptional experience, from seamless shopping to dedicated support.</p>
            </div>
        </div>
    </section>
    
    <section class="about-section cta-section">
        <h2>Join the StyleHub Family</h2>
        <p class="section-subtitle">
            Explore our latest collection and discover pieces that tell your story.
        </p>
        <a href="shop.php" class="cta-btn">Shop Now</a>
    </section>

</main>

</body>
</html>

<?php 
// Include your footer
include 'footer.php'; 
?>