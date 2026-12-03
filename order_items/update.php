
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


// Step 3: Validate CSRF token
$token = $_POST['csrf_token'] ?? '';

if (
    !is_string($token) ||
    empty($_SESSION['csrf_token']) ||
    !hash_equals($_SESSION['csrf_token'], $token)
) {

    http_response_code(403);

    exit("Invalid CSRF token. Please try again.");

}


// Step 4: Get form data
$order_item_id = $_POST['order_item_id'] ?? '';
$product_id = $_POST['product_id'] ?? '';
$quantity = $_POST['quantity'] ?? '';
$unit_price = $_POST['unit_price'] ?? '';


// Step 5: Initialize variables
$transaction_started = false;

$http_status = 400;

$safe_error = "Unable to update order item. Please check the details and try again.";

$item_stmt = null;
$product_stmt = null;
$stock_stmt = null;
$restore_stmt = null;
$deduct_stmt = null;
$update_stmt = null;
$total_stmt = null;
$order_stmt = null;

$product_result = null;
$total_result = null;


// Step 6: Include database connection
include "../config/database.php";


// Step 7: Enable MySQLi exceptions
mysqli_report(
    MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT
);


try {

    // Step 8: Validate Order Item ID
    if (
        !is_string($order_item_id) ||
        !ctype_digit($order_item_id) ||
        (int)$order_item_id <= 0
    ) {

        throw new Exception("Invalid order item ID.");

    }

    $order_item_id = (int)$order_item_id;


    // Step 9: Validate Product ID
    if (
        !is_string($product_id) ||
        !ctype_digit($product_id) ||
        (int)$product_id <= 0
    ) {

        throw new Exception("Invalid product ID.");

    }

    $product_id = (int)$product_id;


    // Step 10: Validate Quantity
    if (
        !is_string($quantity) ||
        !ctype_digit($quantity) ||
        (int)$quantity <= 0 ||
        (int)$quantity > 2147483647
    ) {

        throw new Exception("Invalid quantity.");

    }

    $quantity = (int)$quantity;


    // Step 11: Validate Unit Price
    if (
        !is_string($unit_price) ||
        !preg_match(
            '/^(?:0|[1-9][0-9]{0,7})(?:\.[0-9]{1,2})?$/',
            $unit_price
        )
    ) {

        throw new Exception("Invalid unit price.");

    }

    $price_value = (float)$unit_price;

    if (
        !is_finite($price_value) ||
        $price_value < 0.01 ||
        $price_value > 99999999.99
    ) {

        throw new Exception("Invalid unit price.");

    }

    $unit_price = number_format(
        $price_value,
        2,
        '.',
        ''
    );


    // Step 12: Start transaction
    mysqli_begin_transaction($conn);

    $transaction_started = true;


    // Step 13: Get existing order item and lock row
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

    $item_result = mysqli_stmt_get_result($item_stmt);

    $old_item = mysqli_fetch_assoc($item_result);


    if (!$old_item) {

        $http_status = 404;

        throw new Exception("Order item not found.");

    }


    // Step 14: Get existing values
    $order_id = (int)$old_item['order_id'];

    $old_product_id = (int)$old_item['product_id'];

    $old_quantity = (int)$old_item['quantity'];


    if (
        $order_id <= 0 ||
        $old_product_id <= 0 ||
        $old_quantity <= 0
    ) {

        throw new Exception("Invalid existing order item.");

    }


    // Step 15: Lock products in consistent ID order
    $product_ids = array_unique([
        $old_product_id,
        $product_id
    ]);

    sort($product_ids, SORT_NUMERIC);

    $locked_products = [];


    foreach ($product_ids as $pid) {

        $product_stmt = mysqli_prepare(
            $conn,
            "SELECT product_id, stock_quantity
             FROM products
             WHERE product_id = ?
             FOR UPDATE"
        );

        mysqli_stmt_bind_param(
            $product_stmt,
            "i",
            $pid
        );

        mysqli_stmt_execute($product_stmt);

        $product_result = mysqli_stmt_get_result($product_stmt);

        $product_data = mysqli_fetch_assoc($product_result);


        if (!$product_data) {

            $http_status = 404;

            throw new Exception("Product not found.");

        }


        $locked_products[$pid] = (int)$product_data['stock_quantity'];

        mysqli_stmt_close($product_stmt);

        $product_stmt = null;

    }


    // Step 16: Adjust product stock
    if ($old_product_id === $product_id) {

        // Same product: restore old quantity first
        $available_stock = $locked_products[$product_id];


        if (
            $available_stock < 0 ||
            $available_stock > 2147483647 - $old_quantity
        ) {

            throw new Exception("Stock limit exceeded.");

        }


        $stock_after_restore = $available_stock + $old_quantity;


        // Check whether updated quantity is available
        if ($quantity > $stock_after_restore) {

            $http_status = 409;

            throw new Exception("Insufficient stock.");

        }


        $new_stock = $stock_after_restore - $quantity;


        // Update product stock
        $stock_stmt = mysqli_prepare(
            $conn,
            "UPDATE products
             SET stock_quantity = ?
             WHERE product_id = ?"
        );

        mysqli_stmt_bind_param(
            $stock_stmt,
            "ii",
            $new_stock,
            $product_id
        );

        mysqli_stmt_execute($stock_stmt);


    } else {

        // Different product: restore old product stock
        $old_stock = $locked_products[$old_product_id];


        if (
            $old_stock < 0 ||
            $old_stock > 2147483647 - $old_quantity
        ) {

            throw new Exception("Unable to restore old product stock.");

        }


        $new_old_stock = $old_stock + $old_quantity;


        // Restore old product stock
        $restore_stmt = mysqli_prepare(
            $conn,
            "UPDATE products
             SET stock_quantity = ?
             WHERE product_id = ?"
        );

        mysqli_stmt_bind_param(
            $restore_stmt,
            "ii",
            $new_old_stock,
            $old_product_id
        );

        mysqli_stmt_execute($restore_stmt);


        // Get new product stock
        $new_product_stock = $locked_products[$product_id];


        if (
            $new_product_stock < 0 ||
            $quantity > $new_product_stock
        ) {

            $http_status = 409;

            throw new Exception("Insufficient stock for selected product.");

        }


        $remaining_stock = $new_product_stock - $quantity;


        // Deduct new product stock
        $deduct_stmt = mysqli_prepare(
            $conn,
            "UPDATE products
             SET stock_quantity = ?
             WHERE product_id = ?"
        );

        mysqli_stmt_bind_param(
            $deduct_stmt,
            "ii",
            $remaining_stock,
            $product_id
        );

        mysqli_stmt_execute($deduct_stmt);

    }


    // Step 17: Update order item
    $update_stmt = mysqli_prepare(
        $conn,
        "UPDATE order_items
         SET product_id = ?,
             quantity = ?,
             unit_price = ?
         WHERE order_item_id = ?"
    );

    mysqli_stmt_bind_param(
        $update_stmt,
        "iisi",
        $product_id,
        $quantity,
        $unit_price,
        $order_item_id
    );

    mysqli_stmt_execute($update_stmt);


    // Step 18: Recalculate order total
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


    // Step 19: Update order total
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


    // Step 20: Commit transaction
    mysqli_commit($conn);

    $transaction_started = false;


    // Step 21: Redirect after successful update
    header("Location: list.php?updated=1");

    exit();


} catch (Throwable $e) {

    // Step 22: Rollback transaction
    if ($transaction_started) {

        try {

            mysqli_rollback($conn);

        } catch (Throwable $rollback_error) {

            error_log(
                "Order item update rollback failed: " .
                $rollback_error->getMessage()
            );

        }

        $transaction_started = false;

    }


    // Step 23: Log technical error
    error_log(
        "Order item update failed: " . $e->getMessage()
    );


    // Step 24: Set safe response
    http_response_code($http_status);

    echo htmlspecialchars(
        $safe_error,
        ENT_QUOTES,
        'UTF-8'
    );


} finally {

    // Step 25: Release result sets
    if ($product_result !== null) {
        mysqli_free_result($product_result);
    }

    if ($total_result !== null) {
        mysqli_free_result($total_result);
    }


    // Step 26: Close prepared statements
    $statements = [
        $item_stmt,
        $product_stmt,
        $stock_stmt,
        $restore_stmt,
        $deduct_stmt,
        $update_stmt,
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
