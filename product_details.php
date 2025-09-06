<?php
session_start(); // Required to access the cart session
include 'config/db.php';

// Get initial cart count
$cart_count = isset($_SESSION['cart']) ? count($_SESSION['cart']) : 0;

if (!isset($_GET['product_id']) || !is_numeric($_GET['product_id'])) {
    die("Invalid Product ID.");
}
$product_id = intval($_GET['product_id']);

// Fetch main product details
$stmt = $conn->prepare("SELECT * FROM products WHERE product_id = ? AND status = 'enabled'");
$stmt->bind_param("i", $product_id);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows === 0) {
    die("Product not found or is unavailable.");
}
$product = $result->fetch_assoc();
$stmt->close();

// Fetch variants (colors, sizes, prices, stock) and all images associated with each color.
$variants_sql = "SELECT 
                    v.variant_id, v.size, v.color, v.price, v.stock_quantity,
                    (SELECT GROUP_CONCAT(DISTINCT pi.image_url) 
                     FROM product_images pi
                     JOIN product_variants pv_img ON pi.variant_id = pv_img.variant_id
                     WHERE pv_img.product_id = v.product_id AND pv_img.color = v.color) as images
                 FROM product_variants v
                 WHERE v.product_id = ?
                 ORDER BY v.color, v.size";

$stmt_variants = $conn->prepare($variants_sql);
$stmt_variants->bind_param("i", $product_id);
$stmt_variants->execute();
$variants_result = $stmt_variants->get_result();

$variants_data = [];
$colors = [];
while ($row = $variants_result->fetch_assoc()) {
    $variants_data[] = $row;
    if (!in_array($row['color'], $colors)) {
        $colors[] = $row['color'];
    }
}
$stmt_variants->close();
$conn->close();

// Determine the initial state to display on page load
$initial_variant = null;
$initial_images = [];
if (!empty($variants_data)) {
    $initial_variant = $variants_data[0];
    if ($initial_variant['images']) {
        $initial_images = array_unique(explode(',', $initial_variant['images']));
    }
}

