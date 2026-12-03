
<?php

// Step 1: Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}


// Step 2: Allow POST requests only
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit("Invalid request method.");
}


// Step 3: Get product ID and CSRF token
$id = $_POST['product_id'] ?? '';
$token = $_POST['csrf_token'] ?? '';


// Step 4: Validate CSRF token
if (
    empty($_SESSION['csrf_token']) ||
    !is_string($token) ||
    !hash_equals($_SESSION['csrf_token'], $token)
) {
    http_response_code(403);
    exit("Invalid CSRF token. Please try again.");
}


// Step 5: Validate product ID
if (!ctype_digit((string)$id) || (int)$id <= 0) {
    exit("Invalid product ID.");
}

$id = (int)$id;


// Step 6: Include database connection
include "../config/database.php";


// Step 7: Initialize transaction and statements
$transaction_started = false;

$product_stmt = null;
$item_stmt = null;
$delete_stmt = null;


try {

    // Step 8: Start database transaction
    mysqli_begin_transaction($conn);
    $transaction_started = true;


    // Step 9: Check whether product exists and lock its row
    $product_stmt = mysqli_prepare(
        $conn,
        "SELECT product_id
         FROM products
         WHERE product_id = ?
         FOR UPDATE"
    );

    mysqli_stmt_bind_param($product_stmt, "i", $id);
    mysqli_stmt_execute($product_stmt);

    mysqli_stmt_store_result($product_stmt);


    if (mysqli_stmt_num_rows($product_stmt) === 0) {
        throw new Exception("Product not found.");
    }


    // Step 10: Check whether product is used in order items
    $item_stmt = mysqli_prepare(
        $conn,
        "SELECT order_item_id
         FROM order_items
         WHERE product_id = ?
         LIMIT 1"
    );

    mysqli_stmt_bind_param($item_stmt, "i", $id);
    mysqli_stmt_execute($item_stmt);

    mysqli_stmt_store_result($item_stmt);


    if (mysqli_stmt_num_rows($item_stmt) > 0) {

        throw new Exception(
            "This product cannot be deleted because it is used in existing order items."
        );

    }


    // Step 11: Delete product using prepared statement
    $delete_stmt = mysqli_prepare(
        $conn,
        "DELETE FROM products
         WHERE product_id = ?"
    );

    mysqli_stmt_bind_param($delete_stmt, "i", $id);
    mysqli_stmt_execute($delete_stmt);


    // Step 12: Commit transaction
    mysqli_commit($conn);
    $transaction_started = false;


    // Step 13: Redirect after successful deletion
    header("Location: list.php?deleted=1");
    exit();


} catch (mysqli_sql_exception $e) {

    // Step 14: Rollback transaction
    if ($transaction_started) {
        mysqli_rollback($conn);
        $transaction_started = false;
    }


    // Step 15: Handle foreign key error
    if ((int)$e->getCode() === 1451) {

        http_response_code(409);

        echo "Cannot delete this product because it is associated with existing order records.";

    } else {

        error_log(
            "Product deletion database error: " . $e->getMessage()
        );

        http_response_code(500);

        echo "Unable to delete product due to a database error. Please try again.";

    }


} catch (Exception $e) {

    // Step 16: Rollback transaction
    if ($transaction_started) {
        mysqli_rollback($conn);
        $transaction_started = false;
    }


    // Display safe application message
    echo htmlspecialchars(
        $e->getMessage(),
        ENT_QUOTES,
        'UTF-8'
    );


} finally {

    // Step 17: Close prepared statements
    if ($product_stmt !== null) {
        mysqli_stmt_close($product_stmt);
    }

    if ($item_stmt !== null) {
        mysqli_stmt_close($item_stmt);
    }

    if ($delete_stmt !== null) {
        mysqli_stmt_close($delete_stmt);
    }

}

?>


