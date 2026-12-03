
<?php

// Step 1: Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}


// Step 2: Enable MySQLi exceptions
mysqli_report(
    MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT
);


// Step 3: Allow POST requests only
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {

    http_response_code(405);

    exit("Invalid request method.");

}


// Step 4: Get Order Item ID and CSRF token
$order_item_id = $_POST['order_item_id'] ?? '';
$token = $_POST['csrf_token'] ?? '';


// Step 5: Validate CSRF token
if (
    !is_string($token) ||
    !isset($_SESSION['csrf_token']) ||
    !is_string($_SESSION['csrf_token']) ||
    !hash_equals($_SESSION['csrf_token'], $token)
) {

    http_response_code(403);

    exit("Invalid CSRF token. Please try again.");

}


// Step 6: Validate Order Item ID
if (
    !is_string($order_item_id) ||
    !ctype_digit($order_item_id) ||
    (int)$order_item_id <= 0
) {

    http_response_code(400);

    exit("Invalid order item ID.");

}

$order_item_id = (int)$order_item_id;


// Step 7: Include database connection
include "../config/database.php";


// Step 8: Initialize variables
$transaction_started = false;

$item_stmt = null;
$stock_stmt = null;
$delete_stmt = null;
$total_stmt = null;
$order_stmt = null;

$result = null;
$total_result = null;

$http_status = 500;

$safe_error = "Unable to delete order item. Please try again.";


try {

    // Step 9: Start transaction
    mysqli_begin_transaction($conn);

    $transaction_started = true;


    // Step 10: Get order item and lock the row
    $item_stmt = mysqli_prepare(
        $conn,
        "SELECT order_id, product_id, quantity
         FROM order_items
         WHERE order_item_id = ?
         FOR UPDATE"
    );

    mysqli_stmt_bind_param(
        $item_stmt,
        "i",
        $order_item_id
    );

    mysqli_stmt_execute($item_stmt);

    $result = mysqli_stmt_get_result($item_stmt);

    $item = mysqli_fetch_assoc($result);

    mysqli_free_result($result);

    $result = null;

    mysqli_stmt_close($item_stmt);

    $item_stmt = null;


    // Step 11: Check whether order item exists
    if (!$item) {

        $http_status = 404;

        throw new Exception("Order item not found.");

    }


    // Step 12: Get item details
    $order_id = (int)$item['order_id'];

    $product_id = (int)$item['product_id'];

    $quantity = (int)$item['quantity'];


    if (
        $order_id <= 0 ||
        $product_id <= 0 ||
        $quantity <= 0 ||
        $quantity > 2147483647
    ) {

        throw new Exception("Invalid order item details.");

    }


    // Step 13: Restore product stock
    // Prevent stock from exceeding signed INT maximum
    $max_stock_before_restore = 2147483647 - $quantity;


    $stock_stmt = mysqli_prepare(
        $conn,
        "UPDATE products
         SET stock_quantity = stock_quantity + ?
         WHERE product_id = ?
         AND stock_quantity >= 0
         AND stock_quantity <= ?"
    );

    mysqli_stmt_bind_param(
        $stock_stmt,
        "iii",
        $quantity,
        $product_id,
        $max_stock_before_restore
    );

    mysqli_stmt_execute($stock_stmt);


    if (mysqli_stmt_affected_rows($stock_stmt) !== 1) {

        throw new Exception("Unable to restore product stock.");

    }

    mysqli_stmt_close($stock_stmt);

    $stock_stmt = null;


    // Step 14: Delete order item
    $delete_stmt = mysqli_prepare(
        $conn,
        "DELETE FROM order_items
         WHERE order_item_id = ?"
    );

    mysqli_stmt_bind_param(
        $delete_stmt,
        "i",
        $order_item_id
    );

    mysqli_stmt_execute($delete_stmt);


    if (mysqli_stmt_affected_rows($delete_stmt) !== 1) {

        throw new Exception("Order item could not be deleted.");

    }

    mysqli_stmt_close($delete_stmt);

    $delete_stmt = null;


    // Step 15: Recalculate order total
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

    $total_data = mysqli_fetch_assoc($total_result);

    $total_amount = $total_data['total'];

    mysqli_free_result($total_result);

    $total_result = null;

    mysqli_stmt_close($total_stmt);

    $total_stmt = null;


    // Step 16: Update order total
    $order_stmt = mysqli_prepare(
        $conn,
        "UPDATE orders
         SET total_amount = ?
         WHERE order_id = ?"
    );

    mysqli_stmt_bind_param(
        $order_stmt,
        "si",
        $total_amount,
        $order_id
    );

    mysqli_stmt_execute($order_stmt);

    mysqli_stmt_close($order_stmt);

    $order_stmt = null;


    // Step 17: Commit transaction
    mysqli_commit($conn);

    $transaction_started = false;


    // Step 18: Redirect after successful deletion
    header("Location: list.php?deleted=1");

    exit();


} catch (Throwable $e) {

    // Step 19: Rollback transaction
    if ($transaction_started) {

        try {

            mysqli_rollback($conn);

        } catch (Throwable $rollback_error) {

            error_log(
                "Order item deletion rollback failed: " .
                $rollback_error->getMessage()
            );

        }

        $transaction_started = false;

    }


    // Step 20: Log technical error
    error_log(
        "Order item deletion failed: " . $e->getMessage()
    );


    // Step 21: Display safe error message
    http_response_code($http_status);

    echo htmlspecialchars(
        $safe_error,
        ENT_QUOTES,
        'UTF-8'
    );


} finally {

    // Step 22: Release remaining result sets
    if ($result !== null) {
        mysqli_free_result($result);
    }

    if ($total_result !== null) {
        mysqli_free_result($total_result);
    }


    // Step 23: Close remaining prepared statements
    $statements = [
        $item_stmt,
        $stock_stmt,
        $delete_stmt,
        $total_stmt,
        $order_stmt
    ];

    foreach ($statements as $statement) {

        if ($statement !== null) {
            mysqli_stmt_close($statement);
        }

    }

}

?>
