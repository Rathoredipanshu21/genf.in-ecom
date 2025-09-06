<?php
session_start();
include 'config/db.php';

// Set the content type to JSON to ensure clean responses
header('Content-Type: application/json');

// Initialize cart if it doesn't exist
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// Function to generate a unique ID for each cart item
function getCartItemID($variant_id, $color, $size) {
    return md5($variant_id . $color . $size);
}

// --- HANDLE AJAX REQUESTS ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];

    try {
        // Add item to cart
        if ($action === 'add') {
            if (!isset($_POST['variant_id']) || !isset($_POST['quantity']) || !isset($_POST['product_id'])) {
                 echo json_encode(['success' => false, 'message' => 'Missing product data.']);
                 exit;
            }
            $product_id = intval($_POST['product_id']);
            $variant_id = intval($_POST['variant_id']);
            $quantity = intval($_POST['quantity']);
            
            // Fetch variant details to ensure data integrity
            $stmt = $conn->prepare("SELECT p.product_name, v.color, v.size, v.price, v.stock_quantity, 
                                   (SELECT image_url FROM product_images WHERE variant_id = v.variant_id ORDER BY is_primary DESC LIMIT 1) as image 
                                   FROM product_variants v 
                                   JOIN products p ON v.product_id = p.product_id
                                   WHERE v.variant_id = ?");
            $stmt->bind_param("i", $variant_id);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($item_details = $result->fetch_assoc()) {
                if ($quantity > $item_details['stock_quantity']) {
                    echo json_encode(['success' => false, 'message' => 'Not enough stock available.']);
                    exit;
                }

                $cart_item_id = getCartItemID($variant_id, $item_details['color'], $item_details['size']);

                if (isset($_SESSION['cart'][$cart_item_id])) {
                    // Check if adding the new quantity exceeds stock
                    $new_quantity = $_SESSION['cart'][$cart_item_id]['quantity'] + $quantity;
                    if ($new_quantity > $item_details['stock_quantity']) {
                        echo json_encode(['success' => false, 'message' => 'Cannot add more. Not enough stock available.']);
                        exit;
                    }
                    $_SESSION['cart'][$cart_item_id]['quantity'] = $new_quantity;
                } else {
                    $_SESSION['cart'][$cart_item_id] = [
                        'variant_id' => $variant_id,
                        'product_id' => $product_id,
                        'name' => $item_details['product_name'],
                        'color' => $item_details['color'],
                        'size' => $item_details['size'],
                        'price' => $item_details['price'],
                        'quantity' => $quantity,
                        'image' => $item_details['image'],
                        'stock' => $item_details['stock_quantity']
                    ];
                }
                echo json_encode(['success' => true, 'message' => 'Item added to cart!', 'cart_count' => count($_SESSION['cart'])]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Product variant not found.']);
            }
            $stmt->close();
        }

        // Update item quantity
        if ($action === 'update') {
            $cart_item_id = $_POST['cart_item_id'];
            $quantity = intval($_POST['quantity']);
            if (isset($_SESSION['cart'][$cart_item_id])) {
                if ($quantity > 0 && $quantity <= $_SESSION['cart'][$cart_item_id]['stock']) {
                    $_SESSION['cart'][$cart_item_id]['quantity'] = $quantity;
                    echo json_encode(['success' => true]);
                } else {
                    echo json_encode(['success' => false, 'message' => 'Invalid quantity or not enough stock.']);
                }
            }
        }

        // Remove item from cart
        if ($action === 'remove') {
            $cart_item_id = $_POST['cart_item_id'];
            if (isset($_SESSION['cart'][$cart_item_id])) {
                unset($_SESSION['cart'][$cart_item_id]);
                echo json_encode(['success' => true, 'cart_count' => count($_SESSION['cart'])]);
            }
        }

    } catch (Exception $e) {
        // Catch any database or other errors and return a clean JSON error message
        echo json_encode(['success' => false, 'message' => 'A server error occurred. Please try again later.']);
    }

    $conn->close();
    exit; // Stop further script execution after handling AJAX
}

// If the script is accessed directly without a POST action, do nothing.
// This prevents accidental output.
?>