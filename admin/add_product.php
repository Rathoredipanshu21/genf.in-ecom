<?php
// --- VITAL FOR DEBUGGING ---
// These lines will force PHP to show any errors on the screen
// instead of a blank page. This is the most common fix for a "blank screen".
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
// ---------------------------

include '../config/db.php';

$message = '';
$error = '';
$upload_dir = 'uploads/';

// Check if the uploads directory exists and is writable
if (!is_dir($upload_dir)) {
    if (!mkdir($upload_dir, 0755, true)) {
        $error = "Error: The '{$upload_dir}' directory could not be created. Please create it manually.";
    }
} elseif (!is_writable($upload_dir)) {
    $error = "Error: The '{$upload_dir}' directory is not writable. Please check file permissions.";
}


if ($_SERVER["REQUEST_METHOD"] == "POST" && empty($error)) {
    
    $conn->begin_transaction();

    try {
        $product_name = $conn->real_escape_string($_POST['product_name']);
        $short_description = $conn->real_escape_string($_POST['short_description']);
        $full_description = $conn->real_escape_string($_POST['full_description']);
        $return_policy = $conn->real_escape_string($_POST['return_policy']);
        $status = isset($_POST['status']) ? 'enabled' : 'disabled';
        $category_id = 1; // Assuming 'T-Shirts' category

        $stmt_product = $conn->prepare("INSERT INTO products (product_name, short_description, full_description, return_policy, status, category_id) VALUES (?, ?, ?, ?, ?, ?)");
        if($stmt_product === false) throw new Exception('Prepare failed for products INSERT: ' . $conn->error);
        $stmt_product->bind_param("sssssi", $product_name, $short_description, $full_description, $return_policy, $status, $category_id);
        if (!$stmt_product->execute()) throw new Exception("Error creating product: " . $stmt_product->error);
        $product_id = $conn->insert_id;
        $stmt_product->close();

        $stmt_variant = $conn->prepare("INSERT INTO product_variants (product_id, size, color, price, stock_quantity) VALUES (?, ?, ?, ?, ?)");
        if($stmt_variant === false) throw new Exception('Prepare failed for product_variants INSERT: ' . $conn->error);

        $stmt_image = $conn->prepare("INSERT INTO product_images (variant_id, image_url, is_primary) VALUES (?, ?, ?)");
        if($stmt_image === false) throw new Exception('Prepare failed for product_images INSERT: ' . $conn->error);


        if (empty($_POST['variant'])) {
            throw new Exception("Please add at least one color variant.");
        }
        
        $variants = $_POST['variant'];

        foreach ($variants as $key => $variant) {
            if (empty($variant['color']) || !isset($variant['size'])) {
                 throw new Exception("Incomplete variant data submitted. Please check all fields.");
            }
            
            $is_first_size_of_color = true;
            foreach($variant['size'] as $size_key => $size) {
                 $color = $conn->real_escape_string($variant['color']);
                 $price = (float)$variant['price'][$size_key];
                 $stock = (int)$variant['stock'][$size_key];

                $stmt_variant->bind_param("issdi", $product_id, $size, $color, $price, $stock);
                if (!$stmt_variant->execute()) throw new Exception("Error adding variant size: " . $stmt_variant->error);
                $variant_id = $conn->insert_id;

                // Handle image uploads only for the first size of a new color
                if ($is_first_size_of_color && isset($_FILES['variant']['name'][$key]['images'])) {
                    $images = $_FILES['variant']['name'][$key]['images'];
                    
                    if(empty($images[0]) || $_FILES['variant']['error'][$key]['images'][0] !== UPLOAD_ERR_OK) {
                        throw new Exception("A primary image is mandatory for the '{$color}' variant.");
                    }

                    foreach ($images as $i => $image_name) {
                        if (!empty($image_name) && $_FILES['variant']['error'][$key]['images'][$i] === UPLOAD_ERR_OK) {
                            $tmp_name = $_FILES['variant']['tmp_name'][$key]['images'][$i];
                            $file_name = uniqid() . '-' . basename($image_name);
                            $destination = $upload_dir . $file_name;

                            if (move_uploaded_file($tmp_name, $destination)) {
                                $is_primary = ($i == 0); // First image is primary
                                $stmt_image->bind_param("isi", $variant_id, $destination, $is_primary);
                                if (!$stmt_image->execute()) throw new Exception("Error saving image: " . $stmt_image->error);
                            } else {
                               throw new Exception("Failed to move uploaded file '{$image_name}'. Check directory permissions.");
                            }
                        }
                    }
                    $is_first_size_of_color = false; // Ensure images are processed only once per color
                }
            }
        }
        $stmt_variant->close();
        $stmt_image->close();
        
        $conn->commit();
        $message = "Product and variants added successfully!";

    } catch (Exception $e) {
        $conn->rollback();
        $error = "Failed to add product. " . $e->getMessage();
    }
}
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Add Product</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/aos/2.3.4/aos.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://cdn.quilljs.com/1.3.6/quill.snow.css" rel="stylesheet">
    <style>
        body { background-color: #f0f2f5; }
        .ql-editor { min-height: 150px; }
    </style>
</head>
<body class="font-sans">
    <div class="container mx-auto p-8">
        <!-- Header -->
        <div class="flex justify-between items-center mb-8" data-aos="fade-down">
            <h1 class="text-4xl font-bold text-gray-800">Add a New T-Shirt</h1>
            <a href="products.php" class="bg-gray-600 hover:bg-gray-700 text-white font-bold py-3 px-6 rounded-lg shadow-lg flex items-center">
                <i class="fas fa-arrow-left mr-2"></i> Back to Products
            </a>
        </div>
        
        <!-- Alerts -->
        <?php if ($message): ?>
            <div class="bg-green-100 border-l-4 border-green-500 text-green-700 p-4 mb-6 rounded-lg" role="alert"><p><?php echo $message; ?></p></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 mb-6 rounded-lg" role="alert"><p><?php echo $error; ?></p></div>
        <?php endif; ?>

        <form action="add_product.php" method="POST" enctype="multipart/form-data" class="bg-white p-8 rounded-2xl shadow-xl" data-aos="fade-up" id="product-form">
            <!-- Product Details -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                <div>
                    <label for="product_name" class="block text-gray-700 text-sm font-bold mb-2">Product Name</label>
                    <input type="text" name="product_name" class="shadow-sm border rounded-lg w-full py-3 px-4" required>
                </div>
                 <div>
                    <label for="short_description" class="block text-gray-700 text-sm font-bold mb-2">Short Description</label>
                    <input name="short_description" class="shadow-sm border rounded-lg w-full py-3 px-4" required>
                </div>
            </div>
            
            <!-- Rich Text Editors -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                <div>
                    <label class="block text-gray-700 text-sm font-bold mb-2">Full Description</label>
                    <div id="editor-container" class="bg-white rounded-lg border"></div>
                    <input type="hidden" name="full_description" id="full_description">
                </div>
                <div>
                    <label class="block text-gray-700 text-sm font-bold mb-2">Return Policy</label>
                    <div id="policy-editor-container" class="bg-white rounded-lg border"></div>
                    <input type="hidden" name="return_policy" id="return_policy">
                </div>
            </div>
            
            <!-- Variants Section -->
            <div class="mb-6 border-t pt-6">
                 <h3 class="text-xl font-bold text-gray-800 mb-4">T-Shirt Variants</h3>
                 <div id="variants-container">
                    <!-- JS will populate this -->
                 </div>
                 <button type="button" id="add-variant-btn" class="mt-2 bg-green-500 text-white font-bold py-2 px-4 rounded-lg shadow-md"><i class="fas fa-plus mr-2"></i>Add Color Variant</button>
            </div>
            
             <!-- Status Toggle -->
            <div class="mb-6 border-t pt-6">
                 <label class="block text-gray-700 text-sm font-bold mb-2">Product Status</label>
                 <label class="relative inline-flex items-center cursor-pointer">
                    <input type="checkbox" name="status" class="sr-only peer" checked>
                    <div class="w-11 h-6 bg-gray-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-indigo-600"></div>
                    <span class="ml-3 text-sm font-medium text-gray-900">Enabled</span>
                </label>
            </div>

            <div class="mt-8 text-right">
                <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-3 px-8 rounded-lg shadow-lg">
                    <i class="fas fa-save mr-2"></i> Save Product
                </button>
            </div>
        </form>
    </div>

    <script src="https://cdn.quilljs.com/1.3.6/quill.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/aos/2.3.4/aos.js"></script>
    <script>
        AOS.init({ duration: 800, once: true });
        
        const quillOptions = { theme: 'snow', modules: { toolbar: [['bold', 'italic'], [{ 'list': 'ordered'}, { 'list': 'bullet'}]] } };
        const fullDescEditor = new Quill('#editor-container', quillOptions);
        const policyEditor = new Quill('#policy-editor-container', quillOptions);

        document.querySelector('#product-form').addEventListener('submit', function() {
            document.querySelector('#full_description').value = fullDescEditor.root.innerHTML;
            document.querySelector('#return_policy').value = policyEditor.root.innerHTML;
        });

        const variantsContainer = document.getElementById('variants-container');
        let variantIndex = 0;

        function addVariant() {
            const variantId = variantIndex++;
            const variantHTML = `
                <div class="variant-block border rounded-lg p-4 mb-4 bg-gray-50" id="variant-${variantId}">
                    <div class="flex justify-end">
                         <button type="button" class="remove-variant-btn text-xs text-red-500 hover:text-red-700 font-bold">Remove Color</button>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-xs font-bold mb-1">Color Name</label>
                            <input type="text" name="variant[${variantId}][color]" class="w-full p-2 border rounded" placeholder="e.g., Midnight Blue" required>
                        </div>
                        <div class="md:col-span-2">
                             <label class="block text-xs font-bold mb-1">Images (1 required, up to 4 total)</label>
                             <div class="image-inputs-container space-y-2">
                                <div class="flex items-center gap-2">
                                     <input type="file" name="variant[${variantId}][images][]" class="w-full p-1.5 border rounded bg-white" required accept="image/*">
                                </div>
                             </div>
                             <button type="button" class="add-image-btn mt-1 text-xs bg-indigo-500 hover:bg-indigo-600 text-white font-semibold py-1 px-2 rounded">+ Add Image</button>
                        </div>
                    </div>
                    <div class="mt-4 border-t pt-4">
                         <h4 class="text-sm font-bold mb-2">Sizes for this Color</h4>
                         <div class="sizes-container">
                            <div class="size-row grid grid-cols-4 gap-2 items-end mb-2">
                                <div><label class="block text-xs">Size</label><select name="variant[${variantId}][size][]" class="w-full p-2 border rounded"><option>XS</option><option>S</option><option>M</option><option>L</option><option>XL</option><option>XXL</option></select></div>
                                <div><label class="block text-xs">Price ($)</label><input type="number" name="variant[${variantId}][price][]" class="w-full p-2 border rounded" step="0.01" required></div>
                                <div><label class="block text-xs">Stock</label><input type="number" name="variant[${variantId}][stock][]" class="w-full p-2 border rounded" step="1" required></div>
                            </div>
                         </div>
                         <button type="button" class="add-size-btn mt-1 text-xs bg-gray-200 hover:bg-gray-300 text-gray-700 font-semibold py-1 px-2 rounded">+ Add Size</button>
                    </div>
                </div>
            `;
            variantsContainer.insertAdjacentHTML('beforeend', variantHTML);
        }
        
        document.getElementById('add-variant-btn').addEventListener('click', addVariant);
        addVariant(); // Add the first variant block on page load

        variantsContainer.addEventListener('click', function(e) {
            const parentVariantBlock = e.target.closest('.variant-block');
            if (!parentVariantBlock) return;
            const variantId = parentVariantBlock.id.split('-')[1];

            // Handle adding more image inputs
            if (e.target.classList.contains('add-image-btn')) {
                const imageContainer = parentVariantBlock.querySelector('.image-inputs-container');
                const imageInputs = imageContainer.querySelectorAll('input[type="file"]');
                if (imageInputs.length < 4) {
                    const newImageHTML = `
                        <div class="flex items-center gap-2">
                            <input type="file" name="variant[${variantId}][images][]" class="w-full p-1.5 border rounded bg-white" accept="image/*">
                            <button type="button" class="remove-image-btn bg-red-500 text-white w-6 h-6 rounded flex items-center justify-center text-xs">&times;</button>
                        </div>
                    `;
                    imageContainer.insertAdjacentHTML('beforeend', newImageHTML);
                }
                if (imageContainer.querySelectorAll('input[type="file"]').length >= 4) {
                    e.target.style.display = 'none'; // Hide the add button at max
                }
            }
            
            // Handle removing an optional image input
            if (e.target.classList.contains('remove-image-btn')) {
                const imageRow = e.target.closest('.flex');
                const imageContainer = imageRow.parentElement;
                imageRow.remove();
                const addButton = parentVariantBlock.querySelector('.add-image-btn');
                if (addButton) addButton.style.display = 'inline-block';
            }

            // Handle adding more size inputs
            if (e.target.classList.contains('add-size-btn')) {
                const sizesContainer = parentVariantBlock.querySelector('.sizes-container');
                const sizeHTML = `
                    <div class="size-row grid grid-cols-4 gap-2 items-end mb-2">
                        <div><select name="variant[${variantId}][size][]" class="w-full p-2 border rounded"><option>XS</option><option>S</option><option>M</option><option>L</option><option>XL</option><option>XXL</option></select></div>
                        <div><input type="number" name="variant[${variantId}][price][]" class="w-full p-2 border rounded" step="0.01" required></div>
                        <div><input type="number" name="variant[${variantId}][stock][]" class="w-full p-2 border rounded" step="1" required></div>
                        <div><button type="button" class="remove-size-btn bg-red-500 text-white w-8 h-8 rounded flex items-center justify-center">&times;</button></div>
                    </div>
                `;
                sizesContainer.insertAdjacentHTML('beforeend', sizeHTML);
            }

            // Handle removing a size input
            if (e.target.closest('.remove-size-btn')) {
                e.target.closest('.size-row').remove();
            }

            // Handle removing the entire color variant block
            if (e.target.classList.contains('remove-variant-btn')) {
                parentVariantBlock.remove();
            }
        });

    </script>
</body>
</html>

