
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
$name = $_POST['supplier_name'] ?? '';
$email = $_POST['email'] ?? '';
$phone = $_POST['phone'] ?? '';


// Ensure all values are strings
if (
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


// Step 6: Validate required fields
if ($name === '') {

    http_response_code(400);

    exit("Supplier name is required.");
}

if ($email === '') {

    http_response_code(400);

    exit("Email is required.");
}

if ($phone === '') {

    http_response_code(400);

    exit("Phone number is required.");
}


// Step 7: Validate supplier name
if (
    !mb_check_encoding($name, 'UTF-8') ||
    mb_strlen($name, 'UTF-8') > 100 ||
    preg_match('/[\x00-\x1F\x7F]/', $name)
) {

    http_response_code(400);

    exit("Invalid supplier name. Maximum 100 characters allowed.");
}


// Step 8: Validate email
if (
    strlen($email) > 150 ||
    !filter_var($email, FILTER_VALIDATE_EMAIL)
) {

    http_response_code(400);

    exit("Please enter a valid email address.");
}


// Step 9: Validate phone number
if (!preg_match('/^[0-9]{10}$/', $phone)) {

    http_response_code(400);

    exit("Please enter a valid 10-digit phone number.");
}


// Step 10: Check duplicate email
$check_stmt = mysqli_prepare(
    $conn,
    "SELECT supplier_id
     FROM suppliers
     WHERE email = ?"
);

if (!$check_stmt) {

    error_log(
        "Supplier duplicate check preparation failed: " . mysqli_error($conn)
    );

    http_response_code(500);

    exit("Unable to process supplier details. Please try again.");
}


mysqli_stmt_bind_param(
    $check_stmt,
    "s",
    $email
);


if (!mysqli_stmt_execute($check_stmt)) {

    error_log(
        "Supplier duplicate check failed: " . mysqli_stmt_error($check_stmt)
    );

    mysqli_stmt_close($check_stmt);

    http_response_code(500);

    exit("Unable to process supplier details. Please try again.");
}


mysqli_stmt_store_result($check_stmt);


if (mysqli_stmt_num_rows($check_stmt) > 0) {

    mysqli_stmt_close($check_stmt);

    http_response_code(409);

    exit("This email is already registered.");
}


mysqli_stmt_close($check_stmt);


// Step 11: Insert supplier
$stmt = mysqli_prepare(
    $conn,
    "INSERT INTO suppliers
     (supplier_name, email, phone)
     VALUES (?, ?, ?)"
);


if (!$stmt) {

    error_log(
        "Supplier insert preparation failed: " . mysqli_error($conn)
    );

    http_response_code(500);

    exit("Unable to add supplier. Please try again.");
}


mysqli_stmt_bind_param(
    $stmt,
    "sss",
    $name,
    $email,
    $phone
);


// Step 12: Execute insert
if (mysqli_stmt_execute($stmt)) {

    mysqli_stmt_close($stmt);

    header("Location: list.php?success=1");

    exit();

} else {

    error_log(
        "Supplier insert failed: " . mysqli_stmt_error($stmt)
    );

    mysqli_stmt_close($stmt);

    http_response_code(500);

    exit("Unable to add supplier. Please try again.");
}

?>
