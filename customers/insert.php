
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
$name = is_string($_POST['customer_name'] ?? null)
    ? trim($_POST['customer_name'])
    : '';

$email = is_string($_POST['email'] ?? null)
    ? strtolower(trim($_POST['email']))
    : '';

$phone = is_string($_POST['phone'] ?? null)
    ? trim($_POST['phone'])
    : '';


// Step 6: Validate required fields
if ($name === '' || $email === '' || $phone === '') {
    http_response_code(400);
    exit("Please fill all required fields.");
}


// Step 7: Validate customer name
if (
    mb_strlen($name, 'UTF-8') > 100 ||
    preg_match('/[\x00-\x1F\x7F]/', $name) ||
    preg_match('//u', $name) !== 1
) {
    http_response_code(400);
    exit("Invalid customer name.");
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
try {

    $check_stmt = mysqli_prepare(
        $conn,
        "SELECT customer_id
         FROM customers
         WHERE email = ?
         LIMIT 1"
    );

    mysqli_stmt_bind_param(
        $check_stmt,
        "s",
        $email
    );

    mysqli_stmt_execute($check_stmt);

    mysqli_stmt_store_result($check_stmt);

    if (mysqli_stmt_num_rows($check_stmt) > 0) {

        mysqli_stmt_close($check_stmt);

        http_response_code(409);
        exit("This email is already registered.");
    }

    mysqli_stmt_close($check_stmt);


    // Step 11: Insert customer using prepared statement
    $stmt = mysqli_prepare(
        $conn,
        "INSERT INTO customers
         (customer_name, email, phone)
         VALUES (?, ?, ?)"
    );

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
            "Customer insert failed: " . mysqli_stmt_error($stmt)
        );

        mysqli_stmt_close($stmt);

        http_response_code(500);
        exit("Unable to add customer. Please try again.");
    }

} catch (Throwable $e) {

    error_log("Customer insertion error: " . $e->getMessage());

    http_response_code(500);
    exit("A system error occurred. Please try again.");

}

?>
