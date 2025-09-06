<?php
// --- VITAL FOR DEBUGGING ---
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
// ---------------------------

// Assume db.php is in a config folder at the same level as this file's parent directory
// It should establish a mysqli connection object named $conn
include '../config/db.php';

$message = '';
$error = '';
$upload_dir = 'uploads/'; // Make sure this path is correct

// --- ACTION HANDLING (DELETE, STATUS TOGGLE) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {

    // ==> DELETE PRODUCT ACTION
    if ($_POST['action'] === 'delete' && isset($_POST['product_id'])) {
        $product_id_to_delete = (int)$_POST['product_id'];

        $conn->begin_transaction();
        try {
            // 1. Find all variant IDs for the product
            $variant_ids_stmt = $conn->prepare("SELECT variant_id FROM product_variants WHERE product_id = ?");
            $variant_ids_stmt->bind_param("i", $product_id_to_delete);
            $variant_ids_stmt->execute();
            $variant_ids_result = $variant_ids_stmt->get_result();
            $variant_ids = [];
            while ($row = $variant_ids_result->fetch_assoc()) {
                $variant_ids[] = $row['variant_id'];
            }
            $variant_ids_stmt->close();

            if (!empty($variant_ids)) {
                $placeholders = implode(',', array_fill(0, count($variant_ids), '?'));
                $types = str_repeat('i', count($variant_ids));

                // 2. Find and delete all image files associated with the variants
                $images_stmt = $conn->prepare("SELECT image_url FROM product_images WHERE variant_id IN ($placeholders)");
                $images_stmt->bind_param($types, ...$variant_ids);
                $images_stmt->execute();
                $images_result = $images_stmt->get_result();
                while ($img = $images_result->fetch_assoc()) {
                    if (file_exists($img['image_url'])) {
                        unlink($img['image_url']);
                    }
                }
                $images_stmt->close();

                // 3. Delete from DB: images, then variants
                $conn->prepare("DELETE FROM product_images WHERE variant_id IN ($placeholders)")->execute($variant_ids);
                $conn->prepare("DELETE FROM product_variants WHERE product_id = ?")->execute([$product_id_to_delete]);
            }

            // 4. Delete the main product
            $conn->prepare("DELETE FROM products WHERE product_id = ?")->execute([$product_id_to_delete]);

            $conn->commit();
            $message = "Product and all associated data deleted successfully.";

        } catch (Exception $e) {
            $conn->rollback();
            $error = "Error deleting product: " . $e->getMessage();
        }
    }

    // ==> TOGGLE STATUS ACTION
    if ($_POST['action'] === 'toggle_status' && isset($_POST['product_id'])) {
        $product_id_to_toggle = (int)$_POST['product_id'];
        $current_status = $_POST['current_status'];
        $new_status = ($current_status === 'enabled') ? 'disabled' : 'enabled';

        $stmt = $conn->prepare("UPDATE products SET status = ? WHERE product_id = ?");
        $stmt->bind_param("si", $new_status, $product_id_to_toggle);
        if ($stmt->execute()) {
            $message = "Status updated successfully.";
        } else {
            $error = "Failed to update status.";
        }
        $stmt->close();
    }
    
    // NOTE: A full update/edit action from the modal would go here.
    // It would be a large block of code similar to add_product.php,
    // handling updates to products, variants, and images.
}


// --- DATA FETCHING ---
$products_data = [];
$products_result = $conn->query("SELECT * FROM products ORDER BY product_id DESC");

