<?php
session_start();
// Redirect if the user hasn't just placed an order
if (!isset($_SESSION['last_order_id'])) {
    header('Location: index.php');
    exit;
}
$last_order_id = $_SESSION['last_order_id'];
unset($_SESSION['last_order_id']); // Unset to prevent revisiting this page
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Successful!</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style> body { font-family: 'Inter', sans-serif; } </style>
</head>
<body class="bg-gray-100 flex items-center justify-center h-screen">

    <div class="text-center bg-white p-12 rounded-2xl shadow-xl max-w-lg mx-auto">
        <div class="w-24 h-24 bg-green-100 rounded-full flex items-center justify-center mx-auto mb-6">
            <i class="fas fa-check-circle text-6xl text-green-500"></i>
        </div>
        <h1 class="text-4xl font-extrabold text-gray-900 mb-3">Thank You!</h1>
        <p class="text-2xl font-semibold text-gray-700">Your order has been placed successfully.</p>
        <p class="text-gray-500 mt-4 mb-8">Your order ID is <strong class="text-gray-800">#<?php echo htmlspecialchars($last_order_id); ?></strong>. We will contact you shortly with delivery details.</p>
        <a href="index.php" class="bg-indigo-600 text-white font-bold py-3 px-8 rounded-lg shadow-lg hover:bg-indigo-700 transition">
            <i class="fas fa-shopping-bag mr-2"></i> Continue Shopping
        </a>
    </div>

</body>
</html>
