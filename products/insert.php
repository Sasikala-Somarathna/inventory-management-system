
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


// Step 5: Get and validate form values
$product_name = is_string($_POST['product_name'] ?? null)
    ? trim($_POST['product_name'])
    : '';

$category = is_string($_POST['category'] ?? null)
    ? trim($_POST['category'])
    : '';

$price = is_string($_POST['price'] ?? null)
    ? trim($_POST['price'])
    : '';

$stock_quantity = is_string($_POST['stock_quantity'] ?? null)
    ? trim($_POST['stock_quantity'])
    : '';


// Step 6: Required field validation
if (
    $product_name === '' ||
    $category === '' ||
    $price === '' ||
    $stock_quantity === ''
) {
    http_response_code(400);
    exit("Please fill all required fields.");
}


// Step 7: Product name validation
if (strlen($product_name) > 150) {
    http_response_code(400);
    exit("Product name cannot exceed 150 characters.");
}

if (
    preg_match('/[\x00-\x1F\x7F]/', $product_name) ||
    preg_match('//u', $product_name) !== 1
) {
    http_response_code(400);
    exit("Product name contains invalid characters.");
}


// Step 8: Category validation
if (strlen($category) > 100) {
    http_response_code(400);
    exit("Category cannot exceed 100 characters.");
}

if (
    preg_match('/[\x00-\x1F\x7F]/', $category) ||
    preg_match('//u', $category) !== 1
) {
    http_response_code(400);
    exit("Category contains invalid characters.");
}


// Step 9: Price validation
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


// Step 10: Stock quantity validation
if (!preg_match('/^\d+$/', $stock_quantity)) {
    http_response_code(400);
    exit("Stock quantity must be a valid whole number.");
}

if (
    strlen($stock_quantity) > 10 ||
    (float)$stock_quantity > 2147483647
) {
    http_response_code(400);
    exit("Please enter a valid stock quantity.");
}

$stock_quantity = (int)$stock_quantity;


// Step 11: Check duplicate product
try {

    $check_stmt = mysqli_prepare(
        $conn,
        "SELECT product_id
         FROM products
         WHERE product_name = ?
         LIMIT 1"
    );

    mysqli_stmt_bind_param(
        $check_stmt,
        "s",
        $product_name
    );

    mysqli_stmt_execute($check_stmt);

    mysqli_stmt_store_result($check_stmt);

    if (mysqli_stmt_num_rows($check_stmt) > 0) {

        mysqli_stmt_close($check_stmt);

        http_response_code(409);
        exit("Product already exists.");
    }

    mysqli_stmt_close($check_stmt);


    // Step 12: Insert product using prepared statement
    $stmt = mysqli_prepare(
        $conn,
        "INSERT INTO products
        (product_name, category, price, stock_quantity, supplier_id)
        VALUES (?, ?, ?, ?, NULL)"
    );

    mysqli_stmt_bind_param(
        $stmt,
        "ssdi",
        $product_name,
        $category,
        $price,
        $stock_quantity
    );


    // Step 13: Execute insert
    if (mysqli_stmt_execute($stmt)) {

        mysqli_stmt_close($stmt);

        header("Location: list.php?success=1");
        exit();

    } else {

        error_log(
            "Product insert failed: " . mysqli_stmt_error($stmt)
        );

        mysqli_stmt_close($stmt);

        http_response_code(500);
        exit("Unable to add product. Please try again.");
    }

} catch (Throwable $e) {

    error_log("Product insertion error: " . $e->getMessage());

    http_response_code(500);
    exit("A system error occurred. Please try again.");

}

?>
