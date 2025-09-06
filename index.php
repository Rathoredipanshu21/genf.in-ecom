<?php
// Note: Ensure 'config/db.php' path is correct.
@include 'config/db.php';

$products = [];
// This block will only run if the database connection is successful.
if (isset($conn)) {
    // Query to get all enabled products. For each product, we get its name, and we find one primary image and the minimum price.
    $sql = "SELECT p.product_id, p.product_name, p.short_description, MIN(pv.price) as price, 
            (SELECT pi.image_url FROM product_images pi JOIN product_variants pv_img ON pi.variant_id = pv_img.variant_id WHERE pv_img.product_id = p.product_id AND pi.is_primary = 1 LIMIT 1) as primary_image
            FROM products p
            JOIN product_variants pv ON p.product_id = pv.product_id
            WHERE p.status = 'enabled'
            GROUP BY p.product_id
            ORDER BY p.created_at DESC";

    $result = $conn->query($sql);
    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $products[] = $row;
        }
    }
    $conn->close();
}
// If the database connection fails or returns no products, $products will be an empty array [].
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>GenF.in - Free Size Tees for the Fearless Generation</title>
    
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    
    <!-- GSAP (GreenSock Animation Platform) & Plugins -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/gsap.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/ScrollTrigger.min.js"></script>
    
    <!-- AOS (Animate on Scroll) -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/aos/2.3.4/aos.css" rel="stylesheet">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/aos/2.3.4/aos.js"></script>

    <!-- Font Awesome for Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Syne:wght@700;800&family=Inter:wght@400;500;700&display=swap" rel="stylesheet">

    <style>
        /* Custom styles inspired by high-end design studios */
        :root {
            --bg-color: #0D0D0D;
            --text-color: #EAEAEA;
            --accent-color: #6366F1;
            --accent-hover: #4F46E5;
            --border-color: rgba(255, 255, 255, 0.1);
        }

        html.lenis {
             height: auto;
        }
        .lenis.lenis-smooth {
            scroll-behavior: auto !important;
        }
        .lenis.lenis-stopped {
            overflow: hidden;
        }

        body {
            font-family: 'Inter', sans-serif;
            background-color: var(--bg-color);
            color: var(--text-color);
            overflow-x: hidden;
        }
        
        .font-heading {
             font-family: 'Syne', sans-serif;
             font-weight: 800;
        }

        /* Preloader */
        .preloader {
            position: fixed; top: 0; left: 0; width: 100vw; height: 100vh;
            background-color: var(--bg-color); display: flex;
            justify-content: center; align-items: center; z-index: 10000;
        }
        .preloader-logo {
             opacity: 0;
             transform: scale(0.8);
             font-size: 3rem;
        }

        /* Navbar */
        #navbar {
            transition: background-color 0.4s ease, border-bottom 0.4s ease;
        }
        .nav-scrolled {
            background-color: rgba(13, 13, 13, 0.7);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            border-bottom: 1px solid var(--border-color);
        }

        /* New Hero Section */
        .hero-section {
            height: 100vh;
            display: grid;
            grid-template-columns: 1fr 1fr;
            align-items: center;
            overflow: hidden;
        }
        .hero-text-content {
            padding: 0 5vw;
        }
        .hero-image-container {
            height: 100%;
            overflow: hidden;
            position: relative;
        }
        .hero-image {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transform: scale(1.2);
        }
        
        /* Buttons */
        .btn-primary {
            position: relative; overflow: hidden; display: inline-block;
            background: var(--accent-color);
            transition: all 0.3s ease;
            z-index: 1;
        }
        .btn-primary:after {
            content: ''; position: absolute;
            left: 0; top: 0; height: 100%; width: 100%;
            background: var(--accent-hover);
            transform: scaleX(0); transform-origin: right;
            transition: transform 0.4s cubic-bezier(0.19, 1, 0.22, 1);
            z-index: -1;
        }
        .btn-primary:hover:after {
            transform: scaleX(1); transform-origin: left;
        }

        /* Product Card */
        .product-card {
            background-color: #1a1a1a;
            border: 1px solid transparent;
            transition: transform 0.4s ease, border-color 0.4s ease;
        }
        .product-card:hover {
            transform: translateY(-10px);
            border-color: var(--accent-color);
        }
        .product-card .product-image-wrapper {
            overflow: hidden;
            border-radius: 0.5rem;
        }
        .product-card img {
            transition: transform 0.8s cubic-bezier(0.19, 1, 0.22, 1);
        }
        .product-card:hover img {
            transform: scale(1.05);
        }
        .product-card .product-info {
            display: flex;
            flex-direction: column;
            min-height: 170px; /* Adjusted min-height for content */
        }
        .product-card .product-description {
            flex-grow: 1;
        }
        .product-card .product-price {
            margin-top: auto; /* Pushes price to the bottom */
            padding-top: 1rem;
        }


        /* Marquee Text */
        .marquee-section {
            padding: 8rem 0;
            overflow: hidden;
        }
        .marquee-text {
            font-size: 8vw;
            white-space: nowrap;
            display: inline-block;
            will-change: transform;
            animation: marquee-scroll 60s linear infinite;
        }
        .marquee-text span {
             font-style: italic;
             color: var(--accent-color);
             margin: 0 4vw;
        }
        @keyframes marquee-scroll {
            0% { transform: translateX(0%); }
            100% { transform: translateX(-50%); }
        }
        
        /* Pin Section Styling */
        .pin-section-container {
            display: grid;
            grid-template-columns: 1fr 1fr;
            align-items: center;
            gap: 5rem;
        }
        .pin-section-content, .pin-section-images {
            height: 100vh;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }
        .pin-section-images {
             position: relative;
        }
        .pin-image {
            position: absolute;
            width: 70%;
            height: 70%;
            border-radius: 1rem;
            object-fit: cover;
            opacity: 0;
            transform: scale(0.9);
            box-shadow: 0 25px 50px -12px rgba(0,0,0,0.5);
        }
        .pin-image:nth-child(1) { top: 0; left: 0; }
        .pin-image:nth-child(2) { bottom: 0; right: 0; }
        .pin-image:nth-child(3) { top: 25%; right: 15%; }

        /* Gallery */
        .gallery-grid {
            columns: 2 md:columns-3 lg:columns-4 gap-4 space-y-4;
        }
        .gallery-grid img {
            transition: filter 0.4s, transform 0.4s;
            filter: grayscale(100%);
        }
        .gallery-grid img:hover {
            filter: grayscale(0%);
            transform: scale(1.02);
        }

        @media (max-width: 768px) {
            .hero-section {
                grid-template-columns: 1fr;
                height: auto;
                min-height: 100vh;
            }
            .hero-text-content {
                order: 2;
                text-align: center;
                padding: 4rem 2rem;
            }
            .hero-image-container {
                order: 1;
                height: 50vh;
            }
            .pin-section-container {
                grid-template-columns: 1fr;
            }
            .pin-section-images {
                 display: none; /* Hide complex animation on mobile for performance */
            }
            .pin-section-content {
                height: auto;
                padding: 5rem 0;
            }
        }

    </style>
