
<?php

// Step 1: Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}


// Step 2: Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$csrf_token = $_SESSION['csrf_token'];


// Step 3: Include database connection
include "../config/database.php";


// Step 4: Enable MySQLi exceptions
mysqli_report(
    MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT
);


// Step 5: Initialize variables
$item = null;
$product_result = null;
$page_error = null;


// Step 6: Get Order Item ID
$id = $_GET['id'] ?? '';

if (
    !is_string($id) ||
    !ctype_digit($id) ||
    (int)$id <= 0
) {

    http_response_code(400);

    $page_error = "Invalid order item ID.";

} else {

    $id = (int)$id;


    try {

        // Step 7: Get order item details
        $stmt = mysqli_prepare(
            $conn,
            "SELECT
                order_item_id,
                order_id,
                product_id,
                quantity,
                unit_price
             FROM order_items
             WHERE order_item_id = ?"
        );

        mysqli_stmt_bind_param(
            $stmt,
            "i",
            $id
        );

        mysqli_stmt_execute($stmt);

        $result = mysqli_stmt_get_result($stmt);

        $item = mysqli_fetch_assoc($result);

        mysqli_stmt_close($stmt);


        // Step 8: Check whether order item exists
        if (!$item) {

            http_response_code(404);

            $page_error = "Order item not found.";

        } else {

            // Step 9: Get available products
            $product_sql = "
                SELECT product_id, product_name
                FROM products
                ORDER BY product_name ASC
            ";

            $product_result = mysqli_query(
                $conn,
                $product_sql
            );

        }


    } catch (mysqli_sql_exception $e) {

        error_log(
            "Order Item Edit query failed: " . $e->getMessage()
        );

        http_response_code(500);

        $page_error = "Unable to load order item details. Please try again.";

    }

}


// Step 10: Include header
include "../includes/header.php";

?>


<div class="container mt-4">

    <h2>Edit Order Item</h2>

    <p class="text-muted">
        Update the product quantity or unit price.
    </p>


    <?php if ($page_error !== null) { ?>

        <!-- Error Message -->

        <div class="alert alert-danger" role="alert">

            <?= htmlspecialchars(
                $page_error,
                ENT_QUOTES,
                'UTF-8'
            ); ?>

        </div>

        <a href="list.php" class="btn btn-secondary">
            Back to Order Items
        </a>


    <?php } else { ?>


        <!-- Edit Order Item Form -->

        <div class="card shadow-sm">

            <div class="card-body">

                <form action="update.php" method="POST">


                    <!-- Order Item ID -->

                    <input
                        type="hidden"
                        name="order_item_id"
                        value="<?= (int)$item['order_item_id']; ?>"
                    >


                    <!-- CSRF Token -->

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= htmlspecialchars(
                            $csrf_token,
                            ENT_QUOTES,
                            'UTF-8'
                        ); ?>"
                    >


                    <!-- Order -->

                    <div class="mb-3">

                        <label class="form-label">
                            Order
                        </label>

                        <input
                            type="text"
                            class="form-control"
                            value="Order #<?= (int)$item['order_id']; ?>"
                            readonly
                        >

                    </div>


                    <!-- Product -->

                    <div class="mb-3">

                        <label
                            for="product_id"
                            class="form-label"
                        >
                            Product
                        </label>


                        <select
                            name="product_id"
                            id="product_id"
                            class="form-select"
                            required
                        >


                            <?php while ($product = mysqli_fetch_assoc($product_result)) { ?>

                                <?php
                                $product_id = (int)$product['product_id'];

                                $product_name = htmlspecialchars(
                                    $product['product_name'] ?? '',
                                    ENT_QUOTES,
                                    'UTF-8'
                                );
                                ?>


                                <option
                                    value="<?= $product_id; ?>"
                                    <?= (
                                        $product_id === (int)$item['product_id']
                                    ) ? 'selected' : ''; ?>
                                >

                                    <?= $product_name; ?>

                                </option>


                            <?php } ?>


                        </select>

                    </div>


                    <!-- Quantity -->

                    <div class="mb-3">

                        <label
                            for="quantity"
                            class="form-label"
                        >
                            Quantity
                        </label>

                        <input
                            type="number"
                            name="quantity"
                            id="quantity"
                            class="form-control"
                            min="1"
                            max="2147483647"
                            step="1"
                            value="<?= (int)$item['quantity']; ?>"
                            required
                        >

                    </div>


                    <!-- Unit Price -->

                    <div class="mb-3">

                        <label
                            for="unit_price"
                            class="form-label"
                        >
                            Unit Price (Rs.)
                        </label>

                        <input
                            type="number"
                            name="unit_price"
                            id="unit_price"
                            class="form-control"
                            min="0.01"
                            max="99999999.99"
                            step="0.01"
                            value="<?= htmlspecialchars(
                                number_format(
                                    (float)$item['unit_price'],
                                    2,
                                    '.',
                                    ''
                                ),
                                ENT_QUOTES,
                                'UTF-8'
                            ); ?>"
                            required
                        >

                    </div>


                    <!-- Buttons -->

                    <button
                        type="submit"
                        class="btn btn-primary"
                    >
                        Update Order Item
                    </button>


                    <a
                        href="list.php"
                        class="btn btn-secondary"
                    >
                        Cancel
                    </a>


                </form>

            </div>

        </div>


    <?php } ?>

</div>


<?php

// Step 11: Release product result
if ($product_result !== null) {

    mysqli_free_result($product_result);

}


// Step 12: Include footer
include "../includes/footer.php";

?>
