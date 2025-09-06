<?php
session_start();

// Redirect to cart if it's empty
if (empty($_SESSION['cart'])) {
    header('Location: cart.php');
    exit;
}

// Sample cart data for demonstration if session is not set. 
// You can remove this block in your actual project.
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [
        'item1' => [
            'name' => 'Premium Wireless Headphones',
            'price' => 7999,
            'quantity' => 1,
            'image' => 'uploads/sample_headphone.jpg' // Example path
        ],
        'item2' => [
            'name' => 'Smart Fitness Tracker',
            'price' => 3499,
            'quantity' => 2,
            'image' => 'uploads/sample_watch.jpg' // Example path
        ]
    ];
}


$cart_items = $_SESSION['cart'];
$subtotal = 0;
foreach ($cart_items as $item) {
    $subtotal += $item['price'] * $item['quantity'];
}
$shipping_fee = $subtotal > 0 ? 50 : 0;
$total = $subtotal + $shipping_fee;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Secure Checkout</title>
    
    <script src="https://cdn.tailwindcss.com"></script>
    
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    
    <style>
        body {
            background-color: #f8fafc; /* Lighter gray */
            font-family: 'Inter', sans-serif;
        }
        /* Custom scrollbar for order summary */
        .custom-scrollbar::-webkit-scrollbar {
            width: 6px;
        }
        .custom-scrollbar::-webkit-scrollbar-track {
            background: #f1f1f1;
        }
        .custom-scrollbar::-webkit-scrollbar-thumb {
            background: #d1d5db;
            border-radius: 10px;
        }
        .custom-scrollbar::-webkit-scrollbar-thumb:hover {
            background: #9ca3af;
        }
    </style>
</head>
<body class="text-gray-800">

