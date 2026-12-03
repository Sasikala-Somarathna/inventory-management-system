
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


// Step 3: Get Order ID and CSRF token
$id = $_POST['order_id'] ?? '';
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


// Step 5: Validate Order ID
if (
    !is_string($id) ||
    !ctype_digit($id) ||
    (int)$id <= 0
) {

    http_response_code(400);

    exit("Invalid order ID.");

}

$id = (int)$id;


// Step 6: Include database connection
include "../config/database.php";


// Step 7: Enable MySQLi exceptions
mysqli_report(
    MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT
);


// Step 8: Initialize transaction and statements
$transaction_started = false;

$order_stmt = null;
$items_stmt = null;
$stock_stmt = null;
$delete_items_stmt = null;
$delete_order_stmt = null;

$items_result = null;


try {

    // Step 9: Start transaction
    mysqli_begin_transaction($conn);

    $transaction_started = true;


    // Step 10: Check whether order exists and lock it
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
        $id
    );

    mysqli_stmt_execute($order_stmt);

    mysqli_stmt_store_result($order_stmt);


    if (mysqli_stmt_num_rows($order_stmt) !== 1) {

        http_response_code(404);

        throw new Exception("Order not found.");

    }


    // Step 11: Retrieve order items and lock rows
    $items_stmt = mysqli_prepare(
        $conn,
        "SELECT product_id, quantity
         FROM order_items
         WHERE order_id = ?
         ORDER BY product_id ASC, order_item_id ASC
         FOR UPDATE"
    );

    mysqli_stmt_bind_param(
        $items_stmt,
        "i",
        $id
    );

    mysqli_stmt_execute($items_stmt);

    $items_result = mysqli_stmt_get_result($items_stmt);


    // Step 12: Prepare stock restoration query
    $stock_stmt = mysqli_prepare(
        $conn,
        "UPDATE products
         SET stock_quantity = stock_quantity + ?
         WHERE product_id = ?
         AND stock_quantity >= 0
         AND stock_quantity <= ?"
    );


    // Step 13: Restore stock for each order item
    while ($item = mysqli_fetch_assoc($items_result)) {

        $quantity = (int)$item['quantity'];

        $product_id = (int)$item['product_id'];


        if (
            $quantity <= 0 ||
            $product_id <= 0 ||
            $quantity > 2147483647
        ) {

            throw new Exception("Invalid order item data.");

        }


        $max_stock_before_restore = 2147483647 - $quantity;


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

    }


    // Step 14: Delete order items
    $delete_items_stmt = mysqli_prepare(
        $conn,
        "DELETE FROM order_items
         WHERE order_id = ?"
    );

    mysqli_stmt_bind_param(
        $delete_items_stmt,
        "i",
        $id
    );

    mysqli_stmt_execute($delete_items_stmt);


    // Step 15: Delete order
    $delete_order_stmt = mysqli_prepare(
        $conn,
        "DELETE FROM orders
         WHERE order_id = ?"
    );

    mysqli_stmt_bind_param(
        $delete_order_stmt,
        "i",
        $id
    );

    mysqli_stmt_execute($delete_order_stmt);


    if (mysqli_stmt_affected_rows($delete_order_stmt) !== 1) {

        throw new Exception("Order could not be deleted.");

    }


    // Step 16: Commit transaction
    mysqli_commit($conn);

    $transaction_started = false;


    // Step 17: Redirect after successful deletion
    header("Location: list.php?deleted=1");

    exit();


} catch (mysqli_sql_exception $e) {

    // Step 18: Rollback transaction
    if ($transaction_started) {

        try {

            mysqli_rollback($conn);

        } catch (Throwable $rollback_error) {

            error_log(
                "Order deletion rollback failed: " .
                $rollback_error->getMessage()
            );

        }

        $transaction_started = false;

    }


    // Step 19: Handle foreign key errors
    if ($e->getCode() === 1451) {

        http_response_code(409);

        echo "Unable to delete this order because related records still exist.";

    } else {

        error_log(
            "Order deletion database error: " . $e->getMessage()
        );

        http_response_code(500);

        echo "Unable to delete order due to a database error.";

    }


} catch (Throwable $e) {

    // Step 20: Rollback transaction
    if ($transaction_started) {

        try {

            mysqli_rollback($conn);

        } catch (Throwable $rollback_error) {

            error_log(
                "Order deletion rollback failed: " .
                $rollback_error->getMessage()
            );

        }

        $transaction_started = false;

    }


    // Step 21: Log technical error
    error_log(
        "Order deletion error: " . $e->getMessage()
    );


    // Step 22: Display safe error message
    if (http_response_code() < 400) {

        http_response_code(500);

    }

    echo "Unable to delete order. Please try again.";


} finally {

    // Step 23: Free result
    if ($items_result !== null) {

        mysqli_free_result($items_result);

    }


    // Step 24: Close prepared statements
    $statements = [
        $order_stmt,
        $items_stmt,
        $stock_stmt,
        $delete_items_stmt,
        $delete_order_stmt
    ];


    foreach ($statements as $statement) {

        if ($statement !== null) {

            mysqli_stmt_close($statement);

        }

    }

}

?>
