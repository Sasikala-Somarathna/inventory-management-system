
<?php

// Step 1: Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}


// Step 2: Enable MySQLi exceptions
mysqli_report(
    MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT
);


// Step 3: Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$csrf_token = $_SESSION['csrf_token'];


// Step 4: Include database and header
include "../config/database.php";
include "../includes/header.php";


// Step 5: Create output escaping function
function escapeOutput($value) {

    return htmlspecialchars(
        (string)$value,
        ENT_QUOTES,
        'UTF-8'
    );

}


// Step 6: Get Order ID
$id = $_GET['id'] ?? '';


// Step 7: Validate Order ID
if (
    !is_string($id) ||
    !ctype_digit($id) ||
    (int)$id <= 0
) {

    http_response_code(400);

    ?>

    <div class="container mt-3">

        <div class="alert alert-danger">
            Invalid order ID.
        </div>

        <a href="list.php" class="btn btn-primary">
            Back to Orders
        </a>

    </div>

    <?php

    include "../includes/footer.php";
    exit();

}

$id = (int)$id;


// Step 8: Initialize statements
$stmt = null;
$customer_stmt = null;

$row = null;
$customers = null;


try {

    // Step 9: Retrieve order
    $stmt = mysqli_prepare(
        $conn,
        "SELECT order_id, customer_id, order_date, total_amount
         FROM orders
         WHERE order_id = ?"
    );

    mysqli_stmt_bind_param(
        $stmt,
        "i",
        $id
    );

    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);

    $row = mysqli_fetch_assoc($result);

    mysqli_free_result($result);

    mysqli_stmt_close($stmt);

    $stmt = null;


    // Step 10: Check whether order exists
    if (!$row) {

        http_response_code(404);

        ?>

        <div class="container mt-3">

            <div class="alert alert-warning">

                Order not found. The requested order does not exist.

            </div>

            <a href="list.php" class="btn btn-primary">
                Back to Orders
            </a>

        </div>

        <?php

        include "../includes/footer.php";
        exit();

    }


    // Step 11: Retrieve customers
    $customer_stmt = mysqli_prepare(
        $conn,
        "SELECT customer_id, customer_name
         FROM customers
         ORDER BY customer_name ASC"
    );

    mysqli_stmt_execute($customer_stmt);

    $customers = mysqli_stmt_get_result($customer_stmt);


} catch (Throwable $e) {

    error_log(
        "Order edit page error: " . $e->getMessage()
    );

    http_response_code(500);

    ?>

    <div class="container mt-3">

        <div class="alert alert-danger">

            Unable to load order details. Please try again.

        </div>

        <a href="list.php" class="btn btn-primary">
            Back to Orders
        </a>

    </div>

    <?php

    if ($stmt !== null) {
        mysqli_stmt_close($stmt);
    }

    if ($customer_stmt !== null) {
        mysqli_stmt_close($customer_stmt);
    }

    include "../includes/footer.php";
    exit();

}

?>


<div class="container">

    <h2>Edit Order</h2>


    <form action="update.php" method="POST">


        <!-- CSRF Token -->
        <input
            type="hidden"
            name="csrf_token"
            value="<?= escapeOutput($csrf_token); ?>">


        <!-- Order ID -->
        <input
            type="hidden"
            name="order_id"
            value="<?= (int)$row['order_id']; ?>">


        <!-- Customer -->
        <div class="mb-3">

            <label for="customer_id" class="form-label">
                Customer
            </label>

            <select
                name="customer_id"
                id="customer_id"
                class="form-control"
                required>

                <option value="">
                    -- Select Customer --
                </option>


                <?php while ($customer = mysqli_fetch_assoc($customers)) { ?>

                    <option
                        value="<?= (int)$customer['customer_id']; ?>"
                        <?= (
                            (int)$customer['customer_id'] ===
                            (int)$row['customer_id']
                        ) ? 'selected' : ''; ?>>

                        <?= escapeOutput($customer['customer_name']); ?>

                    </option>

                <?php } ?>

            </select>

        </div>


        <!-- Order Date -->
        <div class="mb-3">

            <label for="order_date" class="form-label">
                Order Date
            </label>

            <input
                type="date"
                name="order_date"
                id="order_date"
                class="form-control"
                value="<?= escapeOutput($row['order_date'] ?? ''); ?>"
                required>

        </div>


        <!-- Total Amount Information -->
        <div class="mb-3">

            <label class="form-label">
                Total Amount
            </label>

            <input
                type="text"
                class="form-control"
                value="Rs. <?= number_format((float)$row['total_amount'], 2); ?>"
                readonly>

            <small class="text-muted">

                Total amount is calculated automatically
                from order items.

            </small>

        </div>


        <!-- Update Button -->
        <button type="submit" class="btn btn-primary">

            Update Order

        </button>


        <a href="list.php" class="btn btn-secondary">

            Cancel

        </a>


    </form>

</div>


<?php

// Step 12: Free customer result
mysqli_free_result($customers);

mysqli_stmt_close($customer_stmt);


// Step 13: Include footer
include "../includes/footer.php";

?>
