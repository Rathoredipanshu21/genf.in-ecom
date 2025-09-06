<?php

include '../config/db.php'; 


$orders_sql = "SELECT `order_id`, `customer_name`, `customer_email`, `customer_phone`, `shipping_address`, `total_amount`, `payment_method`, `order_status`, `order_date` FROM `orders` ORDER BY `order_date` DESC";
$orders_result = $conn->query($orders_sql);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Manage Orders</title>
    
    <script src="https://cdn.tailwindcss.com"></script>
    
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
    
    <script src="https://unpkg.com/lucide@latest"></script>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

    <style>
        body {
            font-family: 'Inter', sans-serif;
            background-color: #f3f4f6; 
        }
    </style>
</head>
<body class="antialiased text-gray-800">

    <div class="container mx-auto px-4 sm:px-6 lg:px-8 py-12">
        <header class="mb-10 text-center">
            <h1 class="text-4xl font-bold text-gray-900 flex items-center justify-center gap-3">
                <svg xmlns="http://www.w3.org/2000/svg" width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-shopping-cart"><circle cx="8" cy="21" r="1"/><circle cx="19" cy="21" r="1"/><path d="M2.05 2.05h2l2.66 12.42a2 2 0 0 0 2 1.58h9.78a2 2 0 0 0 1.95-1.57l1.65-7.43H5.12"/></svg>
                Orders Management
            </h1>
            <p class="mt-2 text-lg text-gray-600">View and manage customer orders.</p>
        </header>

        <main class="space-y-8">
            <?php if ($orders_result && $orders_result->num_rows > 0): ?>
                <?php while($order = $orders_result->fetch_assoc()): ?>
                    <?php
                        $status_colors = [
                            'Pending' => 'bg-yellow-100 text-yellow-800 border-yellow-300',
                            'Shipped' => 'bg-blue-100 text-blue-800 border-blue-300',
                            'Delivered' => 'bg-green-100 text-green-800 border-green-300',
                            'Cancelled' => 'bg-red-100 text-red-800 border-red-300',
                        ];
                        $status_color = $status_colors[$order['order_status']] ?? 'bg-gray-100 text-gray-800 border-gray-300';
                    ?>
                    <div class="bg-white rounded-xl shadow-lg overflow-hidden transition-transform duration-300 hover:scale-[1.02] hover:shadow-2xl" data-aos="fade-up">
                        <div class="p-6">
                            <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 mb-6 pb-6 border-b border-gray-200">
                                <div>
                                    <h2 class="text-2xl font-bold text-gray-900">Order #<?php echo htmlspecialchars($order['order_id']); ?></h2>
                                    <p class="text-sm text-gray-500 mt-1">
                                        Date: <?php echo date("F j, Y, g:i a", strtotime($order['order_date'])); ?>
                                    </p>
                                </div>
                                <div class="flex items-center gap-4">
                                    <span class="font-medium text-lg text-gray-700">Total: $<?php echo number_format($order['total_amount'], 2); ?></span>
                                    <span class="text-sm font-semibold px-3 py-1 rounded-full border <?php echo $status_color; ?>">
                                        <?php echo htmlspecialchars($order['order_status']); ?>
                                    </span>
                                </div>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-3 gap-8 mb-6">
                                <div class="space-y-4">
                                    <h3 class="font-semibold text-lg text-gray-800 flex items-center gap-2">
                                        <i data-lucide="user-circle"></i> Customer Details
                                    </h3>
                                    <p class="flex items-center gap-3 text-gray-600"><i data-lucide="user" class="w-4 h-4 text-gray-400"></i> <?php echo htmlspecialchars($order['customer_name']); ?></p>
                                    <p class="flex items-center gap-3 text-gray-600"><i data-lucide="mail" class="w-4 h-4 text-gray-400"></i> <?php echo htmlspecialchars($order['customer_email']); ?></p>
                                    <p class="flex items-center gap-3 text-gray-600"><i data-lucide="phone" class="w-4 h-4 text-gray-400"></i> <?php echo htmlspecialchars($order['customer_phone']); ?></p>
                                </div>
                                <div class="space-y-4">
                                     <h3 class="font-semibold text-lg text-gray-800 flex items-center gap-2">
                                        <i data-lucide="truck"></i> Shipping Address
                                    </h3>
                                    <p class="flex items-start gap-3 text-gray-600"><i data-lucide="map-pin" class="w-4 h-4 mt-1 text-gray-400 flex-shrink-0"></i> <span><?php echo nl2br(htmlspecialchars($order['shipping_address'])); ?></span></p>
                                </div>
                                <div class="space-y-4">
                                     <h3 class="font-semibold text-lg text-gray-800 flex items-center gap-2">
                                        <i data-lucide="credit-card"></i> Payment Method
                                    </h3>
                                    <p class="flex items-center gap-3 text-gray-600"><i data-lucide="dollar-sign" class="w-4 h-4 text-gray-400"></i> <?php echo htmlspecialchars($order['payment_method']); ?></p>
                                </div>
                            </div>

                            <div>
                                <h3 class="font-semibold text-lg text-gray-800 mb-4">Ordered Items</h3>
                                <div class="overflow-x-auto rounded-lg border border-gray-200">
                                    <table class="min-w-full divide-y divide-gray-200">
                                        <thead class="bg-gray-50">
                                            <tr>
                                                <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Product</th>
                                                <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Color</th>
                                                <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Size</th>
                                                <th scope="col" class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">Quantity</th>
                                                <th scope="col" class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Price</th>
                                            </tr>
                                        </thead>
                                        <tbody class="bg-white divide-y divide-gray-200">
                                            <?php
                                            $order_id = $order['order_id'];
                                            $stmt = $conn->prepare("SELECT `product_name`, `color`, `size`, `quantity`, `price` FROM `order_items` WHERE `order_id` = ?");
                                            $stmt->bind_param("i", $order_id);
                                            $stmt->execute();
                                            $items_result = $stmt->get_result();

                                            if ($items_result->num_rows > 0):
                                                while($item = $items_result->fetch_assoc()):
                                            ?>
                                            <tr>
                                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900"><?php echo htmlspecialchars($item['product_name']); ?></td>
                                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?php echo htmlspecialchars($item['color']); ?></td>
                                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?php echo htmlspecialchars($item['size']); ?></td>
                                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 text-center"><?php echo htmlspecialchars($item['quantity']); ?></td>
                                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 text-right">$<?php echo number_format($item['price'], 2); ?></td>
                                            </tr>
                                            <?php
                                                endwhile;
                                            else:
                                            ?>
                                                <tr><td colspan="5" class="text-center py-4 text-gray-500">No items found for this order.</td></tr>
                                            <?php
                                            endif;
                                            $stmt->close();
                                            ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="text-center bg-white p-12 rounded-lg shadow-md">
                     <i data-lucide="inbox" class="mx-auto h-16 w-16 text-gray-400"></i>
                    <h3 class="mt-4 text-lg font-medium text-gray-900">No Orders Found</h3>
                    <p class="mt-1 text-sm text-gray-500">There are currently no orders to display.</p>
                </div>
            <?php endif; ?>
            <?php $conn->close(); ?>
        </main>
    </div>

    <script>
        AOS.init({
            duration: 800,
            once: true,
        });

        lucide.createIcons();
    </script>
</body>
</html>
