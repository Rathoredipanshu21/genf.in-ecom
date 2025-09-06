<?php
session_start();
include 'config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_SESSION['cart'])) {
    header('Location: index.php');
    exit;
}

$conn->begin_transaction();

try {
    // Sanitize and retrieve customer data from POST
    $customer_name = $conn->real_escape_string($_POST['customer_name']);
    $customer_email = $conn->real_escape_string($_POST['customer_email']);
    $customer_phone = $conn->real_escape_string($_POST['customer_phone']);
    $shipping_address = $conn->real_escape_string($_POST['shipping_address']);
    $payment_method = $conn->real_escape_string($_POST['payment_method']);

    // Calculate total amount from session cart to prevent manipulation
    $cart_items = $_SESSION['cart'];
    $total_amount = 0;
    foreach ($cart_items as $item) {
        $total_amount += $item['price'] * $item['quantity'];
    }
    $total_amount += 50; // Add shipping fee

    // Insert into `orders` table
    $stmt_order = $conn->prepare("INSERT INTO orders (customer_name, customer_email, customer_phone, shipping_address, total_amount, payment_method) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt_order->bind_param("ssssds", $customer_name, $customer_email, $customer_phone, $shipping_address, $total_amount, $payment_method);
    $stmt_order->execute();
    $order_id = $conn->insert_id;
    $stmt_order->close();

    // Insert into `order_items` table
    $stmt_items = $conn->prepare("INSERT INTO order_items (order_id, variant_id, product_name, color, size, quantity, price) VALUES (?, ?, ?, ?, ?, ?, ?)");
    foreach ($cart_items as $item) {
        $stmt_items->bind_param("iissssd", $order_id, $item['variant_id'], $item['name'], $item['color'], $item['size'], $item['quantity'], $item['price']);
        $stmt_items->execute();
    }
    $stmt_items->close();

    // Commit the transaction
    $conn->commit();

    // Clear the cart and redirect to a success page
    unset($_SESSION['cart']);
    $_SESSION['last_order_id'] = $order_id; // Store order ID for the confirmation page
    header('Location: order_confirmation.php');
    exit;

} catch (Exception $e) {
    $conn->rollback();
    // In a real application, you would log this error
    // For now, redirect to an error page or show a generic message
    die("There was an error processing your order. Please try again. Error: " . $e->getMessage());
} finally {
    $conn->close();
}
?>