while ($product = $products_result->fetch_assoc()) {
    $product_id = $product['product_id'];

    $variants_stmt = $conn->prepare("
        SELECT 
            pv.variant_id, pv.size, pv.color, pv.price, pv.stock_quantity,
            pi.image_url, pi.is_primary
        FROM product_variants pv
        LEFT JOIN product_images pi ON pv.variant_id = pi.variant_id
        WHERE pv.product_id = ?
        ORDER BY pv.color, pv.size, pi.is_primary DESC
    ");
    $variants_stmt->bind_param("i", $product_id);
    $variants_stmt->execute();
    $variants_result = $variants_stmt->get_result();

    $structured_variants = [];
    $total_stock = 0;
    $primary_image = 'https://placehold.co/600x400/f0f2f5/a0aec0?text=No+Image';

    $temp_variants = [];
    while ($row = $variants_result->fetch_assoc()) {
        $temp_variants[] = $row;
    }
    $variants_stmt->close();
    
    $unique_colors = array_unique(array_column($temp_variants, 'color'));
    
    foreach ($unique_colors as $color) {
        $structured_variants[$color] = ['images' => [], 'sizes' => []];
        $image_urls_for_color = [];

        foreach($temp_variants as $variant) {
            if ($variant['color'] === $color) {
                // Aggregate sizes
                $structured_variants[$color]['sizes'][] = [
                    'variant_id' => $variant['variant_id'],
                    'size' => $variant['size'],
                    'price' => $variant['price'],
                    'stock' => $variant['stock_quantity']
                ];
                $total_stock += $variant['stock_quantity'];

                // Aggregate unique images for this color
                if ($variant['image_url'] && !in_array($variant['image_url'], $image_urls_for_color)) {
                     $structured_variants[$color]['images'][] = [
                        'url' => $variant['image_url'],
                        'is_primary' => $variant['is_primary']
                     ];
                     $image_urls_for_color[] = $variant['image_url'];
                     // Set the product's primary image from the first primary image found
                     if ($variant['is_primary'] && $primary_image === 'https://placehold.co/600x400/f0f2f5/a0aec0?text=No+Image') {
                         $primary_image = $variant['image_url'];
                     }
                }
            }
        }
    }
    
    // If no primary image was explicitly set, grab the first available one
    if ($primary_image === 'https://placehold.co/600x400/f0f2f5/a0aec0?text=No+Image' && !empty($structured_variants)) {
        $first_color = array_key_first($structured_variants);
        if(!empty($structured_variants[$first_color]['images'][0]['url'])) {
            $primary_image = $structured_variants[$first_color]['images'][0]['url'];
        }
    }


    $product['variants'] = $structured_variants;
    $product['total_stock'] = $total_stock;
    $product['primary_image'] = $primary_image;
    $products_data[] = $product;
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - All Products</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/aos/2.3.4/aos.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        body { background-color: #f0f2f5; font-family: 'Inter', sans-serif; }
        .modal-backdrop {
            position: fixed; top: 0; left: 0; width: 100%; height: 100%;
            background-color: rgba(0,0,0,0.6);
            display: none; justify-content: center; align-items: center;
            z-index: 1000; padding: 1rem;
        }
        .modal-content {
            background: white; border-radius: 1rem; padding: 2rem;
            max-width: 900px; width: 100%; max-height: 90vh;
            overflow-y: auto; position: relative;
            transform: translateY(-50px); opacity: 0;
            transition: transform 0.3s ease, opacity 0.3s ease;
        }
        .modal-backdrop.active { display: flex; }
        .modal-backdrop.active .modal-content { transform: translateY(0); opacity: 1; }
        .status-toggle:checked + .dot { transform: translateX(100%); background-color: #4f46e5; }
        .btn { @apply font-bold py-2 px-4 rounded-lg shadow-md transition-transform transform hover:scale-105; }
        .btn-icon { @apply w-10 h-10 flex items-center justify-center rounded-full transition-all duration-200; }
        /* Custom scrollbar for modal */
        .modal-content::-webkit-scrollbar { width: 8px; }
        .modal-content::-webkit-scrollbar-track { background: #f1f1f1; border-radius: 10px; }
        .modal-content::-webkit-scrollbar-thumb { background: #a0aec0; border-radius: 10px; }
        .modal-content::-webkit-scrollbar-thumb:hover { background: #718096; }
    </style>
</head>
<body>

    <div class="container mx-auto p-4 md:p-8">
        <!-- Header -->
        <div class="flex flex-wrap justify-between items-center mb-8 gap-4" data-aos="fade-down">
            <h1 class="text-4xl font-bold text-gray-800">T-Shirt Products</h1>
            <a href="add_product.php" class="btn bg-indigo-600 hover:bg-indigo-700 text-white flex items-center gap-2">
                <i class="fas fa-plus"></i> Add New Product
            </a>
        </div>
        
        <!-- Alerts -->
        <?php if ($message): ?>
            <div class="bg-green-100 border-l-4 border-green-500 text-green-700 p-4 mb-6 rounded-lg" data-aos="fade-right" role="alert"><p><i class="fas fa-check-circle mr-2"></i><?php echo $message; ?></p></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 mb-6 rounded-lg" data-aos="fade-right" role="alert"><p><i class="fas fa-exclamation-triangle mr-2"></i><?php echo $error; ?></p></div>
        <?php endif; ?>

        <!-- Products Grid -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-8" id="products-grid">
            <?php if (empty($products_data)): ?>
                <div class="col-span-full text-center py-16 bg-white rounded-lg shadow-md" data-aos="fade-up">
                    <i class="fas fa-box-open fa-4x text-gray-400 mb-4"></i>
                    <h2 class="text-2xl font-semibold text-gray-600">No Products Found</h2>
                    <p class="text-gray-500 mt-2">Click "Add New Product" to get started.</p>
                </div>
            <?php else: ?>
                <?php foreach ($products_data as $index => $product): ?>
                    <div class="bg-white rounded-2xl shadow-lg overflow-hidden flex flex-col group" data-aos="fade-up" data-product-index="<?= $index ?>">
                        <div class="relative">
                            <img src="<?= htmlspecialchars($product['primary_image']) ?>" alt="<?= htmlspecialchars($product['product_name']) ?>" class="w-full h-56 object-cover group-hover:scale-110 transition-transform duration-300">
                            <?php if($product['status'] === 'enabled'): ?>
                                <span class="absolute top-2 right-2 bg-green-500 text-white text-xs font-bold px-3 py-1 rounded-full">Active</span>
                            <?php else: ?>
                                <span class="absolute top-2 right-2 bg-gray-500 text-white text-xs font-bold px-3 py-1 rounded-full">Disabled</span>
                            <?php endif; ?>
                        </div>
                        <div class="p-4 flex flex-col flex-grow">
                            <h3 class="text-lg font-bold text-gray-800 truncate"><?= htmlspecialchars($product['product_name']) ?></h3>
                            <p class="text-sm text-gray-600 flex-grow mb-4"><?= htmlspecialchars($product['short_description']) ?></p>
                            <div class="flex justify-between items-center text-sm text-gray-500 border-t pt-3">
                                <div>
                                    <i class="fas fa-palette mr-1"></i> <?= count($product['variants']) ?> Colors
                                </div>
                                <div>
                                    <i class="fas fa-boxes-stacked mr-1"></i> <?= $product['total_stock'] ?> in stock
                                </div>
                            </div>
                        </div>
                        <div class="bg-gray-50 p-3 grid grid-cols-4 gap-2 items-center">
                            <!-- View Button -->
                            <button class="btn-icon bg-blue-100 text-blue-600 hover:bg-blue-200" title="View Details" data-action="view">
                                <i class="fas fa-eye"></i>
                            </button>
                             <!-- Edit Button -->
                            <button class="btn-icon bg-yellow-100 text-yellow-600 hover:bg-yellow-200" title="Edit Product" data-action="edit">
                                <i class="fas fa-pencil-alt"></i>
                            </button>
                            <!-- Status Toggle Form -->
                            <form method="POST" class="contents">
                                <input type="hidden" name="action" value="toggle_status">
                                <input type="hidden" name="product_id" value="<?= $product['product_id'] ?>">
                                <input type="hidden" name="current_status" value="<?= $product['status'] ?>">
                                <button type="submit" class="btn-icon <?= $product['status'] === 'enabled' ? 'bg-green-100 text-green-600' : 'bg-gray-200 text-gray-500' ?> hover:bg-green-200" title="Toggle Status">
                                    <i class="fas fa-power-off"></i>
                                </button>
                            </form>
                            <!-- Delete Button Trigger -->
                             <button class="btn-icon bg-red-100 text-red-600 hover:bg-red-200" title="Delete Product" data-action="delete">
                                <i class="fas fa-trash-alt"></i>
                            </button>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- View Details Modal -->
    <div id="view-modal" class="modal-backdrop">
        <div id="view-modal-content" class="modal-content">
            <!-- JS will populate this -->
        </div>
    </div>
    
    <!-- Edit Modal -->
    <div id="edit-modal" class="modal-backdrop">
        <div class="modal-content">
             <h2 class="text-2xl font-bold text-gray-800 mb-6">Edit Product</h2>
             <p class="text-center p-8 bg-yellow-100 text-yellow-800 rounded-lg">
                <i class="fas fa-wrench mr-2"></i>
                The product editing form would be here. Due to its complexity (managing dynamic variants, images, etc.), a dedicated `edit_product.php` page is often recommended. This modal serves as a placeholder for that functionality.
             </p>
              <button class="absolute top-4 right-4 text-gray-500 hover:text-gray-800 text-2xl" data-action="close-modal">&times;</button>
        </div>
    </div>

    <!-- Delete Confirmation Modal -->
    <div id="delete-modal" class="modal-backdrop">
        <div class="modal-content max-w-md">
            <h2 class="text-2xl font-bold text-center text-red-600 mb-4"><i class="fas fa-exclamation-triangle"></i> Are you sure?</h2>
            <p class="text-gray-600 text-center mb-6">This will permanently delete the product <strong id="delete-product-name"></strong> and all its images and variants. This action cannot be undone.</p>
            <div class="flex justify-center gap-4">
                <button class="btn bg-gray-200 hover:bg-gray-300 text-gray-800" data-action="close-modal">Cancel</button>
                <form method="POST" id="delete-form">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="product_id" id="delete-product-id">
                    <button type="submit" class="btn bg-red-600 hover:bg-red-700 text-white">Yes, Delete It</button>
                </form>
            </div>
        </div>
    </div>


    <script src="https://cdnjs.cloudflare.com/ajax/libs/aos/2.3.4/aos.js"></script>
    <script>
        AOS.init({ duration: 600, once: true });

        const productsData = <?= json_encode($products_data); ?>;
        
        const viewModal = document.getElementById('view-modal');
        const viewModalContent = document.getElementById('view-modal-content');
        const editModal = document.getElementById('edit-modal');
        const deleteModal = document.getElementById('delete-modal');

        document.addEventListener('click', (e) => {
            const target = e.target;
            const action = target.closest('[data-action]')?.dataset.action;
            const productCard = target.closest('[data-product-index]');

            if (action) {
                if (action.includes('modal')) {
                    closeAllModals();
                    return;
                }
                if (!productCard) return;
                
                const productIndex = productCard.dataset.productIndex;
                const product = productsData[productIndex];

                switch (action) {
                    case 'view':
                        populateAndShowViewModal(product);
                        break;
                    case 'edit':
                         // For now, this just shows a placeholder.
                         // A full implementation would populate a form here.
                        editModal.classList.add('active');
                        break;
                    case 'delete':
                        populateAndShowDeleteModal(product);
                        break;
                }
            }
        });

        function closeAllModals() {
            document.querySelectorAll('.modal-backdrop').forEach(modal => modal.classList.remove('active'));
        }

        function populateAndShowDeleteModal(product) {
            document.getElementById('delete-product-name').textContent = product.product_name;
            document.getElementById('delete-product-id').value = product.product_id;
            deleteModal.classList.add('active');
        }

        function populateAndShowViewModal(product) {
            let variantsHtml = '<p class="text-gray-500">This product has no variants defined.</p>';
            if (Object.keys(product.variants).length > 0) {
                variantsHtml = Object.entries(product.variants).map(([color, details]) => {
                    const imagesHtml = details.images.map(img => `<img src="${img.url}" class="w-24 h-24 object-cover rounded-md shadow-sm">`).join('');
                    
                    const sizesHtml = details.sizes.map(s => `
                        <tr class="border-b">
                            <td class="p-2">${s.size}</td>
                            <td class="p-2">$${parseFloat(s.price).toFixed(2)}</td>
                            <td class="p-2">${s.stock}</td>
                        </tr>
                    `).join('');

                    return `
                        <div class="mb-6 pb-6 border-b last:border-b-0">
                            <h4 class="text-xl font-bold text-gray-800 mb-3">${color}</h4>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <div>
                                    <h5 class="font-semibold mb-2 text-gray-600"><i class="fas fa-images mr-2"></i>Images</h5>
                                    <div class="flex flex-wrap gap-3">${imagesHtml || '<p class="text-sm text-gray-500">No images for this color.</p>'}</div>
                                </div>
                                <div>
                                    <h5 class="font-semibold mb-2 text-gray-600"><i class="fas fa-ruler-combined mr-2"></i>Sizes & Stock</h5>
                                    <table class="w-full text-sm text-left text-gray-600">
                                        <thead class="bg-gray-100 text-xs uppercase">
                                            <tr><th class="p-2">Size</th><th class="p-2">Price</th><th class="p-2">Stock</th></tr>
                                        </thead>
                                        <tbody>${sizesHtml}</tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    `;
                }).join('');
            }
            
            const modalHtml = `
                <button class="absolute top-4 right-4 text-gray-500 hover:text-gray-800 text-2xl" data-action="close-modal">&times;</button>
                <div class="mb-4">
                    <h2 class="text-3xl font-extrabold text-gray-900">${product.product_name}</h2>
                    <p class="text-md text-gray-600 mt-1">${product.short_description}</p>
                </div>
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 mb-6">
                    <div>
                        <h4 class="font-bold text-gray-700 mb-2">Full Description</h4>
                        <div class="prose prose-sm max-w-none text-gray-600 bg-gray-50 p-3 rounded-lg">${product.full_description}</div>
                    </div>
                     <div>
                        <h4 class="font-bold text-gray-700 mb-2">Return Policy</h4>
                        <div class="prose prose-sm max-w-none text-gray-600 bg-gray-50 p-3 rounded-lg">${product.return_policy}</div>
                    </div>
                </div>
                <div>
                    <h3 class="text-2xl font-bold text-gray-900 mb-4 border-t pt-6">Variants</h3>
                    ${variantsHtml}
                </div>
            `;

            viewModalContent.innerHTML = modalHtml;
            viewModal.classList.add('active');
        }

    </script>

</body>
</html>
