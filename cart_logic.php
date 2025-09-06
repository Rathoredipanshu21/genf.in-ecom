<?php
session_start();
// include 'config/db.php'; // DB connection not needed for cart logic, but can be kept

// --- AJAX ACTION HANDLER ---
// This block checks if the request is an AJAX call to update or remove an item.
// If it is, it handles the action, sends a JSON response, and stops execution.
if (isset($_POST['action']) && isset($_POST['cart_item_id'])) {
    header('Content-Type: application/json');

    $cart_item_id = $_POST['cart_item_id'];

    if (!isset($_SESSION['cart'][$cart_item_id])) {
        echo json_encode(['success' => false, 'message' => 'Item not found in cart.']);
        exit;
    }

    switch ($_POST['action']) {
        case 'update':
            $quantity = (int)($_POST['quantity'] ?? 1);
            if ($quantity >= 1) {
                $_SESSION['cart'][$cart_item_id]['quantity'] = $quantity;
                echo json_encode(['success' => true]);
            } else {
                // If quantity is less than 1, treat it as a removal
                unset($_SESSION['cart'][$cart_item_id]);
                echo json_encode(['success' => true]);
            }
            break;
        case 'remove':
            unset($_SESSION['cart'][$cart_item_id]);
            echo json_encode(['success' => true]);
            break;
        default:
            echo json_encode(['success' => false, 'message' => 'Invalid action.']);
            break;
    }
    // Stop the script here to prevent the HTML below from being sent with the JSON response.
    exit;
}


// --- PAGE DISPLAY LOGIC ---
// This part of the code runs only on a normal page load.

// Initialize cart if it doesn't exist
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

$cart_items = $_SESSION['cart'];
$subtotal = 0;
foreach ($cart_items as $item) {
    $price = is_numeric($item['price']) ? $item['price'] : 0;
    $quantity = is_numeric($item['quantity']) ? $item['quantity'] : 0;
    $subtotal += $price * $quantity;
}
$shipping_fee = $subtotal > 0 ? 50 : 0; // Example shipping fee
$total = $subtotal + $shipping_fee;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Your Shopping Cart</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/aos/2.3.4/aos.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body {
            background-color: #f1f5f9; /* A light slate color */
            font-family: 'Inter', sans-serif;
        }
    </style>
