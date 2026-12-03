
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


// Step 4: Validate CSRF token
$token = $_POST['csrf_token'] ?? '';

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
$customer_id = $_POST['customer_id'] ?? '';
$order_date = $_POST['order_date'] ?? '';


// Step 6: Include database connection
include "../config/database.php";


// Step 7: Initialize statements
$check_order = null;
$check_customer = null;
$update_stmt = null;


try {

    // Step 8: Validate Order ID
    if (
        !is_string($order_id) ||
        !ctype_digit($order_id) ||
        (int)$order_id <= 0
    ) {

        throw new Exception("Invalid order ID.");

    }

    $order_id = (int)$order_id;


    // Step 9: Validate Customer ID
    if (
        !is_string($customer_id) ||
        !ctype_digit($customer_id) ||
        (int)$customer_id <= 0
    ) {

        throw new Exception("Invalid customer ID.");

    }

    $customer_id = (int)$customer_id;


    // Step 10: Validate Order Date
    if (
        !is_string($order_date) ||
        $order_date === ''
    ) {

        throw new Exception("Order date is required.");

    }


    $date = DateTime::createFromFormat(
        '!Y-m-d',
        $order_date
    );


    if (
        !$date ||
        $date->format('Y-m-d') !== $order_date
    ) {

        throw new Exception("Invalid order date.");

    }


    // Step 11: Start transaction
    mysqli_begin_transaction($conn);


    // Step 12: Check and lock existing order
    $check_order = mysqli_prepare(
        $conn,
        "SELECT order_id
         FROM orders
         WHERE order_id = ?
         FOR UPDATE"
    );


    mysqli_stmt_bind_param(
        $check_order,
        "i",
        $order_id
    );


    mysqli_stmt_execute($check_order);

    mysqli_stmt_store_result($check_order);


    if (mysqli_stmt_num_rows($check_order) !== 1) {

        http_response_code(404);

        throw new Exception("Order not found.");

    }


    mysqli_stmt_close($check_order);

    $check_order = null;


    // Step 13: Check whether customer exists
    $check_customer = mysqli_prepare(
        $conn,
        "SELECT customer_id
         FROM customers
         WHERE customer_id = ?"
    );


    mysqli_stmt_bind_param(
        $check_customer,
        "i",
        $customer_id
    );


    mysqli_stmt_execute($check_customer);

    mysqli_stmt_store_result($check_customer);


    if (mysqli_stmt_num_rows($check_customer) !== 1) {

        http_response_code(404);

        throw new Exception("Customer not found.");

    }


    mysqli_stmt_close($check_customer);

    $check_customer = null;


    // Step 14: Update order
    // total_amount is not modified.
    $update_stmt = mysqli_prepare(
        $conn,
        "UPDATE orders
         SET customer_id = ?,
             order_date = ?
         WHERE order_id = ?"
    );


    mysqli_stmt_bind_param(
        $update_stmt,
        "isi",
        $customer_id,
        $order_date,
        $order_id
    );


    mysqli_stmt_execute($update_stmt);


    mysqli_stmt_close($update_stmt);

    $update_stmt = null;


    // Step 15: Commit transaction
    mysqli_commit($conn);


    // Step 16: Redirect after success
    header("Location: list.php?updated=1");

    exit();


} catch (Throwable $e) {

    // Step 17: Rollback transaction
    try {

        mysqli_rollback($conn);

    } catch (Throwable $rollback_error) {

        error_log(
            "Order update rollback failed: " .
            $rollback_error->getMessage()
        );

    }


    // Step 18: Log technical error
    error_log(
        "Order update failed: " . $e->getMessage()
    );


    // Step 19: Close statements
    if ($check_order !== null) {

        mysqli_stmt_close($check_order);

    }

    if ($check_customer !== null) {

        mysqli_stmt_close($check_customer);

    }

    if ($update_stmt !== null) {

        mysqli_stmt_close($update_stmt);

    }


    // Step 20: Display safe error message
    if (http_response_code() < 400) {

        http_response_code(400);

    }

    echo "Unable to update order. Please check the details and try again.";

}

?>