$variants_json = json_encode($variants_data);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($product['product_name']); ?> - Details</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/aos/2.3.4/aos.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { background-color: #f8fafc; font-family: 'Inter', sans-serif; }
        .color-swatch { transition: all 0.2s; width: 48px; height: 48px; display: flex; align-items: center; justify-content: center; box-shadow: 0 1px 3px 0 rgba(0,0,0,0.1); }
        .color-swatch:hover { transform: scale(1.1); }
        .color-swatch.selected { transform: scale(1.1); box-shadow: 0 0 0 4px #fff, 0 0 0 6px #4f46e5; }
        .size-btn { transition: all 0.2s; border: 1px solid #d1d5db; background-color: #fff; }
        .size-btn:hover:not(.disabled) { border-color: #4f46e5; background-color: #eef2ff; color: #4338ca; }
        .size-btn.selected { background-color: #4f46e5; color: white; border-color: #4f46e5; font-weight: 700; }
        .size-btn.disabled { opacity: 0.6; cursor: not-allowed; background-color: #f3f4f6; color: #9ca3af; }
        .thumbnail { cursor: pointer; transition: all 0.3s; border: 3px solid transparent; }
        .thumbnail:hover { border-color: #c7d2fe; }
        .thumbnail.active { border-color: #4f46e5; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1); transform: scale(1.05); }
        #main-image-container:hover #main-image { transform: scale(1.03); }
        #main-image { transition: transform 0.4s ease-in-out, opacity 0.2s; }
        .add-to-cart-btn { background-image: linear-gradient(to right, #4f46e5, #6d28d9); transition: all 0.3s; }
        .add-to-cart-btn:hover:not(:disabled) { transform: translateY(-3px); box-shadow: 0 10px 15px -3px rgba(79, 70, 229, 0.4); }
        .toast-notification {
            position: fixed;
            bottom: 2rem;
            right: 2rem;
            transition: transform 0.5s, opacity 0.5s;
            transform: translateY(200%);
            opacity: 0;
            z-index: 9999;
        }
        .toast-notification.show {
            transform: translateY(0);
            opacity: 1;
        }
    </style>
</head>
<body class="antialiased text-gray-900">
    <header class="bg-white shadow-sm sticky top-0 z-50">
        <nav class="container mx-auto p-4 flex justify-between items-center">
            <a href="index.php" class="text-2xl font-bold text-indigo-600">Gen.Fi</a>
            <a href="cart_logic.php" class="relative text-2xl text-gray-600 hover:text-indigo-600 transition">
                <i class="fas fa-shopping-cart"></i>
                <span id="cart-count-badge" class="absolute -top-2 -right-3 bg-red-500 text-white text-xs font-bold rounded-full w-5 h-5 flex items-center justify-center">
                    <?php echo $cart_count; ?>
                </span>
            </a>
        </nav>
    </header>

    <div class="container mx-auto p-4 sm:p-6 lg:p-8">
        
        <nav class="text-sm mb-8" aria-label="Breadcrumb" data-aos="fade-down">
            <ol class="list-none p-0 inline-flex items-center space-x-2 text-gray-500">
              <li class="flex items-center"><a href="index.php" class="hover:text-indigo-600">Home</a></li>
              <li class="flex items-center"><i class="fas fa-chevron-right text-xs mx-2"></i><a href="index.php" class="hover:text-indigo-600">Collection</a></li>
              <li class="flex items-center"><i class="fas fa-chevron-right text-xs mx-2"></i><span class="font-semibold text-gray-800"><?php echo htmlspecialchars($product['product_name']); ?></span></li>
            </ol>
        </nav>

        <div class="bg-white p-6 sm:p-8 lg:p-12 rounded-3xl shadow-lg grid grid-cols-1 lg:grid-cols-2 gap-10 lg:gap-16">
            <div data-aos="fade-right" data-aos-duration="800">
                <div id="main-image-container" class="bg-gray-100 rounded-2xl p-4 mb-5 overflow-hidden">
                    <img id="main-image" src="<?php echo !empty($initial_images) ? 'admin/' . htmlspecialchars($initial_images[0]) : 'https://placehold.co/800x800/e2e8f0/94a3b8?text=Select+Color'; ?>" alt="Main product image" class="w-full h-auto object-cover rounded-xl aspect-square">
                </div>
                <div id="thumbnail-container" class="grid grid-cols-4 gap-5">
                    <?php if (!empty($initial_images)): ?>
                        <?php foreach($initial_images as $index => $img): ?>
                             <img src="admin/<?php echo htmlspecialchars($img); ?>" class="thumbnail w-full h-auto object-cover rounded-xl aspect-square <?php echo $index === 0 ? 'active' : '' ?>" data-full-src="admin/<?php echo htmlspecialchars($img); ?>">
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <div data-aos="fade-left" data-aos-delay="200" data-aos-duration="800">
                <h1 class="text-4xl lg:text-5xl font-extrabold text-gray-900 mb-4 tracking-tight"><?php echo htmlspecialchars($product['product_name']); ?></h1>
                <p class="text-gray-600 mb-6 text-lg"><?php echo htmlspecialchars($product['short_description']); ?></p>

                <div class="mb-8 p-4 bg-gray-50 rounded-xl flex items-center justify-between">
                    <span id="product-price" class="text-4xl font-bold text-indigo-600"><?php echo $initial_variant ? '₹' . htmlspecialchars(number_format($initial_variant['price'])) : '₹--'; ?></span>
                    <div id="stock-status" class="text-sm font-semibold px-4 py-2 rounded-full">
                        <?php 
                            if ($initial_variant) {
                                if ($initial_variant['stock_quantity'] > 10) echo '<span class="bg-green-100 text-green-800 px-4 py-2 rounded-full">In Stock</span>';
                                elseif ($initial_variant['stock_quantity'] > 0) echo '<span class="bg-yellow-100 text-yellow-800 px-4 py-2 rounded-full">Low Stock</span>';
                                else echo '<span class="bg-red-100 text-red-800 px-4 py-2 rounded-full">Out of Stock</span>';
                            }
                        ?>
                    </div>
                </div>

                <div class="mb-8">
                    <h3 class="text-lg font-semibold text-gray-800 mb-4">Color: <span id="selected-color-name" class="font-medium text-gray-600"><?php echo $initial_variant ? htmlspecialchars($initial_variant['color']) : ''; ?></span></h3>
                    <div id="color-selector" class="flex items-center gap-4">
                        <?php foreach($colors as $color): ?>
                            <button class="color-swatch rounded-full border-2 border-white <?php echo ($initial_variant && $initial_variant['color'] == $color) ? 'selected' : ''; ?>"
                                    data-color="<?php echo htmlspecialchars($color); ?>"
                                    style="background-color: <?php echo htmlspecialchars(strtolower(str_replace(' ', '', $color))); ?>;"
                                    title="<?php echo htmlspecialchars($color); ?>">
                                <?php if ($initial_variant && $initial_variant['color'] == $color): ?>
                                    <i class="fas fa-check text-white text-lg"></i>
                                <?php endif; ?>
                            </button>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="mb-10">
                    <h3 class="text-lg font-semibold text-gray-800 mb-4">Size: <span id="selected-size-name" class="font-medium text-gray-600"><?php echo $initial_variant ? htmlspecialchars($initial_variant['size']) : ''; ?></span></h3>
                    <div id="size-selector" class="flex flex-wrap items-center gap-4">
                       </div>
                </div>

                <div class="flex items-stretch gap-4 mb-10">
                    <div class="flex items-center border border-gray-300 rounded-xl">
                        <button id="quantity-minus" class="px-5 py-3 text-gray-600 hover:bg-gray-100 rounded-l-xl transition"><i class="fas fa-minus"></i></button>
                        <input id="quantity-input" type="text" value="1" class="w-16 text-center text-lg font-bold border-none focus:ring-0 bg-transparent">
                        <button id="quantity-plus" class="px-5 py-3 text-gray-600 hover:bg-gray-100 rounded-r-xl transition"><i class="fas fa-plus"></i></button>
                    </div>
                    <button id="add-to-cart-btn" class="add-to-cart-btn flex-1 text-white font-bold py-4 px-6 rounded-xl shadow-lg flex items-center justify-center gap-3 text-lg disabled:opacity-60 disabled:cursor-not-allowed" <?php echo !$initial_variant || $initial_variant['stock_quantity'] <= 0 ? 'disabled' : '' ?>>
                        <i class="fas fa-shopping-bag"></i> Add to Cart
                    </button>
                </div>
                
                <div class="mt-12">
                    <div class="border-b border-gray-200">
                        <nav class="-mb-px flex space-x-8" aria-label="Tabs">
                            <button class="tab-btn whitespace-nowrap py-4 px-1 border-b-2 font-medium text-lg text-indigo-600 border-indigo-500" data-tab="description"><i class="fas fa-file-alt mr-2 opacity-80"></i>Description</button>
                            <button class="tab-btn whitespace-nowrap py-4 px-1 border-b-2 font-medium text-lg text-gray-500 hover:text-gray-700 hover:border-gray-300 border-transparent" data-tab="policy"><i class="fas fa-undo-alt mr-2 opacity-80"></i>Return Policy</button>
                        </nav>
                    </div>
                    <div class="py-6 prose max-w-none text-gray-700">
                        <div id="description-content" class="tab-content leading-relaxed">
                            <?php echo $product['full_description']; ?>
                        </div>
                        <div id="policy-content" class="tab-content leading-relaxed hidden">
                            <?php echo $product['return_policy']; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div id="toast" class="toast-notification bg-gray-900 text-white py-3 px-6 rounded-lg shadow-xl flex items-center gap-4">
        <i id="toast-icon" class="fas fa-check-circle text-green-400"></i>
        <p id="toast-message">Item added to cart!</p>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/aos/2.3.4/aos.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            AOS.init({ duration: 700, once: true, offset: 50 });

            const variants = JSON.parse('<?php echo $variants_json; ?>');
            let selectedColor = <?php echo $initial_variant ? "'" . htmlspecialchars($initial_variant['color']) . "'" : 'null'; ?>;
            let selectedSize = <?php echo $initial_variant ? "'" . htmlspecialchars($initial_variant['size']) . "'" : 'null'; ?>;
            let maxStock = <?php echo $initial_variant ? $initial_variant['stock_quantity'] : 0; ?>;

            const mainImage = document.getElementById('main-image');
            const thumbnailContainer = document.getElementById('thumbnail-container');
            const priceEl = document.getElementById('product-price');
            const stockStatusEl = document.getElementById('stock-status');
            const colorSelector = document.getElementById('color-selector');
            const sizeSelector = document.getElementById('size-selector');
            const addToCartBtn = document.getElementById('add-to-cart-btn');
            const selectedColorName = document.getElementById('selected-color-name');
            const selectedSizeName = document.getElementById('selected-size-name');
            const quantityInput = document.getElementById('quantity-input');
            const cartBadge = document.getElementById('cart-count-badge');
            
            const toast = document.getElementById('toast');
            const toastMessage = document.getElementById('toast-message');
            const toastIcon = document.getElementById('toast-icon');

            function showToast(message, isSuccess = true) {
                toastMessage.textContent = message;
                toastIcon.className = isSuccess ? 'fas fa-check-circle text-green-400' : 'fas fa-exclamation-circle text-red-400';
                toast.classList.add('show');
                setTimeout(() => {
                    toast.classList.remove('show');
                }, 3000);
            }

            function updateUI() {
                sizeSelector.innerHTML = '';
                if (selectedColor) {
                    const sizesForColor = variants.filter(v => v.color === selectedColor);
                    const allPossibleSizes = ['XS', 'S', 'M', 'L', 'XL', 'XXL'];
                    
                    allPossibleSizes.forEach(size => {
                        const variantExists = sizesForColor.find(v => v.size === size);
                        const sizeBtn = document.createElement('button');
                        sizeBtn.className = `size-btn font-semibold py-3 px-5 rounded-xl text-base`;
                        sizeBtn.textContent = size;
                        sizeBtn.dataset.size = size;

                        if (!variantExists) {
                            sizeBtn.classList.add('disabled');
                            sizeBtn.disabled = true;
                        } else if (size === selectedSize) {
                            sizeBtn.classList.add('selected');
                        }
                        sizeSelector.appendChild(sizeBtn);
                    });

                    const variantForImages = sizesForColor[0];
                    if (variantForImages && variantForImages.images) {
                        const images = [...new Set(variantForImages.images.split(','))];
                        const currentMainSrc = mainImage.src.split('/').pop();
                        const newMainSrc = ('admin/' + images[0]).split('/').pop();

                        if (currentMainSrc !== newMainSrc) {
                            mainImage.style.opacity = 0;
                            setTimeout(() => {
                                mainImage.src = 'admin/' + images[0];
                                mainImage.style.opacity = 1;
                            }, 200);

                            thumbnailContainer.innerHTML = images.map((img, index) => `
                                <img src="admin/${img}" class="thumbnail w-full h-auto object-cover rounded-xl aspect-square ${index === 0 ? 'active' : ''}" data-full-src="admin/${img}">
                            `).join('');
                        }
                    }
                } 

                const currentVariant = variants.find(v => v.color === selectedColor && v.size === selectedSize);
                if (currentVariant) {
                    priceEl.textContent = `₹${new Intl.NumberFormat('en-IN').format(currentVariant.price)}`;
                    maxStock = currentVariant.stock_quantity;
                    if (maxStock > 10) {
                        stockStatusEl.innerHTML = '<span class="bg-green-100 text-green-800 px-4 py-2 rounded-full">In Stock</span>';
                    } else if (maxStock > 0) {
                        stockStatusEl.innerHTML = `<span class="bg-yellow-100 text-yellow-800 px-4 py-2 rounded-full">Low Stock (${maxStock} left)</span>`;
                    } else {
                        stockStatusEl.innerHTML = '<span class="bg-red-100 text-red-800 px-4 py-2 rounded-full">Out of Stock</span>';
                    }
                    addToCartBtn.disabled = maxStock <= 0;
                    quantityInput.value = 1;
                }
            }
            
            colorSelector.addEventListener('click', (e) => {
                const swatch = e.target.closest('.color-swatch');
                if (swatch) {
                    selectedColor = swatch.dataset.color;
                    const firstSizeForNewColor = variants.find(v => v.color === selectedColor);
                    selectedSize = firstSizeForNewColor ? firstSizeForNewColor.size : null;
                    
                    document.querySelectorAll('.color-swatch').forEach(s => {
                        s.classList.remove('selected');
                        s.innerHTML = '';
                    });
                    swatch.classList.add('selected');
                    swatch.innerHTML = '<i class="fas fa-check text-white text-lg"></i>';

                    selectedColorName.textContent = selectedColor;
                    selectedSizeName.textContent = selectedSize || '';
                    updateUI();
                }
            });

            sizeSelector.addEventListener('click', (e) => {
                const sizeBtn = e.target.closest('.size-btn:not(.disabled)');
                if (sizeBtn) {
                    selectedSize = sizeBtn.dataset.size;
                    document.querySelectorAll('.size-btn').forEach(btn => btn.classList.remove('selected'));
                    sizeBtn.classList.add('selected');

                    selectedSizeName.textContent = selectedSize;
                    updateUI();
                }
            });
            
            thumbnailContainer.addEventListener('click', (e) => {
                const thumb = e.target.closest('.thumbnail');
                if (thumb) {
                    mainImage.style.opacity = 0;
                    setTimeout(() => {
                        mainImage.src = thumb.dataset.fullSrc;
                        mainImage.style.opacity = 1;
                    }, 200);
                    document.querySelectorAll('.thumbnail').forEach(t => t.classList.remove('active'));
                    thumb.classList.add('active');
                }
            });

            addToCartBtn.addEventListener('click', () => {
                const currentVariant = variants.find(v => v.color === selectedColor && v.size === selectedSize);
                if (!currentVariant) {
                    showToast('Please select a color and size.', false);
                    return;
                }

                const formData = new URLSearchParams();
                formData.append('action', 'add');
                formData.append('product_id', '<?php echo $product_id; ?>');
                formData.append('variant_id', currentVariant.variant_id);
                formData.append('quantity', quantityInput.value);

                fetch('cart.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        showToast(data.message);
                        cartBadge.textContent = data.cart_count;
                    } else {
                        showToast(data.message || 'Could not add item.', false);
                    }
                })
                .catch(err => {
                    showToast('An error occurred.', false);
                    console.error(err);
                });
            });

            document.getElementById('quantity-plus').addEventListener('click', () => {
                let currentVal = parseInt(quantityInput.value);
                if (currentVal < maxStock) quantityInput.value = currentVal + 1;
            });
            document.getElementById('quantity-minus').addEventListener('click', () => {
                let currentVal = parseInt(quantityInput.value);
                if (currentVal > 1) quantityInput.value = currentVal - 1;
            });
            
            document.querySelectorAll('.tab-btn').forEach(button => {
                button.addEventListener('click', () => {
                    document.querySelectorAll('.tab-btn').forEach(btn => {
                        btn.classList.remove('text-indigo-600', 'border-indigo-500');
                        btn.classList.add('text-gray-500', 'hover:text-gray-700', 'hover:border-gray-300', 'border-transparent');
                    });
                    button.classList.add('text-indigo-600', 'border-indigo-500');
                    
                    document.querySelectorAll('.tab-content').forEach(c => c.classList.add('hidden'));
                    document.getElementById(`${button.dataset.tab}-content`).classList.remove('hidden');
                });
            });

            updateUI();
        });
    </script>
</body>
</html>