<div class="container mx-auto max-w-7xl p-4 sm:p-6 lg:p-8" x-data="{ isModalOpen: false }">
    
    <form action="place_order.php" method="POST">
        <div class="flex flex-col items-center mb-8">
            <h1 class="text-4xl md:text-5xl font-extrabold text-gray-900 tracking-tight">Secure Checkout</h1>
            <p class="mt-2 text-lg text-gray-500">Complete your purchase in just a few steps.</p>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-5 gap-8 lg:gap-12">

            <div class="lg:col-span-3 space-y-8">
                
                <div class="bg-white p-6 rounded-2xl shadow-lg">
                    <div class="flex justify-between items-center">
                        <div>
                            <h2 class="text-xl font-bold text-gray-900">1. Shipping Address</h2>
                            <p class="text-sm text-gray-500 mt-1">Where should we send your order?</p>
                        </div>
                        <button @click="isModalOpen = true" type="button" class="text-sm font-semibold text-indigo-600 hover:text-indigo-800 transition">
                            <i class="fas fa-plus-circle mr-1"></i> Add Address
                        </button>
                    </div>
                </div>

                <div class="bg-white p-6 rounded-2xl shadow-lg">
                    <h2 class="text-xl font-bold text-gray-900 mb-1">2. Payment Method</h2>
                    <p class="text-sm text-gray-500 mb-4">Choose how you'd like to pay.</p>
                    <div class="mt-4 p-4 border-2 border-indigo-500 rounded-lg bg-indigo-50 flex items-center">
                         <input type="radio" id="cod" name="payment_method" value="Cash on Delivery" class="h-4 w-4 text-indigo-600 border-gray-300 focus:ring-indigo-500" checked>
                         <label for="cod" class="ml-3 block text-sm font-bold text-gray-800">
                           <i class="fas fa-money-bill-wave mr-2 text-indigo-600"></i> Cash on Delivery
                         </label>
                    </div>
                </div>
            </div>

            <div class="lg:col-span-2">
                 <div class="bg-white p-6 rounded-2xl shadow-lg sticky top-8">
                    <h2 class="text-2xl font-bold border-b border-gray-200 pb-4 mb-4">Order Summary</h2>
                     <div class="space-y-4 max-h-80 overflow-y-auto pr-2 custom-scrollbar">
                        <?php foreach ($cart_items as $item): ?>
                            <div class="flex items-start gap-4 py-3">
                                <div class="w-20 h-20 bg-gray-100 rounded-lg overflow-hidden flex-shrink-0">
                                    <img src="admin/<?php echo htmlspecialchars($item['image']); ?>" alt="<?php echo htmlspecialchars($item['name']); ?>" class="w-full h-full object-cover">
                                </div>
                                <div class="flex-1">
                                    <p class="font-bold text-md leading-tight"><?php echo htmlspecialchars($item['name']); ?></p>
                                    <p class="text-sm text-gray-500">Qty: <?php echo $item['quantity']; ?></p>
                                </div>
                                <p class="font-semibold text-md">₹<?php echo number_format($item['price'] * $item['quantity']); ?></p>
                            </div>
                        <?php endforeach; ?>
                     </div>
                    <div class="border-t border-gray-200 mt-4 pt-4 space-y-3">
                        <div class="flex justify-between text-gray-600">
                            <span>Subtotal</span>
                            <span class="font-medium">₹<?php echo number_format($subtotal); ?></span>
                        </div>
                        <div class="flex justify-between text-gray-600">
                            <span>Shipping</span>
                            <span class="font-medium">₹<?php echo number_format($shipping_fee); ?></span>
                        </div>
                        <div class="border-t border-dashed my-4"></div>
                        <div class="flex justify-between text-xl font-bold text-gray-900">
                            <span>Total</span>
                            <span>₹<?php echo number_format($total); ?></span>
                        </div>
                    </div>
                     <button type="submit" class="w-full mt-6 bg-indigo-600 text-white font-bold py-4 px-5 rounded-xl shadow-lg hover:bg-indigo-700 transition-transform transform hover:scale-105 flex items-center justify-center gap-3 text-lg">
                        <i class="fas fa-lock"></i> Place Order
                    </button>
                </div>
            </div>
        </div>

        <div x-show="isModalOpen" 
             x-transition:enter="transition ease-out duration-300"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="transition ease-in duration-200"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             class="fixed inset-0 z-50 flex items-center justify-center bg-black bg-opacity-60 p-4"
             @keydown.escape.window="isModalOpen = false"
             style="display: none;">

            <div @click.away="isModalOpen = false" class="bg-white w-full max-w-lg p-8 rounded-2xl shadow-2xl relative"
                 x-show="isModalOpen"
                 x-transition:enter="transition ease-out duration-300"
                 x-transition:enter-start="opacity-0 transform scale-95"
                 x-transition:enter-end="opacity-100 transform scale-100"
                 x-transition:leave="transition ease-in duration-200"
                 x-transition:leave-start="opacity-100 transform scale-100"
                 x-transition:leave-end="opacity-0 transform scale-95">

                <button @click="isModalOpen = false" type="button" class="absolute top-4 right-4 text-gray-400 hover:text-gray-600">
                    <i class="fas fa-times fa-lg"></i>
                </button>

                <h2 class="text-2xl font-bold mb-6">Shipping Information</h2>
                <div class="space-y-5">
                    <div>
                        <label for="customer_name" class="block text-sm font-medium text-gray-700">Full Name</label>
                        <input type="text" name="customer_name" id="customer_name" class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" required>
                    </div>
                    <div>
                        <label for="customer_email" class="block text-sm font-medium text-gray-700">Email Address</label>
                        <input type="email" name="customer_email" id="customer_email" class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" required>
                    </div>
                    <div>
                        <label for="customer_phone" class="block text-sm font-medium text-gray-700">Phone Number</label>
                        <input type="tel" name="customer_phone" id="customer_phone" class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" required>
                    </div>
                    <div>
                        <label for="shipping_address" class="block text-sm font-medium text-gray-700">Shipping Address</label>
                        <textarea name="shipping_address" id="shipping_address" rows="4" class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" required></textarea>
                    </div>
                    <button @click="isModalOpen = false" type="button" class="w-full mt-4 bg-indigo-600 text-white font-bold py-3 px-6 rounded-lg hover:bg-indigo-700 transition">
                        Save Address
                    </button>
                </div>
            </div>
        </div>
    </form>
</div>

</body>
</html>