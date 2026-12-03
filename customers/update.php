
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
$csrf_token = $_POST['csrf_token'] ?? '';

if (
    !is_string($csrf_token) ||
    empty($_SESSION['csrf_token']) ||
    !hash_equals($_SESSION['csrf_token'], $csrf_token)
) {

    http_response_code(403);

    exit("Invalid CSRF token. Please try again.");
}


// Step 4: Include database connection
include "../config/database.php";


// Step 5: Get form data safely
$id = $_POST['customer_id'] ?? '';
$name = $_POST['customer_name'] ?? '';
$email = $_POST['email'] ?? '';
$phone = $_POST['phone'] ?? '';


// Ensure all values are strings
if (
    !is_string($id) ||
    !is_string($name) ||
    !is_string($email) ||
    !is_string($phone)
) {

    http_response_code(400);

    exit("Invalid form data.");
}


$name = trim($name);
$email = strtolower(trim($email));
$phone = trim($phone);


// Step 6: Validate Customer ID
if (!ctype_digit($id) || (int)$id <= 0) {

    http_response_code(400);

    exit("Invalid customer ID.");
}

$id = (int)$id;


// Step 7: Validate required fields
if ($name === '') {

    http_response_code(400);

    exit("Customer name is required.");
}

if ($email === '') {

    http_response_code(400);

    exit("Email is required.");
}

if ($phone === '') {

    http_response_code(400);

    exit("Phone number is required.");
}


// Step 8: Validate customer name
if (
    !mb_check_encoding($name, 'UTF-8') ||
    mb_strlen($name, 'UTF-8') > 100 ||
    preg_match('/[\x00-\x1F\x7F]/', $name)
) {

    http_response_code(400);

    exit("Invalid customer name. Maximum 100 characters allowed.");
}


// Step 9: Validate email
if (
    strlen($email) > 150 ||
    !filter_var($email, FILTER_VALIDATE_EMAIL)
) {

    http_response_code(400);

    exit("Please enter a valid email address.");
}


// Step 10: Validate phone number
if (!preg_match('/^[0-9]{10}$/', $phone)) {

    http_response_code(400);

    exit("Please enter a valid 10-digit phone number.");
}


// Step 11: Check whether customer exists
$customer_stmt = mysqli_prepare(
    $conn,
    "SELECT customer_id
     FROM customers
     WHERE customer_id = ?"
);

if (!$customer_stmt) {

    error_log(
        "Customer check preparation failed: " . mysqli_error($conn)
    );

    http_response_code(500);

    exit("Unable to process customer details. Please try again.");
}


mysqli_stmt_bind_param(
    $customer_stmt,
    "i",
    $id
);


if (!mysqli_stmt_execute($customer_stmt)) {

    error_log(
        "Customer check execution failed: " . mysqli_stmt_error($customer_stmt)
    );

    mysqli_stmt_close($customer_stmt);

    http_response_code(500);

    exit("Unable to process customer details. Please try again.");
}


mysqli_stmt_store_result($customer_stmt);


if (mysqli_stmt_num_rows($customer_stmt) === 0) {

    mysqli_stmt_close($customer_stmt);

    http_response_code(404);

    exit("Customer not found.");
}


mysqli_stmt_close($customer_stmt);


// Step 12: Check duplicate email
$check_stmt = mysqli_prepare(
    $conn,
    "SELECT customer_id
     FROM customers
     WHERE email = ?
     AND customer_id != ?"
);

if (!$check_stmt) {

    error_log(
        "Duplicate email preparation failed: " . mysqli_error($conn)
    );

    http_response_code(500);

    exit("Unable to process customer details. Please try again.");
}


mysqli_stmt_bind_param(
    $check_stmt,
    "si",
    $email,
    $id
);


if (!mysqli_stmt_execute($check_stmt)) {

    error_log(
        "Duplicate email check failed: " . mysqli_stmt_error($check_stmt)
    );

    mysqli_stmt_close($check_stmt);

    http_response_code(500);

    exit("Unable to process customer details. Please try again.");
}


mysqli_stmt_store_result($check_stmt);


if (mysqli_stmt_num_rows($check_stmt) > 0) {

    mysqli_stmt_close($check_stmt);

    http_response_code(409);

    exit("This email is already registered.");
}


mysqli_stmt_close($check_stmt);


// Step 13: Update customer
$stmt = mysqli_prepare(
    $conn,
    "UPDATE customers
     SET customer_name = ?,
         email = ?,
         phone = ?
     WHERE customer_id = ?"
);


if (!$stmt) {

    error_log(
        "Customer update preparation failed: " . mysqli_error($conn)
    );

    http_response_code(500);

    exit("Unable to update customer. Please try again.");
}


mysqli_stmt_bind_param(
    $stmt,
    "sssi",
    $name,
    $email,
    $phone,
    $id
);


// Step 14: Execute update
if (mysqli_stmt_execute($stmt)) {

    mysqli_stmt_close($stmt);

    header("Location: list.php?updated=1");

    exit();

} else {

    error_log(
        "Customer update failed: " . mysqli_stmt_error($stmt)
    );

    mysqli_stmt_close($stmt);

    http_response_code(500);

    exit("Unable to update customer. Please try again.");
}

?>