</head>
<body class="antialiased">

    <!-- 1. Preloader -->
    <div class="preloader">
        <div class="preloader-logo font-heading">GenF<span class="text-indigo-400">.</span></div>
    </div>

    <!-- 2. Navbar -->
    <header id="navbar" class="fixed top-0 left-0 w-full z-50">
        <div class="container mx-auto px-6 py-5 flex justify-between items-center">
            <a href="#" class="text-3xl font-heading text-white">GenF<span class="text-indigo-400">.</span></a>
            <nav class="hidden md:flex items-center space-x-10 text-sm font-bold uppercase tracking-wider">
                <a href="#new-arrivals" class="text-gray-300 hover:text-white transition">New Drops</a>
                <a href="#our-products" class="text-gray-300 hover:text-white transition">Collection</a>
                <a href="#our-philosophy" class="text-gray-300 hover:text-white transition">Philosophy</a>
                <a href="#genf-style" class="text-gray-300 hover:text-white transition">Style</a>
            </nav>
            <div class="flex items-center space-x-5">
                <button class="text-gray-300 hover:text-white transition text-lg"><i class="fas fa-search"></i></button>
                <button class="text-gray-300 hover:text-white transition relative text-lg">
                    <i class="fas fa-shopping-bag"></i>
                    <span class="absolute -top-2 -right-2 bg-indigo-500 text-white text-[10px] font-bold rounded-full h-4 w-4 flex items-center justify-center">3</span>
                </button>
                <button class="md:hidden text-gray-300 hover:text-white transition text-2xl"><i class="fas fa-bars"></i></button>
            </div>
        </div>
    </header>

    <main id="smooth-wrapper">
     <div id="smooth-content">
        <!-- 3. New Hero Section -->
        <section class="hero-section">
             <div class="hero-text-content">
                <h1 class="hero-title text-6xl md:text-8xl lg:text-9xl font-heading uppercase">
                    Define Your Fit
                </h1>
                <p class="hero-subtitle text-lg md:text-xl text-gray-300 max-w-lg mt-6 opacity-0">
                    One size, zero limits. Premium free-size tees for the fearless generation.
                </p>
                <div class="hero-cta mt-10 opacity-0">
                    <a href="#new-arrivals" class="btn-primary text-white font-bold py-4 px-12 rounded-full text-lg">
                        Explore The Collection
                    </a>
                </div>
            </div>
             <div class="hero-image-container">
                <img src="https://images.unsplash.com/photo-1521572163474-6864f9cf17ab?q=80&w=1387&auto=format&fit=crop" alt="Stylish man in a t-shirt" class="hero-image">
             </div>
        </section>

        <!-- 4. New Arrivals -->
        <section id="new-arrivals" class="py-24 md:py-32">
            <div class="container mx-auto px-6">
                <div class="text-center mb-16" data-aos="fade-up">
                     <h2 class="text-4xl md:text-5xl font-bold font-heading">Fresh Drops</h2>
                     <p class="text-gray-400 mt-2">The latest styles, straight from our design studio.</p>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-8">
                     <?php if (!empty($products)): ?>
                        <?php $product_index = 0; ?>
                        <?php foreach (array_slice($products, 0, 4) as $product): ?>
                            <div class="product-card rounded-lg" data-aos="fade-up" data-aos-delay="<?php echo $product_index * 100; ?>">
                                <a href="product_details.php?product_id=<?php echo $product['product_id']; ?>" class="block">
                                    <div class="product-image-wrapper">
                                        <img src="<?php echo !empty($product['primary_image']) ? 'admin/' . $product['primary_image'] : 'https://placehold.co/800x1000/1a1a1a/eaeaea?text=GenF'; ?>" alt="<?php echo htmlspecialchars($product['product_name']); ?>" class="w-full h-96 object-cover">
                                    </div>
                                    <div class="p-5 product-info">
                                        <div class="product-description">
                                            <h3 class="text-lg font-bold truncate text-white"><?php echo htmlspecialchars($product['product_name']); ?></h3>
                                            <p class="text-gray-400 text-sm mt-1"><?php echo htmlspecialchars($product['short_description']); ?></p>
                                        </div>
                                        <p class="text-xl font-black font-heading text-indigo-400 product-price">₹<?php echo $product['price']; ?></p>
                                    </div>
                                </a>
                            </div>
                        <?php $product_index++; ?>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p class="col-span-full text-center text-gray-400">No new arrivals found. Check back soon!</p>
                    <?php endif; ?>
                </div>
            </div>
        </section>

        <!-- 5. Marquee Statement -->
        <section class="marquee-section">
            <div class="marquee-text font-heading">
                UNCOMPROMISING QUALITY <span>•</span> FREE YOUR SIZE <span>•</span> UNCOMPROMISING QUALITY <span>•</span> FREE YOUR SIZE <span>•</span>
            </div>
        </section>


        <!-- 6. Pin Section - Our Philosophy -->
        <section id="our-philosophy" class="relative">
            <div class="container mx-auto px-6">
                <div class="pin-section-container">
                    <div class="pin-section-content">
                        <div class="pin-content-item mb-10">
                            <h2 class="text-5xl md:text-7xl font-heading leading-tight">Beyond The Seams.</h2>
                            <p class="text-gray-400 text-lg md:text-xl mt-6 max-w-lg">
                                We're not just making clothes. We're crafting a new standard. One that values self-expression over size charts and quality over quantity.
                            </p>
                        </div>
                        <div class="space-y-8">
                            <div>
                                <h3 class="text-2xl font-bold font-heading mb-2 text-indigo-400">Universal Fit</h3>
                                <p class="text-gray-400">Expertly crafted to flatter every body type, ensuring a perfect drape and effortless style.</p>
                            </div>
                            <div>
                                <h3 class="text-2xl font-bold font-heading mb-2 text-indigo-400">Eco-Conscious Fabric</h3>
                                <p class="text-gray-400">Made from sustainably sourced, ultra-soft cotton that feels incredible and is kind to the planet.</p>
                            </div>
                             <div>
                                <h3 class="text-2xl font-bold font-heading mb-2 text-indigo-400">Lasting Color</h3>
                                <p class="text-gray-400">Using advanced dye technology, our tees resist fading, keeping your style vibrant wash after wash.</p>
                            </div>
                        </div>
                    </div>
                    <div class="pin-section-images">
                        <img src="https://plus.unsplash.com/premium_photo-1691367279293-f82232361dae?w=600&auto=format&fit=crop&q=60&ixlib=rb-4.1.0&ixid=M3wxMjA3fDB8MHxzZWFyY2h8MXx8b3ZlciUyMHNpemVkJTIwdHNoaXJ0fGVufDB8fDB8fHww" class="pin-image">
                        <img src="https://images.unsplash.com/photo-1618743842687-76d2c38b1b17?w=600&auto=format&fit=crop&q=60&ixlib=rb-4.1.0&ixid=M3wxMjA3fDB8MHxzZWFyY2h8MTd8fGJsYWNrJTIwYW5kJTIwd2hpdGUlMjB0c2hpcnR8ZW58MHx8MHx8fDA%3D" class="pin-image">
                        <img src="https://images.unsplash.com/photo-1601926299866-6a5c9bfa6be0?w=600&auto=format&fit=crop&q=60&ixlib=rb-4.1.0&ixid=M3wxMjA3fDB8MHxzZWFyY2h8NHx8YnJhbmQlMjBibGFjayUyMGFuZCUyMHdoaXRlJTIwY2xvdGh8ZW58MHx8MHx8fDA%3D" class="pin-image">
                    </div>
                </div>
            </div>
        </section>


        <!-- 7. Our Products - Full Grid -->
        <section id="our-products" class="py-24 md:py-32 bg-[#111]">
            <div class="container mx-auto px-6">
                <div class="text-center mb-16" data-aos="fade-up">
                    <h2 class="text-4xl md:text-5xl font-bold font-heading">The Full Collection</h2>
                    <p class="text-gray-400 mt-2">The complete collection of GenF essentials.</p>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-8">
                     <?php if (!empty($products)): ?>
                        <?php $product_index = 0; ?>
                        <?php foreach ($products as $product): ?>
                             <div class="product-card rounded-lg" data-aos="fade-up" data-aos-delay="<?php echo ($product_index % 4) * 100; ?>">
                                <a href="product_details.php?product_id=<?php echo $product['product_id']; ?>" class="block">
                                    <div class="product-image-wrapper">
                                        <img src="<?php echo !empty($product['primary_image']) ? 'admin/' . $product['primary_image'] : 'https://placehold.co/800x1000/111/eaeaea?text=GenF'; ?>" alt="<?php echo htmlspecialchars($product['product_name']); ?>" class="w-full h-96 object-cover">
                                    </div>
                                    <div class="p-5 product-info">
                                        <div class="product-description">
                                            <h3 class="text-lg font-bold truncate text-white"><?php echo htmlspecialchars($product['product_name']); ?></h3>
                                            <p class="text-gray-400 text-sm mt-1"><?php echo htmlspecialchars($product['short_description']); ?></p>
                                        </div>
                                        <p class="text-xl font-black font-heading text-indigo-400 product-price">₹<?php echo $product['price']; ?></p>
                                    </div>
                                </a>
                            </div>
                        <?php $product_index++; ?>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p class="col-span-full text-center text-gray-400">No products found at the moment.</p>
                    <?php endif; ?>
                </div>
            </div>
        </section>
        
        <!-- 8. Lookbook / Style Gallery -->
        <section id="genf-style" class="py-24 md:py-32">
            <div class="container mx-auto px-6">
                <div class="text-center mb-16" data-aos="fade-up">
                    <h2 class="text-4xl md:text-5xl font-bold font-heading">#GENFSTYLE</h2>
                    <p class="text-gray-400 mt-2">See how our community wears their story.</p>
                </div>
                <div class="gallery-grid" data-aos="fade-up">
                    
                     <img class="rounded-lg" src="https://images.unsplash.com/photo-1503104834685-7205e8607eb9?q=80&w=1287&auto=format&fit=crop">
                     <img class="rounded-lg" src="https://images.unsplash.com/photo-1529139574466-a303027c1d8b?q=80&w=1287&auto=format&fit=crop">
                     <img class="rounded-lg" src="https://images.unsplash.com/photo-1545291730-faffe87216da?q=80&w=1287&auto=format&fit=crop">
                     <img class="rounded-lg" src="https://images.unsplash.com/photo-1589310243389-62349053c558?q=80&w=1287&auto=format&fit=crop">
                     <img class="rounded-lg" src="https://images.unsplash.com/photo-1525134479668-1bee5c7c6845?q=80&w=1287&auto=format&fit=crop">
                     <img class="rounded-lg" src="https://images.unsplash.com/photo-1485230895905-ec40ba36b9bc?q=80&w=1470&auto=format&fit=crop">
                </div>
            </div>
        </section>
     </div>
    </main>
    
    <!-- 9. Footer -->
    <footer class="bg-[#111] text-gray-400">
        <div class="container mx-auto px-6 py-16">
            <div class="grid grid-cols-1 md:grid-cols-12 gap-8">
                <div class="md:col-span-4">
                    <a href="#" class="text-3xl font-heading text-white">GenF<span class="text-indigo-400">.</span></a>
                    <p class="mt-4 max-w-xs">The future of fashion is here. Free size, premium quality, and effortless style for every generation.</p>
                    <div class="flex space-x-4 mt-6">
                        <a href="#" class="text-2xl hover:text-indigo-400"><i class="fab fa-instagram"></i></a>
                        <a href="#" class="text-2xl hover:text-indigo-400"><i class="fab fa-facebook"></i></a>
                        <a href="#" class="text-2xl hover:text-indigo-400"><i class="fab fa-twitter"></i></a>
                    </div>
                </div>
                <div class="md:col-span-2">
                    <h3 class="text-white font-bold mb-4 font-heading">Shop</h3>
                    <ul>
                        <li class="mb-2"><a href="#" class="hover:text-indigo-400">New Arrivals</a></li>
                        <li class="mb-2"><a href="#" class="hover:text-indigo-400">Collections</a></li>
                        <li class="mb-2"><a href="#" class="hover:text-indigo-400">Best Sellers</a></li>
                    </ul>
                </div>
                <div class="md:col-span-2">
                    <h3 class="text-white font-bold mb-4 font-heading">Support</h3>
                    <ul>
                        <li class="mb-2"><a href="#" class="hover:text-indigo-400">FAQ</a></li>
                        <li class="mb-2"><a href="#" class="hover:text-indigo-400">Contact Us</a></li>
                        <li class="mb-2"><a href="#" class="hover:text-indigo-400">Shipping & Returns</a></li>
                    </ul>
                </div>
                 <div class="md:col-span-4">
                     <h3 class="text-white font-bold mb-4 font-heading">Join The Movement</h3>
                     <p class="mb-4">Get 15% off your first order, plus early access to new drops.</p>
                     <form class="w-full flex">
                        <input type="email" placeholder="Your email address" class="w-full bg-gray-800 text-white p-3 rounded-l-lg border border-gray-700 focus:border-indigo-500 focus:outline-none">
                        <button type="submit" class="bg-indigo-500 text-white font-bold p-3 rounded-r-lg hover:bg-indigo-600 transition-colors">
                            <i class="fas fa-arrow-right"></i>
                        </button>
                    </form>
                 </div>
            </div>
            <div class="mt-12 border-t border-gray-800 pt-8 text-center text-sm">
                <p>&copy; 2024 GenF.in. All Rights Reserved. Designed with <i class="fas fa-heart text-indigo-400"></i> in India.</p>
            </div>
        </div>
    </footer>
    
    <!-- Smooth Scroll Library -->
    <script src="https://cdn.jsdelivr.net/gh/studio-freight/lenis@1.0.19/bundled/lenis.min.js"></script>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            
            // --- INITIALIZATION ---
            gsap.registerPlugin(ScrollTrigger);
            AOS.init({ duration: 800, once: true, offset: 50 });
            
            // --- SMOOTH SCROLL (LENIS) ---
            const lenis = new Lenis()
            function raf(time) {
              lenis.raf(time)
              requestAnimationFrame(raf)
            }
            requestAnimationFrame(raf)

            // Integrate GSAP ScrollTrigger with Lenis
             lenis.on('scroll', ScrollTrigger.update)
             gsap.ticker.add((time)=>{
               lenis.raf(time * 1000)
             })
             gsap.ticker.lagSmoothing(0);


            // --- GSAP ANIMATIONS ---
            
            // 1. Preloader Animation
            const preloaderTl = gsap.timeline();
            preloaderTl
                .to('.preloader-logo', { opacity: 1, scale: 1, duration: 1, ease: 'power2.out' })
                .to('.preloader', { delay: 0.5, duration: 0.8, y: '-100%', ease: 'power2.inOut' })
                .set('.preloader', { display: 'none' });

            // 2. Navbar Scroll Effect
            ScrollTrigger.create({
                start: 'top -100',
                end: 99999,
                toggleClass: { className: 'nav-scrolled', targets: '#navbar' }
            });

            // 3. Hero Section Entrance Animation
            const heroTl = gsap.timeline({ delay: 1.5 });

            heroTl
                .fromTo(".hero-title", { opacity: 0, y: 50 }, {
                    opacity: 1,
                    y: 0,
                    duration: 1.2,
                    ease: "power3.out",
                })
                .to(".hero-subtitle", { opacity: 1, duration: 0.8, ease: "power2.out" }, "-=0.8")
                .to(".hero-cta", { opacity: 1, duration: 0.8, ease: "power2.out" }, "-=0.6")
                .from(".hero-image", { scale: 1.2, duration: 1.5, ease: "power2.out" }, "-=1.2");

            // 4. Marquee Scroll Speed
            gsap.to(".marquee-text", {
                 scrollTrigger: {
                    trigger: ".marquee-section",
                    start: "top bottom",
                    end: "bottom top",
                    scrub: 1,
                 },
                 xPercent: -15,
                 ease: "none"
            });

            // 5. Pin Section Image Reveal Animation
            const pinSection = document.getElementById('our-philosophy');
            if (pinSection && window.innerWidth > 768) { // Only run this complex animation on desktop
                const pinImages = gsap.utils.toArray('.pin-image');
                
                const pinTl = gsap.timeline({
                     scrollTrigger: {
                         trigger: pinSection,
                         start: "center center",
                         end: "+=200%",
                         scrub: true,
                         pin: true,
                     }
                });

                if(pinImages.length >= 3) {
                    pinTl
                        .to(pinImages[0], { opacity: 1, scale: 1, ease: "power2.inOut" }, 0)
                        .to(pinImages[1], { opacity: 1, scale: 1, ease: "power2.inOut" }, 0.5)
                        .to(pinImages[2], { opacity: 1, scale: 1, ease: "power2.inOut" }, 1);
                }
            }
        });
    </script>
</body>
</html>

