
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


// Step 3: Get CSRF token
$token = $_POST['csrf_token'] ?? '';


// Step 4: Validate CSRF token
if (
    !is_string($token) ||
    empty($_SESSION['csrf_token']) ||
    !hash_equals($_SESSION['csrf_token'], $token)
) {

    http_response_code(403);

    exit("Invalid CSRF token. Please try again.");

}


// Step 5: Get form data
$order_id = $_POST['order_id'] ?? '';
$product_id = $_POST['product_id'] ?? '';
$quantity = $_POST['quantity'] ?? '';


// Step 6: Initialize variables
$safe_error = null;

$http_status = 400;

$transaction_started = false;

$order_stmt = null;
$product_stmt = null;
$insert_stmt = null;
$stock_stmt = null;
$total_stmt = null;
$update_stmt = null;

$product_result = null;
$total_result = null;


// Step 7: Include database connection
include "../config/database.php";


// Step 8: Enable MySQLi exceptions
mysqli_report(
    MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT
);


try {

    // Step 9: Validate Order ID
    if (
        !is_string($order_id) ||
        !ctype_digit($order_id) ||
        (int)$order_id <= 0
    ) {

        $safe_error = "Please select a valid order.";

        throw new Exception("Invalid order ID.");

    }

    $order_id = (int)$order_id;


    // Step 10: Validate Product ID
    if (
        !is_string($product_id) ||
        !ctype_digit($product_id) ||
        (int)$product_id <= 0
    ) {

        $safe_error = "Please select a valid product.";

        throw new Exception("Invalid product ID.");

    }

    $product_id = (int)$product_id;


    // Step 11: Validate Quantity
    if (
        !is_string($quantity) ||
        !ctype_digit($quantity) ||
        (int)$quantity <= 0 ||
        (int)$quantity > 2147483647
    ) {

        $safe_error = "Please enter a valid quantity.";

        throw new Exception("Invalid quantity.");

    }

    $quantity = (int)$quantity;


    // Step 12: Start transaction
    mysqli_begin_transaction($conn);

    $transaction_started = true;


    // Step 13: Check whether order exists and lock row
    $order_stmt = mysqli_prepare(
        $conn,
        "SELECT order_id
         FROM orders
         WHERE order_id = ?
         FOR UPDATE"
    );

    mysqli_stmt_bind_param(
        $order_stmt,
        "i",
        $order_id
    );

    mysqli_stmt_execute($order_stmt);

    mysqli_stmt_store_result($order_stmt);


    if (mysqli_stmt_num_rows($order_stmt) === 0) {

        $safe_error = "Selected order does not exist.";

        $http_status = 404;

        throw new Exception("Order not found.");

    }


    // Step 14: Get product details and lock row
    $product_stmt = mysqli_prepare(
        $conn,
        "SELECT product_name, price, stock_quantity
         FROM products
         WHERE product_id = ?
         FOR UPDATE"
    );

    mysqli_stmt_bind_param(
        $product_stmt,
        "i",
        $product_id
    );

    mysqli_stmt_execute($product_stmt);

    $product_result = mysqli_stmt_get_result($product_stmt);

    $product_data = mysqli_fetch_assoc($product_result);


    if (!$product_data) {

        $safe_error = "Selected product does not exist.";

        $http_status = 404;

        throw new Exception("Product not found.");

    }


    // Step 15: Get product information
    $product_name = $product_data['product_name'];

    // Always use database price, not browser-submitted price
    $unit_price = $product_data['price'];

    $available_stock = (int)$product_data['stock_quantity'];


    // Step 16: Validate available stock
    if (
        $available_stock < 0 ||
        $quantity > $available_stock
    ) {

        $safe_error = "Not enough stock for " .
                      $product_name .
                      ". Available stock: " .
                      $available_stock;

        $http_status = 409;

        throw new Exception("Insufficient product stock.");

    }


    // Step 17: Insert order item
    $insert_stmt = mysqli_prepare(
        $conn,
        "INSERT INTO order_items
         (order_id, product_id, quantity, unit_price)
         VALUES (?, ?, ?, ?)"
    );

    mysqli_stmt_bind_param(
        $insert_stmt,
        "iiis",
        $order_id,
        $product_id,
        $quantity,
        $unit_price
    );

    mysqli_stmt_execute($insert_stmt);


    // Step 18: Reduce product stock
    $stock_stmt = mysqli_prepare(
        $conn,
        "UPDATE products
         SET stock_quantity = stock_quantity - ?
         WHERE product_id = ?
         AND stock_quantity >= ?"
    );

    mysqli_stmt_bind_param(
        $stock_stmt,
        "iii",
        $quantity,
        $product_id,
        $quantity
    );

    mysqli_stmt_execute($stock_stmt);


    if (mysqli_stmt_affected_rows($stock_stmt) !== 1) {

        $safe_error = "Unable to update product stock.";

        $http_status = 409;

        throw new Exception("Stock deduction failed.");

    }


    // Step 19: Calculate updated order total
    $total_stmt = mysqli_prepare(
        $conn,
        "SELECT COALESCE(
                    SUM(quantity * unit_price),
                    0
                ) AS total
         FROM order_items
         WHERE order_id = ?"
    );

    mysqli_stmt_bind_param(
        $total_stmt,
        "i",
        $order_id
    );

    mysqli_stmt_execute($total_stmt);

    $total_result = mysqli_stmt_get_result($total_stmt);

    $total_row = mysqli_fetch_assoc($total_result);

    $total_amount = $total_row['total'];


    // Step 20: Update order total
    $update_stmt = mysqli_prepare(
        $conn,
        "UPDATE orders
         SET total_amount = ?
         WHERE order_id = ?"
    );

    mysqli_stmt_bind_param(
        $update_stmt,
        "si",
        $total_amount,
        $order_id
    );

    mysqli_stmt_execute($update_stmt);


    // Step 21: Commit transaction
    mysqli_commit($conn);

    $transaction_started = false;


    // Step 22: Redirect after success
    header("Location: list.php?success=1");

    exit();


} catch (Throwable $e) {

    // Step 23: Rollback transaction
    if ($transaction_started) {

        try {

            mysqli_rollback($conn);

        } catch (Throwable $rollback_error) {

            error_log(
                "Order item rollback failed: " .
                $rollback_error->getMessage()
            );

        }

        $transaction_started = false;

    }


    // Step 24: Log technical error
    error_log(
        "Order item insert failed: " . $e->getMessage()
    );


    // Step 25: Set HTTP response status
    if ($safe_error === null) {

        $http_status = 500;

        $safe_error = "Unable to add order item. Please try again.";

    }

    http_response_code($http_status);


    // Step 26: Display safe error message
    echo htmlspecialchars(
        $safe_error,
        ENT_QUOTES,
        'UTF-8'
    );


} finally {

    // Step 27: Release result sets
    if ($product_result !== null) {
        mysqli_free_result($product_result);
    }

    if ($total_result !== null) {
        mysqli_free_result($total_result);
    }


    // Step 28: Close prepared statements
    if ($order_stmt !== null) {
        mysqli_stmt_close($order_stmt);
    }

    if ($product_stmt !== null) {
        mysqli_stmt_close($product_stmt);
    }

    if ($insert_stmt !== null) {
        mysqli_stmt_close($insert_stmt);
    }

    if ($stock_stmt !== null) {
        mysqli_stmt_close($stock_stmt);
    }

    if ($total_stmt !== null) {
        mysqli_stmt_close($total_stmt);
    }

    if ($update_stmt !== null) {
        mysqli_stmt_close($update_stmt);
    }

}

?>