</head>
<body class="text-gray-800">

    <div class="container mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 py-12">
        <div class="text-center md:text-left mb-8 md:mb-12" data-aos="fade-down">
            <h1 class="text-4xl sm:text-5xl font-extrabold text-gray-900 mb-2">Shopping Cart</h1>
            <p class="text-gray-600 text-lg">You have <span class="font-bold text-indigo-600"><?php echo count($cart_items); ?></span> items in your cart.</p>
        </div>

        <?php if (empty($cart_items)): ?>
            <div class="text-center bg-white p-12 rounded-2xl shadow-lg mt-8" data-aos="fade-up">
                <i class="fas fa-shopping-bag text-7xl text-gray-300 mb-4"></i>
                <h2 class="text-3xl font-bold text-gray-800 mb-2">Your cart is empty!</h2>
                <p class="text-gray-500 mb-8 max-w-md mx-auto">Looks like you haven't added anything yet. Let's find something you'll love.</p>
                <a href="products.php" class="inline-block bg-indigo-600 text-white font-bold py-3 px-8 rounded-lg shadow-lg hover:bg-indigo-700 transition-transform transform hover:scale-105 duration-300">
                    <i class="fas fa-arrow-left mr-2"></i> Start Shopping
                </a>
            </div>
        <?php else: ?>
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-12">
                <div class="lg:col-span-8 space-y-6" id="cart-items-container">
                    <?php foreach($cart_items as $id => $item): ?>
                    <div class="bg-white p-4 sm:p-6 rounded-2xl shadow-lg flex flex-col sm:flex-row items-start sm:items-center gap-6 transition-all duration-300 ease-in-out" data-aos="fade-up" id="item-<?php echo $id; ?>">
                        <img src="admin/<?php echo htmlspecialchars($item['image']); ?>" alt="<?php echo htmlspecialchars($item['name']); ?>" class="w-full sm:w-32 h-32 object-cover rounded-xl shadow-md flex-shrink-0">
                        
                        <div class="flex-1 w-full">
                            <a href="product_details.php?product_id=<?php echo $item['product_id']; ?>" class="text-xl font-bold text-gray-800 hover:text-indigo-600 transition-colors"><?php echo htmlspecialchars($item['name']); ?></a>
                            <p class="text-gray-500 text-sm mt-1">Color: <?php echo htmlspecialchars($item['color']); ?>, Size: <?php echo htmlspecialchars($item['size']); ?></p>
                            <p class="text-lg font-semibold text-indigo-600 mt-2 sm:hidden">₹<?php echo number_format($item['price']); ?></p>
                        </div>
                        
                        <div class="w-full sm:w-auto flex flex-row sm:flex-col items-center sm:items-end justify-between">
                             <div class="flex items-center border border-gray-200 rounded-lg">
                                <button onclick="updateQuantity('<?php echo $id; ?>', -1)" class="px-3 py-2 text-gray-600 hover:bg-gray-100 rounded-l-lg transition focus:outline-none focus:ring-2 focus:ring-indigo-500"><i class="fas fa-minus text-xs"></i></button>
                                <input type="text" value="<?php echo $item['quantity']; ?>" class="w-12 text-center border-y-0 border-x border-gray-200 focus:ring-0 quantity-input" data-id="<?php echo $id; ?>" readonly>
                                <button onclick="updateQuantity('<?php echo $id; ?>', 1)" class="px-3 py-2 text-gray-600 hover:bg-gray-100 rounded-r-lg transition focus:outline-none focus:ring-2 focus:ring-indigo-500"><i class="fas fa-plus text-xs"></i></button>
                            </div>
                             <button onclick="removeItem('<?php echo $id; ?>')" class="text-sm text-red-500 hover:text-red-700 font-semibold mt-0 sm:mt-4 transition-colors">
                                <i class="fas fa-trash-alt mr-1"></i> Remove
                            </button>
                        </div>
                        <div class="hidden sm:block text-right w-20">
                             <p class="text-lg font-bold text-gray-800">₹<?php echo number_format($item['price'] * $item['quantity']); ?></p>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>

                <div class="lg:col-span-4" data-aos="fade-left" data-aos-delay="200">
                    <div class="bg-white p-8 rounded-2xl shadow-lg sticky top-8">
                        <h2 class="text-2xl font-bold border-b border-gray-200 pb-4 mb-6">Order Summary</h2>
                        <div class="space-y-4">
                            <div class="flex justify-between text-gray-600">
                                <span>Subtotal</span>
                                <span class="font-medium">₹<?php echo number_format($subtotal); ?></span>
                            </div>
                            <div class="flex justify-between text-gray-600">
                                <span>Shipping Fee</span>
                                <span class="font-medium">₹<?php echo number_format($shipping_fee); ?></span>
                            </div>
                            <div class="border-t border-dashed my-4"></div>
                            <div class="flex justify-between text-xl font-bold text-gray-900">
                                <span>Total</span>
                                <span>₹<?php echo number_format($total); ?></span>
                            </div>
                        </div>
                        <a href="checkout.php" class="w-full mt-8 bg-indigo-600 text-white text-center font-bold py-4 px-6 rounded-xl shadow-lg hover:bg-indigo-700 transition-all duration-300 transform hover:scale-105 flex items-center justify-center gap-3 text-lg">
                            Proceed to Checkout <i class="fas fa-arrow-right"></i>
                        </a>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/aos/2.3.4/aos.js"></script>
    <script>
        AOS.init({ duration: 600, once: true, easing: 'ease-in-out' });

        function updateQuantity(itemId, change) {
            const input = document.querySelector(`.quantity-input[data-id="${itemId}"]`);
            let newQuantity = parseInt(input.value) + change;
            
            if (newQuantity < 1) return;
            
            // The fetch request now points to this same file, cart_logic.php
            fetch('cart_logic.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `action=update&cart_item_id=${itemId}&quantity=${newQuantity}`
            })
            .then(response => response.json())
            .then(data => {
                if(data.success) {
                    window.location.reload();
                } else {
                    alert(data.message || 'Could not update quantity.');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('An error occurred. Please try again.');
            });
        }

        function removeItem(itemId) {
            if (!confirm('Are you sure you want to remove this item?')) return;
            
            const itemElement = document.getElementById(`item-${itemId}`);
            itemElement.style.transition = 'transform 0.3s ease, opacity 0.3s ease';
            itemElement.style.transform = 'translateX(-100%)';
            itemElement.style.opacity = '0';

            setTimeout(() => {
                // The fetch request also points to this same file, cart_logic.php
                 fetch('cart_logic.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: `action=remove&cart_item_id=${itemId}`
                })
                .then(response => response.json())
                .then(data => {
                    if(data.success) {
                        window.location.reload();
                    } else {
                        alert(data.message || 'Could not remove item.');
                        itemElement.style.transform = 'translateX(0)';
                        itemElement.style.opacity = '1';
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('An error occurred. Please try again.');
                    itemElement.style.transform = 'translateX(0)';
                    itemElement.style.opacity = '1';
                });
            }, 300);
        }
    </script>
</body>
</html>