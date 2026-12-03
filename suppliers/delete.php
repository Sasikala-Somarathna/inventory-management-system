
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


// Step 3: Get supplier ID and CSRF token
$id = $_POST['supplier_id'] ?? '';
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


// Step 5: Validate supplier ID
if (
    !is_string($id) ||
    !ctype_digit($id) ||
    (int)$id <= 0
) {

    http_response_code(400);

    exit("Invalid supplier ID.");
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

$check_stmt = null;
$product_stmt = null;
$delete_stmt = null;


try {

    // Step 9: Start transaction
    mysqli_begin_transaction($conn);

    $transaction_started = true;


    // Step 10: Check supplier existence and lock row
    $check_stmt = mysqli_prepare(
        $conn,
        "SELECT supplier_id
         FROM suppliers
         WHERE supplier_id = ?
         FOR UPDATE"
    );

    mysqli_stmt_bind_param(
        $check_stmt,
        "i",
        $id
    );

    mysqli_stmt_execute($check_stmt);

    mysqli_stmt_store_result($check_stmt);


    if (mysqli_stmt_num_rows($check_stmt) === 0) {

        throw new Exception("Supplier not found.");

    }


    // Step 11: Check linked products
    $product_stmt = mysqli_prepare(
        $conn,
        "SELECT product_id
         FROM products
         WHERE supplier_id = ?
         LIMIT 1"
    );

    mysqli_stmt_bind_param(
        $product_stmt,
        "i",
        $id
    );

    mysqli_stmt_execute($product_stmt);

    mysqli_stmt_store_result($product_stmt);


    if (mysqli_stmt_num_rows($product_stmt) > 0) {

        throw new Exception(
            "This supplier cannot be deleted because products are linked to this supplier."
        );

    }


    // Step 12: Delete supplier
    $delete_stmt = mysqli_prepare(
        $conn,
        "DELETE FROM suppliers
         WHERE supplier_id = ?"
    );

    mysqli_stmt_bind_param(
        $delete_stmt,
        "i",
        $id
    );

    mysqli_stmt_execute($delete_stmt);


    // Step 13: Verify deletion
    if (mysqli_stmt_affected_rows($delete_stmt) !== 1) {

        throw new Exception("Supplier deletion failed.");

    }


    // Step 14: Commit transaction
    mysqli_commit($conn);

    $transaction_started = false;


    // Step 15: Redirect after successful deletion
    header("Location: list.php?deleted=1");

    exit();


} catch (mysqli_sql_exception $e) {

    // Step 16: Rollback transaction
    if ($transaction_started) {

        mysqli_rollback($conn);

        $transaction_started = false;

    }


    // Handle foreign key restriction
    if ((int)$e->getCode() === 1451) {

        http_response_code(409);

        echo "This supplier cannot be deleted because products are linked to this supplier.";

    } else {

        error_log(
            "Supplier deletion database error: " . $e->getMessage()
        );

        http_response_code(500);

        echo "Unable to delete supplier due to a database error.";

    }


} catch (Exception $e) {

    // Step 17: Rollback transaction
    if ($transaction_started) {

        mysqli_rollback($conn);

        $transaction_started = false;

    }


    // Display safe application message
    $allowed_messages = [
        "Supplier not found.",
        "This supplier cannot be deleted because products are linked to this supplier.",
        "Supplier deletion failed."
    ];

    if (in_array($e->getMessage(), $allowed_messages, true)) {

        http_response_code(
            $e->getMessage() === "Supplier not found." ? 404 : 409
        );

        echo htmlspecialchars(
            $e->getMessage(),
            ENT_QUOTES,
            'UTF-8'
        );

    } else {

        error_log(
            "Supplier deletion application error: " . $e->getMessage()
        );

        http_response_code(500);

        echo "Unable to delete supplier. Please try again.";

    }


} finally {

    // Step 18: Close prepared statements
    if ($check_stmt !== null) {
        mysqli_stmt_close($check_stmt);
    }

    if ($product_stmt !== null) {
        mysqli_stmt_close($product_stmt);
    }

    if ($delete_stmt !== null) {
        mysqli_stmt_close($delete_stmt);
    }

}

?>
