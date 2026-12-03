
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
$customer_id = $_POST['customer_id'] ?? '';
$order_date = $_POST['order_date'] ?? '';


// Step 6: Include database connection
include "../config/database.php";


// Step 7: Initialize statement
$check_stmt = null;
$stmt = null;


try {

    // Step 8: Validate customer ID
    if (
        !is_string($customer_id) ||
        !ctype_digit($customer_id) ||
        (int)$customer_id <= 0
    ) {

        throw new Exception("Invalid customer ID.");

    }

    $customer_id = (int)$customer_id;


    // Step 9: Validate order date
    if (
        !is_string($order_date) ||
        $order_date === ''
    ) {

        throw new Exception("Order date is required.");

    }


    $date_check = DateTime::createFromFormat(
        '!Y-m-d',
        $order_date
    );


    if (
        !$date_check ||
        $date_check->format('Y-m-d') !== $order_date
    ) {

        throw new Exception("Invalid order date.");

    }


    // Step 10: Check whether customer exists
    $check_stmt = mysqli_prepare(
        $conn,
        "SELECT customer_id
         FROM customers
         WHERE customer_id = ?"
    );


    mysqli_stmt_bind_param(
        $check_stmt,
        "i",
        $customer_id
    );


    mysqli_stmt_execute($check_stmt);

    mysqli_stmt_store_result($check_stmt);


    if (mysqli_stmt_num_rows($check_stmt) !== 1) {

        http_response_code(404);

        throw new Exception("Selected customer does not exist.");

    }


    mysqli_stmt_close($check_stmt);

    $check_stmt = null;


    // Step 11: Set initial order total
    // Total will be calculated from order_items.
    $total_amount = "0.00";


    // Step 12: Insert new order
    $stmt = mysqli_prepare(
        $conn,
        "INSERT INTO orders
         (customer_id, order_date, total_amount)
         VALUES (?, ?, ?)"
    );


    mysqli_stmt_bind_param(
        $stmt,
        "iss",
        $customer_id,
        $order_date,
        $total_amount
    );


    // Step 13: Execute insert
    mysqli_stmt_execute($stmt);


    // Step 14: Close statement
    mysqli_stmt_close($stmt);

    $stmt = null;


    // Step 15: Redirect after success
    header("Location: list.php?success=1");

    exit();


} catch (Throwable $e) {

    // Step 16: Log technical error
    error_log(
        "Order insertion failed: " . $e->getMessage()
    );


    // Step 17: Close statements if necessary
    if ($check_stmt !== null) {

        mysqli_stmt_close($check_stmt);

    }

    if ($stmt !== null) {

        mysqli_stmt_close($stmt);

    }


    // Step 18: Display safe error message
    if (http_response_code() < 400) {

        http_response_code(400);

    }

    echo "Unable to add order. Please check the details and try again.";

}

?>
