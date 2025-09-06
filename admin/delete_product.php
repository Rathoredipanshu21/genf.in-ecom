<?php
header('Content-Type: application/json');
include '../config/db.php';

$response = ['success' => false, 'error' => 'Invalid request.'];
$productId = isset($_POST['product_id']) ? (int)$_POST['product_id'] : 0;

if ($productId > 0) {
    $conn->begin_transaction();
    try {
        // 1. Find all image files associated with this product to delete them
        $imageQuery = "
            SELECT pi.image_url 
            FROM product_images pi
            JOIN product_variants pv ON pi.variant_id = pv.variant_id
            WHERE pv.product_id = ?
        ";
        $stmt_img = $conn->prepare($imageQuery);
        $stmt_img->bind_param("i", $productId);
        $stmt_img->execute();
        $result_img = $stmt_img->get_result();

        // 2. Delete the files from the 'uploads' folder
        while ($row = $result_img->fetch_assoc()) {
            if (file_exists($row['image_url'])) {
                unlink($row['image_url']);
            }
        }
        $stmt_img->close();

        // 3. Delete the product record from the database.
        // ON DELETE CASCADE in the database schema will handle deleting variants and images records.
        $stmt_delete = $conn->prepare("DELETE FROM products WHERE product_id = ?");
        $stmt_delete->bind_param("i", $productId);
        
        if ($stmt_delete->execute()) {
            $conn->commit();
            $response = ['success' => true];
        } else {
            throw new Exception("Failed to delete product from database.");
        }
        $stmt_delete->close();

    } catch (Exception $e) {
        $conn->rollback();
        $response = ['success' => false, 'error' => $e->getMessage()];
    }
}

echo json_encode($response);
$conn->close();
?>
