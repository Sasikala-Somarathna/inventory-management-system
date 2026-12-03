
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


// Step 3: Verify CSRF token
$submitted_token = $_POST['csrf_token'] ?? '';

if (
    !is_string($submitted_token) ||
    empty($_SESSION['csrf_token']) ||
    !hash_equals($_SESSION['csrf_token'], $submitted_token)
) {
    http_response_code(403);
    exit("Invalid CSRF token. Please try again.");
}


// Step 4: Include database connection
include "../config/database.php";


// Step 5: Get and validate form data
$id = $_POST['product_id'] ?? '';

$name = is_string($_POST['product_name'] ?? null)
    ? trim($_POST['product_name'])
    : '';

$category = is_string($_POST['category'] ?? null)
    ? trim($_POST['category'])
    : '';

$price = is_string($_POST['price'] ?? null)
    ? trim($_POST['price'])
    : '';

$stock = is_string($_POST['stock_quantity'] ?? null)
    ? trim($_POST['stock_quantity'])
    : '';


// Step 6: Validate Product ID
if (!is_string($id) || !ctype_digit($id) || (int)$id <= 0) {
    http_response_code(400);
    exit("Invalid product ID.");
}

$id = (int)$id;


// Step 7: Validate required fields
if (
    $name === '' ||
    $category === '' ||
    $price === '' ||
    $stock === ''
) {
    http_response_code(400);
    exit("Please fill all required fields.");
}


// Step 8: Validate product name
if (
    strlen($name) > 150 ||
    preg_match('/[\x00-\x1F\x7F]/', $name) ||
    preg_match('//u', $name) !== 1
) {
    http_response_code(400);
    exit("Invalid product name.");
}


// Step 9: Validate category
if (
    strlen($category) > 100 ||
    preg_match('/[\x00-\x1F\x7F]/', $category) ||
    preg_match('//u', $category) !== 1
) {
    http_response_code(400);
    exit("Invalid category.");
}


// Step 10: Validate price
if (!preg_match('/^\d+(\.\d{1,2})?$/', $price)) {
    http_response_code(400);
    exit("Price must be a valid number with up to 2 decimal places.");
}

if (
    strlen($price) > 11 ||
    (float)$price <= 0 ||
    (float)$price > 99999999.99
) {
    http_response_code(400);
    exit("Please enter a valid price.");
}

$price = (float)$price;


// Step 11: Validate stock quantity
if (!preg_match('/^\d+$/', $stock)) {
    http_response_code(400);
    exit("Stock quantity must be a valid whole number.");
}

if (
    strlen($stock) > 10 ||
    (float)$stock > 2147483647
) {
    http_response_code(400);
    exit("Please enter a valid stock quantity.");
}

$stock = (int)$stock;


// Step 12: Check whether product exists
try {

    $check_stmt = mysqli_prepare(
        $conn,
        "SELECT product_id
         FROM products
         WHERE product_id = ?"
    );

    mysqli_stmt_bind_param($check_stmt, "i", $id);

    mysqli_stmt_execute($check_stmt);

    mysqli_stmt_store_result($check_stmt);

    if (mysqli_stmt_num_rows($check_stmt) === 0) {

        mysqli_stmt_close($check_stmt);

        http_response_code(404);
        exit("Product not found.");
    }

    mysqli_stmt_close($check_stmt);


    // Step 13: Check duplicate product name
    $duplicate_stmt = mysqli_prepare(
        $conn,
        "SELECT product_id
         FROM products
         WHERE product_name = ?
         AND product_id != ?
         LIMIT 1"
    );

    mysqli_stmt_bind_param(
        $duplicate_stmt,
        "si",
        $name,
        $id
    );

    mysqli_stmt_execute($duplicate_stmt);

    mysqli_stmt_store_result($duplicate_stmt);

    if (mysqli_stmt_num_rows($duplicate_stmt) > 0) {

        mysqli_stmt_close($duplicate_stmt);

        http_response_code(409);
        exit("Another product already uses this name.");
    }

    mysqli_stmt_close($duplicate_stmt);


    // Step 14: Update product using prepared statement
    $stmt = mysqli_prepare(
        $conn,
        "UPDATE products
         SET product_name = ?,
             category = ?,
             price = ?,
             stock_quantity = ?
         WHERE product_id = ?"
    );

    mysqli_stmt_bind_param(
        $stmt,
        "ssdii",
        $name,
        $category,
        $price,
        $stock,
        $id
    );


    // Step 15: Execute update
    if (mysqli_stmt_execute($stmt)) {

        mysqli_stmt_close($stmt);

        header("Location: list.php?updated=1");
        exit();

    } else {

        error_log(
            "Product update failed: " . mysqli_stmt_error($stmt)
        );

        mysqli_stmt_close($stmt);

        http_response_code(500);
        exit("Unable to update product. Please try again.");
    }

} catch (Throwable $e) {

    error_log("Product update error: " . $e->getMessage());

    http_response_code(500);
    exit("A system error occurred. Please try again.");

}

?>
