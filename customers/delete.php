

<?php

// Step 1: Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}


// Step 2: Enable MySQLi exceptions
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);


// Step 3: Allow POST requests only
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit("Invalid request method.");
}


// Step 4: Get customer ID and CSRF token
$id = $_POST['customer_id'] ?? '';
$token = $_POST['csrf_token'] ?? '';


// Step 5: Validate CSRF token
if (
    empty($_SESSION['csrf_token']) ||
    !is_string($token) ||
    !hash_equals($_SESSION['csrf_token'], $token)
) {
    http_response_code(403);
    exit("Invalid CSRF token. Please try again.");
}


// Step 6: Validate customer ID
if (!ctype_digit((string)$id) || (int)$id <= 0) {
    exit("Invalid customer ID.");
}

$id = (int)$id;


// Step 7: Include database connection
include "../config/database.php";


// Step 8: Initialize transaction and statements
$transactionStarted = false;

$check_stmt = null;
$order_stmt = null;
$delete_stmt = null;


try {

    // Step 9: Start transaction
    mysqli_begin_transaction($conn);
    $transactionStarted = true;


    // Step 10: Check whether customer exists and lock the row
    $check_stmt = mysqli_prepare(
        $conn,
        "SELECT customer_id
         FROM customers
         WHERE customer_id = ?
         FOR UPDATE"
    );

    mysqli_stmt_bind_param($check_stmt, "i", $id);
    mysqli_stmt_execute($check_stmt);
    mysqli_stmt_store_result($check_stmt);


    if (mysqli_stmt_num_rows($check_stmt) === 0) {
        throw new Exception("Customer not found.");
    }


    // Step 11: Check whether customer has existing orders
    $order_stmt = mysqli_prepare(
        $conn,
        "SELECT order_id
         FROM orders
         WHERE customer_id = ?
         LIMIT 1"
    );

    mysqli_stmt_bind_param($order_stmt, "i", $id);
    mysqli_stmt_execute($order_stmt);
    mysqli_stmt_store_result($order_stmt);


    if (mysqli_stmt_num_rows($order_stmt) > 0) {

        throw new Exception(
            "This customer cannot be deleted because existing orders are linked to this customer."
        );

    }


    // Step 12: Delete customer using prepared statement
    $delete_stmt = mysqli_prepare(
        $conn,
        "DELETE FROM customers
         WHERE customer_id = ?"
    );

    mysqli_stmt_bind_param($delete_stmt, "i", $id);
    mysqli_stmt_execute($delete_stmt);


    // Step 13: Commit transaction
    mysqli_commit($conn);
    $transactionStarted = false;


    // Step 14: Redirect after successful deletion
    header("Location: list.php?deleted=1");
    exit();


} catch (mysqli_sql_exception $e) {

    // Step 15: Rollback transaction
    if ($transactionStarted) {
        mysqli_rollback($conn);
        $transactionStarted = false;
    }


    // Step 16: Handle foreign key restriction
    if ((int)$e->getCode() === 1451) {

        http_response_code(409);

        echo "This customer cannot be deleted because existing records are linked to this customer.";

    } else {

        error_log(
            "Customer delete database error: " . $e->getMessage()
        );

        http_response_code(500);

        echo "A database error occurred. Please try again.";

    }


} catch (Exception $e) {

    // Step 17: Rollback transaction
    if ($transactionStarted) {
        mysqli_rollback($conn);
        $transactionStarted = false;
    }


    // Display safe application message
    echo htmlspecialchars(
        $e->getMessage(),
        ENT_QUOTES,
        'UTF-8'
    );


} finally {

    // Step 18: Close prepared statements
    if ($check_stmt !== null) {
        mysqli_stmt_close($check_stmt);
    }

    if ($order_stmt !== null) {
        mysqli_stmt_close($order_stmt);
    }

    if ($delete_stmt !== null) {
        mysqli_stmt_close($delete_stmt);
    }

}

?>
